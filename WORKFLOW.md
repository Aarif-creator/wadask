# WaDesk — Development Workflow & Change Log

This file tracks all features, fixes, configuration changes, and architecture notes as we iterate on WaDesk.

---

## Workflow Rules
1. **Audit & Plan first:** Inspect affected views, controllers, services, and routes before editing.
2. **Minimal, non-breaking edits:** Reuse existing helpers, tables, and UI patterns—avoid unnecessary migrations or redesigns.
3. **Syntax & Cache check:** Run `php -l` on modified PHP files and clear Blade/config caches (`php artisan view:clear && php artisan config:clear`).
4. **Never commit secrets:** Keep `.env` (including `APP_DEBUG=true` during testing) out of git commits.

---

## Change Log

### 2026-12-05 — Pricing UI, Geo-Currency, Per-Currency Pricing, Meta Graph API & WABA Modal (`ed825fc`)

#### 1. Fixed `/account/plans` Feature Text Overlap & Add-ons Spacing
- **What changed:**
  - `resources/views/pricing/_features.blade.php` — Replaced raw `<x-lucide>` HTML strings inside `@php` (which Blade did not compile, leaving unclosed `<x-lucide>` tags wrapping feature text) with structured arrays rendered directly in Blade `@foreach` / `@if` loops.
  - `resources/views/pricing/index.blade.php` — Closed the unclosed `<div class="text-center mb-8">` hero container and added `flex-wrap gap-2` to the `Add-ons` section header.
- **Why:** Prevents `<li>` feature rows from collapsing to `14px` and overlapping vertically, and keeps the Add-ons heading readable on all screen sizes.

#### 2. Auto-Select Currency by User Location (Geo-Currency)
- **What added / changed:**
  - `app/Support/FormatSettings.php` — Added `FormatSettings::resolvePricingCurrency()` and `FormatSettings::currencyFromCountryHeader()`.
  - `app/Http/Controllers/PricingController.php`, `app/Http/Controllers/FrontendController.php`, `resources/views/components/frontend/pricing-strip.blade.php` — Unified currency resolution to use `resolvePricingCurrency()`.
- **How it works:**
  1. Explicit `?currency=` query param (persists to `session('pricing_currency')`).
  2. Existing `session('pricing_currency')` (preserves manual dropdown switches).
  3. First-visit CDN country header (`CF-IPCountry`, `CloudFront-Viewer-Country`, `X-Vercel-IP-Country`, `X-Country-Code`) mapped to an active currency in `currencies` (e.g. `US` → `USD`, `IN` → `INR`, `GB` → `GBP`, Eurozone → `EUR`).
  4. Fallback to workspace currency → `default_currency` → first active currency.

#### 3. Custom Per-Currency Plan Pricing
- **What added / changed:**
  - `app/Models/Package.php` — Added `chargeableAmountIn(?string $targetCurrency)` (reads `grants_json['currency_prices'][CODE]` first, falls back to exchange-rate conversion) and updated `toPricingCard()` and `currencyPricesMap()`.
  - `resources/views/admin/packages/create.blade.php` — Added **"Custom prices by currency (optional)"** inputs for every active currency.
  - `app/Http/Controllers/AdminPagesController.php` — Persists `currency_prices` inside `packages.grants_json` (no DB migration required).
  - `app/Http/Controllers/CheckoutController.php` & `resources/views/pricing/index.blade.php` — Updated to charge and display `chargeableAmountIn($currency)`.
- **Example:** Set base plan to `$50 USD` and `INR = 2500` → US visitors see & pay `$50`, India visitors see & pay `₹2,500`, and any blank currencies auto-convert.

#### 4. Centralized Meta Graph API Version (`v26.0` Default)
- **What added / changed:**
  - `config/meta.php` (new) — `'graph_version' => env('META_GRAPH_VERSION', 'v26.0')`.
  - `app/Support/MetaGraphVersion.php` (new) — `MetaGraphVersion::get(?string $settingKey)` and `MetaGraphVersion::base(?string $settingKey)` (respects Admin `SystemSetting` overrides first, then `config('meta.graph_version')`).
  - Replaced hardcoded `v19.0`, `v21.0`, `v22.0`, `v23.0` and direct `env('META_GRAPH_VERSION')` calls in:
    - `app/Http/Controllers/Api/App/AuthController.php`
    - `app/Models/WaCatalog.php`
    - `app/Http/Controllers/FlowNodeActionsController.php`
    - `app/Http/Controllers/FlowsCommerceController.php`
    - `app/Http/Controllers/WaFormController.php`
    - `app/Http/Controllers/InstallController.php`
    - `app/Services/MetaGraphClient.php`
    - `app/Services/Facebook/FacebookPageClient.php`
