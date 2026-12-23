<?php

namespace App\Services;

use App\Models\Campaign;
use App\Models\CampaignEvent;
use App\Models\Contact;
use App\Models\SmtpAccount;
use App\Tenancy\TenantContext;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * Read model for the dashboard.
 *
 * Every figure is derived from real tables and cached briefly — the dashboard
 * is the most-hit authenticated page, and these are aggregate scans.
 */
final class DashboardMetrics
{
    private const CACHE_TTL_SECONDS = 60;

    /**
     * @return array{
     *     sent: int, opens: int, clicks: int, bounces: int,
     *     open_rate: float, click_rate: float, bounce_rate: float,
     *     contacts: int, unsubscribed: int
     * }
     */
    public function kpis(): array
    {
        return Cache::remember($this->cacheKey('kpis'), self::CACHE_TTL_SECONDS, function (): array {
            $counts = CampaignEvent::query()
                ->selectRaw('type, count(*) as aggregate')
                ->groupBy('type')
                ->pluck('aggregate', 'type');

            $opens = (int) ($counts[CampaignEvent::TYPE_OPEN] ?? 0);
            $clicks = (int) ($counts[CampaignEvent::TYPE_CLICK] ?? 0);
            $bounces = (int) ($counts[CampaignEvent::TYPE_BOUNCE] ?? 0);

            $sent = (int) Campaign::query()->sum('sent_count');
            $contacts = Contact::query()->count();
            $unsubscribed = Contact::query()->where('status', Contact::STATUS_UNSUBSCRIBED)->count();

            $denominator = max($sent, 1);

            return [
                'sent' => $sent,
                'opens' => $opens,
                'clicks' => $clicks,
                'bounces' => $bounces,
                'open_rate' => $sent > 0 ? round($opens / $denominator * 100, 1) : 0.0,
                'click_rate' => $sent > 0 ? round($clicks / $denominator * 100, 1) : 0.0,
                'bounce_rate' => $sent > 0 ? round($bounces / $denominator * 100, 1) : 0.0,
                'contacts' => $contacts,
                'unsubscribed' => $unsubscribed,
            ];
        });
    }

    /**
     * @return array{
     *     score: int,
     *     grade: string,
     *     color: string,
     *     advice: string,
     *     bounce_rate: float,
     *     complaint_rate: float,
     *     relay_health_ratio: float
     * }
     */
    public function deliverabilityHealth(): array
    {
        return Cache::remember($this->cacheKey('deliverability_health'), self::CACHE_TTL_SECONDS, function (): array {
            $kpis = $this->kpis();
            $sent = max($kpis['sent'], 1);

            $complaints = (int) CampaignEvent::query()
                ->where('type', CampaignEvent::TYPE_COMPLAINT)
                ->count();

            $bounceRate = $kpis['bounce_rate'];
            $complaintRate = round(($complaints / $sent) * 100, 2);

            $totalRelays = SmtpAccount::query()->count();
            $activeRelays = SmtpAccount::query()->where('status', SmtpAccount::STATUS_ACTIVE)->count();
            $relayRatio = $totalRelays > 0 ? round(($activeRelays / $totalRelays) * 100, 1) : 100.0;

            // Synthesis Algorithm per PRD §5.6:
            // Base = 100
            // Bounce penalty: -10 points per 1% over 1.5%
            // Complaint penalty: -30 points per 0.1% complaint rate
            // Relay penalty: -15 points per failed relay percentage ratio
            $score = 100;

            if ($bounceRate > 1.5) {
                $score -= (int) round(($bounceRate - 1.5) * 10);
            }

            if ($complaintRate > 0.05) {
                $score -= (int) round(($complaintRate / 0.1) * 30);
            }

            if ($totalRelays > 0 && $relayRatio < 100.0) {
                $score -= (int) round((100.0 - $relayRatio) * 0.25);
            }

            $score = max(0, min(100, $score));

            [$grade, $color] = match (true) {
                $score >= 90 => ['Excellent', 'emerald'],
                $score >= 75 => ['Good', 'indigo'],
                $score >= 60 => ['Fair', 'amber'],
                default => ['At Risk', 'rose'],
            };

            $advice = match (true) {
                $bounceRate > 3.0 => "High bounce rate ({$bounceRate}%). Clean unengaged subscribers to prevent blocklists.",
                $complaintRate > 0.1 => "Elevated spam complaint rate ({$complaintRate}%). Review your sending frequency and consent.",
                $totalRelays > 0 && $activeRelays < $totalRelays => 'One or more SMTP relays are paused or degraded. Check your SMTP pool.',
                $score >= 90 => 'Your sending reputation is pristine with strong delivery signals.',
                default => 'List hygiene and relay health are in good standing.',
            };

            return [
                'score' => $score,
                'grade' => $grade,
                'color' => $color,
                'advice' => $advice,
                'bounce_rate' => $bounceRate,
                'complaint_rate' => $complaintRate,
                'relay_health_ratio' => $relayRatio,
            ];
        });
    }

