<?php

use App\Services\SpamScoreAnalyzer;

it('grades a clean, professional email with a high deliverability score', function (): void {
    $analyzer = new SpamScoreAnalyzer;

    $result = $analyzer->analyze(
        subject: 'Weekly Product Updates & Community Highlights',
        htmlBody: '<p>Hello friend, welcome to our weekly digest. Read our latest <a href="https://example.com/guide">guide here</a>. To opt out, click <a href="/unsubscribe">here</a>.</p>',
        preheader: 'Discover the latest releases and tutorials from this week.',
    );

    expect($result['score'])->toBeGreaterThanOrEqual(90)
        ->and($result['grade'])->toBe('A')
        ->and($result['status'])->toBe('Inbox Ready')
        ->and($result['archetype']['type'])->toBeIn(['conversational', 'newsletter', 'general']);
});

it('penalizes the word "Free" in subject line and drops grade below A', function (): void {
    $analyzer = new SpamScoreAnalyzer;

    $result = $analyzer->analyze(
        subject: 'Download your free marketing guide',
        htmlBody: '<p>Here is your complementary guide for this month. <a href="/unsubscribe">Unsubscribe</a></p>',
        preheader: 'Get the guide you requested directly in your inbox.',
    );

    // Subject has "free" — must not be Grade A
    expect($result['score'])->toBeLessThan(90)
        ->and($result['grade'])->not->toBe('A')
        ->and($result['grade'])->toBe('B')
        ->and($result['status'])->toBe('Moderate Risk');

    $messages = collect($result['flags'])->pluck('message')->implode(' ');
    expect($messages)->toContain('promotional trigger detected in subject')
        ->and($messages)->toContain('free');
});

it('penalizes capitalized "FREE" in subject with compound deduction', function (): void {
    $analyzer = new SpamScoreAnalyzer;

    $result = $analyzer->analyze(
        subject: 'Get your FREE ticket now',
        htmlBody: '<p>Event passes are available for community members. <a href="/unsubscribe">Unsubscribe</a></p>',
        preheader: 'Tickets are now ready for claim.',
    );

    expect($result['score'])->toBeLessThanOrEqual(75)
        ->and($result['grade'])->toBeIn(['B', 'C']);

    $messages = collect($result['flags'])->pluck('message')->implode(' ');
    expect($messages)->toContain('FREE');
});

it('evaluates preheader duplication and promotional triggers', function (): void {
    $analyzer = new SpamScoreAnalyzer;

    $result = $analyzer->analyze(
        subject: 'Special announcement for customers',
        htmlBody: '<p>Here are details. <a href="/unsubscribe">Unsubscribe</a></p>',
        preheader: 'Special announcement for customers', // Duplicate!
    );

    $types = collect($result['flags'])->pluck('type')->all();
    expect($types)->toContain('preheader_duplicate');

    // Preheader with promotional buzzword
    $resultPromoPreheader = $analyzer->analyze(
        subject: 'Monthly Newsletter',
        htmlBody: '<p>Here are details. <a href="/unsubscribe">Unsubscribe</a></p>',
        preheader: 'Claim your 100% free bonus today',
    );

    $typesPromo = collect($resultPromoPreheader['flags'])->pluck('type')->all();
    expect($typesPromo)->toContain('preheader_spam_trigger');
});

it('detects deceptive reply prefixes like Re: or Fwd:', function (): void {
    $analyzer = new SpamScoreAnalyzer;

    $result = $analyzer->analyze(
        subject: 'Re: Follow up on our meeting',
        htmlBody: '<p>Hi there, just following up. <a href="/unsubscribe">Unsubscribe</a></p>',
    );

    expect($result['score'])->toBeLessThanOrEqual(80);
    $messages = collect($result['flags'])->pluck('message')->implode(' ');
    expect($messages)->toContain('Deceptive prefix');
});

