<?php

namespace App\Support;

/**
 * Single source of truth for built-in campaign starter templates.
 *
 * Each template is crafted for high deliverability, SPF/DKIM compliance,
 * responsive mobile rendering, and conversion across diverse industries.
 */
final class EmailTemplates
{
    /**
     * @return array<int, array{
     *     id: string,
     *     name: string,
     *     category: string,
     *     category_label: string,
     *     subject: string,
     *     preheader: string,
     *     description: string,
     *     body_html: string
     * }>
     */
    public static function all(): array
    {
        return [
            [
                'id' => 'b2b_cold_outreach',
                'name' => 'B2B Conversational Spear',
                'category' => 'outreach',
                'category_label' => 'B2B & Outreach',
                'subject' => 'Quick question regarding deliverability, [Name]',
                'preheader' => 'Saw your recent updates and had an idea for your team.',
                'description' => 'Plain-text conversational format engineered to land directly in the Gmail Primary inbox with zero spam triggers.',
                'body_html' => '<p>Hi [Name],</p><p>I noticed your team has been scaling up outbound campaigns recently and wanted to share a quick observation.</p><p>Most teams we speak with find that after crossing 20,000 monthly sends, their open rates quietly drop by 15–25% due to shared IP pool contamination on legacy tools.</p><p>We recently helped a similar team switch to dedicated, isolated SMTP pools with automated bounce classification — their inbox placement rebounded to 98.4% within two weeks.</p><p>Would you be open to a brief 7-minute conversation this Thursday to see if the same approach fits your setup?</p><p>Best regards,<br><strong>Your Name</strong><br>Founder &amp; Deliverability Lead</p><p style="font-size: 11px; color: #94a3b8; margin-top: 32px; border-top: 1px solid #e2e8f0; padding-top: 16px;">You received this email because you are subscribed to our updates. To stop receiving these emails, you can <a href="[unsubscribe]" style="color: #64748b; text-decoration: underline;">unsubscribe here</a>.</p>',
            ],
            [
                'id' => 'saas_product_launch',
                'name' => 'Feature Spotlight & Changelog',
                'category' => 'saas',
                'category_label' => 'SaaS & Product',
                'subject' => 'Introducing our new release: built for faster delivery',
                'preheader' => 'Explore the latest upgrades designed to save your team hours every week.',
                'description' => 'Clean product announcement with feature highlights, changelog bullet points, and an action-oriented CTA.',
                'body_html' => '<h2>Something big just shipped 🚀</h2><p>Hi [Name],</p><p>Over the past month, we have been working closely with our community to solve our most requested workflow friction: making broadcast scheduling and deliverability auditing instantaneous.</p><h3>What is new in this release:</h3><ul><li><strong>Real-time Spam Forensics:</strong> Grade A+ checks analyze your copy and links before you hit send.</li><li><strong>Multi-Relay Auto Balancing:</strong> Distribute send volume evenly across your pool to stay safely below ISP limits.</li><li><strong>Instant CSV Hygiene:</strong> Automated filtering scrubs syntax defects and duplicates before processing.</li></ul><p style="margin: 24px 0;"><a href="https://example.com/app" style="background-color: #4f46e5; color: #ffffff; padding: 12px 24px; border-radius: 8px; text-decoration: none; font-weight: 600; display: inline-block;">Try the New Release &rarr;</a></p><p>Give it a spin and let us know what you think by replying directly to this email.</p><p style="font-size: 11px; color: #94a3b8; margin-top: 32px; border-top: 1px solid #e2e8f0; padding-top: 16px;">You received this email because you are subscribed to our updates. To stop receiving these emails, you can <a href="[unsubscribe]" style="color: #64748b; text-decoration: underline;">unsubscribe here</a>.</p>',
            ],
            [
                'id' => 'ecommerce_flash_sale',
                'name' => '24-Hour VIP Flash Sale',
                'category' => 'ecommerce',
                'category_label' => 'E-Commerce',
                'subject' => 'Private access: 25% off ends tonight at midnight, [Name]',
                'preheader' => 'Your subscriber-exclusive promo code is waiting inside.',
                'description' => 'High-converting promotional layout with countdown urgency, promotional voucher box, and curated product highlights.',
                'body_html' => '<h1 style="color: #4f46e5;">Your Private VIP Invitation</h1><p>Hi [Name],</p><p>Because you are one of our most valued subscribers, we are giving you exclusive early access to our seasonal flash sale before it opens to the public.</p><div style="border: 2px dashed #4f46e5; padding: 16px; border-radius: 12px; text-align: center; margin: 24px 0; background-color: #f8fafc;"><p style="margin: 0; font-size: 13px; text-transform: uppercase; letter-spacing: 0.05em; color: #64748b;">Use Promo Code at Checkout</p><p style="margin: 8px 0; font-size: 24px; font-weight: 800; letter-spacing: 0.1em; color: #4f46e5;">VIP25OFF</p><p style="margin: 0; font-size: 12px; color: #64748b;">Valid for the next 24 hours only. Cannot be combined with other offers.</p></div><h3>Top Picks Picked for You:</h3><ul><li><strong>Signature Collection:</strong> Handcrafted and ready to ship.</li><li><strong>Limited Reserve Editions:</strong> Only 50 units remaining in stock.</li><li><strong>Complimentary Express Shipping:</strong> Included on all orders over $75.</li></ul><p style="margin: 24px 0;"><a href="https://example.com/shop" style="background-color: #4f46e5; color: #ffffff; padding: 12px 24px; border-radius: 8px; text-decoration: none; font-weight: 600; display: inline-block;">Shop the Private Sale Now &rarr;</a></p><p style="font-size: 11px; color: #94a3b8; margin-top: 32px; border-top: 1px solid #e2e8f0; padding-top: 16px;">You received this email because you are subscribed to our updates. To stop receiving these emails, you can <a href="[unsubscribe]" style="color: #64748b; text-decoration: underline;">unsubscribe here</a>.</p>',
            ],
            [
                'id' => 'founders_newsletter',
                'name' => "The Founder's Sunday Dispatch",
                'category' => 'newsletter',
                'category_label' => 'Newsletter & Founder',
                'subject' => 'What nobody tells you about scaling outbound email',
                'preheader' => '3 lessons from running 10M+ message tests this quarter.',
                'description' => 'Narrative editorial story format with high engagement, designed for founders, advisors, and executive audiences.',
                'body_html' => '<p>Hey [Name],</p><p>Last week I had coffee with a founder whose email list just crossed 50,000 subscribers. On paper, business was booming. But behind the scenes, their open rate had quietly collapsed from 42% down to 11%.</p><p>They spent three months rewriting copy, testing subject lines, and tweaking send times. None of it moved the needle. Why? Because the issue was never the copy — it was their sending architecture.</p><h3>Here are 3 truths most email vendors hide from you:</h3><ol><li><strong>Shared IPs are an unpredictable gamble:</strong> When a spammer on your shared IP pool blasts low-quality lists, your reputation suffers alongside theirs.</li><li><strong>List hygiene is cheaper than retrying:</strong> Scrubbing inactive addresses before sending protects your bounce rate and keeps spam traps away.</li><li><strong>Warmup is a marathon, not a sprint:</strong> Gradually increasing send quotas builds permanent domain reputation that algorithmic filters respect.</li></ol><p>If you take one thing from this week’s dispatch: treat your sending domain like prime real estate. Guard its reputation fiercely.</p><p>What is your biggest email challenge right now? Hit reply and let me know — I read every single message.</p><p>Cheers,<br><strong>Your Name</strong></p><p style="font-size: 11px; color: #94a3b8; margin-top: 32px; border-top: 1px solid #e2e8f0; padding-top: 16px;">You received this email because you are subscribed to our updates. To stop receiving these emails, you can <a href="[unsubscribe]" style="color: #64748b; text-decoration: underline;">unsubscribe here</a>.</p>',
            ],
            [
                'id' => 'customer_onboarding',
                'name' => '3-Step Milestone Kickoff',
                'category' => 'lifecycle',
                'category_label' => 'Lifecycle & Retention',
                'subject' => 'Welcome aboard, [Name] — here is your 3-step launch guide',
                'preheader' => 'Set up your relay, upload contacts, and launch your first campaign in 10 minutes.',
                'description' => 'Actionable onboarding sequence guiding new users through setup milestones to achieve rapid time-to-value.',
                'body_html' => '<h2>Welcome to the family, [Name] 👋</h2><p>Thank you for choosing EliteSender. We built this platform with one single mission: to guarantee your emails land in the primary inbox, every single time.</p><p>To help you get the most out of your workspace, here are the three quick milestones to complete today:</p><ol><li><strong>Connect your SMTP Relay:</strong> Hook up SendGrid, Amazon SES, Postmark, or Mailgun with automated bounce protection.</li><li><strong>Import your Subscriber Audience:</strong> Upload your CSV list. Our system automatically de-duplicates and validates formats.</li><li><strong>Compose your First Campaign:</strong> Run our pre-flight deliverability check to verify Grade A+ spam score before sending.</li></ol><p style="margin: 24px 0;"><a href="https://example.com/onboarding" style="background-color: #4f46e5; color: #ffffff; padding: 12px 24px; border-radius: 8px; text-decoration: none; font-weight: 600; display: inline-block;">Complete Your Setup &rarr;</a></p><p>Need a hand? Our engineering team is standing by — just reply directly to this email with any questions.</p><p style="font-size: 11px; color: #94a3b8; margin-top: 32px; border-top: 1px solid #e2e8f0; padding-top: 16px;">You received this email because you are subscribed to our updates. To stop receiving these emails, you can <a href="[unsubscribe]" style="color: #64748b; text-decoration: underline;">unsubscribe here</a>.</p>',
            ],
            [
                'id' => 'customer_winback',
                'name' => '"We Miss You" Win-Back',
                'category' => 'lifecycle',
                'category_label' => 'Lifecycle & Retention',
                'subject' => "Is this goodbye, [Name]? Let's get you back on track",
                'preheader' => "We've made massive improvements since your last visit.",
                'description' => 'Re-engagement sequence with loss aversion, highlighting recent product upgrades and offering a frictionless return path.',
                'body_html' => '<p>Hi [Name],</p><p>We noticed you haven’t logged into your workspace recently, and we wanted to check in to make sure everything is running smoothly.</p><p>We have shipped several major upgrades over the past few weeks that we think you will love:</p><ul><li><strong>2x Faster Dispatch Engine:</strong> Campaigns now process with zero queue latency.</li><li><strong>AI Deliverability Scrub:</strong> One-click polishing to remove spam words and maximize open rates.</li><li><strong>Automated Inactivity Suppression:</strong> Automatically protect your sender score without manual list cleaning.</li></ul><p>We would love to welcome you back. We have extended your account quota for the next 14 days so you can test drive the new features with zero commitment and full access.</p><p style="margin: 24px 0;"><a href="https://example.com/login" style="background-color: #4f46e5; color: #ffffff; padding: 12px 24px; border-radius: 8px; text-decoration: none; font-weight: 600; display: inline-block;">Return to Your Workspace &rarr;</a></p><p>If your needs have changed or you prefer fewer emails, you can update your preferences anytime.</p><p style="font-size: 11px; color: #94a3b8; margin-top: 32px; border-top: 1px solid #e2e8f0; padding-top: 16px;">You received this email because you are subscribed to our updates. To stop receiving these emails, you can <a href="[unsubscribe]" style="color: #64748b; text-decoration: underline;">unsubscribe here</a>.</p>',
            ],
            [
                'id' => 'webinar_invitation',
                'name' => 'Live Workshop & Speaker Lineup',
                'category' => 'events',
                'category_label' => 'Events & Webinars',
                'subject' => 'Live masterclass: Mastering email inbox placement in 2026',
                'preheader' => 'Join our live session this Thursday at 2 PM EST. Seats are limited.',
                'description' => 'Event invitation template featuring agenda breakdown, speaker credentials, and one-click seat reservation.',
                'body_html' => '<h2>Reserve your seat for Thursday’s Masterclass</h2><p>Hi [Name],</p><p>With Google and Yahoo enforcing strict DMARC, DKIM, and spam threshold guidelines, the rules of email marketing have changed forever.</p><p>Join us this <strong>Thursday, 2:00 PM EST (11:00 AM PST)</strong> for an intensive 45-minute live workshop where we pull back the curtain on modern deliverability.</p><h3>What you will learn:</h3><ul><li>How to maintain a sub-0.1% spam complaint rate across large broadcasts.</li><li>The mathematical secret behind multi-relay pool rotation.</li><li>Live teardowns of real subscriber campaigns that achieved 50%+ open rates.</li></ul><div style="background-color: #f1f5f9; padding: 16px; border-radius: 12px; margin: 20px 0;"><p style="margin: 0; font-weight: 600; color: #1e293b;">📅 Date: This Thursday</p><p style="margin: 4px 0 0 0; font-weight: 600; color: #1e293b;">⏰ Time: 2:00 PM EST / 7:00 PM UTC</p><p style="margin: 4px 0 0 0; color: #64748b;">📍 Location: Live Interactive Stream (Recording provided to registrants)</p></div><p style="margin: 24px 0;"><a href="https://example.com/webinar" style="background-color: #4f46e5; color: #ffffff; padding: 12px 24px; border-radius: 8px; text-decoration: none; font-weight: 600; display: inline-block;">Reserve My Seat &rarr;</a></p><p style="font-size: 11px; color: #94a3b8; margin-top: 32px; border-top: 1px solid #e2e8f0; padding-top: 16px;">You received this email because you are subscribed to our updates. To stop receiving these emails, you can <a href="[unsubscribe]" style="color: #64748b; text-decoration: underline;">unsubscribe here</a>.</p>',
            ],
            [
                'id' => 'case_study_breakdown',
                'name' => 'Client Growth Case Study',
                'category' => 'outreach',
                'category_label' => 'B2B & Outreach',
                'subject' => 'How Acme Corp grew reply rates by 312% in 30 days',
                'preheader' => 'The exact 3 changes they made to their cold relay infrastructure.',
                'description' => 'Social proof breakdown highlighting verified client metric gains, strategic steps, and an actionable proof-point.',
                'body_html' => '<p>Hi [Name],</p><p>When Acme Corp approached us, their outbound pipeline was stalling. Even with high-quality prospect data, their deliverability had dropped below 60% due to shared IP blacklisting.</p><p>Thirty days later, their team achieved:</p><div style="border-left: 4px solid #10b981; padding-left: 16px; margin: 20px 0;"><p style="font-size: 20px; font-weight: 800; color: #10b981; margin: 0;">+312% Increase in Positive Replies</p><p style="font-size: 14px; color: #64748b; margin: 4px 0 0 0;">99.2% Primary Inbox Placement Across 120,000 Dispatches</p></div><p>Here were the exact three changes they implemented:</p><ol><li><strong>Disconnected from shared ESP pools:</strong> Connected their own dedicated Amazon SES and Postmark relays.</li><li><strong>Automated Bounce Classification:</strong> Filtered out hard bounces on millisecond timers before ISP flags were raised.</li><li><strong>Subject Line Sanitization:</strong> Replaced spam trigger phrases with conversational 1-to-1 language.</li></ol><p style="margin: 24px 0;"><a href="https://example.com/case-study" style="background-color: #4f46e5; color: #ffffff; padding: 12px 24px; border-radius: 8px; text-decoration: none; font-weight: 600; display: inline-block;">Read the Full Case Study &rarr;</a></p><p style="font-size: 11px; color: #94a3b8; margin-top: 32px; border-top: 1px solid #e2e8f0; padding-top: 16px;">You received this email because you are subscribed to our updates. To stop receiving these emails, you can <a href="[unsubscribe]" style="color: #64748b; text-decoration: underline;">unsubscribe here</a>.</p>',
            ],
            [
                'id' => 'feedback_nps_survey',
                'name' => '1-Click Net Promoter Survey',
                'category' => 'lifecycle',
                'category_label' => 'Lifecycle & Retention',
                'subject' => 'Quick 30-second question for you, [Name]',
                'preheader' => 'How likely are you to recommend us to a colleague or friend?',
                'description' => 'Low-friction feedback survey with inline score ratings to maximize response rates and collect customer sentiment.',
                'body_html' => '<p>Hi [Name],</p><p>We are constantly refining EliteSender to ensure it gives your team the highest possible return on your marketing efforts.</p><p>Could you take 10 seconds to share your honest thought?</p><p style="font-weight: 600; color: #1e293b; margin-top: 20px;">How likely are you to recommend EliteSender to a friend or colleague?</p><div style="margin: 20px 0; text-align: center;"><p style="font-size: 11px; color: #94a3b8; margin-bottom: 8px;">(1 = Not Likely, 10 = Extremely Likely)</p><div style="display: inline-flex; gap: 6px; flex-wrap: wrap; justify-content: center;"><a href="https://example.com/survey?score=1" style="display: inline-block; width: 32px; height: 32px; line-height: 32px; text-align: center; border: 1px solid #cbd5e1; border-radius: 6px; text-decoration: none; color: #334155; font-weight: 600;">1</a><a href="https://example.com/survey?score=2" style="display: inline-block; width: 32px; height: 32px; line-height: 32px; text-align: center; border: 1px solid #cbd5e1; border-radius: 6px; text-decoration: none; color: #334155; font-weight: 600;">2</a><a href="https://example.com/survey?score=3" style="display: inline-block; width: 32px; height: 32px; line-height: 32px; text-align: center; border: 1px solid #cbd5e1; border-radius: 6px; text-decoration: none; color: #334155; font-weight: 600;">3</a><a href="https://example.com/survey?score=4" style="display: inline-block; width: 32px; height: 32px; line-height: 32px; text-align: center; border: 1px solid #cbd5e1; border-radius: 6px; text-decoration: none; color: #334155; font-weight: 600;">4</a><a href="https://example.com/survey?score=5" style="display: inline-block; width: 32px; height: 32px; line-height: 32px; text-align: center; border: 1px solid #cbd5e1; border-radius: 6px; text-decoration: none; color: #334155; font-weight: 600;">5</a><a href="https://example.com/survey?score=6" style="display: inline-block; width: 32px; height: 32px; line-height: 32px; text-align: center; border: 1px solid #cbd5e1; border-radius: 6px; text-decoration: none; color: #334155; font-weight: 600;">6</a><a href="https://example.com/survey?score=7" style="display: inline-block; width: 32px; height: 32px; line-height: 32px; text-align: center; border: 1px solid #cbd5e1; border-radius: 6px; text-decoration: none; color: #334155; font-weight: 600;">7</a><a href="https://example.com/survey?score=8" style="display: inline-block; width: 32px; height: 32px; line-height: 32px; text-align: center; border: 1px solid #cbd5e1; border-radius: 6px; text-decoration: none; color: #334155; font-weight: 600;">8</a><a href="https://example.com/survey?score=9" style="display: inline-block; width: 32px; height: 32px; line-height: 32px; text-align: center; border: 1px solid #4f46e5; border-radius: 6px; text-decoration: none; color: #4f46e5; font-weight: 700; background-color: #eef2ff;">9</a><a href="https://example.com/survey?score=10" style="display: inline-block; width: 32px; height: 32px; line-height: 32px; text-align: center; border: 1px solid #4f46e5; border-radius: 6px; text-decoration: none; color: #ffffff; font-weight: 700; background-color: #4f46e5;">10</a></div></div><p>Your feedback directly shapes our product roadmap. Thank you for helping us build a better platform!</p><p style="font-size: 11px; color: #94a3b8; margin-top: 32px; border-top: 1px solid #e2e8f0; padding-top: 16px;">You received this email because you are subscribed to our updates. To stop receiving these emails, you can <a href="[unsubscribe]" style="color: #64748b; text-decoration: underline;">unsubscribe here</a>.</p>',
            ],
            [
                'id' => 'critical_policy_notice',
                'name' => 'System Security & Policy Notice',
                'category' => 'transactional',
                'category_label' => 'Transactional & Trust',
                'subject' => 'Important notice: Update to our deliverability & sending policies',
                'preheader' => 'Please review these important updates regarding your account security.',
                'description' => 'Formal transactional notice styled with administrative authority, clear bullet points, and security transparency.',
                'body_html' => '<div style="border: 1px solid #e2e8f0; border-radius: 12px; padding: 24px; background-color: #ffffff;"><h2 style="margin-top: 0; color: #0f172a;">Account Security &amp; Policy Notice</h2><p>Dear [Name],</p><p>We are writing to inform you of scheduled updates to our sending infrastructure guidelines and tenant security standards, effective beginning next month.</p><p><strong>Summary of Updates:</strong></p><ul><li><strong>2048-bit DKIM Key Rotation:</strong> All active custom relays will automatically enforce 2048-bit cryptographic signatures.</li><li><strong>Automated Inactivity Pruning:</strong> Workspace contacts with zero engagement over 180 days can now be automatically archived to protect deliverability scores.</li><li><strong>Enhanced Session Auditing:</strong> All operator actions are now immutable and cryptographically logged.</li></ul><p><strong>Recommended Action:</strong> No immediate downtime is expected. If you manage custom relays, please verify that your DNS TXT records are up to date.</p><p style="margin: 20px 0;"><a href="https://example.com/security" style="color: #4f46e5; font-weight: 600; text-decoration: underline;">Review Updated Security Policy &rarr;</a></p><p style="font-size: 12px; color: #64748b; margin-bottom: 0;">This is a mandatory service communication regarding your account. If you have questions, please reach out to our security desk.</p><p style="font-size: 11px; color: #94a3b8; margin-top: 24px; border-top: 1px solid #e2e8f0; padding-top: 16px;">To update your notification preferences or unsubscribe from non-critical broadcasts, you can <a href="[unsubscribe]" style="color: #64748b; text-decoration: underline;">manage settings here</a>.</p></div>',
            ],
            [
                'id' => 'agency_proposal_followup',
                'name' => 'Client Project Scope & Roadmap',
                'category' => 'niche',
                'category_label' => 'Industry & Niche',
                'subject' => 'Next steps for our project scope, [Name]',
                'preheader' => 'Here is the proposed deliverables timeline and kickoff schedule.',
                'description' => 'Professional agency proposal follow-up with milestone delivery breakdown and clear approval CTA.',
                'body_html' => '<p>Hi [Name],</p><p>Great speaking with you earlier today regarding your upcoming campaign initiatives. Following our conversation, here is a concise recap of our proposed deliverables and milestones:</p><h3>Project Roadmap:</h3><ul><li><strong>Phase 1 (Week 1–2):</strong> Deliverability infrastructure audit, DNS verification, and relay warm-up strategy.</li><li><strong>Phase 2 (Week 3–4):</strong> Audience segmentation, custom lifecycle triggers, and high-converting copy frameworks.</li><li><strong>Phase 3 (Week 5+):</strong> Full deployment, live analytics monitoring, and bounce rate suppression.</li></ul><p>We are ready to allocate our dedicated team to begin execution starting next Monday.</p><p style="margin: 24px 0;"><a href="https://example.com/proposal" style="background-color: #4f46e5; color: #ffffff; padding: 12px 24px; border-radius: 8px; text-decoration: none; font-weight: 600; display: inline-block;">Review &amp; Approve Scope &rarr;</a></p><p>Looking forward to partnering with you on this launch!</p><p style="font-size: 11px; color: #94a3b8; margin-top: 32px; border-top: 1px solid #e2e8f0; padding-top: 16px;">You received this email because you are subscribed to our updates. To stop receiving these emails, you can <a href="[unsubscribe]" style="color: #64748b; text-decoration: underline;">unsubscribe here</a>.</p>',
            ],
            [
                'id' => 'real_estate_showcase',
                'name' => 'Luxury Property & Portfolio Showcase',
                'category' => 'niche',
                'category_label' => 'Industry & Niche',
                'subject' => "Exclusive preview: New luxury listing in [Name]'s area",
                'preheader' => 'Private walkthroughs now available for this prime property.',
                'description' => 'High-ticket real estate listing layout highlighting architectural features, specs, and private tour booking.',
                'body_html' => '<h2>Exclusive Architectural Preview</h2><p>Dear [Name],</p><p>We are pleased to introduce an extraordinary new listing in your preferred neighborhood, offered exclusively to our private client registry before public MLS listing.</p><div style="background-color: #f8fafc; border-radius: 12px; padding: 20px; margin: 20px 0;"><h3 style="margin-top: 0; color: #0f172a;">Property Highlights:</h3><ul style="margin-bottom: 0;"><li><strong>Specifications:</strong> 5 Bedrooms · 6 Bathrooms · 5,800 Sq Ft</li><li><strong>Key Amenities:</strong> Infinity pool, custom wine cellar, panoramic skyline views</li><li><strong>Location:</strong> Minutes from premier dining, schools, and private aviation</li></ul></div><p>Private viewings are being scheduled by appointment only for this coming weekend.</p><p style="margin: 24px 0;"><a href="https://example.com/properties" style="background-color: #0f172a; color: #ffffff; padding: 12px 24px; border-radius: 8px; text-decoration: none; font-weight: 600; display: inline-block;">Schedule Private Tour &rarr;</a></p><p style="font-size: 11px; color: #94a3b8; margin-top: 32px; border-top: 1px solid #e2e8f0; padding-top: 16px;">You received this email because you are subscribed to our updates. To stop receiving these emails, you can <a href="[unsubscribe]" style="color: #64748b; text-decoration: underline;">unsubscribe here</a>.</p>',
            ],
            [
                'id' => 'creator_course_launch',
                'name' => 'Masterclass Enrollment Opening',
                'category' => 'niche',
                'category_label' => 'Industry & Niche',
                'subject' => 'Enrollment is now officially open: Join the cohort, [Name]',
                'preheader' => 'Doors close this Friday. See what students are building inside.',
                'description' => 'Digital product and course launch template with social proof, syllabus preview, and enrollment urgency.',
                'body_html' => '<h2>The doors are officially open! 🎉</h2><p>Hey [Name],</p><p>After months of preparation, student testing, and refining our curriculum, enrollment for the <strong>2026 Master Cohort</strong> is officially live.</p><p>This is the exact step-by-step system we used to scale from 0 to over 100,000 engaged subscribers without spending a single dollar on paid ads.</p><h3>What you get inside:</h3><ul><li><strong>6 Comprehensive Video Modules:</strong> From zero to advanced deliverability architecture.</li><li><strong>Plug-and-Play Copy Templates:</strong> The exact frameworks that produced 6-figure campaign revenue.</li><li><strong>Weekly Live Q&amp;A Calls:</strong> Direct feedback on your copy, relays, and campaign setup.</li></ul><p>To preserve hands-on mentorship, cohort seats are strictly capped at 50 students.</p><p style="margin: 24px 0;"><a href="https://example.com/enroll" style="background-color: #4f46e5; color: #ffffff; padding: 12px 24px; border-radius: 8px; text-decoration: none; font-weight: 600; display: inline-block;">Claim Your Cohort Seat &rarr;</a></p><p>Doors close strictly this Friday at midnight.</p><p style="font-size: 11px; color: #94a3b8; margin-top: 32px; border-top: 1px solid #e2e8f0; padding-top: 16px;">You received this email because you are subscribed to our updates. To stop receiving these emails, you can <a href="[unsubscribe]" style="color: #64748b; text-decoration: underline;">unsubscribe here</a>.</p>',
            ],
            [
                'id' => 'nonprofit_donation_appeal',
                'name' => 'Mission Impact & Community Appeal',
                'category' => 'niche',
                'category_label' => 'Industry & Niche',
                'subject' => 'Together, we can make an immediate difference today',
                'preheader' => 'Every contribution this week is matched dollar-for-dollar.',
                'description' => 'Mission-driven fundraising template with clear story hooks, impact allocation breakdown, and matched donation tiers.',
                'body_html' => '<h2>Your support changes everything</h2><p>Dear [Name],</p><p>This year, our community outreach initiatives provided clean drinking water, hot meals, and educational supplies to over 12,000 families in need.</p><p>None of this would have been possible without supporters like you.</p><div style="border-left: 4px solid #4f46e5; padding-left: 16px; margin: 20px 0;"><p style="font-weight: 700; color: #1e293b; margin: 0;">Double Your Impact This Week</p><p style="color: #64748b; margin: 4px 0 0 0;">A generous benefactor has committed to matching every contribution made before midnight on Sunday, dollar-for-dollar.</p></div><ul><li><strong>$25 becomes $50:</strong> Feeds a family of four for a full week.</li><li><strong>$75 becomes $150:</strong> Provides school supplies and textbooks for three children.</li><li><strong>$250 becomes $500:</strong> Funds emergency medical supplies for a rural clinic.</li></ul><p style="margin: 24px 0;"><a href="https://example.com/donate" style="background-color: #10b981; color: #ffffff; padding: 12px 24px; border-radius: 8px; text-decoration: none; font-weight: 600; display: inline-block;">Donate &amp; Double Your Impact &rarr;</a></p><p>Thank you for your generosity and belief in our mission.</p><p style="font-size: 11px; color: #94a3b8; margin-top: 32px; border-top: 1px solid #e2e8f0; padding-top: 16px;">You received this email because you are subscribed to our updates. To stop receiving these emails, you can <a href="[unsubscribe]" style="color: #64748b; text-decoration: underline;">unsubscribe here</a>.</p>',
            ],
            [
                'id' => 'local_business_offer',
                'name' => 'VIP Member Perk & Private Booking',
                'category' => 'niche',
                'category_label' => 'Industry & Niche',
                'subject' => 'Your exclusive subscriber voucher is ready to claim, [Name]',
                'preheader' => 'Show this email on your next visit for a complimentary VIP upgrade.',
                'description' => 'Local business and service booking template featuring location details, voucher voucher card, and direct booking.',
                'body_html' => '<h2>A special thank you for being a local VIP</h2><p>Hi [Name],</p><p>We love having you as part of our community. As a token of our appreciation, your exclusive member perk is active and ready for your next visit.</p><div style="background-color: #f1f5f9; border: 2px dashed #94a3b8; border-radius: 12px; padding: 20px; text-align: center; margin: 20px 0;"><p style="text-transform: uppercase; letter-spacing: 0.05em; font-size: 12px; color: #64748b; margin: 0;">Your Private Subscriber Perk</p><p style="font-size: 22px; font-weight: 800; color: #0f172a; margin: 6px 0;">Complimentary Upgrade &amp; 20% Off</p><p style="font-size: 12px; color: #64748b; margin: 0;">Simply present this email to your server or at checkout.</p></div><p><strong>Location &amp; Hours:</strong><br>123 Main Street · Open daily from 9:00 AM – 9:00 PM</p><p style="margin: 24px 0;"><a href="https://example.com/reserve" style="background-color: #0f172a; color: #ffffff; padding: 12px 24px; border-radius: 8px; text-decoration: none; font-weight: 600; display: inline-block;">Book Your Table / Appointment &rarr;</a></p><p style="font-size: 11px; color: #94a3b8; margin-top: 32px; border-top: 1px solid #e2e8f0; padding-top: 16px;">You received this email because you are subscribed to our updates. To stop receiving these emails, you can <a href="[unsubscribe]" style="color: #64748b; text-decoration: underline;">unsubscribe here</a>.</p>',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function categories(): array
    {
        return [
            'all' => 'All Templates',
            'outreach' => 'B2B & Outreach',
            'saas' => 'SaaS & Product',
            'ecommerce' => 'E-Commerce',
            'newsletter' => 'Newsletter & Founder',
            'lifecycle' => 'Lifecycle & Retention',
            'events' => 'Events & Webinars',
            'niche' => 'Industry & Niche',
        ];
    }
}
