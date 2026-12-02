<?php

namespace App\Services;

use App\Models\ApplicationHistory;
use App\Models\JobApplication;
use App\Models\PromptAi;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use ZipArchive;

class GeminiCvScreeningService
{
    // A criterion counts as found in the CV from this score (the rubric's "ada bukti yang berkaitan").
    public const MATCHED_FROM = 50;

    public function isConfigured(): bool
    {
        return (bool) config('services.gemini.api_key');
    }

    /**
     * Analyze the CV and store the result on the application and its history.
     * A null $userId marks the analysis as automatic.
     */
    public function analyzeAndStore(JobApplication $application, ?int $userId = null): array
    {
        $application->loadMissing('vacancy.kriteriaSeleksi');
        $prompt = PromptAi::active();
        $analysis = $this->analyze($application, $prompt);

        DB::transaction(function () use ($application, $analysis, $userId, $prompt) {
            $application->update([
                'skor_ai' => $analysis['score'],
                'hasil_analisis_ai' => $analysis,
                'id_prompt_ai' => $prompt->id,
            ]);

            ApplicationHistory::create([
                'id_lamaran' => $application->id,
                'id_pengguna' => $userId,
                'jenis' => 'screening',
                'judul' => ($userId ? 'Analisis AI CV selesai' : 'Analisis AI otomatis selesai').' — skor '.$analysis['score'].'/100',
                'keterangan' => $analysis['summary'],
                'data_tambahan' => $analysis,
            ]);
        });

        return $analysis;
    }

    /**
     * @return array{score: int, score_method: string, recommendation: string, summary: string, criteria: array, strengths: array, gaps: array, experience: ?array, prompt: array}
     */
    public function analyze(JobApplication $application, ?PromptAi $prompt = null): array
    {
        $apiKey = config('services.gemini.api_key');

        if (! $apiKey) {
            throw new RuntimeException('GEMINI_API_KEY belum dikonfigurasi. Isi API key pada file .env lalu coba lagi.');
        }

        $path = Storage::disk('local')->path($application->file_cv);

        if (! is_file($path)) {
            throw new RuntimeException('File CV kandidat tidak ditemukan di penyimpanan.');
        }

        $prompt ??= PromptAi::active();
        // Criteria judged in the interview (e.g. personality) cannot be read from a CV, so the AI never scores them.
        $criteria = $application->vacancy->kriteriaSeleksi()->where('dinilai_dari', 'cv')->get(['nama_kriteria', 'bobot', 'syarat_wajib'])
            ->map(fn ($criterion): array => ['nama_kriteria' => $criterion->nama_kriteria, 'bobot' => $criterion->bobot, 'syarat_wajib' => $criterion->syarat_wajib])
            ->all();

        if ($criteria === []) {
            throw new RuntimeException('Lowongan ini belum memiliki kriteria yang dinilai dari CV. Tambahkan kriteria "Dinilai dari: CV" di halaman lowongan terlebih dahulu.');
        }

        $parts = $this->buildPrompt($application, $criteria, $path, $prompt);
        $response = Http::withHeaders(['x-goog-api-key' => $apiKey])
            ->timeout(90)
            ->post(
                'https://generativelanguage.googleapis.com/v1beta/models/'.rawurlencode($prompt->model_ai).':generateContent',
                [
                    'contents' => [['role' => 'user', 'parts' => $parts]],
                    'generationConfig' => [
                        'temperature' => 0.1,
                        'responseMimeType' => 'application/json',
                        'responseSchema' => $this->responseSchema(),
                    ],
                ],
            );

        if ($response->failed()) {
            throw new RuntimeException('Gemini gagal menganalisis CV (HTTP '.$response->status().'). Periksa API key dan koneksi, lalu coba lagi.');
        }

        $text = data_get($response->json(), 'candidates.0.content.parts.0.text');
        $analysis = is_string($text) ? json_decode($text, true) : null;

        if (! is_array($analysis) || json_last_error() !== JSON_ERROR_NONE) {
            throw new RuntimeException('Gemini memberikan hasil yang tidak dapat dibaca. Silakan coba analisis kembali.');
        }

        return [
            ...$this->validateAnalysis($analysis, $criteria),
            // Which stored prompt produced this result, kept with the result itself.
            'prompt' => ['id' => $prompt->id, 'versi' => $prompt->versi, 'model_ai' => $prompt->model_ai],
        ];
    }

