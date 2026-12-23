<?php

namespace App\Services;

final class DisposableDomainDetector
{
    /** @var array<string, bool> */
    private array $lookupTable;

    public function __construct()
    {
        /** @var list<string> $domains */
        $domains = config('disposable_domains.domains', []);
        $this->lookupTable = array_fill_keys(array_map('strtolower', $domains), true);
    }

    /**
     * Determine whether an email address is from a known burner/disposable provider.
     */
    public function isDisposable(string $email): bool
    {
        $parts = explode('@', $email);

        if (count($parts) !== 2) {
            return false;
        }

        $domain = mb_strtolower(trim($parts[1]));

        if (isset($this->lookupTable[$domain])) {
            return true;
        }

        // Check subdomain matching (e.g. sub.mailinator.com)
        foreach (array_keys($this->lookupTable) as $disposable) {
            if (str_ends_with($domain, '.'.$disposable)) {
                return true;
            }
        }

        return false;
    }
}
