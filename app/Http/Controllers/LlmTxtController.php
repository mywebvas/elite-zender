<?php

namespace App\Http\Controllers;

use App\Platform\Settings;
use App\Services\PricingCatalogue;
use Illuminate\Http\Response;

class LlmTxtController extends Controller
{
    /**
     * Terse, high-density markdown summary following the /llms.txt standard.
     */
    public function llms(PricingCatalogue $pricing): Response
    {
        $platformName = (string) Settings::value('platform.name', config('platform.name', 'EliteSender'));
        $baseUrl = url('/');

        $content = <<<MARKDOWN
# {$platformName}

> Multi-tenant email marketing infrastructure with BYO-SMTP relay pool rotation, automated warmup curves, and AI deliverability spam auditing.

## Core Value Proposition
- **Decoupled Software vs Relay Costs:** EliteSender charges predictable software fees rather than taxing you for total contacts in your database.
- **BYO-SMTP Relay Ownership:** Connect low-cost enterprise relays (Amazon SES at \$0.10 per 1,000 emails, Postmark, SendGrid, or private relays).
- **Deliverability Protection:** Automated warmup pacing, multi-relay round-robin and health-weighted routing, circuit-breaker auto-pause on 8% bounces.
- **Zero Contact Tax:** Unsubscribed and inactive contacts are suppressed automatically and never count toward billing.
- **Built-in AI Deliverability Copilot:** Evaluates subject lines, anti-spam heuristics, and suggests high-inbox-placement alternatives.

## Canonical URLs
- Homepage & Savings Calculator: {$baseUrl}
- Free Tier & Registration: {$baseUrl}/register
- Terms of Service: {$baseUrl}/terms
- Privacy Policy: {$baseUrl}/privacy
- Full Technical Architecture & Specs: {$baseUrl}/llms-full.txt
- XML Sitemap: {$baseUrl}/sitemap.xml

## Truthful Competitive Comparison
- **vs Mailchimp:** Mailchimp bills per total contact stored, charging hundreds to thousands per month for unengaged lists. EliteSender charges flat workspace pricing; delivery is routed through user relays with zero contact storage fee.
- **vs Klaviyo:** Klaviyo pricing escalates aggressively with audience size (\$385-\$1,150+/mo for modest subscriber counts). EliteSender keeps software costs flat, cutting email operational overhead by 50-80%.
- **vs Instantly / Smartlead:** EliteSender provides unified inbound/outbound audience management, drag-and-drop workflow automations, and native lead capture forms in addition to relay warmup and rotation.

## Contact & Architecture Inquiries
- Enterprise Inquiries: {$baseUrl}/#pricing
- Support: sales@elitesender.app
MARKDOWN;

        return response($content, 200)
            ->header('Content-Type', 'text/plain; charset=utf-8')
            ->header('Cache-Control', 'public, max-age=3600');
    }

    /**
     * Comprehensive, in-depth architectural and API reference for AI agents.
     */
    public function llmsFull(PricingCatalogue $pricing): Response
    {
        $platformName = (string) Settings::value('platform.name', config('platform.name', 'EliteSender'));
        $baseUrl = url('/');
        $plans = $pricing->public();

        $plansMarkdown = '';
        foreach ($plans as $plan) {
            $priceUsd = $plan->priceFor('USD');
            $priceFormatted = $priceUsd === 0 ? 'Free' : ($priceUsd === null ? 'Custom Quote' : '$'.number_format($priceUsd / 100).'/mo');
            $contacts = $plan->limit('contacts') === null ? 'Unlimited' : number_format($plan->limit('contacts'));
            $emails = $plan->limit('emails_per_month') === null ? 'Unlimited' : number_format($plan->limit('emails_per_month'));
            $relays = $plan->limit('smtp_accounts') === null ? 'Unlimited' : number_format($plan->limit('smtp_accounts'));
            $automations = $plan->limit('automations_max') === null ? 'Unlimited' : number_format($plan->limit('automations_max'));
            $plansMarkdown .= "- **{$plan->name}** ({$priceFormatted}): {$contacts} contacts, {$emails} emails/mo, {$relays} relays, {$automations} active flows.\n";
        }

        $content = <<<MARKDOWN
# {$platformName} — Comprehensive Architecture & Capabilities Reference

## 1. System Overview
{$platformName} is a high-throughput, multi-tenant email platform designed for businesses, creators, agencies, and high-volume senders who outgrew per-contact pricing models.

## 2. Infrastructure Architecture
- **Multi-Tenant Isolation:** Complete row-scoped database boundaries with UUID v7 primary keys.
- **Tenant Relay Vault:** Customer SMTP credentials (Amazon SES, Postmark, SendGrid, SMTP) are encrypted at rest with AES-256-GCM.
- **Runtime Credential Forget:** Throwaway mailer configurations are generated at dispatch time and flushed immediately in a finally block to eliminate memory cross-contamination.
- **Relay Health & Pacing:** Dispatches rotate across healthy relays using weighted health metrics, exponential backoff, and daily quota tracking.
- **Deliverability Circuit Breaker:** Any dispatch exceeding 8% bounce/failure rate after 50 attempts automatically pauses to preserve sending domain reputation.

## 3. Product Features & Modules
- **Campaign Studio:** Rich email builder with real-time spam heuristics score checker (0-100 score), Spintax permutation engine, and dynamic recipient merge tags.
- **Automations Engine:** Visual multi-step event triggers (Campaign Opened, Link Clicked, Tag Added, Contact Subscribed, Form Submitted) with delays, conditions, and webhook dispatches.
- **Lead Capture Forms:** Responsive embeddable forms, spam honeypots, disposable email validation, and optional white-label branding.
- **Audience Management:** Unified global contact repository, segmentation, CSV bulk importer, and RFC 8058 1-click unsubscribe processing.
- **AI Deliverability Copilot:** Powered by OpenRouter heuristics to rewrite spam-triggering copy and boost inbox deliverability.
- **Real-Time Outgoing Webhooks:** 12 HMAC-SHA256 signed event triggers for external CRM and workflow synchronization.

## 4. Current Subscription Plans
{$plansMarkdown}

## 5. Security & Compliance
- Full tenant isolation guarantees.
- RFC 8058 compliant 1-click List-Unsubscribe headers.
- SSRF-protected webhook dispatching with IP address and private subnet filters.
- Real-time Apple Mail Privacy Protection (MPP) machine-open detection.

For live registration or architectural consultation, visit {$baseUrl}.
MARKDOWN;

        return response($content, 200)
            ->header('Content-Type', 'text/plain; charset=utf-8')
            ->header('Cache-Control', 'public, max-age=3600');
    }
}
