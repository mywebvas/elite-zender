<?php

namespace App\Services;

/**
 * Pre-Flight Content, Spam Forensics & Email Archetype Scanner.
 *
 * Implements 20+ years of deliverability engineering heuristics:
 *  - Subject line forensics (triggers, casing, punctuation, length, deception)
 *  - Preheader envelope forensics (length, triggers, duplication)
 *  - Body text & HTML forensics (keyword density, urgency, hidden text, OCR ratio, unsubscribe)
 *  - Link safety forensics (insecure HTTP, shorteners, raw IPs, phishing domain mismatches)
 *  - Attachment risk forensics (dangerous executables, bulk thresholds)
 *  - Archetype & Tone classification (Promotional, Conversational, Hard Sell, Newsletter, Official, Urgent)
 */
final class SpamScoreAnalyzer
{
    /**
     * Tier 1 High-Risk Promotional & Spam Triggers.
     * Evaluated using word boundary matching (\b...\b) to prevent false positives.
     *
     * @var list<string>
     */
    private const TIER_1_TRIGGERS = [
        'free',
        '100% free',
        'completely free',
        'free gift',
        'free trial',
        'free access',
        'free sample',
        'free bonus',
        'free consultation',
        'free quote',
        'winner',
        'you won',
        'you have been selected',
        'claim your prize',
        'congratulations you won',
        'sweepstakes',
        'lottery',
        'cash',
        'fast cash',
        'extra cash',
        'earn money fast',
        'make money',
        'earn money',
        'million dollars',
        'pure profit',
        'financial freedom',
        'get rich',
        'guaranteed',
        '100% guaranteed',
        'satisfaction guaranteed',
        'risk free',
        'risk-free',
        'no risk',
        'urgent',
        'act now',
        'act immediately',
        'action required',
        'apply now',
        'final notice',
        'last chance',
        'limited time',
        'expires today',
        'don\'t delay',
        'hurry',
        'no credit check',
        'no experience required',
        'no fees',
        'no cost',
        'no catch',
        'no hidden fees',
        'no obligation',
        'no investment',
        'once in a lifetime',
        'unlimited cash',
        'wire transfer',
        'bank transfer',
        'viagra',
        'cialis',
        'casino',
        'crypto',
        'bitcoin',
        'miracle',
        'click here immediately',
        'click below immediately',
        'buy direct',
        'clearance',
        'lowest price',
        'bargain',
        'cheap',
    ];

    /**
     * Urgency & Fear-Of-Missing-Out (FOMO) indicators.
     *
     * @var list<string>
     */
    private const URGENCY_TRIGGERS = [
        'expires tonight',
        'expires in',
        'countdown',
        'only hours left',
        'only today',
        'ending soon',
        'running out',
        'almost gone',
        'don\'t miss out',
        'immediate response',
        'time is running out',
        'urgent action',
        'crucial',
    ];

    /**
     * Positive emotional tone triggers (SendCheckIt Sentiment).
     *
     * @var list<string>
     */
    private const SENTIMENT_POSITIVE = [
        'growth', 'win', 'winning', 'delight', 'delighted', 'success', 'successful',
        'love', 'amazing', 'celebrate', 'unlock', 'exciting', 'breakthrough',
        'achieve', 'happy', 'great', 'profit', 'earn', 'thank', 'thanks',
        'welcome', 'dream', 'best', 'smart', 'top', 'gain', 'save', 'boost',
        'favorite', 'proud', 'milestone', 'reward', 'inspired', 'conversations',
    ];

    /**
     * Curiosity and intrigue hooks (SendCheckIt Sentiment).
     *
     * @var list<string>
     */
    private const SENTIMENT_CURIOSITY = [
        'later', 'why', 'how', 'secret', 'reveal', 'revealed', 'lessons',
        'surprising', 'truth', 'behind', 'what', 'discover', 'unseen',
        'weird', 'strange', 'confession', 'untold', 'story', 'breakdown',
        'experiment', 'mistake', 'tested', 'happened', 'proof', 'inside',
    ];

    /**
     * Urgent and problem-centric words (SendCheckIt Sentiment).
     *
     * @var list<string>
     */
    private const SENTIMENT_URGENCY_WORDS = [
        'warning', 'alert', 'mistake', 'avoid', 'risk', 'problem', 'error',
        'fix', 'urgent', 'last', 'final', 'expire', 'danger', 'stop',
        'loss', 'critical', 'now', 'tonight', 'ending',
    ];

    /**
     * URL Shortener domains heavily penalized by SpamAssassin (URI_SHORTENER) & Barracuda.
     *
     * @var list<string>
     */
    private const SUSPICIOUS_SHORTENERS = [
        'bit.ly',
        'tinyurl.com',
        't.co',
        'goo.gl',
        'ow.ly',
        'is.gd',
        'buff.ly',
        'adf.ly',
        'cutt.ly',
        'shorturl.at',
        'rb.gy',
    ];

    /**
     * High-abuse Top Level Domains often flagged by spam heuristics.
     *
     * @var list<string>
     */
    private const SUSPICIOUS_TLDS = [
        '.xyz',
        '.top',
        '.click',
        '.buzz',
        '.loan',
        '.work',
        '.gq',
        '.cf',
        '.tk',
        '.ml',
    ];

    /**
     * Executable or dangerous file extensions banned by Gmail, Outlook, and Yahoo.
     *
     * @var list<string>
     */
    private const PROHIBITED_EXTENSIONS = [
        'exe',
        'bat',
        'cmd',
        'scr',
        'vbs',
        'js',
        'jse',
        'iso',
        'jar',
        'apk',
        'reg',
        'msi',
        'pif',
        'cpl',
        'hta',
        'wsf',
    ];

