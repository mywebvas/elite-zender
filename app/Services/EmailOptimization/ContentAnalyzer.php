<?php

declare(strict_types=1);

namespace App\Services\EmailOptimization;

/**
 * Analyze email content for deliverability optimization.
 *
 * Checks spam words, image-to-text ratio, link quality, and other
 * content factors that affect inbox placement.
 */
final class ContentAnalyzer
{
    /**
     * Common spam trigger words and phrases.
     *
     * This is a simplified list - production systems should use
     * more comprehensive lists and ML-based detection.
     */
    private const SPAM_WORDS = [
        'free', 'guarantee', 'click here', 'buy now', 'limited time',
        'act now', 'winner', 'win', 'prize', 'cash', 'millions',
        'hours only', '100% free', 'no hidden costs', 'order now',
        'credit card offers', 'life insurance', 'mortgage', 'debt',
        'viagra', 'casino', 'gambling', 'pharmacy', 'pills',
    ];

    /**
     * Analyze email content and return optimization recommendations.
     *
     * @param string $htmlBody HTML content
     * @param string|null $textBody Plain text content
     * @param OptimizationContext $context Optimization context
     * @return array{score: float, issues: list<string>, recommendations: list<string>}
     */
    public function analyze(string $htmlBody, ?string $textBody, OptimizationContext $context): array
    {
        $issues = [];
        $recommendations = [];

        // Check spam words
        $spamResult = $this->checkSpamWords($htmlBody);
        if ($spamResult['count'] > 0) {
            $issues[] = "Found {$spamResult['count']} potential spam trigger words";
            $recommendations[] = 'Reduce or remove spam trigger words: ' . implode(', ', array_slice($spamResult['words'], 0, 5));
        }

        // Check image-to-text ratio
        $ratioResult = $this->checkImageToTextRatio($htmlBody);
        if ($ratioResult['ratio'] > 0.7) {
            $issues[] = 'Image-to-text ratio is too high (' . round($ratioResult['ratio'] * 100) . '% images)';
            $recommendations[] = 'Add more text content to balance images (aim for 60% text, 40% images)';
        }

        // Check link quality
        $linkResult = $this->checkLinkQuality($htmlBody);
        if ($linkResult['issues'] > 0) {
            $issues[] = "Found {$linkResult['issues']} link quality issues";
            $recommendations[] = $linkResult['recommendation'];
        }

        // Check HTML complexity
        $complexityResult = $this->checkHtmlComplexity($htmlBody);
        if ($complexityResult['score'] > 0.8) {
            $issues[] = 'HTML is overly complex (nested tables, inline styles)';
            $recommendations[] = 'Simplify HTML structure, use semantic tags, reduce inline styles';
        }

        // Check for missing alt text
        $altResult = $this->checkAltText($htmlBody);
        if ($altResult['missing'] > 0) {
            $issues[] = "{$altResult['missing']} images missing alt text";
            $recommendations[] = 'Add alt text to all images for accessibility and deliverability';
        }

        // Check text-to-html ratio
        if ($textBody === null) {
            $issues[] = 'Missing plain text alternative';
            $recommendations[] = 'Add plain text version for better deliverability';
        }

        // Calculate overall score (0-1, higher is better)
        $score = $this->calculateScore($issues, $htmlBody, $textBody);

        return [
            'score' => $score,
            'issues' => $issues,
            'recommendations' => $recommendations,
        ];
    }

    /**
     * Check for spam trigger words.
     *
     * @return array{count: int, words: list<string>}
     */
    private function checkSpamWords(string $html): array
    {
        $text = strip_tags($html);
        $text = strtolower($text);

        $found = [];
        foreach (self::SPAM_WORDS as $word) {
            if (str_contains($text, $word)) {
                $found[] = $word;
            }
        }

        return [
            'count' => count($found),
            'words' => $found,
        ];
    }

    /**
     * Check image-to-text ratio.
     *
     * @return array{ratio: float, image_count: int, text_length: int}
     */
    private function checkImageToTextRatio(string $html): array
    {
        // Count images
        preg_match_all('/<img[^>]+>/i', $html, $matches);
        $imageCount = count($matches[0]);

        // Get text content length
        $text = strip_tags($html);
        $textLength = strlen($text);

        // Calculate ratio (images as percentage of total content)
        // This is a simplified calculation - real systems use more sophisticated methods
        $totalContent = $textLength + ($imageCount * 100); // Each image ~100 chars equivalent
        $ratio = $imageCount > 0 ? ($imageCount * 100) / $totalContent : 0;

        return [
            'ratio' => min($ratio, 1.0),
            'image_count' => $imageCount,
            'text_length' => $textLength,
        ];
    }