    /** @return Collection<int, Campaign> */
    public function recentCampaigns(int $limit = 5): Collection
    {
        return Campaign::query()
            ->with('list:id,name')
            ->latest()
            ->limit($limit)
            ->get();
    }

    /** @return Collection<int, SmtpAccount> */
    public function smtpHealth(): Collection
    {
        return SmtpAccount::query()
            ->orderByDesc('health_score')
            ->limit(5)
            ->get();
    }

    /**
     * Build dynamic activity timeseries for 24h, 7d, and 30d dashboard views.
     *
     * @return array<string, array{
     *     points: list<array{label: string, dispatched: int, opened: int, x: float, yDispatched: float, yOpened: float}>,
     *     dispatchedPath: string,
     *     dispatchedArea: string,
     *     openedPath: string,
     *     openedArea: string,
     *     totalDispatched: int,
     *     totalOpened: int
     * }>
     */
    public function activityTimeSeries(): array
    {
        return Cache::remember($this->cacheKey('activity_timeseries'), self::CACHE_TTL_SECONDS, function (): array {
            return [
                '24h' => $this->buildHourlySeries(24),
                '7d' => $this->buildDailySeries(7),
                '30d' => $this->buildDailySeries(30),
            ];
        });
    }

    /**
     * Build dynamic 7-day sparkline SVG paths for KPI cards.
     *
     * @return array<string, array{path: string, area: string}>
     */
    public function sparklines(): array
    {
        return Cache::remember($this->cacheKey('kpi_sparklines'), self::CACHE_TTL_SECONDS, function (): array {
            $start = now()->subDays(6)->startOfDay();

            $eventCounts = CampaignEvent::query()
                ->where('created_at', '>=', $start)
                ->whereIn('type', [
                    CampaignEvent::TYPE_SENT,
                    CampaignEvent::TYPE_OPEN,
                    CampaignEvent::TYPE_CLICK,
                    CampaignEvent::TYPE_BOUNCE,
                ])
                ->get(['type', 'created_at']);

            $campaigns = Campaign::query()
                ->where('sent_count', '>', 0)
                ->where('created_at', '>=', $start)
                ->get(['sent_count', 'started_at', 'created_at']);

            $days = [];
            for ($i = 0; $i < 7; $i++) {
                $days[now()->subDays(6 - $i)->format('Y-m-d')] = [
                    'sent' => 0,
                    'open' => 0,
                    'click' => 0,
                    'bounce' => 0,
                ];
            }

            foreach ($eventCounts as $event) {
                $d = $event->created_at->format('Y-m-d');
                if (isset($days[$d])) {
                    if ($event->type === CampaignEvent::TYPE_SENT) {
                        $days[$d]['sent']++;
                    } elseif ($event->type === CampaignEvent::TYPE_OPEN) {
                        $days[$d]['open']++;
                    } elseif ($event->type === CampaignEvent::TYPE_CLICK) {
                        $days[$d]['click']++;
                    } elseif ($event->type === CampaignEvent::TYPE_BOUNCE) {
                        $days[$d]['bounce']++;
                    }
                }
            }

            foreach ($campaigns as $campaign) {
                $time = $campaign->started_at ?? $campaign->created_at;
                if ($time) {
                    $d = $time->format('Y-m-d');
                    if (isset($days[$d])) {
                        $days[$d]['sent'] += (int) $campaign->sent_count;
                    }
                }
            }

            $sentVals = array_column(array_values($days), 'sent');
            $openVals = array_column(array_values($days), 'open');
            $clickVals = array_column(array_values($days), 'click');
            $bounceVals = array_column(array_values($days), 'bounce');

            return [
                'sent' => $this->generateSvgPaths($sentVals, 100, 24, 4, 3),
                'open' => $this->generateSvgPaths($openVals, 100, 24, 4, 3),
                'click' => $this->generateSvgPaths($clickVals, 100, 24, 4, 3),
                'bounce' => $this->generateSvgPaths($bounceVals, 100, 24, 4, 3),
            ];
        });
    }