    /**
     * Comprehensive multi-vector email deliverability analysis.
     *
     * @param  array<int, mixed>  $attachments
     * @return array{
     *     score: int,
     *     grade: 'A'|'B'|'C'|'D',
     *     status: 'Inbox Ready'|'Moderate Risk'|'High Risk'|'Critical Spam Risk',
     *     archetype: array{
     *         type: string,
     *         label: string,
     *         badge: string,
     *         tone: string,
     *         inbox_placement: string,
     *         read_time: string,
     *         word_count: int,
     *         reading_ease: string
     *     },
     *     subject_intelligence: array{
     *         score: int,
     *         grade: 'A'|'B'|'C'|'D',
     *         length: array{characters: int, words: int, status: string, message: string},
     *         scannability: array{score: int, status: string, feedback: string},
     *         reading_grade: array{level: float, label: string},
     *         sentiment: array{type: string, label: string, badge: string},
     *         previews: array{mobile: string, mobile_truncated: bool, desktop: string, desktop_truncated: bool, full_envelope_mobile: string, full_envelope_desktop: string},
     *         boosters: array{has_numbers: bool, numbers_found: list<string>, has_question: bool, has_personalization: bool, has_emojis: bool, emoji_count: int, casing: string},
     *         checks: list<array{id: string, label: string, pass: bool, severity: 'good'|'warning'|'danger'|'info', message: string, tip: string}>
     *     },
     *     flags: list<array{type: string, severity: 'high'|'medium'|'info', category: string, message: string, tip: string}>,
     *     breakdown: array{
     *         subject_score: int,
     *         preheader_score: int,
     *         body_score: int,
     *         links_score: int,
     *         attachments_score: int
     *     }
     * }
     */
    public function analyze(
        string $subject,
        string $htmlBody,
        string $preheader = '',
        array $attachments = [],
    ): array {
        $subjectScore = 100;
        $preheaderScore = 100;
        $bodyScore = 100;
        $linksScore = 100;
        $attachmentsScore = 100;
        $globalDeductions = 0;

        $flags = [];

        $subject = trim($subject);
        $preheader = trim($preheader);
        $cleanBody = strip_tags($htmlBody);
        $subjectTriggers = [];

        // =========================================================================
        // 1. SUBJECT LINE FORENSICS (#1 Factor for Gmail/Yahoo/Outlook placement)
        // =========================================================================

        if ($subject === '') {
            $subjectScore -= 40;
            $globalDeductions += 40;
            $flags[] = [
                'type' => 'subject_missing',
                'severity' => 'high',
                'category' => 'Subject',
                'message' => 'Subject line is empty.',
                'tip' => 'A compelling, specific subject line is mandatory for inbox delivery.',
            ];
        } else {
            // Deceptive prefix check (SpamAssassin RE_FWD_SUBJ)
            if (preg_match('/^(?:re|fwd|fw|aw|réf):\s*/i', $subject)) {
                $subjectScore -= 25;
                $globalDeductions += 25;
                $flags[] = [
                    'type' => 'deceptive_prefix',
                    'severity' => 'high',
                    'category' => 'Subject',
                    'message' => 'Deceptive prefix detected ("Re:" or "Fwd:") on unsolicited broadcast.',
                    'tip' => 'Faking an ongoing reply chain triggers aggressive anti-phishing algorithms and blacklisting.',
                ];
            }

            // All-uppercase subject check (SHOUTING)
            $lettersOnly = preg_replace('/[^a-zA-Z]/', '', $subject) ?? '';
            if (mb_strlen($lettersOnly) > 5 && $lettersOnly === mb_strtoupper($lettersOnly)) {
                $subjectScore -= 20;
                $globalDeductions += 20;
                $flags[] = [
                    'type' => 'subject_caps',
                    'severity' => 'high',
                    'category' => 'Subject',
                    'message' => 'Subject line is written entirely in uppercase (SHOUTING).',
                    'tip' => 'Spam filters heavily penalize all-caps subjects. Use natural sentence case or title case instead.',
                ];
            }

            // Promotional trigger words in subject (e.g. Free, Winner, Cash, Guarantee)
            $subjectTriggers = $this->extractTriggers($subject, self::TIER_1_TRIGGERS);
            if ($subjectTriggers !== []) {
                $deduction = min(35, 15 + (count($subjectTriggers) - 1) * 10);
                $subjectScore -= $deduction;
                $globalDeductions += $deduction;

                $triggerList = implode('", "', array_slice($subjectTriggers, 0, 3));
                $flags[] = [
                    'type' => 'subject_spam_trigger',
                    'severity' => 'high',
                    'category' => 'Subject',
                    'message' => "High-risk promotional trigger detected in subject: \"{$triggerList}\".",
                    'tip' => 'Promotional terms like "Free", "Winner", or "Cash" in subject lines are prime triggers for the Spam folder and Promotions tab. Consider natural phrasing (e.g. "Complimentary", "Included with your access", or focusing on the specific value).',
                ];

                // Extra penalty for capitalized buzzword in subject (e.g. "FREE", "WIN", "ACT NOW")
                foreach ($subjectTriggers as $trig) {
                    if (preg_match('/\b'.preg_quote(mb_strtoupper($trig), '/').'\b/', $subject)) {
                        $subjectScore -= 12;
                        $globalDeductions += 12;
                        $flags[] = [
                            'type' => 'subject_caps_trigger',
                            'severity' => 'high',
                            'category' => 'Subject',
                            'message' => 'Promotional keyword "'.mb_strtoupper($trig).'" is capitalized in the subject line.',
                            'tip' => 'Capitalizing promotional words like "FREE" or "WIN" dramatically elevates spam score in SpamAssassin and Microsoft SmartScreen.',
                        ];
                        break;
                    }
                }
            }

            // Repeated punctuation or currency symbols ($$$, !!!, ???)
            if (preg_match('/[!?.]{2,}/', $subject)) {
                $subjectScore -= 10;
                $globalDeductions += 10;
                $flags[] = [
                    'type' => 'subject_punctuation',
                    'severity' => 'medium',
                    'category' => 'Subject',
                    'message' => 'Subject contains multiple consecutive punctuation marks (e.g. "!!", "???").',
                    'tip' => 'Spam filters flag repeated punctuation as aggressive pressure tactics. Limit to a single mark.',
                ];
            }

            if (preg_match('/(\${2,}|€{2,}|£{2,}|100%)/', $subject)) {
                $subjectScore -= 10;
                $globalDeductions += 10;
                $flags[] = [
                    'type' => 'subject_symbols',
                    'severity' => 'medium',
                    'category' => 'Subject',
                    'message' => 'Subject contains repetitive currency symbols ($$$) or exaggerated claims (100%).',
                    'tip' => 'Avoid repeated currency signs and exaggerated financial claims in your subject line.',
                ];
            }

            // Subject length warnings
            $subjectLen = mb_strlen($subject);
            if ($subjectLen > 85) {
                $subjectScore -= 6;
                $globalDeductions += 5;
                $flags[] = [
                    'type' => 'subject_length',
                    'severity' => 'info',
                    'category' => 'Subject',
                    'message' => "Subject line is long ({$subjectLen} characters).",
                    'tip' => 'Mobile email clients truncate subjects beyond 45–60 characters. Place key terms upfront.',
                ];
            }

            // Emoji stuffing in subject
            preg_match_all('/[\x{1F600}-\x{1F64F}\x{1F300}-\x{1F5FF}\x{1F680}-\x{1F6FF}\x{2600}-\x{26FF}\x{2700}-\x{27BF}]/u', $subject, $emojis);
            if (count($emojis[0]) > 2) {
                $subjectScore -= 8;
                $globalDeductions += 8;
                $flags[] = [
                    'type' => 'subject_emojis',
                    'severity' => 'info',
                    'category' => 'Subject',
                    'message' => 'Subject contains more than 2 emojis.',
                    'tip' => 'Using 3+ emojis looks spammy and triggers mailbox heuristic filters. Keep to 1 subtle emoji maximum.',
                ];
            }
        }

        // =========================================================================
        // 2. PREHEADER (PREVIEW TEXT) FORENSICS
        // =========================================================================

        if ($preheader === '') {
            $preheaderScore -= 5;
            $globalDeductions += 5;
            $flags[] = [
                'type' => 'preheader_missing',
                'severity' => 'info',
                'category' => 'Preheader',
                'message' => 'Preheader (preview text) is blank.',
                'tip' => 'When left empty, email clients pull random header code or footer unsubscribe text into the inbox preview. Add a 40–80 character hook.',
            ];
        } else {
            // Preheader identical to subject
            if (mb_strtolower($preheader) === mb_strtolower($subject)) {
                $preheaderScore -= 8;
                $globalDeductions += 8;
                $flags[] = [
                    'type' => 'preheader_duplicate',
                    'severity' => 'medium',
                    'category' => 'Preheader',
                    'message' => 'Preheader text duplicates the subject line verbatim.',
                    'tip' => 'Use the preheader as a complementary teaser to expand on the subject line, rather than repeating it.',
                ];
            }

            // Promotional triggers in preheader
            $preheaderTriggers = $this->extractTriggers($preheader, self::TIER_1_TRIGGERS);
            if ($preheaderTriggers !== []) {
                $preDeduct = min(20, count($preheaderTriggers) * 10);
                $preheaderScore -= $preDeduct;
                $globalDeductions += $preDeduct;
                $triggerList = implode('", "', array_slice($preheaderTriggers, 0, 2));
                $flags[] = [
                    'type' => 'preheader_spam_trigger',
                    'severity' => 'medium',
                    'category' => 'Preheader',
                    'message' => "Promotional keyword(s) in preheader: \"{$triggerList}\".",
                    'tip' => 'Because inbox clients display the preheader alongside the subject line, promotional words here directly influence spam filtering.',
                ];
            }
        }

        // =========================================================================
        // 3. BODY TEXT & HTML STRUCTURE FORENSICS
        // =========================================================================

        $wordCount = str_word_count($cleanBody);

        // Empty body check
        if ($wordCount === 0 && trim($htmlBody) === '') {
            $bodyScore -= 40;
            $globalDeductions += 40;
            $flags[] = [
                'type' => 'body_empty',
                'severity' => 'high',
                'category' => 'Body',
                'message' => 'Email body content is completely empty.',
                'tip' => 'Add meaningful email content before sending.',
            ];
        }

        // Promotional triggers in body (excluding triggers already flagged in subject)
        $bodyTriggers = $this->extractTriggers($cleanBody, self::TIER_1_TRIGGERS);
        $uniqueBodyTriggers = array_values(array_diff($bodyTriggers, $subjectTriggers));
        if ($uniqueBodyTriggers !== []) {
            $bodyCount = count($uniqueBodyTriggers);
            $bodyDeduct = min(25, $bodyCount * 7);
            $bodyScore -= $bodyDeduct;
            $globalDeductions += $bodyDeduct;

            $triggerList = implode('", "', array_slice($uniqueBodyTriggers, 0, 3));
            $flags[] = [
                'type' => 'body_spam_keywords',
                'severity' => $bodyCount > 2 ? 'medium' : 'info',
                'category' => 'Body',
                'message' => "Promotional keyword(s) in body text: \"{$triggerList}\"".($bodyCount > 3 ? " (+{$bodyCount} more)" : ''),
                'tip' => 'Balance promotional terms with informative, editorial content to maintain inbox placement.',
            ];
        }

        // High-pressure urgency tactics in body
        $urgencyMatches = $this->extractTriggers($cleanBody, self::URGENCY_TRIGGERS);
        if ($urgencyMatches !== []) {
            $uDeduct = min(15, count($urgencyMatches) * 5);
            $bodyScore -= $uDeduct;
            $globalDeductions += $uDeduct;
            $urgencyList = implode('", "', array_slice($urgencyMatches, 0, 2));
            $flags[] = [
                'type' => 'body_urgency_pressure',
                'severity' => 'medium',
                'category' => 'Body',
                'message' => "Aggressive urgency phrase(s) in body: \"{$urgencyList}\".",
                'tip' => 'Excessive artificial urgency ("expires tonight", "hurry up") triggers Gmail Promotions tab categorization.',
            ];
        }

        // Hidden text / zero-font / display:none tricks (classic spammer stuffing)
        if (preg_match('/(?:display\s*:\s*none|visibility\s*:\s*hidden|font-size\s*:\s*0(?:px)?|opacity\s*:\s*0)/i', $htmlBody)) {
            $bodyScore -= 20;
            $globalDeductions += 20;
            $flags[] = [
                'type' => 'hidden_text_css',
                'severity' => 'high',
                'category' => 'Body',
                'message' => 'Hidden text detected via CSS (e.g. display:none, opacity:0, font-size:0).',
                'tip' => 'Spam filters treat hidden text as an intentional attempt to manipulate keyword indexing.',
            ];
        }

        // Unsubscribe mechanism presence check
        $hasUnsubscribe = (bool) preg_match('/(?:unsubscribe|opt-out|optout|\[unsubscribe\]|\/unsubscribe\/)/i', $htmlBody);
        if (! $hasUnsubscribe) {
            // EliteSender automatically appends an RFC 8058 & CAN-SPAM compliant 1-click unsubscribe
            // footer upon delivery (via SendCampaignChunkJob & StepRunner). We surface an informational
            // guideline rather than a harsh score deduction so users without explicit tags aren't penalized.
            $flags[] = [
                'type' => 'missing_unsubscribe',
                'severity' => 'low',
                'category' => 'Compliance',
                'message' => 'No custom [unsubscribe] tag detected. EliteSender will automatically append a CAN-SPAM compliant opt-out footer on send.',
                'tip' => 'You can add [unsubscribe] anywhere in your template to customize the placement of your opt-out link.',
            ];
        }

        // Missing image ALT text & Text-to-Image Ratio
        $imageCount = 0;
        if (preg_match_all('/<img\s+[^>]*>/i', $htmlBody, $imgMatches)) {
            $imageCount = count($imgMatches[0]);
            $missingAltCount = 0;
            foreach ($imgMatches[0] as $imgTag) {
                if (! preg_match('/alt=["\'][^"\']+["\']/i', $imgTag)) {
                    $missingAltCount++;
                }
            }

            if ($missingAltCount > 0) {
                $bodyScore -= 5;
                $globalDeductions += 5;
                $flags[] = [
                    'type' => 'missing_alt',
                    'severity' => 'info',
                    'category' => 'Body',
                    'message' => "{$missingAltCount} image(s) missing descriptive ALT attributes.",
                    'tip' => 'Adding descriptive ALT text preserves usability when images are blocked by default.',
                ];
            }
        }

        // Low text-to-image ratio (image-only email penalty)
        if ($imageCount > 0 && $wordCount < 25) {
            $bodyScore -= 15;
            $globalDeductions += 15;
            $flags[] = [
                'type' => 'image_to_text_ratio',
                'severity' => 'high',
                'category' => 'Body',
                'message' => 'Low text-to-image ratio (image-heavy message with very little text).',
                'tip' => 'Image-only emails trigger OCR spam scanners designed to stop text-evading spammers. Always include supporting body paragraphs.',
            ];
        }

        // Dynamic merge tags validation (unmatched braces or missing fallbacks)
        if (preg_match('/(\{\{[^}]*$|\[[a-zA-Z0-9_]+(?![a-zA-Z0-9_\|\]]))/', $htmlBody)) {
            $flags[] = [
                'type' => 'dynamic_tag_syntax',
                'severity' => 'info',
                'category' => 'Dynamic Content',
                'message' => 'Potential malformed dynamic tag detected (unclosed bracket or tag).',
                'tip' => 'Verify merge tags like {{ first_name }} or [first_name|friend] have proper closing brackets and default fallbacks.',
            ];
        }

        // =========================================================================
        // 4. LINKS & DOMAIN SAFETY FORENSICS
        // =========================================================================

        // Insecure HTTP links
        if (preg_match_all('/href=["\'](http:\/\/[^"\']+)["\']/i', $htmlBody, $httpMatches)) {
            $linksScore -= 10;
            $globalDeductions += 10;
            $insecureCount = count($httpMatches[1]);
            $flags[] = [
                'type' => 'insecure_links',
                'severity' => 'medium',
                'category' => 'Links',
                'message' => "Found {$insecureCount} non-secure (http://) link(s).",
                'tip' => 'Inbox providers flag unencrypted HTTP links as potential security and MITM hazards. Upgrade all links to https://.',
            ];
        }

        // Generic URL shorteners (SpamAssassin URI_SHORTENER)
        $shortenersFound = [];
        foreach (self::SUSPICIOUS_SHORTENERS as $shortener) {
            if (stripos($htmlBody, $shortener) !== false) {
                $shortenersFound[] = $shortener;
            }
        }
        if ($shortenersFound !== []) {
            $linksScore -= 18;
            $globalDeductions += 18;
            $shortenerList = implode(', ', array_unique($shortenersFound));
            $flags[] = [
                'type' => 'link_shorteners',
                'severity' => 'high',
                'category' => 'Links',
                'message' => "Generic link shortener(s) detected: {$shortenerList}.",
                'tip' => 'Spammers abuse link shorteners to hide malicious URLs. Major filters penalize them heavily. Always use direct branded domain links.',
            ];
        }

        // Raw IP address in link hrefs
        if (preg_match('/href=["\']https?:\/\/\d{1,3}\.\d{1,3}\.\d{1,3}\.\d{1,3}/i', $htmlBody)) {
            $linksScore -= 30;
            $globalDeductions += 28;
            $flags[] = [
                'type' => 'raw_ip_link',
                'severity' => 'high',
                'category' => 'Links',
                'message' => 'Raw numeric IP address found in link destination URL.',
                'tip' => 'Using direct IP addresses in links is a classic phishing indicator and results in near-certain spam folder placement.',
            ];
        }

        // Phishing domain mismatch check (link text shows one domain, href points elsewhere)
        if (preg_match_all('/<a[^>]+href=["\']([^"\']+)["\'][^>]*>(.*?)<\/a>/is', $htmlBody, $anchorMatches, PREG_SET_ORDER)) {
            foreach ($anchorMatches as $match) {
                $href = $match[1];
                $anchorText = trim(strip_tags($match[2]));

                if (preg_match('/^(?:https?:\/\/)?([a-z0-9\-]+\.[a-z]{2,})/i', $anchorText, $textDomainMatch)) {
                    $claimedDomain = strtolower($textDomainMatch[1]);
                    $targetHost = strtolower((string) parse_url($href, PHP_URL_HOST));

                    if ($targetHost !== '' && ! str_contains($targetHost, $claimedDomain)) {
                        $linksScore -= 35;
                        $globalDeductions += 30;
                        $flags[] = [
                            'type' => 'phishing_link_mismatch',
                            'severity' => 'high',
                            'category' => 'Links',
                            'message' => "Potential phishing mismatch: link displays \"{$claimedDomain}\" but points to \"{$targetHost}\".",
                            'tip' => 'Mismatched display text and link target is the #1 indicator of email phishing and triggers immediate anti-abuse blocks.',
                        ];
                        break;
                    }
                }
            }
        }

        // Suspicious TLDs in links
        foreach (self::SUSPICIOUS_TLDS as $tld) {
            if (preg_match('/href=["\']https?:\/\/[^"\']*?'.preg_quote($tld, '/').'[\/"\']/i', $htmlBody)) {
                $linksScore -= 12;
                $globalDeductions += 12;
                $flags[] = [
                    'type' => 'suspicious_tld',
                    'severity' => 'medium',
                    'category' => 'Links',
                    'message' => "Link pointing to high-risk Top Level Domain ({$tld}).",
                    'tip' => 'Certain cheap TLDs carry poor IP reputation due to heavy botnet usage. Use trusted .com, .org, or country domains.',
                ];
                break;
            }
        }

        // =========================================================================
        // 5. ATTACHMENT FORENSICS
        // =========================================================================

        if ($attachments !== []) {
            $totalSize = 0;
            $hasDangerousExt = false;
            $dangerousFiles = [];

            foreach ($attachments as $att) {
                $filename = is_array($att) ? (string) ($att['name'] ?? '') : (string) $att;
                $size = is_array($att) ? (int) ($att['size'] ?? 0) : 0;
                $totalSize += $size;

                $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
                if (in_array($ext, self::PROHIBITED_EXTENSIONS, true)) {
                    $hasDangerousExt = true;
                    $dangerousFiles[] = $filename;
                }
            }

            if ($hasDangerousExt) {
                $attachmentsScore -= 40;
                $globalDeductions += 35;
                $fileList = implode(', ', $dangerousFiles);
                $flags[] = [
                    'type' => 'prohibited_attachment',
                    'severity' => 'high',
                    'category' => 'Attachments',
                    'message' => "Prohibited executable attachment detected: {$fileList}.",
                    'tip' => 'Gmail, Outlook, and Yahoo automatically reject emails containing executable attachments (.exe, .bat, .vbs, .js, .iso). Always link to files stored in cloud storage.',
                ];
            }

            if ($totalSize > 5 * 1024 * 1024) {
                $attachmentsScore -= 20;
                $globalDeductions += 20;
                $sizeMb = round($totalSize / (1024 * 1024), 1);
                $flags[] = [
                    'type' => 'bulk_attachment_size',
                    'severity' => 'high',
                    'category' => 'Attachments',
                    'message' => "Total attachment size is very large ({$sizeMb} MB).",
                    'tip' => 'Attachments over 5MB cause recipient mailbox-quota bounces and severe SMTP delivery delays. Host files externally and link them.',
                ];
            } else {
                $flags[] = [
                    'type' => 'attachment_advisory',
                    'severity' => 'info',
                    'category' => 'Attachments',
                    'message' => 'Marketing broadcast contains direct file attachments.',
                    'tip' => 'Marketing emails with file attachments suffer from lower open rates and higher spam suspicion compared to hosted links.',
                ];
            }
        }

        // =========================================================================
        // 6. OVERALL COMPOSITE SCORE & GRADE CALCULATION
        // =========================================================================

        $finalSubject = max(0, min(100, $subjectScore));
        $finalPreheader = max(0, min(100, $preheaderScore));
        $finalBody = max(0, min(100, $bodyScore));
        $finalLinks = max(0, min(100, $linksScore));
        $finalAttachments = max(0, min(100, $attachmentsScore));

        $finalScore = max(0, min(100, 100 - $globalDeductions));

        $grade = match (true) {
            $finalScore >= 90 => 'A',
            $finalScore >= 75 => 'B',
            $finalScore >= 60 => 'C',
            default => 'D',
        };

        $status = match ($grade) {
            'A' => 'Inbox Ready',
            'B' => 'Moderate Risk',
            'C' => 'High Risk',
            'D' => 'Critical Spam Risk',
        };

        // =========================================================================
        // 7. EMAIL PERSONA, ARCHETYPE & TONE CLASSIFIER
        // =========================================================================

        $archetype = $this->classifyArchetype($subject, $cleanBody, $wordCount, $uniqueBodyTriggers, $urgencyMatches);

        // =========================================================================
        // 8. SENDCHECKIT 17-FACTOR SUBJECT LINE INTELLIGENCE SUITE
        // =========================================================================

        $subjectIntelligence = $this->analyzeSubjectIntelligence($subject, $preheader, $subjectTriggers);

        return [
            'score' => $finalScore,
            'grade' => $grade,
            'status' => $status,
            'archetype' => $archetype,
            'subject_intelligence' => $subjectIntelligence,
            'flags' => $flags,
            'breakdown' => [
                'subject_score' => $finalSubject,
                'preheader_score' => $finalPreheader,
                'body_score' => $finalBody,
                'links_score' => $finalLinks,
                'attachments_score' => $finalAttachments,
            ],
        ];
    }