- **Webhooks:** Inbound webhook endpoints (`/webhooks/whatsapp/inbound`, `/webhooks/facebook`, `/api/instaflow/inbound`) remain untouched and version-agnostic.

#### 5. Platform-Only WABA Manual Connect Modal
- **What changed:**
  - `resources/views/user/devices/_waba_modals.blade.php` — Removed the `"Using your own Meta app?"` (`app_id`, `app_secret`) and `"Own-app webhook"` (Callback URL / Verify token) sections so users connect using the platform Meta app and webhook only.
  - Backend fallback & `WabaAppSecretRegistry` remain intact for any previously connected accounts.

---

### 2026-12-05 — Security Audit & Critical Vulnerability Fixes (`f883845`)

#### 1. Cross-Tenant & Admin Password Reset Guard
- **What changed:** `app/Http/Controllers/WorkspaceMembersController.php` (`resetPassword`)
- **Why:** Blocked workspace admins from resetting the global password of platform admins, workspace owners, or users belonging to multiple workspaces.

#### 2. Payment & TikTok Webhook Signature Enforcement
- **What changed:**
  - `app/Services/Payment/Drivers/{StripeDriver,RazorpayDriver,PaddleDriver,AuthorizeNetDriver,CashfreeDriver}.php` — Reject missing/empty signature headers when a webhook secret is configured.
  - `app/Http/Controllers/CheckoutController.php` — Added `Paddle-Signature`, `X-Anet-Signature`, and `x-webhook-signature` header forwarding.
  - `app/Http/Controllers/CheckoutPagesController.php` — Disabled unverified legacy `POST /checkout/complete` wallet top-up route.
  - `app/Http/Controllers/Tiktok/TiktokWebhookController.php` — Reject missing `TikTok-Signature` / `X-Tt-Signature` when app secret is set.

#### 3. SSRF Protection for Webhooks, Widget Flows & Node Media Fetches
- **What changed:**
  - `app/Support/UrlSafety.php` (new) — Shared `isPublicHttpUrl()` check blocking loopback, RFC1918 private, link-local (`169.254.169.254`), and reserved IP ranges.
  - Applied `UrlSafety::isPublicHttpUrl()` + `withoutRedirecting()` in `WebhooksController::testFireDraft`, `WebhookService`, `OutboundWebhookDispatcher`, and `WidgetFlowNodeController`.
  - Exported `assertPublicMediaUrl()` in `node/utils/helpers.js` and enforced it (with `maxRedirects: 0`, 30s timeout, 25MB cap) in `node/controllers/scheduleController.js` and `node/classes/BaileysClientManager.js`.

#### 4. Storefront XSS & Node.js Auth / Path Hardening
- **What changed:**
  - `resources/views/storefront/_theme-base.blade.php` & `resources/views/components/layouts/frontend.blade.php` — Escaped `<script>` JSON embeds with `@json(...)` / `JSON_HEX_TAG`.
  - `node/routes/index.js` — Disallowed `127.0.0.1` loopback bypass whenever `NODE_WEBHOOK_TOKEN` is configured.
  - `node/services/wabaCallBridge.js`, `node/classes/BaileysClientManager.js`, `node/utils/cleanup.js` — Sanitized `meta_call_id` and `phoneNumber` in file/session paths.

---

### 2026-12-05 — Mobile Endpoints Disabled & Performance Optimizations (Branch: `security-perf-fixes`)

#### 1. Turned Off Unauthenticated Mobile App Login Endpoints
- **What changed:**
  - `app/Http/Controllers/Api/App/TwoFactorController.php` (`verifyOtp` — `POST /api/app/2fa/verify`)
  - `app/Http/Controllers/Api/App/AuthController.php` (`verifyPasscode` — `POST /api/app/auth/verify-passcode`)
- **Why:** Both endpoints issued Sanctum tokens without password/challenge verification. Since no live mobile app is active, both now return `403` until a proper pre-auth challenge / session flow is added.

