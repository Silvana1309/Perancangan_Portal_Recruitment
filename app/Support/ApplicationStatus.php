<?php

namespace App\Support;

use App\Models\JobApplication;

/**
 * One place for the names of the selection stages, so HRD, the applicant and the email always use the same words.
 */
final class ApplicationStatus
{
    public const LABELS = [
        'new' => 'Baru',
        'reviewing' => 'Sedang ditinjau',
        'interview' => 'Wawancara',
        'accepted' => 'Diterima',
        'rejected' => 'Belum lolos',
    ];

    // Interview needs a personal schedule, so it is set one candidate at a time.
    public const BULK = ['reviewing', 'rejected'];

    public static function label(string $status): string
    {
        return self::LABELS[$status] ?? $status;
    }

    public static function applicantLabel(string $status): string
    {
        return $status === 'new' ? 'Terkirim' : self::label($status);
    }

    /**
     * Address of the applicant's status page for links sent from the HRD dashboard, which runs on its own address.
     */
    public static function applicantUrl(JobApplication $application): string
    {
        return rtrim((string) config('app.url'), '/').route('applications.show', $application, false);
    }
}
