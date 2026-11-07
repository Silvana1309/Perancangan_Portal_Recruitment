<?php

namespace Tests\Feature;

use App\Models\ApplicationHistory;
use Illuminate\Auth\Notifications\VerifyEmail;
use App\Models\JobApplication;
use App\Models\User;
use App\Models\Vacancy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class RecruitmentPortalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Storage::fake('local');
    }

    public function test_public_portal_lists_open_vacancies_and_shows_login_action(): void
    {
        $vacancy = $this->createVacancy('Frontend Engineer', 'Engineering');
        $this->createVacancy('People Associate', 'People & Culture');
        $this->createVacancy('Closed Role', 'Engineering', false);

        $this->get(route('vacancies.index'))
            ->assertOk()
            ->assertSee('<option value="Frontend Engineer"', false)
            ->assertSee('<option value="People &amp; Culture"', false)
            ->assertDontSee('Closed Role');

        $this->get(route('vacancies.index', ['position' => 'Frontend Engineer']))
            ->assertOk()
            ->assertSee($vacancy->title)
            ->assertDontSee('<h2>People Associate', false)
            ->assertDontSee('Closed Role');

        $this->get(route('vacancies.show', $vacancy))
            ->assertOk()
            ->assertSee('Masuk untuk melamar');
    }

    public function test_applicant_registration_does_not_allow_role_escalation(): void
    {
        $this->post(route('register.store'), [
            'name' => 'Ayu Pratama',
            'email' => 'ayu@example.com',
            'password' => 'password-123',
            'password_confirmation' => 'password-123',
            'role' => 'hrd',
        ])->assertRedirect(route('verification.notice'));

        $applicant = User::where('email', 'ayu@example.com')->firstOrFail();
        $this->assertSame('applicant', $applicant->role);
        $this->assertTrue(Hash::check('password-123', $applicant->password));
        $this->get(route('hrd.dashboard'))->assertForbidden();
    }

    public function test_applicant_login_returns_to_the_job_they_were_viewing(): void
    {
        $vacancy = $this->createVacancy('Frontend Engineer', 'Engineering');
        $applicant = $this->createApplicant();

        $this->get(route('login', ['redirect' => route('vacancies.show', $vacancy)]))->assertOk();
        $this->post(route('login.store'), ['email' => $applicant->email, 'password' => 'password'])
            ->assertRedirect(route('vacancies.show', $vacancy));
    }

    public function test_hrd_routes_require_the_hrd_role_and_login_redirects_correctly(): void
    {
        $applicant = $this->createApplicant();
        $hrd = User::factory()->create(['role' => 'hrd']);

        $this->actingAs($applicant)->get(route('hrd.dashboard'))->assertForbidden();
        $this->post(route('logout'));
        $this->get(route('hrd.dashboard'))->assertRedirect(route('hrd.login'));
        $this->get(route('hrd.login'))->assertOk()->assertSee('Masuk tim HRD');
        $this->post(route('hrd.login.store'), ['email' => $hrd->email, 'password' => 'password'])
            ->assertRedirect(route('hrd.dashboard'));
        $this->post(route('logout'))->assertRedirect(route('hrd.login'));
    }

    public function test_hrd_dashboard_can_be_served_from_its_own_address(): void
    {
        config(['app.url' => 'http://127.0.0.1:8000', 'app.hrd_url' => 'http://localhost:8001']);
        $vacancy = $this->createVacancy('Frontend Engineer', 'Engineering');

        $this->get('http://127.0.0.1:8000/')->assertOk();
        $this->get('http://127.0.0.1:8000/hrd/login')->assertNotFound();
        $this->get('http://127.0.0.1:8000/hrd')->assertNotFound();

        $this->get('http://localhost:8001/')->assertRedirect('http://localhost:8001/hrd');
        $this->get('http://localhost:8001/hrd')->assertRedirect('http://localhost:8001/hrd/login');
        $this->get('http://localhost:8001/hrd/login')->assertOk()->assertSee('http://127.0.0.1:8000', false);
        $this->get('http://localhost:8001/login')->assertNotFound();
        $this->get('http://localhost:8001/lowongan/'.$vacancy->slug)->assertNotFound();
    }

    public function test_applicant_must_verify_email_before_applying(): void
    {
        Notification::fake();
        $vacancy = $this->createVacancy('Frontend Engineer', 'Engineering');

        $this->post(route('register.store'), [
            'name' => 'Budi',
            'email' => 'budi@example.com',
            'password' => 'password-aman',
            'password_confirmation' => 'password-aman',
        ])->assertRedirect(route('verification.notice'));

        $user = User::where('email', 'budi@example.com')->firstOrFail();
        Notification::assertSentTo($user, VerifyEmail::class);

        $this->post(route('applications.store', $vacancy), [
            'phone' => '08123456789',
            'resume' => UploadedFile::fake()->create('cv.pdf', 100, 'application/pdf'),
        ])->assertRedirect(route('verification.notice'));
        $this->assertDatabaseCount('job_applications', 0);

        $this->get(URL::temporarySignedRoute('verification.verify', now()->addHour(), [
            'id' => $user->id,
            'hash' => sha1($user->email),
        ]))->assertRedirect(route('applications.index'));
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
    }

    public function test_expired_login_form_returns_to_the_form_instead_of_419(): void
    {
        $this->app['env'] = 'production'; // tests normally skip the CSRF check

        $this->from(route('login'))->post(route('login.store'), [
            '_token' => 'token-lama',
            'email' => 'budi@example.com',
            'password' => 'rahasia',
        ])->assertRedirect(route('login'))->assertSessionHasErrors(['email' => 'Halaman sudah kedaluwarsa. Silakan coba lagi.'])->assertSessionHasInput('email', 'budi@example.com');

        $this->assertNull(session()->getOldInput('password'));
    }

    public function test_verification_link_works_from_another_browser_but_not_with_a_wrong_hash(): void
    {
        $user = User::factory()->unverified()->create(['role' => 'applicant']);
        $link = fn (string $hash) => URL::temporarySignedRoute('verification.verify', now()->addHour(), [
            'id' => $user->id,
            'hash' => $hash,
        ]);

        $this->get($link(sha1('lain@example.com')))->assertForbidden();
        $this->assertFalse($user->fresh()->hasVerifiedEmail());

        $this->get($link(sha1($user->email)))->assertRedirect(route('login'));
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
        $this->assertGuest();

        $this->get(route('verification.verify', ['id' => $user->id, 'hash' => sha1($user->email)]))->assertForbidden();
    }

    public function test_responses_carry_security_headers_and_ignore_forwarded_host(): void
    {
        $this->get('/', ['X-Forwarded-Host' => 'evil.example'])
            ->assertOk()
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeaderMissing('X-Powered-By')
            ->assertDontSee('evil.example');

        $this->actingAs($this->createApplicant())->get(route('applications.index'))
            ->assertHeader('Cache-Control', 'no-store, private');
    }

    public function test_hrd_account_can_be_updated_from_the_console(): void
    {
        $hrd = User::factory()->create(['role' => 'hrd', 'name' => 'Lama', 'email' => 'lama@hrd.test']);

        $this->artisan('hrd:update-user')
            ->expectsQuestion('Email HRD saat ini', 'lama@hrd.test')
            ->expectsQuestion('Nama baru (Enter = tetap)', 'Baru')
            ->expectsQuestion('Email baru (Enter = tetap)', 'baru@hrd.test')
            ->expectsQuestion('Kata sandi baru, minimal 8 karakter (kosongkan = tetap)', 'sandi-baru-123')
            ->expectsQuestion('Ulangi kata sandi baru', 'sandi-baru-123')
            ->assertSuccessful();

        $hrd->refresh();
        $this->assertSame(['Baru', 'baru@hrd.test'], [$hrd->name, $hrd->email]);
        $this->assertTrue(Hash::check('sandi-baru-123', $hrd->password));
    }

    public function test_each_login_page_only_accepts_its_own_role(): void
    {
        $applicant = $this->createApplicant();
        $hrd = User::factory()->create(['role' => 'hrd']);

        $this->post(route('login.store'), ['email' => $hrd->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->post(route('hrd.login.store'), ['email' => $applicant->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_hrd_can_view_dashboard_candidate_list_and_candidate_detail(): void
    {
        $vacancy = $this->createVacancy('Frontend Engineer', 'Engineering');
        $application = $this->makeJobApplication($vacancy, $this->createApplicant());
        $hrd = User::factory()->create(['role' => 'hrd']);

        $this->actingAs($hrd)->get(route('hrd.dashboard'))
            ->assertOk()
            ->assertSee('Dashboard rekrutmen')
            ->assertSee('Frontend Engineer');
        $this->get(route('hrd.vacancies.index'))->assertOk()->assertSee('Frontend Engineer');
        $this->get(route('hrd.applications.index'))->assertOk()->assertSee('Ayu Pratama');
        $this->get(route('hrd.applications.show', $application))
            ->assertOk()
            ->assertSee('Profil kandidat')
            ->assertSee('Unduh CV');
    }

    public function test_authenticated_applicant_can_submit_and_track_an_application(): void
    {
        $vacancy = $this->createVacancy('Frontend Engineer', 'Engineering');
        $applicant = $this->createApplicant();

        $this->actingAs($applicant)
            ->post(route('applications.store', $vacancy), [
                'phone' => '08123456789',
                'cover_letter' => 'Saya tertarik bergabung.',
                'resume' => UploadedFile::fake()->create('cv.pdf', 100, 'application/pdf'),
            ])
            ->assertRedirect();

        $application = JobApplication::firstOrFail();
        $this->assertSame($applicant->id, $application->user_id);
        $this->assertSame($applicant->name, $application->full_name);
        $this->assertSame('new', $application->status);
        $this->assertDatabaseHas('application_histories', [
            'job_application_id' => $application->id,
            'type' => 'status',
            'to_status' => 'new',
        ]);
        Storage::disk('local')->assertExists($application->resume_path);

        $this->get(route('applications.show', $application))
            ->assertOk()
            ->assertSee('Lamaran berhasil dikirim');
        $this->get(route('applications.resume', $application))->assertOk();
    }

    public function test_applicant_cannot_apply_twice_or_upload_unsupported_resume(): void
    {
        $vacancy = $this->createVacancy('Frontend Engineer', 'Engineering');
        $applicant = $this->createApplicant();

        $this->actingAs($applicant)->post(route('applications.store', $vacancy), [
            'phone' => '08123456789',
            'resume' => UploadedFile::fake()->create('notes.txt', 10, 'text/plain'),
        ])->assertSessionHasErrors('resume');

        $this->makeJobApplication($vacancy, $applicant);

        $this->actingAs($applicant)->post(route('applications.store', $vacancy), [
            'phone' => '08123456789',
            'resume' => UploadedFile::fake()->create('cv.pdf', 100, 'application/pdf'),
        ])->assertSessionHasErrors('resume');

        $this->assertDatabaseCount('job_applications', 1);
    }

    public function test_applicant_cannot_read_another_candidates_application_or_cv(): void
    {
        $vacancy = $this->createVacancy('Frontend Engineer', 'Engineering');
        $owner = $this->createApplicant();
        $otherApplicant = User::factory()->create(['role' => 'applicant']);
        $application = $this->makeJobApplication($vacancy, $owner);

        $this->actingAs($otherApplicant)
            ->get(route('applications.show', $application))
            ->assertNotFound();
        $this->get(route('applications.resume', $application))->assertNotFound();
    }

    public function test_hrd_can_update_selection_stage_and_email_the_candidate(): void
    {
        config(['mail.default' => 'smtp']);
        Mail::fake();
        $vacancy = $this->createVacancy('Frontend Engineer', 'Engineering');
        $applicant = $this->createApplicant();
        $application = $this->makeJobApplication($vacancy, $applicant);
        $hrd = User::factory()->create(['role' => 'hrd']);

        $this->actingAs($hrd)->put(route('hrd.applications.status', $application), [
            'status' => 'interview',
            'note' => 'Kami ingin mengundang Anda ke wawancara.',
        ])->assertSessionHas('success');

        $this->assertDatabaseHas('job_applications', ['id' => $application->id, 'status' => 'interview']);
        $this->assertDatabaseHas('application_histories', [
            'job_application_id' => $application->id,
            'from_status' => 'new',
            'to_status' => 'interview',
            'user_id' => $hrd->id,
        ]);
        Mail::assertSent(\App\Mail\ApplicationStatusUpdated::class);
        $this->actingAs($applicant)->get(route('applications.show', $application))
            ->assertOk()
            ->assertSee('Wawancara');
    }

    public function test_candidate_history_does_not_expose_internal_ai_screening_details(): void
    {
        $vacancy = $this->createVacancy('Frontend Engineer', 'Engineering');
        $applicant = $this->createApplicant();
        $application = $this->makeJobApplication($vacancy, $applicant);
        ApplicationHistory::create([
            'job_application_id' => $application->id,
            'user_id' => User::factory()->create(['role' => 'hrd'])->id,
            'type' => 'screening',
            'title' => 'Analisis CV internal',
            'description' => 'Catatan internal khusus tim HRD.',
        ]);

        $this->actingAs($applicant)->get(route('applications.show', $application))
            ->assertOk()
            ->assertSee('Lamaran berhasil dikirim')
            ->assertDontSee('Catatan internal khusus tim HRD');
    }

    public function test_hrd_can_create_and_close_a_job_vacancy(): void
    {
        $hrd = User::factory()->create(['role' => 'hrd']);

        $this->actingAs($hrd)->post(route('hrd.vacancies.store'), [
            'title' => 'Product Analyst',
            'department' => 'Product',
            'location' => 'Jakarta',
            'employment_type' => 'Full-time',
            'workplace' => 'Hybrid',
            'description' => 'Menganalisis penggunaan produk.',
            'requirements_text' => "Analisis data\nKomunikasi",
            'closes_at' => now()->addDays(20)->toDateString(),
            'is_active' => '1',
        ])->assertSessionHas('success');

        $vacancy = Vacancy::where('title', 'Product Analyst')->firstOrFail();
        $this->assertSame(['Analisis data', 'Komunikasi'], $vacancy->requirements);

        $this->put(route('hrd.vacancies.close', $vacancy))->assertRedirect(route('hrd.vacancies.index'));
        $this->assertDatabaseHas('vacancies', ['id' => $vacancy->id, 'is_active' => false]);
        $this->assertDatabaseHas('vacancies', ['id' => $vacancy->id]);
    }

    public function test_gemini_analysis_records_explainable_criteria_and_history(): void
    {
        config(['services.gemini.api_key' => 'test-key']);
        $vacancy = $this->createVacancy('Frontend Engineer', 'Engineering');
        $applicant = $this->createApplicant();
        $application = $this->makeJobApplication($vacancy, $applicant);
        $hrd = User::factory()->create(['role' => 'hrd']);

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => ['parts' => [[
                        'text' => json_encode([
                            'score' => 82,
                            'recommendation' => 'Cocok untuk ditinjau',
                            'summary' => 'Pengalaman JavaScript tercantum di dalam CV.',
                            'criteria' => [[
                                'requirement' => 'Memahami responsive design',
                                'evidence' => 'Pernah membuat aplikasi responsive.',
                                'matched' => true,
                                'score' => 82,
                            ]],
                            'strengths' => ['Pengalaman antarmuka web'],
                            'gaps' => ['Pengalaman tidak dirinci'],
                            'experience' => [
                                'total_years' => 4.5,
                                // More relevant than total is impossible, so it is capped.
                                'relevant_years' => 6,
                                'required_years' => 3,
                                'explanation' => 'Dua posisi frontend sejak 2022.',
                                'roles' => [
                                    ['title' => 'Frontend Developer', 'period' => '2022 - sekarang', 'years' => 4.5, 'relevant' => true],
                                ],
                            ],
                        ]),
                    ]]],
                ]],
            ]),
        ]);

        $this->actingAs($hrd)->post(route('hrd.applications.analyze', $application))
            ->assertSessionHas('success');

        $application->refresh();
        $this->assertSame(82, $application->ai_score);
        $this->assertSame(true, $application->ai_analysis['criteria'][0]['matched']);
        $this->assertEquals(['total_years' => 4.5, 'relevant_years' => 4.5, 'required_years' => 3, 'meets_requirement' => true],
            array_intersect_key($application->ai_analysis['experience'], array_flip(['total_years', 'relevant_years', 'required_years', 'meets_requirement'])));
        $this->get(route('hrd.applications.show', $application))
            ->assertOk()
            ->assertSee('4,5 tahun')
            ->assertSee('Min. 3 tahun')
            ->assertSee('Pengalaman relevan memenuhi syarat minimal')
            ->assertSee('Frontend Developer');
        $this->get(route('hrd.applications.index'))->assertSee('4,5 th pengalaman relevan')->assertDontSee('@else');
        $this->assertDatabaseHas('application_histories', [
            'job_application_id' => $application->id,
            'type' => 'screening',
        ]);

        Http::assertSent(fn (ClientRequest $request): bool => $request->hasHeader('x-goog-api-key', 'test-key')
            && data_get($request->data(), 'contents.0.parts.1.inlineData.mimeType') === 'application/pdf');
    }

    public function test_new_application_cv_is_analyzed_automatically(): void
    {
        config(['services.gemini.api_key' => 'test-key']);
        $this->fakeGemini(74);
        $vacancy = $this->createVacancy('Frontend Engineer', 'Engineering');

        $this->actingAs($this->createApplicant())
            ->post(route('applications.store', $vacancy), [
                'phone' => '08123456789',
                'resume' => UploadedFile::fake()->create('cv.pdf', 100, 'application/pdf'),
            ])
            ->assertRedirect();

        $application = JobApplication::firstOrFail();
        $this->assertSame(74, $application->ai_score);
        $this->assertDatabaseHas('application_histories', [
            'job_application_id' => $application->id,
            'type' => 'screening',
            'user_id' => null,
        ]);
    }

    public function test_hrd_can_analyze_all_pending_cvs_and_failures_are_recorded(): void
    {
        config(['services.gemini.api_key' => 'test-key']);
        $vacancy = $this->createVacancy('Frontend Engineer', 'Engineering');
        $pending = $this->makeJobApplication($vacancy, $this->createApplicant());
        $hrd = User::factory()->create(['role' => 'hrd']);

        Http::fake(['generativelanguage.googleapis.com/*' => Http::response([], 500)]);
        $this->actingAs($hrd)->post(route('hrd.applications.analyze-pending'))->assertSessionHas('success');
        $this->assertNull($pending->fresh()->ai_score);
        $this->assertDatabaseHas('application_histories', [
            'job_application_id' => $pending->id,
            'title' => 'Analisis AI otomatis gagal',
        ]);

        $this->fakeGemini(68);
        $this->post(route('hrd.applications.analyze-pending'))->assertSessionHas('success');
        $this->assertSame(68, $pending->fresh()->ai_score);

        $this->post(route('hrd.applications.analyze-pending'))
            ->assertSessionHas('success', 'Semua CV kandidat sudah dianalisis.');
    }

    public function test_gemini_analysis_reports_missing_configuration_and_never_fakes_a_score(): void
    {
        config(['services.gemini.api_key' => null]);
        $vacancy = $this->createVacancy('Frontend Engineer', 'Engineering');
        $application = $this->makeJobApplication($vacancy, $this->createApplicant());
        $hrd = User::factory()->create(['role' => 'hrd']);

        $this->actingAs($hrd)->post(route('hrd.applications.analyze', $application))
            ->assertSessionHasErrors('analysis');

        $this->assertNull($application->fresh()->ai_score);
    }

    private function fakeGemini(int $score): void
    {
        // Http::fake() stacks, so start from a fresh factory to replace earlier fakes.
        Http::swap(new \Illuminate\Http\Client\Factory);
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => ['parts' => [[
                        'text' => json_encode([
                            'score' => $score,
                            'recommendation' => 'Cocok untuk ditinjau',
                            'summary' => 'Pengalaman JavaScript tercantum di dalam CV.',
                            'criteria' => [[
                                'requirement' => 'Memahami responsive design',
                                'evidence' => 'Pernah membuat aplikasi responsive.',
                                'matched' => true,
                                'score' => $score,
                            ]],
                            'strengths' => ['Pengalaman antarmuka web'],
                            'gaps' => ['Pengalaman tidak dirinci'],
                        ]),
                    ]]],
                ]],
            ]),
        ]);
    }

    private function createApplicant(): User
    {
        return User::factory()->create([
            'name' => 'Ayu Pratama',
            'email' => 'ayu@example.com',
            'password' => 'password',
            'role' => 'applicant',
        ]);
    }

    public function test_applicants_filter_by_any_employment_type_and_workplace(): void
    {
        $this->createVacancy('Frontend Engineer', 'Engineering')->update(['workplace' => 'WFH']);
        $this->createVacancy('Store Crew', 'Operations')->update(['employment_type' => 'Part-time', 'workplace' => 'WFO']);

        $this->get(route('vacancies.index'))
            ->assertOk()
            ->assertSeeInOrder(['<option value="WFO"', '<option value="WFH"'], false)
            ->assertSee('<option value="Part-time"', false)
            ->assertSee('<option value="Remote"', false)
            ->assertDontSee('<option value="Internship"', false);

        $this->get(route('vacancies.index', ['employment_type' => 'Part-time', 'workplace' => 'WFO']))
            ->assertOk()
            ->assertSee('/lowongan/store-crew-operations', false)
            ->assertDontSee('/lowongan/frontend-engineer-engineering', false);
    }

    public function test_hrd_can_only_save_listed_employment_types_and_workplaces(): void
    {
        $hrd = User::factory()->create(['role' => 'hrd']);
        $vacancy = [
            'title' => 'Store Crew',
            'department' => 'Operations',
            'location' => 'Jakarta',
            'employment_type' => 'Part-time',
            'workplace' => 'WFH',
            'description' => 'Melayani pelanggan.',
            'requirements_text' => 'Ramah',
        ];

        $this->actingAs($hrd)->post(route('hrd.vacancies.store'), $vacancy)->assertSessionHas('success');
        $this->assertDatabaseHas('vacancies', ['title' => 'Store Crew', 'employment_type' => 'Part-time', 'workplace' => 'WFH']);

        $this->post(route('hrd.vacancies.store'), [...$vacancy, 'title' => 'Lain', 'workplace' => 'Kadang-kadang'])
            ->assertSessionHasErrors('workplace');
    }

    private function createVacancy(string $title, string $department, bool $isActive = true): Vacancy
    {
        return Vacancy::create([
            'title' => $title,
            'slug' => str($title)->slug().'-'.str($department)->slug(),
            'department' => $department,
            'location' => 'Jakarta',
            'employment_type' => 'Full-time',
            'workplace' => 'Hybrid',
            'description' => 'Membangun pengalaman digital.',
            'requirements' => ['Memahami responsive design'],
            'is_active' => $isActive,
        ]);
    }

    private function makeJobApplication(Vacancy $vacancy, User $applicant): JobApplication
    {
        $resumePath = UploadedFile::fake()->create('cv.pdf', 100, 'application/pdf')->store('resumes');

        $application = JobApplication::create([
            'vacancy_id' => $vacancy->id,
            'user_id' => $applicant->id,
            'full_name' => $applicant->name,
            'email' => $applicant->email,
            'phone' => '08123456789',
            'resume_path' => $resumePath,
            'status' => 'new',
        ]);

        ApplicationHistory::create([
            'job_application_id' => $application->id,
            'type' => 'status',
            'to_status' => 'new',
            'title' => 'Lamaran berhasil dikirim',
        ]);

        return $application;
    }
}
