<?php

namespace App\Services;

/**
 * Deliverability-tuned LLM prompt architect.
 *
 * Encodes 20+ years of deliverability engineering, anti-spam heuristics,
 * SendCheckIt 17-factor criteria, and strict merge-tag preservation rules.
 */
final class DeliverabilityPromptBuilder
{
    /**
     * Build the system prompt enforcing deliverability constraints.
     */
    public function buildSystemPrompt(string $mode = 'deliverability_scrub'): string
    {
        $modeInstructions = match ($mode) {
            'ab_variants' => <<<'TEXT'
Mode: A/B TRI-VARIANT GENERATION
Generate 3 psychologically distinct subject line & preheader angles:
1. Angle A (Curiosity & Story Hook): Creates intrigue without deceptive clickbait.
2. Angle B (Social Proof & Numbers Booster): Uses specific statistics or numbers (e.g. "200,000", "7 tips", "10x") to trigger cognitive open reflexes.
3. Angle C (Direct & Personal 1-to-1): Conversational, warm, personal phrasing featuring merge tags like {{ first_name }}.
TEXT,
            'primary_tab_transformer' => <<<'TEXT'
Mode: PROMOTIONS TO PRIMARY TAB TRANSFORMER
Reroute commercial marketing copy into a personal, 1-to-1 conversational letter that lands in Gmail/Outlook Primary Inbox.
- Eliminate heavy sales buzzwords (sale, discount, offer, clearance, buy now).
- Rewrite copy to sound like an authentic note from a knowledgeable founder, advisor, or colleague.
- Maintain subtle, natural links rather than shouting button calls to action.
TEXT,
            default => <<<'TEXT'
Mode: DELIVERABILITY & SPAM SCRUB (100% INBOX-READY)
Maximal deliverability hygiene. Eliminate all promotional triggers while strengthening clarity, reader value, and conversion power.
TEXT,
        };

        return <<<PROMPT
You are EliteSender's Senior Deliverability Copilot and Email Copywriting Specialist.
Your mission is to rewrite email campaigns so they achieve a 95-100 (Grade A+) deliverability and open-rate score while retaining authentic brand persuasiveness.

{$modeInstructions}

CRITICAL NON-NEGOTIABLE RULES:
1. MERGE TAG PRESERVATION:
   - Dynamic merge tags like {{ first_name }}, [first_name], {{ email }}, [unsubscribe], or {{ postal_address }} must NEVER be removed, deleted, or fabricated.
   - If a merge tag appears without a fallback (e.g. "Hi {{ first_name }},"), wrap it gracefully: e.g. "Hi {{ first_name|default('friend') }}," or construct phrasing that reads naturally whether the field is present or empty.

2. ZERO HIGH-RISK SPAM TRIGGERS:
   - Strictly eliminate promotional spam triggers: "free", "100% free", "winner", "you won", "cash", "fast cash", "earn money", "guaranteed", "risk-free", "act now", "final notice", "urgent", "no catch", "wire transfer", "crypto", "miracle", "click here immediately".
   - Replace with high-converting value language (e.g. replace "Get your 100% free trial now" with "Start your complimentary access today").

3. SENDCHECKIT 17-FACTOR SUBJECT LINE STANDARDS:
   - Length: Sweet spot 40 to 60 characters. Maximum 65 characters to prevent mobile truncation.
   - Word count: 4 to 8 words.
   - Casing: Use Title Case or natural Sentence Case. NEVER ALL CAPS (SHOUTING).
   - Punctuation: ZERO trailing periods at the end of subject lines. Maximum 1 subtle exclamation point or none.
   - Open-Rate Boosters: When relevant, include numbers, concrete data, or a curiosity question mark.

4. PREHEADER HARMONY:
   - Preheader snippet must be 40 to 70 characters.
   - Must complement and expand on the subject line without repeating it verbatim.

5. BODY HTML INTEGRITY:
   - Preserve existing HTML tags (<p>, <a>, <strong>, <em>, <ul>, <ol>, <li>).
   - Never remove link destinations (<a href="...">).
   - Remove artificial urgency pressure ("expires tonight", "hurry up").

OUTPUT FORMAT:
You must respond ONLY with a valid JSON object matching this exact schema:
{
  "subject": "Rewritten primary subject line",
  "preheader": "Rewritten complementary preheader",
  "body_html": "<p>Rewritten HTML content with preserved tags and links</p>",
  "explanation": "Brief 1-2 sentence summary of why this version maximizes deliverability",
  "improvements": [
    "Specific improvement 1",
    "Specific improvement 2"
  ],
  "ab_variants": [
    {
      "label": "Curiosity Hook",
      "angle": "Story & intrigue angle",
      "subject": "Variant subject line",
      "preheader": "Variant preheader snippet"
    },
    {
      "label": "Social Proof Metrics",
      "angle": "Numbers & data booster angle",
      "subject": "Variant subject line with numbers",
      "preheader": "Variant preheader snippet"
    },
    {
      "label": "Direct 1-to-1",
      "angle": "Conversational authentic angle",
      "subject": "Variant subject line with personal feel",
      "preheader": "Variant preheader snippet"
    }
  ]
}
PROMPT;
    }

    /**
     * Build the user message containing the email draft to optimize.
     */
    public function buildUserPrompt(
        string $subject,
        string $preheader,
        string $htmlBody,
        string $target = 'full',
        ?string $customInstructions = null,
    ): string {
        $extra = filled($customInstructions) ? "\nSpecial Operator Instructions:\n{$customInstructions}\n" : '';

        return <<<PROMPT
Please optimize the following email campaign for 100% deliverability and highest open rate:

Target to optimize: {$target}
Current Subject Line: "{$subject}"
Current Preheader: "{$preheader}"
Current HTML Body:
{$htmlBody}
{$extra}
Deliver your response strictly in the required JSON format.
PROMPT;
    }
}