it('detects hidden text and missing unsubscribe compliance in body', function (): void {
    $analyzer = new SpamScoreAnalyzer;

    $result = $analyzer->analyze(
        subject: 'Exclusive Update',
        htmlBody: '<p>Normal text.</p><p style="display:none;">hidden spam keywords for ranking</p>',
    );

    $types = collect($result['flags'])->pluck('type')->all();
    expect($types)->toContain('hidden_text_css')
        ->and($types)->toContain('missing_unsubscribe');
});

it('detects phishing domain mismatch in links', function (): void {
    $analyzer = new SpamScoreAnalyzer;

    $result = $analyzer->analyze(
        subject: 'Account security notification',
        htmlBody: '<p>Please verify your account at <a href="https://scam-domain.com/login">https://paypal.com/login</a></p><a href="/unsubscribe">Unsubscribe</a>',
    );

    $types = collect($result['flags'])->pluck('type')->all();
    expect($types)->toContain('phishing_link_mismatch');
});

it('detects prohibited executable attachments and large files', function (): void {
    $analyzer = new SpamScoreAnalyzer;

    $result = $analyzer->analyze(
        subject: 'Your invoice attachment',
        htmlBody: '<p>Please find attached invoice. <a href="/unsubscribe">Unsubscribe</a></p>',
        preheader: 'Invoice details attached.',
        attachments: [
            ['name' => 'invoice_document.exe', 'size' => 1024 * 1024],
        ],
    );

    $types = collect($result['flags'])->pluck('type')->all();
    expect($types)->toContain('prohibited_attachment');
    expect($result['breakdown']['attachments_score'])->toBeLessThan(70);
});

it('classifies email archetypes and tones accurately', function (): void {
    $analyzer = new SpamScoreAnalyzer;

    // 1. Promotional Offer
    $promo = $analyzer->analyze(
        subject: 'Huge Summer Clearance - 50% Off Everything',
        htmlBody: '<p>Shop our clearance sale with discount code SUMMER50. Order now! <a href="/unsubscribe">Unsubscribe</a></p>',
    );
    expect($promo['archetype']['type'])->toBeIn(['promotional', 'hard_sell'])
        ->and($promo['archetype']['inbox_placement'])->toContain('Promotions');

    // 2. Conversational / Personal
    $personal = $analyzer->analyze(
        subject: 'Quick question regarding your project',
        htmlBody: '<p>Hey Alex, I was wondering if you had a moment to review our notes? Let me know what you think. Cheers! <a href="/unsubscribe">Unsubscribe</a></p>',
    );
    expect($personal['archetype']['type'])->toBe('conversational')
        ->and($personal['archetype']['badge'])->toContain('Genuine');

    // 3. Official / Transactional
    $official = $analyzer->analyze(
        subject: 'Your invoice #INV-9842 has been generated',
        htmlBody: '<p>Thank you for your business. Your monthly billing statement and receipt is available.</p>',
    );
    expect($official['archetype']['type'])->toBe('official')
        ->and($official['archetype']['tone'])->toContain('Formal');
});

it('detects generic link shorteners like bit.ly in body content', function (): void {
    $analyzer = new SpamScoreAnalyzer;

    $result = $analyzer->analyze(
        subject: 'Announcing our new feature launch',
        htmlBody: '<p>Read the announcement at <a href="https://bit.ly/feature-launch">this link</a> <a href="/unsubscribe">Unsubscribe</a></p>',
    );

    $types = collect($result['flags'])->pluck('type')->all();
    expect($types)->toContain('link_shorteners');
});

it('detects raw numeric IP address links', function (): void {
    $analyzer = new SpamScoreAnalyzer;

    $result = $analyzer->analyze(
        subject: 'Server notification alert',
        htmlBody: '<p>Log in at <a href="http://192.168.1.100/login">dashboard</a> <a href="/unsubscribe">Unsubscribe</a></p>',
    );

    expect($result['score'])->toBeLessThan(75);
    $types = collect($result['flags'])->pluck('type')->all();
    expect($types)->toContain('raw_ip_link');
});