#### 2. Performance & N+1 Optimizations
- **What changed:**
  - `app/Http/Middleware/Force2FA.php` — Only queries `ownedWorkspaces()->exists()` when `security.require_2fa_for_owners` is enabled (saves a DB query on every web request).
  - `app/Http/Controllers/WaCampaignsController.php` — Reuses the already-loaded `$contacts` collection in `create()` (eliminates duplicate full-workspace `Contact` query) and preloads `WpCampaignContact` rows in one `whereIn` query before the send loop (eliminates per-recipient N+1 queries).
  - `node/utils/helpers.js` — Added `timeout: 15000` to Laravel status/queue callback `axios.post` calls so hung requests cannot stall Node.js.

---

## Upcoming Tasks
- Restrict `TRUSTED_PROXIES` in production `.env` (instead of `*`).
- Add `mobile_hash` blind index on `contacts` to eliminate workspace-wide `Contact::...->get()` loads.

---

## WaDesk v1.10.0 Blueprint & Workflow Specification (Locked In)

> **Scope:** Web-only (`Laravel` + `Node` bridge; no active Flutter app repo).  
> **Excluded:** Unofficial / QR code voice calling is **explicitly excluded** for safety and reliability. All voice features run exclusively on **official WABA Cloud API** and **SIP Trunks**.

### How Each Workflow Works

#### 1. Voice Campaigns (`/wa-voice-campaigns` & 5-Step Wizard)
* **Main Page (`/wa-voice-campaigns`):** Lists campaigns with Strategy & Assistant, Funnel Progress (`X / Y called`, `callable`, `failed`), Status (`Running`, `Paused`, etc.), Est. Cost, and Actions (`Harvest`, `Pause`, `View Funnel`). Shows WABA Cloud API / Telephony requirement banner when no outbound number is connected.
* **5-Step Creation Wizard (`/wa-voice-campaigns/create`):**
  1. **Setup:** Campaign name, Outbound Caller ID (WABA Cloud API or provisioned SIP number), Execution Strategy (`AI Voice Agent` two-way bot or `Audio Broadcast Blast` MP3/WAV recorded drop), and live preview card.
  2. **Voice & AMD:** Select AI Voice Assistant (Deepgram Nova-2 ASR + LLM + ElevenLabs/OpenAI TTS) or upload audio; opening greeting with `{{name}}` / `{{phone}}` tags; Smart Answering Machine Detection (AMD) policy (`Hang Up Immediately`, `Leave Voicemail Drop`, or `Retry Call Later`).
  3. **Recipients (Permission-First Funnel):** Select via Contact groups, tags, CSV upload, or manual numbers. Contacts without prior call permission automatically receive a WhatsApp call-permission request template first; only contacts who accept are dialed (`requested` / `allowed` / `declined` funnel).
  4. **Schedule:** Calling window (`Window start` / `Window end` + timezone), concurrency limit, and `Allow dialing outside recent 24h conversation window` safeguard toggle.
  5. **Review & Wallet Check:** Displays campaign summary, validated target count, and estimated cost (`$0.04/min` or workspace rate card). Checks Wallet balance before launch and deducts per-minute usage as calls complete.
* **Message Campaigns UI (`/wa-campaigns`):** Align plan allowance summary cards (`Sent`, `Delivered`, `Read`, `Failed`, `Processing`), timeframe filters, and empty-state UX.

#### 2. Voice & Telephony (`/voice/numbers`, `/voice/calls`, `/voice/settings`)
* **Sidebar Section:** `Voice & Telephony` → `Phone Numbers`, `Call Logs`, `Voice Settings`.
* **Phone Numbers (`/voice/numbers`):** Summary cards (`Numbers`, `Registered`, `Live calls`, `Assistants`) + 2-step **Connect number** wizard:
  * **Step 1:** Connection name + Voice provider (**Telnyx** WSS, **Twilio Voice** TLS, **Plivo** Zentrunk TLS+SRTP, **Sinch Voice**, **MessageBird**, **Custom SIP Server / Asterisk**).
  * **Step 2:** SIP domain, Username/Auth ID, Password (stored encrypted, never shown again), Caller ID number/name, Inbound DIDs (one per line), Inbound handler (`Nobody yet` / AI Call Assistant / Call Flow), and Advanced settings (Outbound proxy, Port, Transport `WSS`/`TLS`/`UDP`/`TCP`, Max concurrent calls, Minutes/month cap, Codecs `opus`/`PCMU`/`PCMA`/`G722`).
* **Voice Settings (`/voice/settings`):** Server health dashboard with `Re-check` button reporting status for:
  * `Calling` (Node background service)
  * `Any carrier` (Asterisk media server)
  * `Softphone` (Browser WebRTC handset)
  * `Call monitoring` (Listen / whisper / barge-in / join)
  * Supports **WSS-only mode** (e.g., Telnyx) when no Asterisk media server is attached, with clear shared-hosting vs. VPS diagnostic messaging.