    /**
     * @return array{
     *     points: list<array{label: string, dispatched: int, opened: int, x: float, yDispatched: float, yOpened: float}>,
     *     dispatchedPath: string,
     *     dispatchedArea: string,
     *     openedPath: string,
     *     openedArea: string,
     *     totalDispatched: int,
     *     totalOpened: int
     * }
     */
    private function buildHourlySeries(int $hours): array
    {
        $start = now()->subHours($hours - 1)->startOfHour();
        $slots = [];

        for ($i = 0; $i < $hours; $i++) {
            $time = $start->copy()->addHours($i);
            $key = $time->format('Y-m-d H:00');
            $slots[$key] = [
                'label' => $time->format('H:00'),
                'dispatched' => 0,
                'opened' => 0,
            ];
        }

        $events = CampaignEvent::query()
            ->where('created_at', '>=', $start)
            ->whereIn('type', [CampaignEvent::TYPE_SENT, CampaignEvent::TYPE_OPEN])
            ->get(['type', 'created_at']);

        foreach ($events as $event) {
            $key = $event->created_at->format('Y-m-d H:00');
            if (isset($slots[$key])) {
                if ($event->type === CampaignEvent::TYPE_SENT) {
                    $slots[$key]['dispatched']++;
                } else {
                    $slots[$key]['opened']++;
                }
            }
        }

        $campaigns = Campaign::query()
            ->where('sent_count', '>', 0)
            ->where('created_at', '>=', $start)
            ->get(['sent_count', 'started_at', 'created_at']);

        foreach ($campaigns as $campaign) {
            $time = $campaign->started_at ?? $campaign->created_at;
            if ($time) {
                $key = $time->format('Y-m-d H:00');
                if (isset($slots[$key])) {
                    $slots[$key]['dispatched'] += (int) $campaign->sent_count;
                }
            }
        }

        return $this->formatSeriesData(array_values($slots), 600, 160, 20, 25);
    }

    /**
     * @return array{
     *     points: list<array{label: string, dispatched: int, opened: int, x: float, yDispatched: float, yOpened: float}>,
     *     dispatchedPath: string,
     *     dispatchedArea: string,
     *     openedPath: string,
     *     openedArea: string,
     *     totalDispatched: int,
     *     totalOpened: int
     * }
     */
    private function buildDailySeries(int $days): array
    {
        $start = now()->subDays($days - 1)->startOfDay();
        $slots = [];

        for ($i = 0; $i < $days; $i++) {
            $time = $start->copy()->addDays($i);
            $key = $time->format('Y-m-d');
            $slots[$key] = [
                'label' => $days <= 7 ? $time->format('D, M j') : $time->format('M j'),
                'dispatched' => 0,
                'opened' => 0,
            ];
        }

        $events = CampaignEvent::query()
            ->where('created_at', '>=', $start)
            ->whereIn('type', [CampaignEvent::TYPE_SENT, CampaignEvent::TYPE_OPEN])
            ->get(['type', 'created_at']);

        foreach ($events as $event) {
            $key = $event->created_at->format('Y-m-d');
            if (isset($slots[$key])) {
                if ($event->type === CampaignEvent::TYPE_SENT) {
                    $slots[$key]['dispatched']++;
                } else {
                    $slots[$key]['opened']++;
                }
            }
        }

        $campaigns = Campaign::query()
            ->where('sent_count', '>', 0)
            ->where('created_at', '>=', $start)
            ->get(['sent_count', 'started_at', 'created_at']);

        foreach ($campaigns as $campaign) {
            $time = $campaign->started_at ?? $campaign->created_at;
            if ($time) {
                $key = $time->format('Y-m-d');
                if (isset($slots[$key])) {
                    $slots[$key]['dispatched'] += (int) $campaign->sent_count;
                }
            }
        }

        return $this->formatSeriesData(array_values($slots), 600, 160, 20, 25);
    }