    /**
     * Fills the stored prompt (table prompt_ai) with this vacancy and attaches the CV. The weights are not sent:
     * the AI judges each criterion on its own and the system applies the weights afterwards.
     */
    private function buildPrompt(JobApplication $application, array $criteria, string $path, PromptAi $prompt): array
    {
        $criteria = array_column($criteria, 'nama_kriteria');
        $text = $prompt->render([
            '{posisi_dan_kriteria}' => json_encode([
                'posisi' => $application->vacancy->judul,
                'departemen' => $application->vacancy->departemen,
                'deskripsi' => $application->vacancy->deskripsi,
                'kriteria' => $criteria,
            ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            '{daftar_kriteria}' => json_encode($criteria, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            '{tanggal_hari_ini}' => now()->toDateString(),
        ]);

        if (strtolower(pathinfo($path, PATHINFO_EXTENSION)) === 'pdf') {
            $contents = file_get_contents($path);

            if ($contents === false) {
                throw new RuntimeException('File CV tidak dapat dibaca.');
            }

            return [
                ['text' => $text],
                ['inlineData' => [
                    'mimeType' => 'application/pdf',
                    'data' => base64_encode($contents),
                ]],
            ];
        }

        return [
            ['text' => $text."\n\nIsi CV dalam format teks:\n".$this->extractDocxText($path)],
        ];
    }

    private function extractDocxText(string $path): string
    {
        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException('Ekstensi PHP ZIP diperlukan untuk membaca CV DOCX.');
        }

        $document = new ZipArchive;

        if ($document->open($path) !== true) {
            throw new RuntimeException('File DOCX tidak dapat dibaca. Pastikan file CV bukan file yang rusak.');
        }

        $xml = $document->getFromName('word/document.xml');
        $document->close();

        if (! is_string($xml)) {
            throw new RuntimeException('Konten teks tidak ditemukan di dalam CV DOCX.');
        }

        $text = preg_replace('/<\/w:p>/', "\n", $xml);
        $text = html_entity_decode(strip_tags($text ?? ''), ENT_QUOTES | ENT_XML1, 'UTF-8');
        $text = trim(preg_replace('/[ \t]+/', ' ', $text) ?? '');

        if ($text === '') {
            throw new RuntimeException('Tidak ada teks yang dapat dianalisis di dalam CV DOCX.');
        }

        return mb_substr($text, 0, 40000);
    }

    /**
     * @param  array<int, array{nama_kriteria: string, bobot: int}>  $requirements
     */
    private function validateAnalysis(array $analysis, array $requirements): array
    {
        foreach (['recommendation', 'summary', 'criteria', 'strengths', 'gaps'] as $field) {
            if (! array_key_exists($field, $analysis)) {
                throw new RuntimeException('Hasil analisis Gemini tidak lengkap. Silakan coba analisis kembali.');
            }
        }

        if (! is_string($analysis['recommendation'])
            || ! is_string($analysis['summary'])
            || ! is_array($analysis['criteria'])
            || ! is_array($analysis['strengths'])
            || ! is_array($analysis['gaps'])
            || count($analysis['criteria']) !== count($requirements)) {
            throw new RuntimeException('Format hasil analisis Gemini tidak sesuai. Silakan coba analisis kembali.');
        }

        foreach ($analysis['criteria'] as $criterion) {
            if (! is_array($criterion)
                || ! is_string($criterion['requirement'] ?? null)
                || ! is_string($criterion['evidence'] ?? null)
                || ! is_numeric($criterion['score'] ?? null)
                || $criterion['score'] < 0
                || $criterion['score'] > 100) {
                throw new RuntimeException('Rincian kriteria dari Gemini tidak valid. Silakan coba analisis kembali.');
            }
        }

        // The AI's criteria come back in the order they were sent; the official name and weight are taken from the
        // vacancy, so a reworded name from the AI cannot change what is scored.
        $criteria = [];

        foreach (array_values($analysis['criteria']) as $index => $criterion) {
            $score = (int) round($criterion['score']);
            $criteria[] = [
                'requirement' => $requirements[$index]['nama_kriteria'],
                'weight' => $requirements[$index]['bobot'],
                'evidence' => mb_substr($criterion['evidence'], 0, 1000),
                'matched' => $score >= self::MATCHED_FROM,
                'mandatory' => (bool) ($requirements[$index]['syarat_wajib'] ?? false),
                'score' => $score,
            ];
        }

        return [
            'score' => self::weightedScore($criteria),
            'score_method' => 'weighted_average',
            'mandatory_unmet' => self::unmetMandatory($criteria),
            'recommendation' => Str::limit(trim($analysis['recommendation']), 300, '…', preserveWords: true),
            'summary' => mb_substr($analysis['summary'], 0, 3000),
            'criteria' => $criteria,
            'strengths' => $this->validatePoints($analysis['strengths']),
            'gaps' => $this->validatePoints($analysis['gaps']),
            'experience' => $this->validateExperience($analysis['experience'] ?? null),
        ];
    }

    /**
     * Skor CV = Σ(skor kriteria × bobot) ÷ Σ bobot, rounded to a whole number. Done by the system, not the AI,
     * so the same criterion scores always give the same total and HRD can check the sum by hand.
     *
     * @param  array<int, array{score: int, weight: int}>  $criteria
     */
    public static function weightedScore(array $criteria): int
    {
        $totalWeight = array_sum(array_column($criteria, 'weight'));

        if ($totalWeight <= 0) {
            return 0;
        }

        $weighted = array_sum(array_map(fn (array $criterion): int => $criterion['score'] * $criterion['weight'], $criteria));

        return (int) round($weighted / $totalWeight);
    }

    /**
     * Whether a criterion counts as "bukti ditemukan". Decided from the score so the label always follows the rule
     * shown to HRD (score 50 and up), also for older analyses whose stored flag came from the AI itself.
     */
    public static function isMatched(array $criterion): bool
    {
        return (int) ($criterion['score'] ?? 0) >= self::MATCHED_FROM;
    }

    /**
     * Names of the mandatory criteria (syarat wajib) without enough evidence in the CV. Any of these marks the
     * candidate "Tidak memenuhi syarat wajib", whatever the total score.
     *
     * @return array<int, string>
     */
    public static function unmetMandatory(array $criteria): array
    {
        return array_values(array_map(
            fn (array $criterion): string => $criterion['requirement'],
            array_filter($criteria, fn (array $criterion): bool => ! empty($criterion['mandatory']) && ! self::isMatched($criterion)),
        ));
    }

    /**
     * The comparison with the required years is done here, not by the model, so it is always consistent.
     */
    private function validateExperience(mixed $experience): ?array
    {
        $years = fn (mixed $value): ?float => is_numeric($value) && $value >= 0 && $value <= 60 ? round((float) $value, 1) : null;

        if (! is_array($experience) || $years($experience['total_years'] ?? null) === null || $years($experience['relevant_years'] ?? null) === null) {
            return null;
        }

        $roles = collect(is_array($experience['roles'] ?? null) ? $experience['roles'] : [])
            ->filter(fn (mixed $role): bool => is_array($role) && is_string($role['title'] ?? null))
            ->take(15)
            ->map(function (array $role) use ($years): array {
                $months = $this->monthRange($role['start'] ?? null, $role['end'] ?? null);

                return [
                    'title' => mb_substr($role['title'], 0, 150),
                    'period' => mb_substr(is_string($role['period'] ?? null) ? $role['period'] : '', 0, 80),
                    'years' => $months ? round(($months[1] - $months[0] + 1) / 12, 1) : $years($role['years'] ?? null),
                    'relevant' => ($role['relevant'] ?? false) === true,
                    'months' => $months,
                ];
            })
            ->values();

        // The model is unreliable at date arithmetic, so when every role has clear dates the system counts them itself.
        $computed = $roles->isNotEmpty() && $roles->every(fn (array $role): bool => $role['months'] !== null);

        if ($computed) {
            $total = $this->countYears($roles->pluck('months')->all());
            $relevant = $this->countYears($roles->where('relevant', true)->pluck('months')->all());
        } else {
            $total = $years($experience['total_years']);
            $relevant = min($years($experience['relevant_years']), $total);
        }

        $required = $years($experience['required_years'] ?? null);

        return [
            'total_years' => $total,
            'relevant_years' => $relevant,
            'required_years' => $required,
            'meets_requirement' => $required === null ? null : $relevant >= $required,
            'computed' => $computed,
            'explanation' => mb_substr(is_string($experience['explanation'] ?? null) ? $experience['explanation'] : '', 0, 1000),
            'roles' => $roles->map(fn (array $role): array => array_diff_key($role, ['months' => true]))->all(),
        ];
    }

    /**
     * Converts "YYYY-MM" start and end ("sekarang" = this month) into an inclusive range of month numbers.
     *
     * @return array{0: int, 1: int}|null
     */
    private function monthRange(mixed $start, mixed $end): ?array
    {
        $now = now()->year * 12 + now()->month - 1;
        $month = function (mixed $value) use ($now): ?int {
            if (! is_string($value)) {
                return null;
            }

            if (in_array(mb_strtolower(trim($value)), ['sekarang', 'saat ini', 'present', 'now', 'current'], true)) {
                return $now;
            }

            if (! preg_match('/^(\d{4})-(\d{1,2})$/', trim($value), $match) || $match[2] < 1 || $match[2] > 12 || $match[1] < 1950) {
                return null;
            }

            return (int) $match[1] * 12 + (int) $match[2] - 1;
        };

        $from = $month($start);
        $to = $month($end);

        if ($from === null || $to === null || $from > $to || $to > $now) {
            return null;
        }

        return [$from, $to];
    }

    /**
     * Counts the months covered by the ranges, counting overlapping jobs only once.
     */
    private function countYears(array $ranges): float
    {
        $covered = [];

        foreach ($ranges as [$from, $to]) {
            for ($month = $from; $month <= $to; $month++) {
                $covered[$month] = true;
            }
        }

        return round(count($covered) / 12, 1);
    }

    private function validatePoints(array $points): array
    {
        foreach ($points as $point) {
            if (! is_string($point)) {
                throw new RuntimeException('Rincian hasil analisis Gemini tidak valid. Silakan coba kembali.');
            }
        }

        return array_map(fn (string $point): string => mb_substr($point, 0, 500), array_slice($points, 0, 10));
    }

    private function responseSchema(): array
    {
        return [
            'type' => 'OBJECT',
            'properties' => [
                'recommendation' => ['type' => 'STRING'],
                'summary' => ['type' => 'STRING'],
                'criteria' => ['type' => 'ARRAY', 'items' => ['type' => 'OBJECT', 'properties' => [
                    'requirement' => ['type' => 'STRING'],
                    'evidence' => ['type' => 'STRING'],
                    'score' => ['type' => 'INTEGER'],
                ], 'required' => ['requirement', 'evidence', 'score']]],
                'strengths' => ['type' => 'ARRAY', 'items' => ['type' => 'STRING']],
                'gaps' => ['type' => 'ARRAY', 'items' => ['type' => 'STRING']],
                'experience' => ['type' => 'OBJECT', 'properties' => [
                    'total_years' => ['type' => 'NUMBER'],
                    'relevant_years' => ['type' => 'NUMBER'],
                    'required_years' => ['type' => 'NUMBER', 'nullable' => true],
                    'explanation' => ['type' => 'STRING'],
                    'roles' => ['type' => 'ARRAY', 'items' => ['type' => 'OBJECT', 'properties' => [
                        'title' => ['type' => 'STRING'],
                        'period' => ['type' => 'STRING'],
                        'start' => ['type' => 'STRING', 'nullable' => true],
                        'end' => ['type' => 'STRING', 'nullable' => true],
                        'years' => ['type' => 'NUMBER'],
                        'relevant' => ['type' => 'BOOLEAN'],
                    ], 'required' => ['title', 'period', 'start', 'end', 'years', 'relevant']]],
                ], 'required' => ['total_years', 'relevant_years', 'required_years', 'explanation', 'roles']],
            ],
            'required' => ['recommendation', 'summary', 'criteria', 'strengths', 'gaps', 'experience'],
        ];
    }
}
