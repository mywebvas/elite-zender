<?php

namespace App\Services;

final class DomainTypoSanitizer
{
    /** @var array<string, string> */
    private const TYPO_MAP = [
        'gmail.con' => 'gmail.com',
        'gmial.com' => 'gmail.com',
        'gmai.com' => 'gmail.com',
        'gamil.com' => 'gmail.com',
        'gmaill.com' => 'gmail.com',
        'gmaik.com' => 'gmail.com',
        'gmaol.com' => 'gmail.com',
        'gmail.co' => 'gmail.com',
        'gmail.cm' => 'gmail.com',
        'yaho.com' => 'yahoo.com',
        'yahooo.com' => 'yahoo.com',
        'yhaoo.com' => 'yahoo.com',
        'yaho.co' => 'yahoo.com',
        'yahoo.con' => 'yahoo.com',
        'hotmial.com' => 'hotmail.com',
        'hotmai.com' => 'hotmail.com',
        'hotamil.com' => 'hotmail.com',
        'hotmaill.com' => 'hotmail.com',
        'hotmail.con' => 'hotmail.com',
        'outloo.com' => 'outlook.com',
        'outlok.com' => 'outlook.com',
        'outloook.com' => 'outlook.com',
        'outlook.con' => 'outlook.com',
        'icoud.com' => 'icloud.com',
        'iclud.com' => 'icloud.com',
        'prtonmail.com' => 'protonmail.com',
        'protonmai.com' => 'protonmail.com',
        'protonmail.con' => 'protonmail.com',
    ];

    /**
     * Correct obvious domain typographical errors in email addresses.
     */
    public function sanitize(string $email): string
    {
        $email = trim(mb_strtolower($email));

        if (! str_contains($email, '@')) {
            return $email;
        }

        $parts = explode('@', $email, 2);
        $user = $parts[0] ?? '';
        $domain = $parts[1] ?? '';

        if (isset(self::TYPO_MAP[$domain])) {
            return $user.'@'.self::TYPO_MAP[$domain];
        }

        return $email;
    }
}