* **Softphone & Call Logs (`/voice/calls`, `/call-logs`):** Click-to-call from Contacts/Deals, live listen/whisper/barge-in/join via Asterisk, recordings, AI transcripts, and unified Call Logs timeline.

#### 3. Omni-channel Flows (WhatsApp · Email · SMS)
* A single workflow trigger can execute WhatsApp, Email, and SMS nodes for the same contact.
* **Missing-field rule:** If a contact is missing an email address or phone number required by a channel node, the runner skips that step cleanly without failing the flow and continues to the next node.

#### 4. AI Agent Builder (5-Step RAG) & Playground
* **5-Step Builder:**
  1. Identity, persona, model, fallback message.
  2. Knowledge sources: Text/Q&A/PDF/DOCX/TXT chunked & embedded in **MySQL** (`ai_knowledge_chunks`—no external vector DB needed), **`sitemap.xml` crawler** (SSRF-guarded via `UrlSafety::isPublicHttpUrl()`), and **captioned images** (captions embedded so matching queries return/attach the image).
  3. Behavior & guardrails (`top_k`, similarity threshold, human-handoff rules).
  4. Channel & tool bindings (WhatsApp, Widget, Voice, CRM).
  5. **Playground & Review:** Test chat showing retrieved passages, cosine similarity scores, and token/cost estimates. Downvoted replies (Playground or live) enter a **Review Queue** where admins can save corrected answers as high-priority overrides.

#### 5. Meta Business Agent Coexistence
* Workspace/channel setting lets customers choose the handoff mode when Meta's Business Agent is active: **Yield to Meta Agent** (default), **Our AI Answers First**, or **Keyword/Escalation Handoff**.
* All conversation threads remain logged to the CRM regardless of which agent replies.

#### 6. Security Hardening & Bug Fixes
* **Webhooks:** Disable `waba_verify_by_ownership` fallback in `app/Http/Controllers/WaWebhookController.php` so unsigned WhatsApp webhooks always fail closed (`401`).
* **Auth & Roles:** Add `config/sanctum.php` with `expiration => 43200` (30-day mobile token expiry); immediately revoke sessions/tokens when a workspace member is removed (`WorkspaceMembersController.php`); restrict add-on uploads strictly to Super Admin.
* **Google MCP Prep:** Wrap Google Sheets/Docs/Forms integration behind a clean adapter interface ahead of Google's **1 Feb 2027** MCP transition.
* **Known Bug Fixes to Verify & Patch:**
  1. Phone-sent messages (`smb_message_echoes` / `fromMe`) appearing properly in Unified Inbox.
  2. Google Sheets picker loading/selection in Flows.
  3. Wallet top-ups (`/account?tab=wallet` + verified gateway callbacks).
  4. Send-only email (`EmailConnectController.php` — allow SMTP-only without requiring IMAP).
  5. Remaining v1.10.0 audit gaps (identified during Phase 1 inspection).

### Phased Build Order (For Next Chat)
1. **Phase 1:** Security hardening + Bug fixes (Webhook fail-closed, Sanctum 30-day expiry, member revocation, Super Admin add-on guard, Send-only email, Wallet top-ups, Google Sheets picker, Phone-sent inbox echoes, + remaining audit fixes).
2. **Phase 2:** Voice & Telephony (`/voice/numbers` 2-step SIP wizard, `/voice/settings` health check + WSS-only mode, `/voice/calls` + Asterisk Softphone).
3. **Phase 3:** Voice Campaigns (`/wa-voice-campaigns` list + 5-step wizard, permission-first funnel, Wallet pre-check/billing, `/wa-campaigns` UI alignment).
4. **Phase 4:** Omni-channel Flows (skip-on-missing-field) + Meta Business Agent Coexistence selector.
5. **Phase 5:** AI Agent Builder (5-step MySQL RAG, `sitemap.xml`, captioned images) + Playground & Downvote Review Queue.

---

### 2026-12-05 — WaDesk v1.10.0 Implementation Log (Phases 1–5 Complete)