    /**
     * Check link quality.
     *
     * @return array{issues: int, recommendation: string}
     */
    private function checkLinkQuality(string $html): array
    {
        $issues = 0;
        $recommendations = [];

        // Check for too many links
        preg_match_all('/<a[^>]+href=["\']([^"\']+)["\'][^>]*>/i', $html, $matches);
        $linkCount = count($matches[0]);

        if ($linkCount > 10) {
            $issues++;
            $recommendations[] = "Reduce link count (found {$linkCount}, recommend <10)";
        }

        // Check for link shorteners
        foreach ($matches[1] as $url) {
            if ($this->isLinkShortener($url)) {
                $issues++;
                $recommendations[] = 'Avoid link shorteners (hurts deliverability)';
                break;
            }
        }

        // Check for broken links (simplified - real system would verify)
        // This would require HTTP requests, so we skip in fast tier

        return [
            'issues' => $issues,
            'recommendation' => implode('; ', $recommendations) ?: 'Link quality is good',
        ];
    }

    /**
     * Check if URL is a link shortener.
     */
    private function isLinkShortener(string $url): bool
    {
        $shorteners = [
            'bit.ly', 'tinyurl.com', 't.co', 'goo.gl', 'ow.ly',
            'is.gd', 'buff.ly', 'bit.do', 'shorturl.com',
        ];

        $domain = parse_url($url, PHP_URL_HOST);

        return $domain !== null && in_array(strtolower($domain), $shorteners, true);
    }

    /**
     * Check HTML complexity.
     *
     * @return array{score: float, nested_tables: int, inline_styles: int}
     */
    private function checkHtmlComplexity(string $html): array
    {
        // Count nested tables (simplified)
        preg_match_all('/<table[^>]*>.*?<table[^>]*>.*?<\/table>.*?<\/table>/is', $html, $matches);
        $nestedTables = count($matches[0]);

        // Count inline styles
        preg_match_all('/style=["\'][^"\']+["\']/i', $html, $matches);
        $inlineStyles = count($matches[0]);

        // Calculate complexity score (0-1)
        $score = 0.0;
        if ($nestedTables > 2) {
            $score += 0.4;
        }
        if ($inlineStyles > 20) {
            $score += 0.3;
        }
        if (strlen($html) > 100000) {
            $score += 0.3; // Very long HTML
        }

        return [
            'score' => min($score, 1.0),
            'nested_tables' => $nestedTables,
            'inline_styles' => $inlineStyles,
        ];
    }

    /**
     * Check for missing alt text on images.
     *
     * @return array{missing: int, total: int}
     */
    private function checkAltText(string $html): array
    {
        // Find all images
        preg_match_all('/<img[^>]+>/i', $html, $matches);
        $totalImages = count($matches[0]);

        // Find images with alt text
        preg_match_all('/<img[^>]+alt=["\'][^"\']+["\'][^>]*>/i', $html, $matches);
        $imagesWithAlt = count($matches[0]);

        return [
            'missing' => $totalImages - $imagesWithAlt,
            'total' => $totalImages,
        ];
    }

    /**
     * Calculate overall content score (0-1, higher is better).
     */
    private function calculateScore(array $issues, string $html, ?string $textBody): float
    {
        $score = 1.0;

        // Deduct for each issue
        $score -= count($issues) * 0.1;

        // Bonus for having plain text
        if ($textBody !== null) {
            $score += 0.1;
        }

        // Penalty for very long emails
        if (strlen($html) > 100000) {
            $score -= 0.2;
        }

        return max(0.0, min(1.0, $score));
    }

    /**
     * Get optimization recommendations for the email.
     *
     * @return list<string>
     */
    public function getRecommendations(string $htmlBody, ?string $textBody, OptimizationContext $context): array
    {
        $analysis = $this->analyze($htmlBody, $textBody, $context);

        return $analysis['recommendations'];
    }

    /**
     * Check if content is safe to send (no critical issues).
     */
    public function isSafeToSend(string $htmlBody, OptimizationContext $context): bool
    {
        $analysis = $this->analyze($htmlBody, null, $context);

        // Block if score is too low or too many spam words
        return $analysis['score'] > 0.5 &&
               $this->checkSpamWords($htmlBody)['count'] < 5;
    }
}