    /**
     * SendCheckIt 17-Factor Subject Line Intelligence Suite.
     *
     * @param  list<string>  $subjectTriggers
     * @return array{
     *     score: int,
     *     grade: 'A'|'B'|'C'|'D',
     *     length: array{characters: int, words: int, status: string, message: string},
     *     scannability: array{score: int, status: string, feedback: string},
     *     reading_grade: array{level: float, label: string},
     *     sentiment: array{type: string, label: string, badge: string},
     *     previews: array{mobile: string, mobile_truncated: bool, desktop: string, desktop_truncated: bool, full_envelope_mobile: string, full_envelope_desktop: string},
     *     boosters: array{has_numbers: bool, numbers_found: list<string>, has_question: bool, has_personalization: bool, has_emojis: bool, emoji_count: int, casing: string},
     *     checks: list<array{id: string, label: string, pass: bool, severity: 'good'|'warning'|'danger'|'info', message: string, tip: string}>
     * }
     */
    private function analyzeSubjectIntelligence(string $subject, string $preheader, array $subjectTriggers): array
    {
        $subject = trim($subject);
        $charCount = mb_strlen($subject);
        $words = preg_split('/\s+/', $subject, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $wordCount = count($words);

        // 1. Length metrics & guidance
        $lengthStatus = match (true) {
            $charCount === 0 => 'empty',
            $charCount < 20 => 'short',
            $charCount <= 60 => 'optimal',
            $charCount <= 85 => 'long',
            default => 'too_long',
        };

        $lengthMessage = match ($lengthStatus) {
            'empty' => 'Subject line is empty.',
            'short' => "Short subject line ({$charCount} chars). May lack context to intrigue readers.",
            'optimal' => "Optimal length ({$charCount} chars, {$wordCount} words). Fits in mobile and desktop displays without cutoff.",
            'long' => "Long subject line ({$charCount} chars). Truncated on mobile devices.",
            default => "Very long subject line ({$charCount} chars). Truncated on almost all email clients.",
        };

        // 2. Scannability
        $totalWordChars = 0;
        $syllableTotal = 0;
        foreach ($words as $w) {
            $cleanW = preg_replace('/[^a-zA-Z]/', '', $w) ?? '';
            $totalWordChars += mb_strlen($cleanW);
            if ($cleanW !== '') {
                $syllableTotal += $this->countSyllables($cleanW);
            }
        }
        $avgWordLen = $wordCount > 0 ? $totalWordChars / $wordCount : 0;

        $scannabilityScore = 95;
        if ($avgWordLen > 7.0) {
            $scannabilityScore -= 20;
        } elseif ($avgWordLen > 6.0) {
            $scannabilityScore -= 10;
        }
        if ($wordCount > 10) {
            $scannabilityScore -= 15;
        } elseif ($wordCount < 3) {
            $scannabilityScore -= 10;
        }
        $scannabilityScore = max(30, min(100, $scannabilityScore));

        $scannabilityStatus = match (true) {
            $scannabilityScore >= 80 => 'Fast & Scannable',
            $scannabilityScore >= 65 => 'Moderate Scan',
            default => 'Slow Scan',
        };

        $scannabilityFeedback = match ($scannabilityStatus) {
            'Fast & Scannable' => 'Quick and effortless to digest at a glance in a crowded inbox.',
            'Moderate Scan' => 'Readable, though slightly punchier phrasing would improve scan speed.',
            default => 'Complex words or long phrasing slows reader processing speed.',
        };

        // 3. Reading Grade Level (Flesch-Kincaid formula)
        $wordsForGrade = max(1, $wordCount);
        $fkGrade = 0.39 * $wordsForGrade + 11.8 * ($syllableTotal / $wordsForGrade) - 15.59;
        $readingGradeLevel = max(1.0, min(14.0, round($fkGrade, 1)));

        $readingGradeLabel = match (true) {
            $readingGradeLevel <= 5.0 => "Grade {$readingGradeLevel} (Very Easy / Elementary)",
            $readingGradeLevel <= 7.5 => "Grade {$readingGradeLevel} (Optimal Conversational Level)",
            $readingGradeLevel <= 9.5 => "Grade {$readingGradeLevel} (Standard Business Level)",
            default => "Grade {$readingGradeLevel} (Advanced / Academic)",
        };

        // 4. Sentiment Analysis
        $sentiment = $this->detectSentiment($subject);

        // 5. Previews (Mobile cutoff 38 chars, Desktop cutoff 65 chars)
        $isMobileTruncated = $charCount > 38;
        $mobilePreview = $isMobileTruncated ? mb_substr($subject, 0, 38).'…' : $subject;

        $isDesktopTruncated = $charCount > 65;
        $desktopPreview = $isDesktopTruncated ? mb_substr($subject, 0, 65).'…' : $subject;

        $cleanPreheader = trim($preheader);
        $preheaderMobile = $cleanPreheader !== '' ? ' – '.(mb_strlen($cleanPreheader) > 35 ? mb_substr($cleanPreheader, 0, 35).'…' : $cleanPreheader) : '';
        $preheaderDesktop = $cleanPreheader !== '' ? ' – '.(mb_strlen($cleanPreheader) > 60 ? mb_substr($cleanPreheader, 0, 60).'…' : $cleanPreheader) : '';

        // 6. Boosters
        preg_match_all('/(?:\b\d+(?:,\d+)*(?:\.\d+)?%?|\b\d+k\b|\b\d+x\b)/i', $subject, $numMatches);
        $numbersFound = array_values(array_unique($numMatches[0]));
        $hasNumbers = $numbersFound !== [];

        $hasQuestion = str_contains($subject, '?');

        $hasPersonalization = (bool) preg_match('/(\{\{\s*(?:first_name|name|contact\.[a-z_]+)\s*\}\}|\[(?:first_name|name|email)\]|%FIRSTNAME%)/i', $subject);

        preg_match_all('/[\x{1F600}-\x{1F64F}\x{1F300}-\x{1F5FF}\x{1F680}-\x{1F6FF}\x{2600}-\x{26FF}\x{2700}-\x{27BF}]/u', $subject, $emojis);
        $emojiCount = count($emojis[0]);
        $hasEmojis = $emojiCount > 0;

        $casingType = $this->detectCasing($subject, $words);

        // 7. SendCheckIt 17-Factor Discrete Checks
        $checks = [];

        // Check 1: Scannability
        $checks[] = [
            'id' => 'scannability',
            'label' => 'Scannability',
            'pass' => $scannabilityScore >= 70,
            'severity' => $scannabilityScore >= 70 ? 'good' : 'warning',
            'message' => "Scannability score: {$scannabilityScore}/100 ({$scannabilityStatus}).",
            'tip' => 'Readers spend only a fraction of a second scanning subject lines. Keep words punchy and direct.',
        ];

        // Check 2: Reading Grade Level
        $checks[] = [
            'id' => 'reading_grade',
            'label' => 'Reading Grade Level',
            'pass' => $readingGradeLevel <= 9.5,
            'severity' => $readingGradeLevel <= 9.5 ? 'good' : 'info',
            'message' => $readingGradeLabel,
            'tip' => 'Subject lines targeting 4th to 8th grade levels consistently drive higher open rates across diverse audiences.',
        ];

        // Check 3: Character Length
        $checks[] = [
            'id' => 'character_length',
            'label' => 'Character Length',
            'pass' => $charCount >= 20 && $charCount <= 65,
            'severity' => ($charCount >= 35 && $charCount <= 60) ? 'good' : 'warning',
            'message' => $lengthMessage,
            'tip' => 'The mobile sweet spot is 40–60 characters. This prevents critical details from being cut off.',
        ];

        // Check 4: Word Count
        $checks[] = [
            'id' => 'word_count',
            'label' => 'Word Count',
            'pass' => $wordCount >= 3 && $wordCount <= 9,
            'severity' => ($wordCount >= 4 && $wordCount <= 8) ? 'good' : 'warning',
            'message' => "Word count: {$wordCount} words.",
            'tip' => '4 to 8 words capture attention best without cluttering inbox views.',
        ];

        // Check 5: Mobile Viewport Truncation
        $checks[] = [
            'id' => 'mobile_preview',
            'label' => 'Mobile Display Preview',
            'pass' => ! $isMobileTruncated,
            'severity' => ! $isMobileTruncated ? 'good' : 'warning',
            'message' => ! $isMobileTruncated ? 'Fully visible on mobile screens without truncation.' : 'Truncated on mobile devices (e.g. iPhone Mail, Android).',
            'tip' => 'Put your strongest hook and keyword in the first 35 characters so mobile readers see it immediately.',
        ];

        // Check 6: Desktop Viewport Preview
        $checks[] = [
            'id' => 'desktop_preview',
            'label' => 'Desktop Display Preview',
            'pass' => ! $isDesktopTruncated,
            'severity' => ! $isDesktopTruncated ? 'good' : 'warning',
            'message' => ! $isDesktopTruncated ? 'Fully visible on desktop webmail & Outlook.' : 'Truncated on desktop clients around character 65.',
            'tip' => 'Keep total length under 65 characters to ensure complete visibility in Gmail & Outlook.',
        ];

        // Check 7: Sentiment & Emotion
        $checks[] = [
            'id' => 'sentiment',
            'label' => 'Sentiment & Emotion',
            'pass' => true,
            'severity' => 'good',
            'message' => "Tone detected: {$sentiment['label']}.",
            'tip' => 'Positive curiosity or milestone hooks generate higher click-to-open rates than dry announcements.',
        ];

        // Check 8: Inclusion of Numbers (+Open Rate Booster)
        $checks[] = [
            'id' => 'numbers_used',
            'label' => 'Numbers in Subject Line',
            'pass' => $hasNumbers,
            'severity' => $hasNumbers ? 'good' : 'info',
            'message' => $hasNumbers ? 'Numbers/metrics detected: "'.implode(', ', $numbersFound).'". (+Open Rate Catalyst)' : 'No numbers detected.',
            'tip' => 'Data shows subject lines with numbers (like "200,000", "7 tips", "10x") attract 15%+ more opens because the human brain gravitates to concrete data.',
        ];

        // Check 9: Question Reflex (+Curiosity Hook)
        $checks[] = [
            'id' => 'question_used',
            'label' => 'Curiosity Question',
            'pass' => $hasQuestion,
            'severity' => $hasQuestion ? 'good' : 'info',
            'message' => $hasQuestion ? 'Presents an engaging question. (+Cognitive curiosity reflex)' : 'Standard statement phrasing.',
            'tip' => 'Posing an intriguing question prompts recipients to open the email to find the answer.',
        ];

        // Check 10: Personalization Token
        $checks[] = [
            'id' => 'personalization',
            'label' => 'Personalization Token',
            'pass' => $hasPersonalization,
            'severity' => $hasPersonalization ? 'good' : 'info',
            'message' => $hasPersonalization ? 'Personalization merge tag detected.' : 'No recipient personalization tag.',
            'tip' => 'Using {{ first_name }} or personalized tags can boost open rates by up to 26%.',
        ];

        // Check 11: Capitalization Mechanics
        $checks[] = [
            'id' => 'capitalization',
            'label' => 'Capitalization Mechanics',
            'pass' => $casingType !== 'All Uppercase (SHOUTING)',
            'severity' => $casingType === 'All Uppercase (SHOUTING)' ? 'danger' : 'good',
            'message' => "Capitalization style: {$casingType}.",
            'tip' => 'Avoid SHOUTING in all caps. Title Case or Sentence Case appears professional and authentic.',
        ];

        // Check 12: Trailing Period Check
        $hasTrailingPeriod = str_ends_with($subject, '.');
        $checks[] = [
            'id' => 'trailing_period',
            'label' => 'Trailing Period',
            'pass' => ! $hasTrailingPeriod,
            'severity' => $hasTrailingPeriod ? 'warning' : 'good',
            'message' => $hasTrailingPeriod ? 'Trailing period detected at end of subject line.' : 'No trailing period.',
            'tip' => 'Trailing periods make subject lines look overly abrupt or blunt. Removing the final period improves open rates.',
        ];

        // Check 13: Exclamation Marks
        $exclCount = substr_count($subject, '!');
        $checks[] = [
            'id' => 'exclamation_marks',
            'label' => 'Exclamation Marks',
            'pass' => $exclCount <= 1,
            'severity' => $exclCount > 1 ? 'warning' : 'good',
            'message' => $exclCount > 1 ? "Multiple exclamation marks detected ({$exclCount})." : 'Controlled punctuation.',
            'tip' => 'Exclamation points can feel like high-pressure sales shouting. Limit to 1 or omit.',
        ];

        // Check 14: Emojis
        $checks[] = [
            'id' => 'emojis',
            'label' => 'Visual Emojis',
            'pass' => $emojiCount <= 2,
            'severity' => $emojiCount > 2 ? 'warning' : 'good',
            'message' => "Emoji count: {$emojiCount}.",
            'tip' => '1 relevant emoji can increase visual pop in mobile lists; 3+ emojis triggers spam heuristics.',
        ];

        // Check 15: Dedicated "Free" Check
        $hasFreeWord = (bool) preg_match('/\bfree\b/i', $subject);
        $checks[] = [
            'id' => 'free_keyword',
            'label' => 'Presence of "Free"',
            'pass' => ! $hasFreeWord,
            'severity' => $hasFreeWord ? 'danger' : 'good',
            'message' => $hasFreeWord ? 'Contains promotional trigger word "Free".' : 'Clean of promotional "Free" keyword.',
            'tip' => 'Standalone "Free" in subject lines heavily biases algorithms towards the Spam or Promotions folder.',
        ];

        // Check 16: Spam Trigger Dictionary
        $checks[] = [
            'id' => 'spam_triggers',
            'label' => 'Spam Trigger Words',
            'pass' => $subjectTriggers === [],
            'severity' => $subjectTriggers !== [] ? 'danger' : 'good',
            'message' => $subjectTriggers !== [] ? 'High-risk triggers: "'.implode('", "', $subjectTriggers).'".' : 'Zero spam keywords detected in subject.',
            'tip' => 'Keep subject lines focused on authentic value rather than exaggerated marketing claims.',
        ];

        // Check 17: Deceptive Prefix
        $hasDeceptivePrefix = (bool) preg_match('/^(?:re|fwd|fw|aw|réf):\s*/i', $subject);
        $checks[] = [
            'id' => 'deceptive_prefix',
            'label' => 'Deceptive Reply/Forward Prefix',
            'pass' => ! $hasDeceptivePrefix,
            'severity' => $hasDeceptivePrefix ? 'danger' : 'good',
            'message' => $hasDeceptivePrefix ? 'Deceptive prefix detected ("Re:" or "Fwd:").' : 'Legitimate broadcast subject format.',
            'tip' => 'Faking a reply chain violates CAN-SPAM and results in swift domain blacklisting.',
        ];

        // 8. Composite Subject Performance Score
        $score = 100;
        if ($hasDeceptivePrefix) {
            $score -= 30;
        }
        if ($casingType === 'All Uppercase (SHOUTING)') {
            $score -= 25;
        }
        if ($hasFreeWord) {
            $score -= 20;
        }
        if ($subjectTriggers !== []) {
            $score -= min(25, count($subjectTriggers) * 12);
        }
        if ($hasTrailingPeriod) {
            $score -= 5;
        }
        if ($exclCount > 1) {
            $score -= 8;
        }
        if ($emojiCount > 2) {
            $score -= 10;
        }
        if ($charCount > 85) {
            $score -= 10;
        } elseif ($charCount < 20 && $charCount > 0) {
            $score -= 6;
        }
        if ($scannabilityScore < 70) {
            $score -= 8;
        }

        // Positive Boosters
        if ($hasNumbers) {
            $score += 5;
        }
        if ($hasPersonalization) {
            $score += 4;
        }
        if ($hasQuestion) {
            $score += 3;
        }
        if ($sentiment['type'] === 'curiosity' || $sentiment['type'] === 'positive') {
            $score += 4;
        }

        $subjScore = max(10, min(100, $score));

        $subjGrade = match (true) {
            $subjScore >= 90 => 'A',
            $subjScore >= 75 => 'B',
            $subjScore >= 60 => 'C',
            default => 'D',
        };

        return [
            'score' => $subjScore,
            'grade' => $subjGrade,
            'length' => [
                'characters' => $charCount,
                'words' => $wordCount,
                'status' => $lengthStatus,
                'message' => $lengthMessage,
            ],
            'scannability' => [
                'score' => $scannabilityScore,
                'status' => $scannabilityStatus,
                'feedback' => $scannabilityFeedback,
            ],
            'reading_grade' => [
                'level' => $readingGradeLevel,
                'label' => $readingGradeLabel,
            ],
            'sentiment' => $sentiment,
            'previews' => [
                'mobile' => $mobilePreview,
                'mobile_truncated' => $isMobileTruncated,
                'desktop' => $desktopPreview,
                'desktop_truncated' => $isDesktopTruncated,
                'full_envelope_mobile' => $mobilePreview.$preheaderMobile,
                'full_envelope_desktop' => $desktopPreview.$preheaderDesktop,
            ],
            'boosters' => [
                'has_numbers' => $hasNumbers,
                'numbers_found' => $numbersFound,
                'has_question' => $hasQuestion,
                'has_personalization' => $hasPersonalization,
                'has_emojis' => $hasEmojis,
                'emoji_count' => $emojiCount,
                'casing' => $casingType,
            ],
            'checks' => $checks,
        ];
    }

    /**
     * Detect emotional valence and open-rate psychological triggers.
     *
     * @return array{type: 'positive'|'curiosity'|'urgent'|'neutral', label: string, badge: string}
     */
    private function detectSentiment(string $subject): array
    {
        $lower = mb_strtolower($subject);

        foreach (self::SENTIMENT_POSITIVE as $word) {
            if (preg_match('/\b'.preg_quote($word, '/').'\b/i', $lower)) {
                return [
                    'type' => 'positive',
                    'label' => 'Positive & Inspiring (+High Engagement)',
                    'badge' => '🌟 Positive Tone',
                ];
            }
        }

        foreach (self::SENTIMENT_CURIOSITY as $word) {
            if (preg_match('/\b'.preg_quote($word, '/').'\b/i', $lower)) {
                return [
                    'type' => 'curiosity',
                    'label' => 'Curiosity & Intrigue (+High Open Rate)',
                    'badge' => '🔍 Curiosity Hook',
                ];
            }
        }

        foreach (self::SENTIMENT_URGENCY_WORDS as $word) {
            if (preg_match('/\b'.preg_quote($word, '/').'\b/i', $lower)) {
                return [
                    'type' => 'urgent',
                    'label' => 'Urgent & Problem-Centric',
                    'badge' => '⚡ Urgent Tone',
                ];
            }
        }

        return [
            'type' => 'neutral',
            'label' => 'Direct & Informational',
            'badge' => '📋 Informational',
        ];
    }

    /**
     * Detect subject casing formatting.
     *
     * @param  list<string>  $words
     */
    private function detectCasing(string $subject, array $words): string
    {
        $lettersOnly = preg_replace('/[^a-zA-Z]/', '', $subject) ?? '';
        if (mb_strlen($lettersOnly) > 4 && $lettersOnly === mb_strtoupper($lettersOnly)) {
            return 'All Uppercase (SHOUTING)';
        }

        if (mb_strlen($lettersOnly) > 4 && $lettersOnly === mb_strtolower($lettersOnly)) {
            return 'All Lowercase (Casual)';
        }

        $capitalizedCount = 0;
        $totalCheckWords = 0;
        foreach ($words as $word) {
            $clean = preg_replace('/[^a-zA-Z]/', '', $word) ?? '';
            if (mb_strlen($clean) > 2) {
                $totalCheckWords++;
                if (ctype_upper($clean[0])) {
                    $capitalizedCount++;
                }
            }
        }

        if ($totalCheckWords > 1 && ($capitalizedCount / $totalCheckWords) >= 0.7) {
            return 'Title Case (Professional)';
        }

        return 'Sentence Case (Conversational)';
    }

    /**
     * Syllable counting engine for Flesch-Kincaid readability formula.
     */
    private function countSyllables(string $word): int
    {
        $clean = strtolower(trim($word));
        $clean = preg_replace('/[^a-z]/', '', $clean) ?? '';
        if ($clean === '' || strlen($clean) <= 3) {
            return 1;
        }

        $clean = preg_replace('/(?:[^laeiouy]|ed|es|e)$/', '', $clean) ?? $clean;
        preg_match_all('/[aeiouy]{1,2}/', $clean, $matches);
        $count = count($matches[0]);

        return max(1, $count);
    }

    /**
     * Classifies the email archetype, tone of voice, reading ease, and predicted inbox placement.
     *
     * @param  list<string>  $bodyTriggers
     * @param  list<string>  $urgencyMatches
     * @return array{
     *     type: string,
     *     label: string,
     *     badge: string,
     *     tone: string,
     *     inbox_placement: string,
     *     read_time: string,
     *     word_count: int,
     *     reading_ease: string
     * }
     */
    private function classifyArchetype(
        string $subject,
        string $cleanBody,
        int $wordCount,
        array $bodyTriggers,
        array $urgencyMatches,
    ): array {
        $lowerSubject = mb_strtolower($subject);
        $lowerBody = mb_strtolower($cleanBody);

        // Signal counts
        $promoSignals = count($bodyTriggers) + (preg_match('/\b(sale|discount|coupon|offer|off|deals|shop|buy)\b/i', $lowerSubject.' '.$lowerBody) ? 2 : 0);
        $urgencySignals = count($urgencyMatches) + (preg_match('/\b(urgent|today only|last call|hurry|final hours)\b/i', $lowerSubject) ? 2 : 0);

        // Transactional / Official signals
        $officialMatches = preg_match_all('/\b(invoice|receipt|order #|statement|security alert|password reset|verify your|privacy policy|terms of service|billing update)\b/i', $lowerSubject.' '.$lowerBody);

        // Conversational / Personal 1-to-1 signals
        $firstPersonCount = preg_match_all('/\b(i|i\'m|my|me|we|our|talk soon|cheers|best regards|sincerely)\b/i', $lowerBody);
        $questionCount = substr_count($cleanBody, '?');

        // Reading stats
        $minutes = max(1, (int) ceil($wordCount / 200));
        $readTime = $wordCount < 60 ? '< 1 min read' : "{$minutes} min read";

        // Reading ease estimation
        $readingEase = match (true) {
            $wordCount < 80 => 'Very Quick & Skimmable',
            $wordCount < 250 => 'Conversational & Easy',
            $wordCount < 500 => 'Standard Digest',
            default => 'Detailed Long-Form',
        };

        // Determine Archetype
        if ($officialMatches > 0 && $promoSignals === 0) {
            return [
                'type' => 'official',
                'label' => 'Official / Transactional',
                'badge' => '🏛️ Official Notice',
                'tone' => 'Formal & Professional',
                'inbox_placement' => 'Primary Inbox / Updates',
                'read_time' => $readTime,
                'word_count' => $wordCount,
                'reading_ease' => $readingEase,
            ];
        }

        if ($urgencySignals >= 2) {
            return [
                'type' => 'urgent',
                'label' => 'Urgent / High-Pressure',
                'badge' => '🚨 Urgent / Countdown',
                'tone' => 'High-Pressure & Urgent',
                'inbox_placement' => 'Promotions Tab (At Risk of Spam)',
                'read_time' => $readTime,
                'word_count' => $wordCount,
                'reading_ease' => $readingEase,
            ];
        }

        if ($promoSignals >= 3) {
            return [
                'type' => 'hard_sell',
                'label' => 'Hard Sell / Direct Marketing',
                'badge' => '📢 Direct Sales Offer',
                'tone' => 'Promotional & Sales-Driven',
                'inbox_placement' => 'Promotions Tab',
                'read_time' => $readTime,
                'word_count' => $wordCount,
                'reading_ease' => $readingEase,
            ];
        }

        if ($promoSignals > 0) {
            return [
                'type' => 'promotional',
                'label' => 'Promotional / Special Offer',
                'badge' => '🛍️ Special Offer',
                'tone' => 'Promotional & Persuasive',
                'inbox_placement' => 'Promotions Tab',
                'read_time' => $readTime,
                'word_count' => $wordCount,
                'reading_ease' => $readingEase,
            ];
        }

        if ($wordCount > 250) {
            return [
                'type' => 'newsletter',
                'label' => 'Newsletter / Editorial',
                'badge' => '📰 Newsletter / Digest',
                'tone' => 'Informative & Educational',
                'inbox_placement' => 'Primary Inbox / Newsletters',
                'read_time' => $readTime,
                'word_count' => $wordCount,
                'reading_ease' => $readingEase,
            ];
        }

        if ($firstPersonCount >= 2 || $questionCount >= 1) {
            return [
                'type' => 'conversational',
                'label' => 'Genuine / Conversational',
                'badge' => '💬 Genuine & Friendly',
                'tone' => 'Friendly & Authentic (1-to-1 Feel)',
                'inbox_placement' => 'Primary Inbox (High Likelihood)',
                'read_time' => $readTime,
                'word_count' => $wordCount,
                'reading_ease' => $readingEase,
            ];
        }

        return [
            'type' => 'general',
            'label' => 'General Announcement',
            'badge' => '✉️ Announcement',
            'tone' => 'Neutral & Direct',
            'inbox_placement' => 'Primary Inbox',
            'read_time' => $readTime,
            'word_count' => $wordCount,
            'reading_ease' => $readingEase,
        ];
    }

    /**
     * Extract triggered keywords/phrases using boundary-aware regex matching.
     *
     * @param  list<string>  $lexicon
     * @return list<string>
     */
    private function extractTriggers(string $text, array $lexicon): array
    {
        if (trim($text) === '') {
            return [];
        }

        $detected = [];

        foreach ($lexicon as $trigger) {
            $pattern = '/\b'.preg_quote($trigger, '/').'\b/i';
            if (preg_match($pattern, $text)) {
                $detected[] = $trigger;
            }
        }

        return array_values(array_unique($detected));
    }
}
