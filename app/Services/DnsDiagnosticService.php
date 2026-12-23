<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;

final class DnsDiagnosticService
{
    /**
     * Inspect DNS deliverability records (SPF, DMARC, MX) for a given domain or email.
     *
     * @return array{
     *     domain: string,
     *     status: 'pass'|'warning'|'fail',
     *     spf: array{valid: bool, record: ?string, includes: list<string>, all: ?string, advisory: string},
     *     dmarc: array{valid: bool, record: ?string, policy: ?string, rua: ?string, advisory: string},
     *     mx: array{valid: bool, records: list<string>, advisory: string},
     *     recommendations: list<string>
     * }
     */
    public function checkDomain(string $input, bool $forceRefresh = false): array
    {
        $domain = $this->extractDomain($input);

        if ($domain === '') {
            return $this->buildEmptyResponse('');
        }

        $cacheKey = 'dns_sentinel:'.md5($domain);

        if (! $forceRefresh) {
            /** @var array{domain: string, status: 'pass'|'warning'|'fail', spf: array{valid: bool, record: ?string, includes: list<string>, all: ?string, advisory: string}, dmarc: array{valid: bool, record: ?string, policy: ?string, rua: ?string, advisory: string}, mx: array{valid: bool, records: list<string>, advisory: string}, recommendations: list<string>}|null $cached */
            $cached = Cache::get($cacheKey);
            if ($cached !== null) {
                return $cached;
            }
        }

        $spf = $this->inspectSpf($domain);
        $dmarc = $this->inspectDmarc($domain);
        $mx = $this->inspectMx($domain);

        $recommendations = [];

        if (! $spf['valid']) {
            $recommendations[] = 'Add an SPF TXT record on '.$domain.' (e.g. "v=spf1 include:_spf.yourrelay.com ~all") to authenticate sending relays.';
        }

        if (! $dmarc['valid']) {
            $recommendations[] = 'Configure a DMARC TXT record at _dmarc.'.$domain.' (minimum "v=DMARC1; p=none; sp=none") to meet Gmail/Yahoo 2024+ sender mandates.';
        } elseif ($dmarc['policy'] === 'none') {
            $recommendations[] = 'DMARC policy is currently "p=none" (monitoring only). Gradually advance to "p=quarantine" or "p=reject" for full spoofing protection.';
        }

        if (! $mx['valid']) {
            $recommendations[] = 'No active MX records found for '.$domain.'. Mail servers may reject emails from domains that cannot receive replies or bounces.';
        }

        $status = 'pass';
        if (! $spf['valid'] || ! $dmarc['valid']) {
            $status = (! $spf['valid'] && ! $dmarc['valid']) ? 'fail' : 'warning';
        }

        $result = [
            'domain' => $domain,
            'status' => $status,
            'spf' => $spf,
            'dmarc' => $dmarc,
            'mx' => $mx,
            'recommendations' => $recommendations,
        ];

        Cache::put($cacheKey, $result, now()->addMinutes(10));

        return $result;
    }

    /**
     * Extract domain from email, URL, or raw domain name.
     */
    public function extractDomain(string $input): string
    {
        $input = trim(mb_strtolower($input));

        if ($input === '') {
            return '';
        }

        if (str_contains($input, '@')) {
            $parts = explode('@', $input, 2);

            return trim($parts[1] ?? '');
        }

        if (str_starts_with($input, 'http://') || str_starts_with($input, 'https://')) {
            $parsed = parse_url($input, PHP_URL_HOST);

            return is_string($parsed) ? trim($parsed) : '';
        }

        return preg_replace('/^www\./', '', $input) ?? '';
    }

    /**
     * @return array{valid: bool, record: ?string, includes: list<string>, all: ?string, advisory: string}
     */
    public function inspectSpf(string $domain): array
    {
        $txtRecords = $this->queryTxtRecords($domain);

        foreach ($txtRecords as $record) {
            if (str_starts_with(trim($record), 'v=spf1')) {
                return $this->parseSpf($record);
            }
        }

        return [
            'valid' => false,
            'record' => null,
            'includes' => [],
            'all' => null,
            'advisory' => 'Missing SPF TXT record. Senders without SPF risk immediate spam classification by major inbox providers.',
        ];
    }

    /**
     * @return array{valid: bool, record: ?string, policy: ?string, rua: ?string, advisory: string}
     */
    public function inspectDmarc(string $domain): array
    {
        $dmarcHost = '_dmarc.'.$domain;
        $txtRecords = $this->queryTxtRecords($dmarcHost);

        foreach ($txtRecords as $record) {
            if (str_starts_with(trim($record), 'v=DMARC1')) {
                return $this->parseDmarc($record);
            }
        }

        return [
            'valid' => false,
            'record' => null,
            'policy' => null,
            'rua' => null,
            'advisory' => 'Missing DMARC policy. Gmail and Yahoo enforce DMARC on all bulk senders since February 2024.',
        ];
    }