**Release Bump & Update Package:**
- `config/version.php` — Bumped from `1.9.0` (build `25`) to `1.10.0` (build `26`).
- `wadesk-v1.10.0-update.zip` — Built `55.52 MB` (`17,925` files) update package in the project root (includes `app/`, `bootstrap/`, `config/`, `database/`, `lang/`, `node/` without `node_modules`, `public/build/`, `resources/`, `routes/`, `vendor/`, `addon/`; excludes `.env`, `.git`, `storage/`, `node_modules/`, `WORKFLOW.md`) for upload via `/admin/update`.
- `.env` — Confirmed `APP_DEBUG=true` for testing (never commit `.env`).

#### Phase 1 — Security Hardening & Bug Fixes
- `app/Http/Controllers/WaWebhookController.php` & `app/Http/Controllers/DevicesController.php` — Disabled `waba_verify_by_ownership` and unverified status-only fallbacks so unsigned WhatsApp webhooks always fail closed (`401`).
- `config/sanctum.php` **(added)** — Configured Sanctum API token expiration to `43200` minutes (30 days).
- `app/Http/Controllers/WorkspaceMembersController.php` — Updated `destroy()` to clear `current_workspace_id` when pointing to the removed workspace and immediately revoke the removed member's Sanctum tokens and `sessions` rows.
- `app/Http/Controllers/Admin/ExtensionController.php` — Added `requireSuperAdmin()` (`PlatformPermissions::isSuperAdmin()`) with audit logging on `verify`, `upload`, `toggle`, `destroy`, and `moduleToggle`.
- `app/Http/Controllers/Email/EmailConnectController.php`, `app/Services/Email/EmailPoller.php`, `resources/views/user/email/_connect_modal.blade.php` — Allowed SMTP-only (send-only) mailbox connections with blank `imap_host` and skipped IMAP verification/polling for send-only accounts.
- `app/Http/Controllers/CheckoutController.php` — Aligned `checkout.tax_rate` defaults (`18`) between show and process paths and redirected failed wallet top-up callbacks back to `/account?tab=wallet`.
- `resources/js/charts/google-drive-picker.js` — Reset `_gapiLoading` on load failure so retries work and removed `.setOwnedByMe(false)` so both owned and shared Google Sheets/Docs/Forms appear in the picker.
- `app/Http/Controllers/WaWebhookController.php` & `app/Http/Controllers/WaInboundController.php` — Ensured `smb_message_echoes` and `fromMe` phone-sent outbound syncs set `inbox_status = 'open'` on new/resolved/closed conversations so they surface in Unified Inbox.

#### Phase 2 — Voice & Telephony (`/voice/numbers`, `/voice/settings`, `/voice/calls`)
- `database/migrations/2026_12_05_000100_create_voice_telephony_tables.php` **(added)** — Creates `voice_numbers` (encrypted SIP credentials, transport, codecs, DIDs, inbound handler) and `voice_calls` (call records, duration, `monitor_mode`).
- `app/Models/VoiceNumber.php` **(added)** — Eloquent model with `SafeEncrypted` password cast, `$hidden = ['password']`, provider presets (`telnyx`, `twilio`, `plivo`, `sinch`, `messagebird`, `custom_sip`), and codecs.
- `app/Models/VoiceCall.php` **(added)** — Eloquent model for softphone/SIP calls and live monitoring state.
- `app/Http/Controllers/VoiceController.php` **(added)** — Handles `/voice/numbers` (summary cards + 2-step wizard CRUD), `/voice/settings` (server health check for Calling, Asterisk, Softphone, Call Monitoring + WSS-only diagnostics), and `/voice/calls` (softphone dialer, live `listen`/`whisper`/`barge`/`join` monitor mode, hangup).
- `resources/views/user/voice/numbers.blade.php` **(added)** — Summary cards + 2-step Connect Number modal wizard.
- `resources/views/user/voice/settings.blade.php` **(added)** — Server health dashboard with `Re-check` button and WSS-only vs. Asterisk VPS diagnostics.
- `resources/views/user/voice/calls.blade.php` **(added)** — WebRTC softphone dialer, live call monitoring controls, and unified call logs.
- `routes/web.php`, `app/Support/UserNav.php`, `resources/views/components/user/sidebar-rail.blade.php`, `resources/views/user/contacts/show.blade.php` — Registered `/voice/*` routes, added `Voice & Telephony` sidebar section, and added **Call via Softphone** click-to-call on contact detail pages.

