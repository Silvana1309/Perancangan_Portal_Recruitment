<?php

namespace App\Rules;

use App\Support\EmailDomain;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Accepts only an email address that can really receive mail: no reserved/example domains, no throwaway inboxes,
 * no common typos of big providers, and the domain must have a mail server. The verification link remains the
 * final proof that the applicant owns the inbox.
 */
class RealEmail implements ValidationRule
{
    private const RESERVED = ['example.com', 'example.org', 'example.net', 'test.com'];

    private const RESERVED_SUFFIXES = ['.test', '.example', '.invalid', '.localhost', '.local'];

    private const DISPOSABLE = [
        '10minutemail.com', '1secmail.com', 'burnermail.io', 'dispostable.com', 'emailondeck.com', 'fakeinbox.com',
        'getnada.com', 'guerrillamail.com', 'guerrillamail.net', 'maildrop.cc', 'mailinator.com', 'mailnesia.com',
        'mintemail.com', 'moakt.com', 'mohmal.com', 'mytemp.email', 'sharklasers.com', 'spamgourmet.com', 'tempail.com',
        'temp-mail.org', 'tempmail.com', 'tempmail.net', 'throwawaymail.com', 'tmpmail.org', 'trashmail.com', 'yopmail.com',
    ];

    private const TYPOS = [
        'gmial.com' => 'gmail.com', 'gamil.com' => 'gmail.com', 'gmai.com' => 'gmail.com', 'gmaill.com' => 'gmail.com',
        'gmail.co' => 'gmail.com', 'gmail.con' => 'gmail.com', 'gmail.cm' => 'gmail.com', 'gmail.om' => 'gmail.com',
        'gnail.com' => 'gmail.com', 'gmali.com' => 'gmail.com', 'gmail.co.id' => 'gmail.com', 'gmail.id' => 'gmail.com',
        'yaho.com' => 'yahoo.com', 'yahooo.com' => 'yahoo.com', 'yahoo.con' => 'yahoo.com', 'yhoo.com' => 'yahoo.com',
        'yahoo.cm' => 'yahoo.com', 'yahoo.co.od' => 'yahoo.co.id',
        'hotmial.com' => 'hotmail.com', 'hotmail.con' => 'hotmail.com', 'hotmai.com' => 'hotmail.com',
        'outlok.com' => 'outlook.com', 'outlook.con' => 'outlook.com', 'outloo.com' => 'outlook.com',
        'icloud.con' => 'icloud.com', 'iclod.com' => 'icloud.com',
    ];

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $email = (string) $value;
        $at = strrpos($email, '@');
        if ($at === false) {
            return; // the "email" rule reports the format error
        }

        [$name, $domain] = [substr($email, 0, $at), strtolower(substr($email, $at + 1))];

        if (isset(self::TYPOS[$domain])) {
            $fail('Sepertinya ada salah ketik pada email. Maksud kamu '.$name.'@'.self::TYPOS[$domain].'?');

            return;
        }

        if (in_array($domain, self::RESERVED, true) || $this->hasReservedSuffix($domain)) {
            $fail('Gunakan alamat email asli yang aktif, misalnya nama@gmail.com atau nama@yahoo.com.');

            return;
        }

        if (in_array($domain, self::DISPOSABLE, true)) {
            $fail('Email sementara (sekali pakai) tidak bisa dipakai. Gunakan email pribadi yang aktif.');

            return;
        }

        // Unknown (DNS unreachable) is let through; the verification email still has to be clicked.
        if (app(EmailDomain::class)->acceptsMail($domain) === false) {
            $fail('Domain email "'.$domain.'" tidak ditemukan atau tidak bisa menerima email. Periksa kembali alamat emailmu.');
        }
    }

    private function hasReservedSuffix(string $domain): bool
    {
        foreach (self::RESERVED_SUFFIXES as $suffix) {
            if (str_ends_with($domain, $suffix)) {
                return true;
            }
        }

        return ! str_contains($domain, '.');
    }
}