    /**
     * @return array{valid: bool, records: list<string>, advisory: string}
     */
    public function inspectMx(string $domain): array
    {
        $records = $this->queryMxRecords($domain);

        if ($records === []) {
            return [
                'valid' => false,
                'records' => [],
                'advisory' => 'No MX mail exchange records detected. Mail servers will doubt the legitimacy of outgoing addresses.',
            ];
        }

        return [
            'valid' => true,
            'records' => $records,
            'advisory' => count($records).' MX server(s) active and receiving mail.',
        ];
    }

    /**
     * @return array{valid: bool, record: ?string, includes: list<string>, all: ?string, advisory: string}
     */
    public function parseSpf(string $record): array
    {
        $record = trim($record);

        if (! str_starts_with($record, 'v=spf1')) {
            return [
                'valid' => false,
                'record' => null,
                'includes' => [],
                'all' => null,
                'advisory' => 'Invalid SPF syntax.',
            ];
        }

        $parts = preg_split('/\s+/', $record) ?: [];
        $includes = [];
        $all = null;

        foreach ($parts as $part) {
            if (str_starts_with($part, 'include:')) {
                $includes[] = mb_substr($part, 8);
            } elseif (in_array($part, ['~all', '-all', '+all', '?all'], true)) {
                $all = $part;
            }
        }

        return [
            'valid' => true,
            'record' => $record,
            'includes' => $includes,
            'all' => $all,
            'advisory' => 'SPF record configured with '.count($includes).' include(s) and fallback ('.$all.').',
        ];
    }

    /**
     * @return array{valid: bool, record: ?string, policy: ?string, rua: ?string, advisory: string}
     */
    public function parseDmarc(string $record): array
    {
        $record = trim($record);

        if (! str_starts_with($record, 'v=DMARC1')) {
            return [
                'valid' => false,
                'record' => null,
                'policy' => null,
                'rua' => null,
                'advisory' => 'Invalid DMARC record syntax.',
            ];
        }

        $policy = null;
        $rua = null;

        $tags = explode(';', $record);
        foreach ($tags as $tag) {
            $parts = explode('=', trim($tag), 2);
            if (count($parts) === 2) {
                $key = mb_strtolower(trim($parts[0]));
                $val = trim($parts[1]);

                if ($key === 'p') {
                    $policy = mb_strtolower($val);
                } elseif ($key === 'rua') {
                    $rua = $val;
                }
            }
        }

        return [
            'valid' => true,
            'record' => $record,
            'policy' => $policy,
            'rua' => $rua,
            'advisory' => "DMARC policy active with enforcement level '{$policy}'.",
        ];
    }

    /**
     * @return list<string>
     */
    protected function queryTxtRecords(string $host): array
    {
        if (! function_exists('dns_get_record')) {
            return [];
        }

        $records = @dns_get_record($host, DNS_TXT);

        if (! is_array($records)) {
            return [];
        }

        $results = [];
        foreach ($records as $entry) {
            if (isset($entry['txt']) && is_string($entry['txt'])) {
                $results[] = $entry['txt'];
            }
        }

        return $results;
    }

    /**
     * @return list<string>
     */
    protected function queryMxRecords(string $host): array
    {
        if (! function_exists('dns_get_record')) {
            return [];
        }

        $records = @dns_get_record($host, DNS_MX);

        if (! is_array($records)) {
            return [];
        }

        $results = [];
        foreach ($records as $entry) {
            if (isset($entry['target']) && is_string($entry['target'])) {
                $results[] = $entry['target'];
            }
        }

        return $results;
    }

    /**
     * @return array{
     *     domain: string,
     *     status: 'pass'|'warning'|'fail',
     *     spf: array{valid: bool, record: ?string, includes: list<string>, all: ?string, advisory: string},
     *     dmarc: array{valid: bool, record: ?string, policy: ?string, rua: ?string, advisory: string},
     *     mx: array{valid: bool, records: list<string>, advisory: string},
     *     recommendations: list<string>
     * }
     */
    private function buildEmptyResponse(string $domain): array
    {
        return [
            'domain' => $domain,
            'status' => 'fail',
            'spf' => ['valid' => false, 'record' => null, 'includes' => [], 'all' => null, 'advisory' => 'No domain specified.'],
            'dmarc' => ['valid' => false, 'record' => null, 'policy' => null, 'rua' => null, 'advisory' => 'No domain specified.'],
            'mx' => ['valid' => false, 'records' => [], 'advisory' => 'No domain specified.'],
            'recommendations' => ['Configure a valid sender email with an active domain.'],
        ];
    }
}