it('evaluates SendCheckIt subject line intelligence for 200,000 Customer Conversations Later', function (): void {
    $analyzer = new SpamScoreAnalyzer;

    $result = $analyzer->analyze(
        subject: '200,000 Customer Conversations Later',
        htmlBody: '<p>Here is what we learned after 200k support chats. <a href="/unsubscribe">Unsubscribe</a></p>',
        preheader: 'The 5 surprising patterns we uncovered.',
    );

    $subj = $result['subject_intelligence'];

    expect($subj['score'])->toBeGreaterThanOrEqual(90)
        ->and($subj['grade'])->toBe('A')
        ->and($subj['length']['characters'])->toBe(36)
        ->and($subj['length']['words'])->toBe(4)
        ->and($subj['boosters']['has_numbers'])->toBeTrue()
        ->and($subj['boosters']['numbers_found'])->toContain('200,000')
        ->and($subj['boosters']['casing'])->toBe('Title Case (Professional)')
        ->and($subj['previews']['mobile_truncated'])->toBeFalse()
        ->and($subj['previews']['desktop_truncated'])->toBeFalse()
        ->and($subj['scannability']['status'])->toBe('Fast & Scannable')
        ->and(count($subj['checks']))->toBe(17);

    $checkIds = collect($subj['checks'])->pluck('id')->all();
    expect($checkIds)->toContain('scannability')
        ->and($checkIds)->toContain('reading_grade')
        ->and($checkIds)->toContain('numbers_used')
        ->and($checkIds)->toContain('trailing_period')
        ->and($checkIds)->toContain('free_keyword');
});

it('detects subject line trailing periods, questions, and personalization merge tags', function (): void {
    $analyzer = new SpamScoreAnalyzer;

    // 1. Trailing period warning
    $resultPeriod = $analyzer->analyze(
        subject: 'Your weekly marketing digest.',
        htmlBody: '<p>Content <a href="/unsubscribe">Unsubscribe</a></p>',
    );
    $trailingCheck = collect($resultPeriod['subject_intelligence']['checks'])->firstWhere('id', 'trailing_period');
    expect($trailingCheck['pass'])->toBeFalse()
        ->and($trailingCheck['severity'])->toBe('warning');

    // 2. Question and Personalization
    $resultQuestion = $analyzer->analyze(
        subject: 'Did you see this, {{ first_name }}?',
        htmlBody: '<p>Content <a href="/unsubscribe">Unsubscribe</a></p>',
    );
    $questionCheck = collect($resultQuestion['subject_intelligence']['checks'])->firstWhere('id', 'question_used');
    $personalizationCheck = collect($resultQuestion['subject_intelligence']['checks'])->firstWhere('id', 'personalization');

    expect($questionCheck['pass'])->toBeTrue()
        ->and($resultQuestion['subject_intelligence']['boosters']['has_question'])->toBeTrue()
        ->and($personalizationCheck['pass'])->toBeTrue()
        ->and($resultQuestion['subject_intelligence']['boosters']['has_personalization'])->toBeTrue();
});

it('evaluates mobile and desktop preview truncation thresholds', function (): void {
    $analyzer = new SpamScoreAnalyzer;

    // Long subject: 78 chars (truncated on mobile at 38, visible on desktop until 65)
    $longSubj = 'This is an exceptionally long email subject line designed to verify truncation behavior in mobile apps';
    $result = $analyzer->analyze(
        subject: $longSubj,
        htmlBody: '<p>Body <a href="/unsubscribe">Unsubscribe</a></p>',
    );

    $previews = $result['subject_intelligence']['previews'];
    expect($previews['mobile_truncated'])->toBeTrue()
        ->and($previews['desktop_truncated'])->toBeTrue()
        ->and($previews['mobile'])->toEndWith('…')
        ->and($previews['desktop'])->toEndWith('…');
});
