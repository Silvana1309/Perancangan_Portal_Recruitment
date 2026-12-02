<?php

namespace App\Support;

/**
 * Looks up whether an email domain can receive mail. Kept in its own class so tests can replace the DNS lookup.
 */
class EmailDomain
{
    /**
     * true = the domain has a mail server, false = it has none, null = DNS could not be reached (unknown).
     */
    public function acceptsMail(string $domain): ?bool
    {
        $records = @dns_get_record(rtrim($domain, '.').'.', DNS_MX);

        if ($records === false) {
            return null;
        }

        // A "null MX" (target ".") means the domain explicitly accepts no email, e.g. example.com.
        foreach ($records as $record) {
            $target = rtrim($record['target'] ?? '', '.');
            if ($target !== '') {
                return true;
            }
        }

        return false;
    }
}