#### Phase 3 — Voice Campaigns (`/wa-voice-campaigns` & 5-Step Wizard)
- `database/migrations/2026_12_05_000200_create_wa_voice_campaigns_tables.php` **(added)** — Creates `wa_voice_campaigns` and `wa_voice_campaign_recipients` (permission-first funnel `requested`/`allowed`/`declined`).
- `app/Models/WaVoiceCampaign.php` **(added)** & `app/Models/WaVoiceCampaignRecipient.php` **(added)** — Campaign & recipient funnel models (`RATE_PER_MIN_MINOR = 4`).
- `app/Http/Controllers/WaVoiceCampaignsController.php` **(added)** — Campaign list, 5-step creation wizard, group/tag/CSV/manual recipient resolution, `WaCallPermission` pre-check, wallet balance pre-check before launch, `Harvest` funnel refresh, and `Pause`/`Resume` toggle.
- `resources/views/user/wa-voice-campaigns/index.blade.php` **(added)** — Campaign list with funnel progress, WABA/SIP requirement banner, and actions.
- `resources/views/user/wa-voice-campaigns/create.blade.php` **(added)** — 5-step wizard (Setup + Live Preview, Voice & Smart AMD, Recipients Funnel, Schedule & 24h Safeguard, Review & Wallet Check).
- `resources/views/user/wa-voice-campaigns/show.blade.php` **(added)** — Permission-first funnel breakdown (`requested` / `allowed` / `declined`) and recipient list.
- `routes/web.php`, `app/Support/UserNav.php`, `resources/views/components/user/sidebar-rail.blade.php`, `resources/views/user/wa-campaigns/index.blade.php` — Registered `/wa-voice-campaigns/*` routes, added sidebar link, and linked from `/wa-campaigns`.

#### Phase 4 — Omni-channel Flows & Meta Business Agent Coexistence
- `app/Http/Controllers/FlowNodeActionsController.php` (`crossChannelSend`) — Added `email`, `sms`, and `whatsapp` support and implemented the **missing-field skip rule** (missing/invalid email or phone or unresolved `{{var}}` returns `{ ok: true, skipped: true }` without failing the flow).
- `node/services/flowService.js` (`executeCrossChannelNode`) — Skips cleanly and advances to the next node when required email/phone fields are missing or unresolved.
- `resources/js/charts/user-flows-builder.js` — Added `WhatsApp`, `Email`, and `SMS` channel options and skip guidance to the `cross_channel` flow node.
- `app/Http/Controllers/AiTrainingController.php` — Aligned Meta Business Agent Coexistence mode labels (`Yield to Meta Agent`, `Our AI Answers First`, `Keyword / Escalation Handoff`) with CRM thread logging notes.

#### Phase 5 — AI Agent Builder (MySQL RAG, `sitemap.xml`, Captioned Images, Playground & Review Queue)
- `database/migrations/2026_12_05_000300_create_ai_rag_and_review_tables.php` **(added)** — Creates `ai_knowledge_chunks` (MySQL vector/chunk storage) and `ai_review_queue` (downvoted Q&A review items).
- `app/Models/AiKnowledgeChunk.php` **(added)** & `app/Models/AiReviewItem.php` **(added)** — Models for MySQL RAG chunks and Review Queue items.
- `app/Services/Ai/RagService.php` **(added)** — Text chunking, 128-dim L2-normalized embeddings, cosine-similarity retrieval, priority overrides, and SSRF-guarded `crawlSitemap()` (`UrlSafety::isPublicHttpUrl()`).
- `app/Http/Controllers/AiTrainingController.php` — Wired `RagService::indexSource()`, `kind = 'sitemap'` crawling, captioned image uploads (`jpg`/`jpeg`/`png`/`webp`), `playground()`, `playgroundAsk()`, `downvote()`, `reviewQueue()`, and `resolveReview()`.
- `resources/views/user/ai-training/playground.blade.php` **(added)** — Test chat showing retrieved passages, cosine similarity scores, token/cost estimates, attached captioned images, and **Downvote & Queue for Review**.
- `resources/views/user/ai-training/review-queue.blade.php` **(added)** — Review Queue UI for saving corrected answers as high-priority RAG overrides.
- `resources/views/user/ai-training/index.blade.php` & `routes/web.php` — Added `Playground` and `Review Queue` links and routes.

#### Pending Operational / Deployment Steps
1. Upload `wadesk-v1.10.0-update.zip` via `/admin/update` → **Apply** → **Migrate** (creates the 6 new v1.10.0 tables) → **Finalize**.
2. Restrict `TRUSTED_PROXIES` in production `.env` (instead of `*`) and turn `APP_DEBUG=false` once testing is complete.
3. Optional follow-up: Google MCP adapter prep ahead of Google's 1 Feb 2027 transition and `mobile_hash` blind index on `contacts`.