    /**
     * @param  list<array{label: string, dispatched: int, opened: int}>  $slots
     * @return array{
     *     points: list<array{label: string, dispatched: int, opened: int, x: float, yDispatched: float, yOpened: float}>,
     *     dispatchedPath: string,
     *     dispatchedArea: string,
     *     openedPath: string,
     *     openedArea: string,
     *     totalDispatched: int,
     *     totalOpened: int
     * }
     */
    private function formatSeriesData(array $slots, int $width, int $height, int $padTop, int $padBottom): array
    {
        $count = count($slots);
        $totalDispatched = array_sum(array_column($slots, 'dispatched'));
        $totalOpened = array_sum(array_column($slots, 'opened'));

        $maxVal = max(
            1,
            max(array_column($slots, 'dispatched') ?: [0]),
            max(array_column($slots, 'opened') ?: [0]),
        );

        $usableH = $height - $padTop - $padBottom;
        $points = [];
        $dispCoords = [];
        $openCoords = [];

        foreach ($slots as $i => $item) {
            $x = $count > 1 ? round(($i / ($count - 1)) * $width, 2) : (float) ($width / 2);
            $yDisp = round($height - $padBottom - (($item['dispatched'] / $maxVal) * $usableH), 2);
            $yOpen = round($height - $padBottom - (($item['opened'] / $maxVal) * $usableH), 2);

            $dispCoords[] = [$x, $yDisp];
            $openCoords[] = [$x, $yOpen];

            $points[] = [
                'label' => $item['label'],
                'dispatched' => $item['dispatched'],
                'opened' => $item['opened'],
                'x' => $x,
                'yDispatched' => $yDisp,
                'yOpened' => $yOpen,
            ];
        }

        $dispPath = $this->pointsToSmoothPath($dispCoords);
        $openPath = $this->pointsToSmoothPath($openCoords);

        $dispArea = $dispPath." L {$width},{$height} L 0,{$height} Z";
        $openArea = $openPath." L {$width},{$height} L 0,{$height} Z";

        return [
            'points' => $points,
            'dispatchedPath' => $dispPath,
            'dispatchedArea' => $dispArea,
            'openedPath' => $openPath,
            'openedArea' => $openArea,
            'totalDispatched' => $totalDispatched,
            'totalOpened' => $totalOpened,
        ];
    }

    /**
     * @param  list<int>  $vals
     * @return array{path: string, area: string}
     */
    private function generateSvgPaths(array $vals, int $width, int $height, int $padTop, int $padBottom): array
    {
        $count = count($vals);
        $maxVal = max(1, max($vals ?: [0]));
        $usableH = $height - $padTop - $padBottom;
        $coords = [];

        foreach ($vals as $i => $v) {
            $x = $count > 1 ? round(($i / ($count - 1)) * $width, 2) : (float) ($width / 2);
            $y = round($height - $padBottom - (($v / $maxVal) * $usableH), 2);
            $coords[] = [$x, $y];
        }

        $path = $this->pointsToSmoothPath($coords);
        $area = $path." L {$width},{$height} L 0,{$height} Z";

        return ['path' => $path, 'area' => $area];
    }

    /**
     * @param  list<array{0: float, 1: float}>  $coords
     */
    private function pointsToSmoothPath(array $coords): string
    {
        if (empty($coords)) {
            return 'M 0,0';
        }

        if (count($coords) === 1) {
            return "M {$coords[0][0]},{$coords[0][1]}";
        }

        $d = "M {$coords[0][0]},{$coords[0][1]}";
        for ($i = 0; $i < count($coords) - 1; $i++) {
            $x0 = $coords[$i][0];
            $y0 = $coords[$i][1];
            $x1 = $coords[$i + 1][0];
            $y1 = $coords[$i + 1][1];
            $cx = round(($x0 + $x1) / 2, 2);
            $d .= " Q {$cx},{$y0} {$x1},{$y1}";
        }

        return $d;
    }

    private function cacheKey(string $suffix): string
    {
        return 'dashboard:'.(TenantContext::id() ?? 'none').':'.$suffix;
    }
}
