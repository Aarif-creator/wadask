<?php

namespace App\Services;

use App\Models\AiAgent;
use App\Models\AiProviderKey;
use App\Models\Conversation;
use App\Models\Device;
use App\Models\InboxMessage;
use App\Models\Message;
use App\Models\User;
use App\Models\Workspace;
use App\Services\WalletService;
use App\Services\InboxDispatcher;
use App\Services\PlanLimitGuard;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AiAgentService
{
    /**
     * OpenAI-compatible brands → base URL. Every provider here speaks the
     * OpenAI /chat/completions API, so callProvider() reaches it via callOpenAI()
     * with this base URL. (openai itself is included so its default is explicit;
     * anthropic / gemini / mistral are NOT here — they use their own helpers.)
     * Each brand's key is stored/resolved by its provider slug, admin + BYOK.
     */
    private const OAI_BASE = [
        'openai'     => 'https://api.openai.com/v1',
        'openrouter' => 'https://openrouter.ai/api/v1',
        'deepseek'   => 'https://api.deepseek.com',
        'xai'        => 'https://api.x.ai/v1',
        'perplexity' => 'https://api.perplexity.ai',
        'groq'       => 'https://api.groq.com/openai/v1',
        'together'   => 'https://api.together.xyz/v1',
        'fireworks'  => 'https://api.fireworks.ai/inference/v1',
        'qwen'       => 'https://dashscope-intl.aliyuncs.com/compatible-mode/v1',
        'moonshot'   => 'https://api.moonshot.ai/v1',
        'zai'        => 'https://api.z.ai/api/paas/v4',
        'cohere'     => 'https://api.cohere.ai/compatibility/v1',
        'nvidia'     => 'https://integrate.api.nvidia.com/v1',
        'llama'      => 'https://api.llama.com/compat/v1',
        'huggingface'=> 'https://router.huggingface.co/v1',
        'baidu'      => 'https://qianfan.baidubce.com/v2',
        'ai21'       => 'https://api.ai21.com/studio/v1',
        'reka'       => 'https://api.reka.ai/v1',
        'yi'         => 'https://api.01.ai/v1',
    ];

    /**
     * Every text provider callProvider() can actually reach: the
     * OpenAI-compatible brands above, plus the three with their own helpers.
     *
     * Validators MUST build their allow-list from here rather than hardcoding
     * one. The AI pickers are data-driven (they list whatever admin key is
     * active), so a hardcoded `in:openai,anthropic,gemini` meant the dropdown
     * offered Mistral while the endpoint rejected it with Laravel's stock
     * "The selected provider is invalid." — a dead option in the UI.
     *
     * @return array<int,string>
     */
    /**
     * A sane current model id per provider, used when an admin activates a key
     * but leaves default_model blank.
     *
     * The model pickers used to `continue` past such a row, so the provider
     * vanished from the dropdown with no explanation — the key was active, the
     * UI just silently refused to offer it.
     */
    public static function fallbackModel(string $provider): string
    {
        return match (strtolower($provider)) {
            'openai'     => 'gpt-5.6-luna',
            'anthropic'  => 'claude-sonnet-5-5',
            'gemini'     => 'gemini-flash-latest',
            'mistral'    => 'mistral-small-latest',
            'deepseek'   => 'deepseek-flash',
            'xai'        => 'grok-4.3',
            'groq'       => 'llama-3.3-70b-versatile',
            'perplexity' => 'sonar',
            'openrouter' => 'openai/gpt-5.6-sol',
            'qwen'       => 'qwen-plus',
            'moonshot'   => 'moonshot-v1-8k',
            'cohere'     => 'command-r',
            'together'   => 'meta-llama/Llama-3.3-70B-Instruct-Turbo',
            'fireworks'  => 'accounts/fireworks/models/gpt-oss-120b',
            default      => '',
        };
    }

    /**
     * Model ids that never existed or were retired, mapped to the current id
     * (checked against each provider's live model list, Oct 2026). Flows,
     * assistants and agents saved with an old default keep working without a
     * data migration. Unknown ids pass through unchanged.
     */
    private const MODEL_ALIASES = [
        'gpt-5.6-mini' => 'gpt-5.6-luna',
        'gpt-5.6'      => 'gpt-5.6-sol',
        'gpt-5.6-pro'  => 'gpt-5.6-sol',
        'grok-4-fast'  => 'grok-4.3',
        'deepseek-chat'     => 'deepseek-flash',
        'deepseek-reasoner' => 'deepseek-v4-pro',
        'ministral-3-14b-25-12' => 'ministral-14b-latest',
        'ministral-3-8b-25-12'  => 'ministral-8b-latest',
        'meta/llama-3.3-70b-instruct' => 'nvidia/nemotron-3-super-120b-a12b',
        'deepseek-ai/deepseek-r1'     => 'deepseek-ai/deepseek-v4.1-flash',
        'accounts/fireworks/models/llama-v3p3-70b-instruct' => 'accounts/fireworks/models/gpt-oss-120b',
        'accounts/fireworks/models/deepseek-v3'             => 'accounts/fireworks/models/gpt-oss-120b',
        'openai/gpt-6'         => 'openai/gpt-6-astra',
        'openai/gpt-5.6'       => 'openai/gpt-5.6-sol',
        'google/gemini-4'      => 'google/gemini-4-argon',
        'deepseek/deepseek-v4' => 'deepseek/deepseek-v4-pro',
    ];

    public static function currentModelId(string $model): string
    {
        $m = trim($model);
        if (isset(self::MODEL_ALIASES[$m])) {
            return self::MODEL_ALIASES[$m];
        }
        // Google retired the 1.5 / 2.0 lines; the -latest alias always resolves.
        if (preg_match('/^gemini-(1\.5|2\.0)-/', $m)) {
            return str_contains($m, 'pro') ? 'gemini-pro-latest' : 'gemini-flash-latest';
        }
        return $m;
    }

    public static function supportedProviders(): array
    {
        $base = array_merge(array_keys(self::OAI_BASE), ['anthropic', 'gemini', 'mistral']);
        // Admin-added custom endpoints (provider = custom_xxx) are selectable too.
        // Queried so validators + pickers accept whatever the admin has created.
        try {
            $customs = \App\Models\AdminAiKey::where('provider', 'like', 'custom%')
                ->pluck('provider')->all();
            $base = array_merge($base, $customs);
        } catch (\Throwable $e) { /* DB not ready (e.g. during migrate) — ignore */ }

        return array_values(array_unique($base));
    }

    /**
     * Why the last provider call produced nothing, in words a user can act on.
     * Null when the call succeeded or the provider gave no reason.
     *
     * The helpers return null on failure, which made every cause — bad key,
     * retired model id, safety block, token exhaustion — look identical to the
     * controllers. They now read this to say what actually went wrong.
     */
    private ?string $lastProviderError = null;

    public function lastProviderError(): ?string { return $this->lastProviderError; }

    /**
     * Per-call HTTP timeout override. Live replies keep the short 30s (60s with
     * an image) so a slow provider never stalls the inbox; one-shot generators
     * that ask for a large JSON object (a whole flow / campaign) raise it.
     */
    private ?int $timeoutOverride = null;

    public function withTimeout(int $seconds): static
    {
        $this->timeoutOverride = max(5, $seconds);
        return $this;
    }

    /** Admin per-request output cap for the current call (null = none). */
    private ?int $tokenCap = null;

    /** Room for a thinking/reasoning model to also answer, never above the admin cap. */
    private function reasoningBudget(int $maxTokens): int
    {
        $floor = max($maxTokens, 4096);
        return $this->tokenCap !== null ? min($floor, max($maxTokens, $this->tokenCap)) : $floor;
    }

    private function httpTimeout(bool $image): int
    {
        return $this->timeoutOverride ?? ($image ? 60 : 30);
    }

    /** Plain-language reason for a provider call that threw (timeout, DNS, TLS…). */
    private function describeProviderException(\Throwable $e): string
    {
        // Never echo a credential: mask ?key= / api_key= / Bearer values.
        $msg = preg_replace(['/([?&](?:key|api_key|apikey)=)[^&\s]+/i', '/(Bearer\s+)\S+/i'], ['$1***', '$1***'], $e->getMessage());
        if (stripos($msg, 'cURL error 28') !== false || stripos($msg, 'timed out') !== false) {
            return 'The AI provider did not answer within ' . $this->httpTimeout(false)
                . ' seconds. Try again, or pick a faster model (for example a "mini" model).';
        }
        if (stripos($msg, 'cURL error 6') !== false || stripos($msg, 'resolve host') !== false) {
            return 'The server could not reach the AI provider (DNS lookup failed). Check the server\'s internet / DNS.';
        }
        if (stripos($msg, 'cURL error 7') !== false || stripos($msg, 'cURL error 35') !== false || stripos($msg, 'SSL') !== false) {
            return 'The server could not connect to the AI provider: ' . mb_substr($msg, 0, 200);
        }
        return 'AI provider error: ' . mb_substr($msg, 0, 240);
    }

    public function __construct(private InboxDispatcher $dispatcher, private WalletService $wallet)
    {
    }

    /**
     * If the conversation has an AI agent assigned and auto_respond is on,
     * generate a reply and store + dispatch it. Returns the Message or null.
     */
    public function respondIfAssigned(Conversation $convo, ?string $flowContext = null): ?InboxMessage
    {
        if (!$convo->assignee_agent_id) {
            return null;
        }

        // Plan gate — workspaces whose package has access_ai_agents = false
        // can have a legacy assignee_agent_id row but must not auto-reply.
        // Otherwise a downgrade silently keeps the bot running.
        if ($convo->workspace_id) {
            $ws = Workspace::find($convo->workspace_id);
            if ($ws && !PlanLimitGuard::hasFeature($ws, 'access_ai_agents')) {
                Log::info('[AI-AGENT] skipped — plan does not include access_ai_agents', [
                    'workspace_id' => $ws->id, 'conv_id' => $convo->id,
                ]);
                return null;
            }
            // Meta Business Agent coexistence — if Meta's own agent is fronting
            // this workspace's WhatsApp, stand down so the customer never gets
            // two replies (one from Meta's agent, one from ours).
            if ($ws && $ws->suppressesOurAutoReply()) {
                Log::info('[AI-AGENT] skipped — Meta Business Agent is fronting this workspace', [
                    'workspace_id' => $ws->id, 'conv_id' => $convo->id, 'mode' => $ws->ai_responder_mode,
                ]);
                return null;
            }
        }

        // Defence-in-depth: only accept the assigned agent if it
        // belongs to the same workspace as the conversation. Without
        // this, an `assignee_agent_id` set to another workspace's agent
        // (data error, manual fixture, race during a workspace move)
        // would silently make the AI from one tenant reply to the
        // wrong tenant's customer.
        $agent = AiAgent::where('id', $convo->assignee_agent_id)
            ->when($convo->workspace_id, fn ($q) => $q->where('workspace_id', $convo->workspace_id))
            ->first();
        if (!$agent || !$agent->is_active || !$agent->auto_respond) {
            return null;
        }

        // Multi-device guard. If this agent is scoped to one or more
        // specific devices, skip the conversation when its inbound
        // device doesn't match. Lets one workspace run distinct AI
        // personas per paired number (e.g. "Sales bot" only on the
        // marketing line, "Support bot" only on the helpdesk line)
        // without cross-talk. Agents with no device_ids (the default)
        // handle every device — same behavior single-device installs
        // saw before this feature shipped.
        if (!$agent->handlesDevice($convo->device_id)) {
            Log::info('[AI-AGENT] skipped — device out of scope', [
                'agent_id'      => $agent->id,
                'conv_id'       => $convo->id,
                'conv_device'   => $convo->device_id,
                'agent_devices' => is_array($agent->device_ids) ? $agent->device_ids : [],
            ]);
            return null;
        }

        // Handoff check — run BEFORE generating a reply. If any condition
        // fires we hand off to humans instead of spinning more tokens.
        if ($agent->handoff_enabled ?? true) {
            $reason = $this->shouldHandoff($agent, $convo);
            if ($reason) {
                $this->triggerHandoff($agent, $convo, $reason);
                return null;
            }
        }

        // Billing is plan-first via OverflowBilling inside InboxDispatcher::send()
        // — free under the workspace's monthly_messages_limit, 1 wallet credit only
        // on overflow. No wallet pre-gate here: an active plan must not be blocked
        // (and the LLM call already spent) just because the wallet sits at 0. When
        // the workspace is genuinely over-cap AND out of wallet credits the
        // dispatcher throws PlanLimitReachedException, which we catch below to hand
        // off (same intent as the old out-of-credits gate, but plan-aware).
        $reply = $this->generateReply($agent, $convo, $flowContext);
        if (!$reply) {
            Log::warning('[AI-AGENT] empty reply from LLM', [
                'agent_id'   => $agent->id,
                'conv_id'    => $convo->id,
                'provider'   => $agent->provider,
                'model'      => $agent->model,
            ]);
            return null;
        }

        // Resolve device phone for outbound routing — same pattern as
        // TeamInboxController::reply(). The from_number is what Node uses
        // to look up the paired WhatsApp session.
        $device = Device::find($convo->device_id);
        $fromNumber = $device
            ? preg_replace('/\D+/', '', (string) ($device->country_code . $device->phone_number))
            : '';

        // Resolve target — prefer raw_jid so LID-routed convos go to the
        // right number (same logic as TeamInboxController reply).
        $meta = [];
        if ($convo->raw_jid) {
            $meta['target_jid'] = $convo->raw_jid;
        }

        // Resolve the recipient phone the SAME robust way human replies do
        // (TeamInboxController::reply): the most recent inbound message's
        // from_number is the real customer number. raw_jid digits are only a
        // last resort — they're EMPTY when raw_jid is null and a fabricated
        // number for LID-routed convos, which is why AI replies were dying at
        // dispatch with "no recipient" while human replies went through.
        $toNumber = InboxMessage::query()
            ->where('conversation_id', $convo->id)
            ->where('direction', 'in')
            ->orderByDesc('id')
            ->value('from_number');
        if (!$toNumber && $convo->raw_jid) {
            $toNumber = preg_replace('/\D+/', '', (string) $convo->raw_jid);
        }
        if (!$toNumber && $convo->title && preg_match('/\+?(\d{8,15})/', (string) $convo->title, $m)) {
            $toNumber = $m[1];
        }

        // Create the outbound message row first so it's visible in the thread
        // even if the Baileys dispatch fails.
        $msg = InboxMessage::create([
            'conversation_id' => $convo->id,
            'user_id'         => $convo->user_id,
            'agent_id'        => $agent->id,
            'direction'       => 'out',
            'from_number'     => $fromNumber,
            'to_number'       => (string) ($toNumber ?: ''),
            'body'            => $reply,
            'meta'            => !empty($meta) ? $meta : null,
            'status'          => 'pending',
            'sent_at'         => now(),
        ]);

        // Update conversation preview + timestamps.
        $convo->update([
            'preview'          => mb_substr($reply, 0, 191),
            'last_message_at'  => now(),
            'last_outbound_at' => now(),
        ]);

        $agent->increment('messages_sent');

        // Dispatch via the same dispatcher used by human replies. This handles
        // provider resolution (Baileys/WABA/Twilio), auth, URL building, logging
        // AND plan-first billing (OverflowBilling) — we get all that for free.
        try {
            $result = $this->dispatcher->send($msg, $convo->platform ?? 'W');
            if (!($result['ok'] ?? false)) {
                Log::warning('[AI-AGENT] dispatch failed', [
                    'agent_id' => $agent->id,
                    'conv_id'  => $convo->id,
                    'error'    => $result['error'] ?? 'unknown',
                ]);
                $msg->update(['status' => 'failed', 'failure_reason' => $result['error'] ?? 'dispatch failed']);
            } else {
                // Stash the provider's wa_message_id so future pin/star/
                // react actions on the AI's reply can target it.
                $update = ['status' => 'sent', 'sent_at' => now()];
                if (!empty($result['provider_id'])) {
                    $existingMeta = is_array($msg->meta) ? $msg->meta : [];
                    $update['meta'] = array_merge($existingMeta, ['wa_message_id' => (string) $result['provider_id']]);
                }
                $msg->update($update);
            }
        } catch (\App\Exceptions\PlanLimitReachedException $e) {
            // Over plan cap AND wallet empty — hand off to a human rather than
            // keep burning LLM spend on undeliverable replies (mirrors the old
            // out-of-credits handoff, now plan-aware).
            Log::warning('[AI-AGENT] plan cap reached — handing off', [
                'agent_id' => $agent->id, 'conv_id' => $convo->id,
            ]);
            $msg->update(['status' => 'failed', 'failure_reason' => mb_substr($e->getMessage(), 0, 191)]);
            $this->triggerHandoff($agent, $convo, 'out_of_credits');
        } catch (\Throwable $e) {
            Log::error('[AI-AGENT] dispatch exception: ' . $e->getMessage(), ['agent_id' => $agent->id]);
            $msg->update(['status' => 'failed', 'failure_reason' => $e->getMessage()]);
        }

        // Self-rate the reply (best-effort, non-blocking). The agent
        // scores its own answer 1–10 and writes a one-line rationale.
        // Operator-visible only — never sent to the customer.
        try {
            $this->selfRate($agent, $convo, $msg, $reply);
        } catch (\Throwable $e) {
            Log::info('[AI-AGENT] self-rate skipped: ' . $e->getMessage());
        }

        return $msg;
    }

    /**
     * Voice-assistant-driven text reply. When a conversation has been
     * assigned to an AiCallAssistant from /team-inbox we land here on
     * every inbound. The Voice Assistant's configuration (system_prompt
     * + ai_provider/model) drives the same callProvider path used by
     * AiAgent — we just don't have an AiAgent row to bill or self-rate
     * against, so this is a slimmer version of respondIfAssigned.
     *
     * Returns the outbound InboxMessage on successful send, null otherwise.
     */
    public function respondAsVoiceAssistant(Conversation $convo, int $assistantId): ?InboxMessage
    {
        // Plan gate — voice-assistant text replies share the AI agents
        // feature flag. A workspace downgraded off `access_ai_agents`
        // must stop both AiAgent and AiCallAssistant auto-replies.
        if ($convo->workspace_id) {
            $ws = Workspace::find($convo->workspace_id);
            if ($ws && !PlanLimitGuard::hasFeature($ws, 'access_ai_agents')) {
                Log::info('[AI-VOICE] skipped — plan does not include access_ai_agents', [
                    'workspace_id' => $ws->id, 'conv_id' => $convo->id,
                ]);
                return null;
            }
        }

        $assistant = \App\Models\AiCallAssistant::find($assistantId);
        if (!$assistant || !$assistant->is_active) {
            return null;
        }
        // Status flag is the operator-controlled go/no-go.
        if ($assistant->status !== 'live') {
            return null;
        }

        // Build prompt context — last N inbound messages so the model
        // has the conversation history, same as generateReply does for
        // AiAgent. Use the latest inbound as the immediate user prompt.
        $history = InboxMessage::query()
            ->where('conversation_id', $convo->id)
            ->orderByDesc('id')
            ->limit(15)
            ->get()
            ->reverse()
            ->values();
        $transcript = $history->map(fn ($m) =>
            ($m->direction === 'in' ? 'Customer' : 'Agent') . ': ' . ($m->body ?? '')
        )->implode("\n");

        $systemPrompt = trim((string) $assistant->ai_system_prompt) ?:
            'You are a helpful WhatsApp assistant. Reply only with the message text — no prefix, no signature.';

        $reply = $this->callProvider(
            provider:     (string) $assistant->ai_provider,
            model:        (string) $assistant->ai_model,
            workspaceId:  (int) $convo->workspace_id,
            systemPrompt: $systemPrompt,
            userPrompt:   "Conversation so far:\n" . $transcript . "\n\nWrite the next reply to the customer. Keep it WhatsApp-natural — short, no 'Agent:' prefix.",
            maxTokens:    400,
            temperature:  0.7,
        );

        if (!$reply || trim($reply) === '') {
            Log::warning('[VOICE-AS] empty reply', ['assistant_id' => $assistant->id, 'conv_id' => $convo->id]);
            return null;
        }

        // Billing is plan-first via OverflowBilling inside InboxDispatcher::send()
        // — free under monthly_messages_limit, wallet credit only on overflow.
        // No wallet pre-gate / charge / refund here.
        $device = Device::find($convo->device_id);
        $fromNumber = $device
            ? preg_replace('/\D+/', '', (string) ($device->country_code . $device->phone_number))
            : '';

        $meta = ['voice_assistant_id' => $assistant->id, 'voice_assistant_name' => $assistant->name];
        if ($convo->raw_jid) $meta['target_jid'] = $convo->raw_jid;

        $msg = InboxMessage::create([
            'conversation_id' => $convo->id,
            'user_id'         => $convo->user_id,
            'direction'       => 'out',
            'from_number'     => $fromNumber,
            'to_number'       => $convo->raw_jid ? preg_replace('/\D+/', '', $convo->raw_jid) : '',
            'body'            => $reply,
            'meta'            => $meta,
            'status'          => 'pending',
            'sent_at'         => now(),
        ]);
        $convo->update([
            'preview'          => mb_substr($reply, 0, 191),
            'last_message_at'  => now(),
            'last_outbound_at' => now(),
        ]);

        try {
            $result = $this->dispatcher->send($msg, $convo->platform ?? 'W');
            if (!($result['ok'] ?? false)) {
                $msg->update(['status' => 'failed', 'failure_reason' => $result['error'] ?? 'dispatch failed']);
            } else {
                $update = ['status' => 'sent', 'sent_at' => now()];
                if (!empty($result['provider_id'])) {
                    $update['meta'] = array_merge($meta, ['wa_message_id' => (string) $result['provider_id']]);
                }
                $msg->update($update);
            }
        } catch (\App\Exceptions\PlanLimitReachedException $e) {
            Log::warning('[VOICE-AS] plan cap reached', ['assistant_id' => $assistant->id, 'conv_id' => $convo->id]);
            $msg->update(['status' => 'failed', 'failure_reason' => mb_substr($e->getMessage(), 0, 191)]);
        } catch (\Throwable $e) {
            Log::error('[VOICE-AS] dispatch exception: ' . $e->getMessage(), ['assistant_id' => $assistant->id]);
            $msg->update(['status' => 'failed', 'failure_reason' => $e->getMessage()]);
        }
        return $msg;
    }

    /**
     * Ask the same model to score its own reply on 1–10 with a one-line
     * reason. Stored on Message::quality_score + quality_note. Operator
     * sees it in /team-inbox/analytics/ai-agents — never visible to the
     * customer. Best-effort; failures are swallowed.
     */
    public function selfRate(AiAgent $agent, Conversation $convo, InboxMessage $msg, string $reply): void
    {
        $lastInbound = InboxMessage::query()
            ->where('conversation_id', $convo->id)
            ->where('direction', 'in')
            ->orderByDesc('id')
            ->value('body');
        if (!$lastInbound) $lastInbound = '(no prior customer message)';

        $rubric = "You are auditing your OWN response to a customer message. " .
                  "Score the response on a scale of 1 to 10 (10 = perfect, on-topic, helpful, polite). " .
                  "Reply with ONE line in EXACTLY this JSON format: {\"score\": <int 1-10>, \"note\": \"<one short sentence>\"}\n\n" .
                  "Customer asked:\n" . mb_substr($lastInbound, 0, 800) . "\n\n" .
                  "Your response was:\n" . mb_substr($reply, 0, 800);

        $raw = $this->callProvider(
            provider:     $agent->provider,
            model:        $agent->model,
            workspaceId:  $convo->workspace_id,
            systemPrompt: 'You are a strict quality auditor. Return ONLY valid JSON, no prose.',
            userPrompt:   $rubric,
            maxTokens:    100,
            temperature:  0.0,
        );
        if (!$raw) return;

        // Strip code fences if the model wrapped its JSON.
        $clean = trim(preg_replace('/^```(?:json)?\s*|\s*```$/m', '', $raw));
        $data  = json_decode($clean, true);
        if (!is_array($data)) return;
        $score = isset($data['score']) ? (int) $data['score'] : 0;
        $note  = isset($data['note'])  ? mb_substr((string) $data['note'], 0, 191) : null;
        if ($score < 1 || $score > 10) return;

        $msg->update([
            'quality_score' => $score,
            'quality_note'  => $note,
        ]);
    }

    /**
     * Generate a reply text using the agent's LLM config.
     * Called by respondIfAssigned() and by the inline test endpoint.
     */
    public function generateReply(AiAgent $agent, Conversation $convo, ?string $flowContext = null): ?string
    {
        $history = InboxMessage::query()
            ->where('conversation_id', $convo->id)
            ->orderByDesc('id')
            ->limit(20)
            ->get()
            ->reverse()
            ->values();

        $transcript = $history->map(function ($m) {
            $who = $m->direction === 'in' ? 'Customer' : 'Agent';
            return $who . ': ' . ($m->body ?? '');
        })->implode("\n");

        // "Chats" permission — when the agent is NOT allowed to read the chat
        // history, strip the transcript down to just the customer's latest
        // message, so it replies to what was asked without seeing the past
        // back-and-forth. Default-on for legacy agents (canRead() fallback).
        if (!$agent->canRead('chats')) {
            $lastIn = $history->where('direction', 'in')->last();
            $transcript = 'Customer: ' . ($lastIn->body ?? '');
        }

        $toneHint = match ($agent->tone) {
            'friendly'   => 'Be warm, friendly, and conversational. Use the customer\'s name if known.',
            'concise'    => 'Be extremely brief — 1-2 sentences max. No pleasantries.',
            'empathetic' => 'Show genuine empathy and understanding. Acknowledge feelings first.',
            default      => 'Be professional, clear, and helpful.',
        };

        $systemPrompt = $agent->system_prompt
            ? trim($agent->system_prompt) . "\n\n" . $toneHint
            : "You are a helpful WhatsApp business assistant. " . $toneHint
              . "\n\nImportant: Reply only with the message text. Do NOT prefix with 'Agent:' or your name. Keep responses concise and natural for WhatsApp.";

        // Real-time translation — when the conversation's customer language is
        // pinned (and translation is on for the workspace), tell the model to
        // reply natively in that language. This is higher quality than
        // round-tripping an English reply, and the outbound translator then
        // correctly no-ops (the reply is already in the customer's language).
        try {
            $custLang = strtolower(trim((string) ($convo->customer_language ?? '')));
            if ($custLang !== '') {
                $cfg = app(\App\Services\Inbox\ConversationTranslationService::class)->config($convo->workspace_id);
                if ($cfg['enabled'] && $custLang !== $cfg['lang']) {
                    $systemPrompt .= "\n\nThe customer is writing in language code \"{$custLang}\". Reply ENTIRELY in that same language, naturally.";
                }
            }
        } catch (\Throwable $e) { /* language hint is best-effort */ }

        // Inject the workspace's saved replies into the system prompt
        // when the agent opted in. Caps at 15 (by used_count desc) so
        // token usage stays predictable — operators get the bulk of the
        // signal from their most-used responses anyway.
        if ($agent->canRead('saved_replies')) {
            $cannedBlock = $this->cannedRepliesBlock((int) ($convo->workspace_id ?? 0));
            if ($cannedBlock !== '') {
                $systemPrompt .= "\n\n" . $cannedBlock;
            }
        }

        // Knowledge base — when the agent is linked to a trained /ai-training
        // assistant, fold that assistant's knowledge (URLs / text / Q&A) into the
        // system prompt so the inbox AI answers FROM that knowledge. Reuses the
        // exact context builder the Flow AI node / chat widget uses, so the two
        // stay consistent. Null link → unchanged behaviour.
        $kbId = (int) ($agent->knowledge_assistant_id ?? 0);
        if ($kbId > 0 && $agent->canRead('knowledge')) {
            try {
                $assistant = \App\Models\AiChatAssistant::query()
                    ->where('workspace_id', (int) ($agent->workspace_id ?? 0))
                    ->find($kbId);
                if ($assistant && $assistant->isActive()) {
                    $ctx = app(\App\Services\AiChat\AiChatService::class)->contextFor($assistant);
                    if (trim($ctx) !== '') {
                        $systemPrompt .= "\n\n--- Knowledge base ---\n" . $ctx . "\n--- End knowledge base ---"
                            . "\n\nAnswer using the knowledge base above when it is relevant. If the answer isn't there, say so rather than inventing details.";
                    }
                }
            } catch (\Throwable $e) {
                \Log::warning('[AI-AGENT] knowledge base inject failed: ' . $e->getMessage(), ['agent' => $agent->id]);
            }
        }

        // ── Permission-gated data sources (contact / orders / catalog) ──
        // Injected ONLY when the operator granted the agent that permission, so
        // the AI never sees customer PII or commerce data it wasn't allowed to.
        $wsId = (int) ($convo->workspace_id ?? 0);
        $contact = ($agent->canRead('contact') || $agent->canRead('orders'))
            ? $this->resolveContactForConvo($convo)
            : null;

        if ($agent->canRead('contact') && $contact) {
            $block = $this->contactProfileBlock($contact);
            if ($block !== '') $systemPrompt .= "\n\n" . $block;
        }
        if ($agent->canRead('orders') && $contact) {
            $block = $this->customerOrdersBlock($wsId, $contact);
            if ($block !== '') $systemPrompt .= "\n\n" . $block;
        }
        if ($agent->canRead('catalog')) {
            $block = $this->catalogBlock($wsId);
            if ($block !== '') $systemPrompt .= "\n\n" . $block;
        }

        // Flow answers — when the AI node runs at the END of a flow (after Ask
        // nodes / a WhatsApp Form the customer filled), the collected answers
        // are passed in so the agent replies BASED ON what the customer already
        // chose/entered, and never re-asks. These are structured answers that
        // aren't otherwise in the plain-text transcript (a WhatsApp Form
        // submission in particular is not readable in the message history).
        if ($flowContext !== null && trim($flowContext) !== '') {
            $systemPrompt .= "\n\n--- What the customer already provided in the automated flow ---\n"
                . trim($flowContext)
                . "\n--- End flow answers ---"
                . "\n\nThe customer answered these questions / filled this form BEFORE reaching you. Use these answers to inform your reply, and do NOT ask again for anything already provided above.";
        }

        // Web search — opt-in per agent ("Web search" box) and only when the
        // admin has saved a search key. The model may answer with one
        // "SEARCH_WEB: query" line; resolve() below runs it and asks again.
        $webSearch = null;
        if ($agent->canRead('web')) {
            $webSearch = app(\App\Services\AiChat\WebSearchService::class);
            if ($webSearch->configured()) {
                $systemPrompt .= "\n\n" . $webSearch->instruction();
            } else {
                $webSearch = null;
            }
        }

        // Vision — if the customer's latest inbound message is an image,
        // attach it so the agent can actually SEE and answer about it
        // (product photo, screenshot, receipt, damaged item, etc.). When
        // there's no image this is null and the call is unchanged.
        $image = $this->resolveInboundImage($convo);

        $userPrompt = "Conversation history:\n" . $transcript
            . ($image ? "\n\nThe customer's latest message includes an image (attached). Look at it and reply about what it shows." : "")
            . "\n\nWrite the next reply to the customer. Match their language. Reply only with the message — no prefix, no signature.";

        $reply = $this->callProvider(
            provider:     $agent->provider,
            model:        $agent->model,
            workspaceId:  (int) ($convo->workspace_id ?? 0),
            systemPrompt: $systemPrompt,
            userPrompt:   $userPrompt,
            maxTokens:    $agent->max_tokens,
            temperature:  $agent->temperatureFloat(),
            image:        $image,
        );

        // Graceful fallback: if we attached an image but got nothing back
        // (most likely the agent's configured model isn't vision-capable
        // and the provider rejected the image block), retry once text-only
        // so the customer still gets a reply from any caption / context.
        if ($image && ($reply === null || trim($reply) === '')) {
            Log::info('[AI-AGENT] vision reply empty — retrying text-only', [
                'model' => $agent->model, 'conv_id' => $convo->id,
            ]);
            $reply = $this->callProvider(
                provider:     $agent->provider,
                model:        $agent->model,
                workspaceId:  (int) ($convo->workspace_id ?? 0),
                systemPrompt: $systemPrompt,
                userPrompt:   $userPrompt,
                maxTokens:    $agent->max_tokens,
                temperature:  $agent->temperatureFloat(),
            );
        }

        if ($webSearch) {
            $reply = $webSearch->resolve($reply, fn (string $results) => $this->callProvider(
                provider:     $agent->provider,
                model:        $agent->model,
                workspaceId:  (int) ($convo->workspace_id ?? 0),
                systemPrompt: $systemPrompt . "\n\n" . $results,
                userPrompt:   $userPrompt,
                maxTokens:    $agent->max_tokens,
                temperature:  $agent->temperatureFloat(),
            ), (int) ($convo->workspace_id ?? 0));
        }

        return $reply;
    }

    /**
     * If the customer's MOST RECENT inbound message is an image, return
     * ['mime' => ..., 'b64' => ...] so the LLM call can include it as a
     * vision block. Returns null when there's no fresh inbound image, the
     * file can't be resolved on disk, or it exceeds the size cap — which
     * keeps the text path (and non-vision models) working unchanged.
     *
     * Scoped to "still the latest inbound" so a long text follow-up after
     * the picture doesn't re-upload (and re-bill) the same image on every
     * subsequent reply.
     */
    private function resolveInboundImage(Conversation $convo): ?array
    {
        $msg = InboxMessage::query()
            ->where('conversation_id', $convo->id)
            ->where('direction', 'in')
            ->where('media_type', 'image')
            ->whereNotNull('media_path')
            ->orderByDesc('id')
            ->first();
        if (!$msg) return null;

        // Only "see" the image while it's the customer's latest turn — bail
        // if any newer inbound text/media has arrived since.
        $hasNewerInbound = InboxMessage::query()
            ->where('conversation_id', $convo->id)
            ->where('direction', 'in')
            ->where('id', '>', $msg->id)
            ->exists();
        if ($hasNewerInbound) return null;

        $path = ltrim((string) $msg->media_path, '/\\');
        if ($path === '') return null;

        // Inbound media lives on the active media disk (cloud when enabled,
        // else the local `public` disk WaInboundController writes to). Read
        // from that disk so vision works whether media is local or cloud.
        $disk = media_storage();
        try {
            if (!$disk->exists($path)) return null;

            // Size cap — 4MB raw stays under every provider's per-image base64
            // limit (Anthropic's ~5MB is the tightest) and avoids HTTP timeouts.
            $size = $disk->size($path);
            if ($size === null || $size <= 0 || $size > 4_000_000) return null;

            $bytes = $disk->get($path);
        } catch (\Throwable $e) {
            return null;
        }
        if ($bytes === null || $bytes === '') return null;

        return [
            'mime' => $this->imageMimeFromPath($path),
            'b64'  => base64_encode($bytes),
        ];
    }

    /** Map a file extension to an image MIME accepted by all 3 providers. */
    private function imageMimeFromPath(string $path): string
    {
        return match (strtolower(pathinfo($path, PATHINFO_EXTENSION))) {
            'png'         => 'image/png',
            'webp'        => 'image/webp',
            'gif'         => 'image/gif',
            'jpg', 'jpeg' => 'image/jpeg',
            default       => 'image/jpeg',
        };
    }

    /**
     * Resolve the Contact behind a conversation — by its linked contact_id.
     * Used only by the permission-gated contact/orders injectors. Returns null
     * when there's no linked contact (we deliberately skip the expensive
     * decrypt-and-scan-by-phone fallback on the reply hot path).
     */
    private function resolveContactForConvo($convo): ?\App\Models\Contact
    {
        try {
            $cid = (int) ($convo->contact_id ?? 0);
            return $cid > 0 ? \App\Models\Contact::find($cid) : null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    /** Customer profile block — name, email, address, tags, custom attributes. */
    private function contactProfileBlock(\App\Models\Contact $contact): string
    {
        try {
            $bits = [];
            if (trim((string) ($contact->name ?? '')) !== '')    $bits[] = 'Name: ' . trim((string) $contact->name);
            if (trim((string) ($contact->email ?? '')) !== '')   $bits[] = 'Email: ' . trim((string) $contact->email);
            if (trim((string) ($contact->address ?? '')) !== '') $bits[] = 'Address: ' . trim((string) $contact->address);
            try {
                $tags = $contact->tags()->pluck('name')->all();
                if ($tags) $bits[] = 'Tags: ' . implode(', ', $tags);
            } catch (\Throwable $e) { /* tags optional */ }
            $attrs = is_array($contact->custom_attributes ?? null) ? $contact->custom_attributes : [];
            foreach ($attrs as $k => $v) {
                if (is_scalar($v) && (string) $v !== '') {
                    $bits[] = ucfirst(str_replace('_', ' ', (string) $k)) . ': ' . $v;
                }
            }
            if (!$bits) return '';
            return "--- Customer profile ---\n" . implode("\n", $bits)
                . "\n--- End customer profile ---\n\nUse these details to personalise your reply; do not read them back verbatim unless asked.";
        } catch (\Throwable $e) {
            return '';
        }
    }

    /** The customer's recent orders (max 5), by matching phone, for sales/support agents. */
    private function customerOrdersBlock(int $workspaceId, \App\Models\Contact $contact): string
    {
        try {
            if ($workspaceId === 0) return '';
            $phone = preg_replace('/\D+/', '', (string) $contact->mobile);
            if ($phone === '') return '';
            $orders = \App\Models\WaOrder::query()
                ->where('workspace_id', $workspaceId)
                ->where('customer_phone', $phone)
                ->orderByDesc('id')->limit(5)->get();
            if ($orders->isEmpty()) return '';
            $lines = $orders->map(function ($o) {
                $items = is_array($o->items_json)
                    ? collect($o->items_json)->map(fn ($i) => trim(($i['title'] ?? '') . ' x' . ($i['qty'] ?? 1)))->filter()->implode(', ')
                    : '';
                $name = $o->meta_json['name'] ?? ('#' . $o->id);
                $total = number_format(((int) ($o->total_minor ?? 0)) / 100, 2) . ' ' . (string) ($o->currency_code ?? '');
                return '• ' . $name . ' — ' . (string) ($o->status ?? '') . ' — ' . $total . ($items !== '' ? ' (' . $items . ')' : '');
            })->all();
            return "--- Customer's recent orders ---\n" . implode("\n", $lines) . "\n--- End orders ---";
        } catch (\Throwable $e) {
            return '';
        }
    }

    /** The workspace product catalog (name + price, max 40) so the AI can quote real products. */
    public function catalogBlock(int $workspaceId): string
    {
        try {
            if ($workspaceId === 0) return '';
            $products = \App\Models\WaProduct::query()
                ->where('workspace_id', $workspaceId)
                ->where('status', 'active')
                ->orderByDesc('id')->limit(40)
                ->get(['name', 'price_minor', 'currency_code', 'in_stock']);
            if ($products->isEmpty()) return '';
            $lines = $products->map(function ($p) {
                $price = number_format(((int) ($p->price_minor ?? 0)) / 100, 2) . ' ' . (string) ($p->currency_code ?? '');
                return '• ' . (string) $p->name . ' — ' . $price . (($p->in_stock ?? true) ? '' : ' (out of stock)');
            })->all();
            return "--- Product catalog ---\n" . implode("\n", $lines)
                . "\n--- End catalog ---\n\nRecommend only products listed above; never invent products, prices or stock.";
        } catch (\Throwable $e) {
            return '';
        }
    }

    /**
     * Pulls the workspace's most-used saved replies (capped at 15) and
     * formats them as a "canned responses" block for the AI's system
     * prompt. The LLM is told to USE them when a customer question is
     * close — keeps the agent on-brand without hand-coding every FAQ
     * into the system prompt.
     */
    private function cannedRepliesBlock(int $workspaceId): string
    {
        if ($workspaceId === 0) return '';
        $replies = \App\Models\SavedReply::query()
            ->forWorkspace($workspaceId)
            ->whereNull('user_id') // only workspace-wide (not personal)
            ->orderByDesc('used_count')
            ->orderBy('id')
            ->limit(15)
            ->get(['title', 'shortcut', 'body']);
        if ($replies->isEmpty()) return '';

        $lines = $replies->map(function ($r) {
            $title = trim((string) $r->title);
            $body  = trim((string) $r->body);
            // Keep each entry compact — title as label, body as the
            // actual response text.
            return '- ' . $title . ' → "' . mb_substr($body, 0, 280) . '"';
        })->implode("\n");

        return "Canned responses available for this workspace. When a customer's question matches one of these scenarios, reply with the response text below (you may lightly adapt for tone, but keep the meaning). Otherwise, answer freely.\n\n" . $lines;
    }

    /**
     * Direct LLM call — used for test-agent endpoint and by generateReply().
     * Workspace key takes priority over env fallback.
     */
    public function callProvider(
        string $provider,
        string $model,
        int $workspaceId,
        string $systemPrompt,
        string $userPrompt,
        int $maxTokens = 512,
        float $temperature = 0.7,
        ?array $image = null,   // {mime, b64} — optional vision attachment
        bool $jsonMode = false, // force a strict JSON object reply (extraction)
    ): ?string {
        $this->lastProviderError = null; // never report a previous call's reason
        $this->tokenCap = null;
        $model = self::currentModelId($model);
        // Unified resolver: workspace BYOK (if plan allows) → admin's
        // active global key from admin_ai_keys. No env fallback — admin
        // is the single source of truth, otherwise a stale .env key could
        // silently override a deliberately deactivated admin row.
        $workspace = $workspaceId > 0 ? \App\Models\Workspace::find($workspaceId) : null;
        $apiKey = \App\Services\AiKeyResolver::keyFor($workspace, $provider);

        if (!$apiKey) {
            Log::warning("[AI-AGENT] No API key for provider={$provider} workspace={$workspaceId}");
            $this->lastProviderError = 'No active API key for this AI provider. Add one in Admin > API keys.';
            return null;
        }

        // Platform hard ceiling on output tokens per request — admin sets it on
        // /admin/api-keys (extra_config.max_tokens) so a single AI call can never
        // burn more than this, regardless of what the assistant/node requested.
        // Blank/0 = no extra cap (use whatever was requested). Prevents runaway
        // token spend on top of the per-plan monthly cap (AiTokenMeter).
        $adminRow = null;
        try {
            $adminRow = \App\Models\AdminAiKey::where('provider', $provider)->first();
            $adminCap = (int) ($adminRow?->extra_config_array['max_tokens'] ?? 0);
            $this->tokenCap = $adminCap > 0 ? $adminCap : null;
            if ($adminCap > 0 && $maxTokens > $adminCap) {
                $maxTokens = $adminCap;
            }
        } catch (\Throwable $e) { /* never block a send on the cap lookup */ }

        try {
            // 20 AI brands as first-class providers. Anthropic + Gemini have
            // their own APIs; Mistral keeps its native helper; EVERY other brand
            // speaks the OpenAI /chat/completions API, so we reach it with
            // callOpenAI + that brand's base URL (see self::OAI_BASE). Each brand
            // has its own key (admin global + per-workspace BYOK, resolved above).
            if ($provider === 'anthropic') {
                $reply = $this->callAnthropic($apiKey, $model, $systemPrompt, $userPrompt, $maxTokens, $temperature, $image, $jsonMode);
            } elseif ($provider === 'gemini') {
                $reply = $this->callGemini($apiKey, $model, $systemPrompt, $userPrompt, $maxTokens, $temperature, $image, $jsonMode);
            } elseif ($provider === 'mistral') {
                $reply = $this->callMistral($apiKey, $model, $systemPrompt, $userPrompt, $maxTokens, $temperature, $jsonMode);
            } elseif (str_starts_with($provider, 'custom')) {
                // Custom / Other — one of the admin's custom OpenAI-compatible
                // endpoints (provider = custom_xxx), each a row with its own
                // base_url + key + model. Plan-gated: only workspaces whose plan
                // grants access_ai_custom_model may use any custom endpoint.
                if (!\App\Services\PlanLimitGuard::hasFeature($workspace, 'access_ai_custom_model')) {
                    Log::warning('[AI-AGENT] custom endpoint blocked — plan lacks access_ai_custom_model', ['workspace' => $workspaceId]);
                    $this->lastProviderError = 'Your plan does not include custom AI endpoints.';
                    return null;
                }
                $cfg  = $adminRow?->extra_config_array ?? [];
                $base = trim((string) ($cfg['base_url'] ?? ''));
                if ($base === '' || !preg_match('#^https?://#i', $base)) {
                    Log::warning('[AI-AGENT] custom endpoint missing/invalid base_url');
                    $this->lastProviderError = 'Custom AI endpoint is not configured (base URL missing).';
                    return null;
                }
                // The admin's configured model is authoritative; a per-agent model
                // string overrides it only when explicitly set.
                $useModel = $model !== '' ? $model : (string) ($adminRow?->default_model ?? '');
                $reply = $this->callOpenAI($apiKey, $useModel, $systemPrompt, $userPrompt, $maxTokens, $temperature, $image, $jsonMode, $base);
            } elseif (isset(self::OAI_BASE[$provider])) {
                $reply = $this->callOpenAI($apiKey, $model, $systemPrompt, $userPrompt, $maxTokens, $temperature, $image, $jsonMode, self::OAI_BASE[$provider]);
            } else {
                $reply = null;
            }

            // Meter token usage so the AI dashboard + monthly cap see this call.
            // Counts are estimated (~4 chars/token) since the per-provider
            // helpers return only the reply text; billed_against follows whether
            // the resolved key was the workspace's own (BYOK) or a platform key.
            // Wrapped — metering must never block or fail a live reply.
            if ($reply !== null && $workspace) {
                try {
                    $byokKey = \App\Models\AiProviderKey::keyFor($workspaceId, $provider);
                    $billed  = ($byokKey && $byokKey === $apiKey) ? 'workspace' : 'admin';
                    $promptT = (int) ceil((mb_strlen($systemPrompt) + mb_strlen($userPrompt)) / 4) + ($image ? 700 : 0);
                    $compT   = (int) ceil(mb_strlen((string) $reply) / 4);
                    \App\Services\AiTokenMeter::record($workspace, $provider, $model, $promptT, $compT, $billed);
                } catch (\Throwable $e) { /* metering is best-effort */ }
            }

            return $reply;
        } catch (\Throwable $e) {
            Log::error("[AI-AGENT] provider={$provider} model={$model} error: " . $e->getMessage());
            $this->lastProviderError = $this->describeProviderException($e);
            return null;
        }
    }

    /**
     * Same provider routing as callProvider(), but with an EXPLICIT api key and
     * NO workspace key-resolution or token metering. For platform features that
     * hold their own admin-set key and are not tied to any workspace/BYOK — e.g.
     * the Client Support Bot's AI + web tiers. Returns reply text or null.
     */
    public function callProviderWithKey(
        string $provider,
        string $model,
        string $apiKey,
        string $systemPrompt,
        string $userPrompt,
        int $maxTokens = 512,
        float $temperature = 0.7,
    ): ?string {
        // Clear first so a caller never reads a reason left over from an
        // earlier, unrelated call.
        $this->lastProviderError = null;
        $this->tokenCap = null;
        $model = self::currentModelId($model);

        if (trim($apiKey) === '') {
            $this->lastProviderError = "No API key is configured for {$provider}.";
            return null;
        }
        try {
            if ($provider === 'anthropic') {
                return $this->callAnthropic($apiKey, $model, $systemPrompt, $userPrompt, $maxTokens, $temperature);
            }
            if ($provider === 'gemini') {
                return $this->callGemini($apiKey, $model, $systemPrompt, $userPrompt, $maxTokens, $temperature);
            }
            if ($provider === 'mistral') {
                return $this->callMistral($apiKey, $model, $systemPrompt, $userPrompt, $maxTokens, $temperature);
            }
            if (isset(self::OAI_BASE[$provider])) {
                return $this->callOpenAI($apiKey, $model, $systemPrompt, $userPrompt, $maxTokens, $temperature, null, false, self::OAI_BASE[$provider]);
            }
            return null;
        } catch (\Throwable $e) {
            Log::error("[SUPPORT-BOT] provider={$provider} model={$model} error: " . $e->getMessage());
            $this->lastProviderError = $this->describeProviderException($e);
            return null;
        }
    }

    private function envKey(string $provider): ?string
    {
        return match ($provider) {
            'openai'    => env('OPENAI_API_KEY')    ?: null,
            'anthropic' => env('ANTHROPIC_API_KEY') ?: null,
            'gemini'    => env('GEMINI_API_KEY')    ?: null,
            'mistral'   => env('MISTRAL_API_KEY')   ?: null,
            default     => null,
        };
    }

    /**
     * Mistral chat completions — OpenAI-compatible JSON API
     * (https://api.mistral.ai/v1/chat/completions). Bearer auth, same
     * messages shape, supports response_format:json_object on the large
     * models for our structured-extraction (order parse / farm record)
     * flows. No vision here — Mistral's image support differs, and our
     * commerce/extraction flows are text-only.
     */
    private function callMistral(string $key, string $model, string $system, string $user, int $maxTokens, float $temp, bool $jsonMode = false): ?string
    {
        $payload = [
            'model'       => $model,
            'messages'    => [
                ['role' => 'system', 'content' => $system],
                ['role' => 'user',   'content' => $user],
            ],
            'max_tokens'  => $maxTokens,
            'temperature' => $temp,
        ];
        if ($jsonMode) {
            $payload['response_format'] = ['type' => 'json_object'];
        }

        $res = Http::withToken($key)
            ->acceptJson()
            ->timeout($this->httpTimeout(false))
            ->post('https://api.mistral.ai/v1/chat/completions', $payload);
        if ($res->ok()) {
            return trim((string) ($res->json('choices.0.message.content') ?? '')) ?: null;
        }
        $this->lastProviderError = 'Mistral HTTP ' . $res->status()
            . (($m = (string) ($res->json('message') ?? $res->json('error.message') ?? '')) !== '' ? ': ' . $m : '.');
        Log::warning('[AI-AGENT] Mistral non-200', ['status' => $res->status(), 'body' => substr($res->body(), 0, 300)]);
        return null;
    }

    private function callOpenAI(string $key, string $model, string $system, string $user, int $maxTokens, float $temp, ?array $image = null, bool $jsonMode = false, string $baseUrl = 'https://api.openai.com/v1'): ?string
    {
        // Multimodal content array when an image is attached, else the
        // plain string the text path always sent (Chat Completions vision).
        $userContent = $image
            ? [
                ['type' => 'text',      'text' => $user],
                ['type' => 'image_url', 'image_url' => ['url' => 'data:' . $image['mime'] . ';base64,' . $image['b64']]],
              ]
            : $user;
        // OpenAI parameter compatibility (verified against the OpenAI API docs,
        // 2026-06): GPT-5+ and the o-series reasoning models REJECT `max_tokens`
        // in Chat Completions — they require `max_completion_tokens`. The older
        // gpt-4.x / gpt-4o line still takes the classic `max_tokens`. Because the
        // default OpenAI model is a GPT-5 model, sending `max_tokens` 400s every
        // call, so the token-limit field must be chosen per model.
        $m   = strtolower($model);
        $new = (bool) preg_match('/^(gpt-5|gpt-6|o[1-9])/', $m);
        // GPT-5 / GPT-6 / o-series ALSO reject a CUSTOM `temperature` — they
        // accept ONLY the default (1). This is NOT limited to the o-series
        // reasoning models: the gpt-5.x chat models (e.g. gpt-5.4-mini) 400 with
        // "'temperature' does not support 0.7 with this model. Only the default
        // (1) value is supported." So omit `temperature` for the whole `$new`
        // family and let the model default to 1; only the classic gpt-4.x /
        // gpt-4o line accepts a custom temperature. (Silent no-reply otherwise.)

        $payload = [
            'model'    => $model,
            'messages' => [
                ['role' => 'system', 'content' => $system],
                ['role' => 'user',   'content' => $userContent],
            ],
        ];
        $payload[$new ? 'max_completion_tokens' : 'max_tokens'] = $maxTokens;
        if (!$new) {
            $payload['temperature'] = $temp;
        } elseif ($baseUrl === self::OAI_BASE['openai']) {
            // Reasoning models spend hidden reasoning tokens out of the same
            // budget, so a small cap (512 for a live reply) can finish with an
            // empty answer. Leave room for the reply and keep reasoning light
            // for short chat / JSON tasks. OpenAI only — other OpenAI-compatible
            // hosts may not accept reasoning_effort.
            $payload['max_completion_tokens'] = $this->reasoningBudget($maxTokens);
            $payload['reasoning_effort'] = 'low';
        }
        // Structured-extraction mode — force a strict JSON object response
        // (gpt-4o / gpt-4.1 / gpt-5 all support json_object). The caller's
        // prompt already instructs which keys to emit.
        if ($jsonMode) {
            $payload['response_format'] = ['type' => 'json_object'];
        }

        $res = Http::withToken($key)
            ->withHeaders([
                // OpenRouter recommends these for attribution/rankings; harmless
                // for OpenAI + custom OpenAI-compatible endpoints (they ignore them).
                'HTTP-Referer' => (string) config('app.url', ''),
                'X-Title'      => (string) \App\Models\SystemSetting::get('app_name', 'WaDesk'),
            ])
            ->timeout($this->httpTimeout((bool) $image))
            ->post(rtrim($baseUrl, '/') . '/chat/completions', $payload);
        if ($res->ok()) {
            $out = trim((string) ($res->json('choices.0.message.content') ?? ''));
            if ($out === '') {
                $finish = (string) ($res->json('choices.0.finish_reason') ?? '');
                $this->lastProviderError = $finish === 'length'
                    ? 'The model ran out of output tokens before answering. Raise or remove the max-token cap in Admin > API keys, or pick a non-reasoning model.'
                    : ($finish === 'content_filter'
                        ? 'The AI provider blocked this request (content filter).'
                        : 'The AI provider returned an empty answer' . ($finish !== '' ? " (finish_reason: {$finish})." : '.'));
            }
            return $out !== '' ? $out : null;
        }
        $this->lastProviderError = 'Provider HTTP ' . $res->status()
            . (($m = (string) ($res->json('error.message') ?? '')) !== '' ? ': ' . $m : '.');
        Log::warning('[AI-AGENT] OpenAI-compatible non-200', ['base' => $baseUrl, 'status' => $res->status(), 'body' => substr($res->body(), 0, 300)]);
        return null;
    }

    /**
     * Messages API body. Never sends temperature/top_p (rejected with a 400 on
     * the current Claude models) or a prefill. Models with adaptive thinking
     * always think, and thinking counts against max_tokens — so give them a
     * floor big enough to also answer, and run them at low effort, which keeps
     * short chat / JSON tasks fast and cheap.
     */
    private function anthropicPayload(string $model, string $system, array $messages, int $maxTokens): array
    {
        $payload = ['model' => $model, 'max_tokens' => $maxTokens, 'system' => $system, 'messages' => $messages];
        if (preg_match('/^claude-(fable|mythos|opus-5|sonnet-5|haiku-5)/', $model)) {
            $payload['max_tokens']    = $this->reasoningBudget($maxTokens);
            $payload['output_config'] = ['effort' => 'low'];
        }
        return $payload;
    }

    private function callAnthropic(string $key, string $model, string $system, string $user, int $maxTokens, float $temp, ?array $image = null, bool $jsonMode = false): ?string
    {
        // Anthropic vision: content blocks array with a base64 image source.
        $content = $image
            ? [
                ['type' => 'text',  'text' => $user],
                ['type' => 'image', 'source' => ['type' => 'base64', 'media_type' => $image['mime'], 'data' => $image['b64']]],
              ]
            : $user;
        $messages = [['role' => 'user', 'content' => $content]];
        // Structured-extraction mode — Anthropic has no json_object flag. We used
        // to PREFILL the assistant turn with "{" to force a JSON continuation, but
        // last-assistant-turn prefills now return HTTP 400 on EVERY current Claude
        // model except Haiku (Sonnet 4.6, Opus 4.6/4.7/4.8 and Fable 5 all reject
        // them). That 400 was silently swallowed and surfaced to users as "AI
        // provider returned no content" — i.e. Claude appeared to "only work on
        // Haiku". Instead we instruct JSON-only via the system prompt, which every
        // model honours, and strip any stray code fence from the reply below.
        if ($jsonMode) {
            $system = trim($system)
                . "\n\nIMPORTANT: Respond with ONLY a single valid JSON object. "
                . "No prose, no explanation, no markdown code fences.";
        }
        $res = Http::withHeaders([
            'x-api-key'         => $key,
            'anthropic-version' => '2023-06-01',
        ])->timeout($this->httpTimeout((bool) $image))->post('https://api.anthropic.com/v1/messages', $this->anthropicPayload($model, $system, $messages, $maxTokens));
        if ($res->ok()) {
            // Current models (adaptive thinking) put `thinking` block(s) BEFORE
            // the text, so content[0] is not the answer. Join every text block.
            $text = '';
            foreach ((array) ($res->json('content') ?? []) as $block) {
                if (($block['type'] ?? '') === 'text') {
                    $text .= (string) ($block['text'] ?? '');
                }
            }
            $text = trim($text);
            if ($text === '') {
                $stop = (string) ($res->json('stop_reason') ?? '');
                $this->lastProviderError = $stop === 'max_tokens'
                    ? 'The model used its whole output limit thinking before answering. Raise or remove the max-token cap in Admin > API keys.'
                    : ($stop === 'refusal' ? 'The AI declined this request.' : 'The AI provider returned an empty answer' . ($stop !== '' ? " (stop_reason: {$stop})." : '.'));
            }
            if ($jsonMode && $text !== '') {
                // Some models still wrap the object in ```json ... ``` despite the
                // instruction — strip a leading/trailing fence so callers can decode.
                $text = trim(preg_replace('/^```(?:json)?\s*|\s*```$/i', '', $text));
            }
            return $text ?: null;
        }
        // Log the actual error BODY (bad model id, unsupported param, billing,
        // etc.) — not just the status — so "no content" is diagnosable.
        $this->lastProviderError = 'Anthropic HTTP ' . $res->status()
            . (($m = (string) ($res->json('error.message') ?? '')) !== '' ? ': ' . $m : '.');
        Log::warning('[AI-AGENT] Anthropic non-200', [
            'status' => $res->status(),
            'model'  => $model,
            'body'   => mb_substr($res->body(), 0, 800),
        ]);
        return null;
    }

    private function callGemini(string $key, string $model, string $system, string $user, int $maxTokens, float $temp, ?array $image = null, bool $jsonMode = false): ?string
    {
        $prompt = $system . "\n\n" . $user;
        // Gemini vision: an extra inline_data part alongside the text part.
        $parts = [['text' => $prompt]];
        if ($image) {
            $parts[] = ['inline_data' => ['mime_type' => $image['mime'], 'data' => $image['b64']]];
        }
        $generationConfig = ['maxOutputTokens' => $maxTokens, 'temperature' => $temp];
        // Gemini 3.x / 4 (and the -latest aliases that point at them) think
        // before answering, and thinking counts against maxOutputTokens — a
        // small cap returned an empty answer. Same treatment as Claude/OpenAI:
        // room to answer, light thinking for short chat / JSON tasks.
        if (preg_match('/^gemini-(3|4|flash-latest|pro-latest|flash-lite-latest)/', $model)) {
            $generationConfig['maxOutputTokens'] = $this->reasoningBudget($maxTokens);
            $generationConfig['thinkingConfig']  = ['thinkingLevel' => 'low'];
        }
        // Structured-extraction mode — Gemini's native JSON output.
        if ($jsonMode) {
            $generationConfig['responseMimeType'] = 'application/json';
        }
        // Key in the x-goog-api-key header, never the URL: a URL with ?key=
        // ends up in cURL error text, logs and (now) user-facing messages.
        $res = Http::withHeaders(['x-goog-api-key' => $key])->timeout($this->httpTimeout((bool) $image))->post(
            "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent",
            [
                'contents'         => [['parts' => $parts]],
                'generationConfig' => $generationConfig,
            ]
        );
        if ($res->ok()) {
            // Join every answer part; skip thought-summary parts (thought: true).
            $text = '';
            foreach ((array) ($res->json('candidates.0.content.parts') ?? []) as $part) {
                if (empty($part['thought'])) {
                    $text .= (string) ($part['text'] ?? '');
                }
            }
            $text = trim($text);
            if ($text !== '') {
                return $text;
            }

            // HTTP 200 with no usable text. Gemini does this in two common
            // cases, and both used to surface as the same useless "provider
            // returned no content — check API key", sending people to inspect
            // a key that was never the problem:
            //   SAFETY     — the candidate is returned with NO parts at all
            //   MAX_TOKENS — the budget ran out before any text was emitted
            $finish = (string) ($res->json('candidates.0.finishReason') ?? '');
            $block  = (string) ($res->json('promptFeedback.blockReason') ?? '');

            $this->lastProviderError = match (true) {
                $block !== ''             => "Gemini blocked the prompt (blockReason: {$block}).",
                $finish === 'SAFETY'      => 'Gemini blocked the response as unsafe (finishReason: SAFETY). Rephrase the description.',
                $finish === 'MAX_TOKENS'  => 'Gemini hit the token limit before returning any text (finishReason: MAX_TOKENS).',
                $finish === 'RECITATION'  => 'Gemini refused to return the response (finishReason: RECITATION).',
                $finish !== ''            => "Gemini returned no text (finishReason: {$finish}).",
                default                   => 'Gemini returned an empty response.',
            };

            Log::warning('[AI-AGENT] Gemini empty candidate', [
                'model'        => $model,
                'finishReason' => $finish,
                'blockReason'  => $block,
                'body'         => mb_substr($res->body(), 0, 2000),
            ]);

            return null;
        }

        // Non-200. The BODY is where Google puts the actual reason — a wrong
        // model id, a key without the Generative Language API enabled, a
        // referrer restriction. Logging only the status threw all of that
        // away, which is why "check your API key" was a guess rather than a
        // diagnosis. Keep it for the caller so the UI can show the truth.
        $reason = (string) ($res->json('error.message') ?? '');
        $status = $res->status();

        $this->lastProviderError = $reason !== ''
            ? "Gemini HTTP {$status}: {$reason}"
            : "Gemini HTTP {$status}.";

        if ($status === 404) {
            $this->lastProviderError .= " The model id \"{$model}\" is not available to this API key — Google retired the Gemini 1.5 models for keys issued after April 2025.";
        } elseif ($status === 403) {
            $this->lastProviderError .= ' Enable the Generative Language API on the key\'s Google Cloud project, and check any key referrer/IP restrictions.';
        }

        Log::warning('[AI-AGENT] Gemini non-200', [
            'status' => $status,
            'model'  => $model,
            'body'   => mb_substr($res->body(), 0, 2000),
        ]);

        return null;
    }

    // ----------------------------------------------------------------
    // Handoff — stop AI looping, call in a human.
    // ----------------------------------------------------------------

    /**
     * Returns a short string reason if the AI should NOT respond and the
     * conversation should be handed off to a human, or null to keep going.
     *
     * Three triggers:
     *   - "reply_limit"  → AI has replied >= max_replies_per_conversation times
     *   - "keyword"      → customer's last message contains a handoff keyword
     *   - "low_quality"  → last N self-rated replies all scored <= threshold
     */
    public function shouldHandoff(AiAgent $agent, Conversation $convo): ?string
    {
        $maxReplies = (int) ($agent->max_replies_per_conversation ?? 10);
        if ($maxReplies > 0) {
            $aiReplies = InboxMessage::query()
                ->where('conversation_id', $convo->id)
                ->where('agent_id', $agent->id)
                ->count();
            if ($aiReplies >= $maxReplies) {
                Log::info('[AI-AGENT] handoff: reply_limit', [
                    'agent_id' => $agent->id, 'conv_id' => $convo->id,
                    'replies'  => $aiReplies, 'max' => $maxReplies,
                ]);
                return 'reply_limit';
            }
        }

        $keywords = is_array($agent->handoff_keywords) && !empty($agent->handoff_keywords)
            ? $agent->handoff_keywords
            : ['human', 'real person', 'speak to someone', 'agent', 'representative', 'manager', 'support team'];

        $lastInbound = InboxMessage::query()
            ->where('conversation_id', $convo->id)
            ->where('direction', 'in')
            ->orderByDesc('id')
            ->value('body');
        if ($lastInbound) {
            $lc = mb_strtolower($lastInbound);
            foreach ($keywords as $kw) {
                $needle = mb_strtolower((string) $kw);
                if ($needle !== '' && str_contains($lc, $needle)) {
                    Log::info('[AI-AGENT] handoff: keyword', [
                        'agent_id' => $agent->id, 'conv_id' => $convo->id, 'kw' => $kw,
                    ]);
                    return 'keyword:' . $kw;
                }
            }
        }

        $lowScoreThreshold = (int) ($agent->handoff_low_score_threshold ?? 0);
        $window            = max(1, (int) ($agent->handoff_low_score_window ?? 3));
        if ($lowScoreThreshold > 0) {
            $recent = InboxMessage::query()
                ->where('conversation_id', $convo->id)
                ->where('agent_id', $agent->id)
                ->whereNotNull('quality_score')
                ->orderByDesc('id')
                ->limit($window)
                ->pluck('quality_score')
                ->all();
            if (count($recent) >= $window) {
                $allLow = true;
                foreach ($recent as $s) {
                    if ((int) $s > $lowScoreThreshold) { $allLow = false; break; }
                }
                if ($allLow) {
                    Log::info('[AI-AGENT] handoff: low_quality', [
                        'agent_id' => $agent->id, 'conv_id' => $convo->id,
                        'recent'   => $recent, 'threshold' => $lowScoreThreshold,
                    ]);
                    return 'low_quality';
                }
            }
        }

        return null;
    }

    /**
     * Hand a conversation back to humans:
     *   - clear assignee_agent_id (AI stops responding)
     *   - bump priority to high so it surfaces in the queue
     *   - tag "Needs human" so it shows up in filtered views
     *   - notify all online workspace members (so someone picks it up)
     *   - record a ConversationEvent for the audit log
     */
    public function triggerHandoff(AiAgent $agent, Conversation $convo, string $reason): void
    {
        // Clear the AI assignment + bump priority.
        $convo->forceFill([
            'assignee_agent_id' => null,
            'priority'          => 'high',
        ])->save();
        // Keep the AI down until a human releases the chat — without this the
        // number's default AI agent re-claimed it on the customer's very next
        // message ("I asked for a human and the bot answered again").
        try { $convo->pauseAiForHuman('ai_handoff'); } catch (\Throwable $e) {}

        // Tag the conversation so it's filterable as "needs human".
        try {
            $tag = \App\Models\Tag::firstOrCreate(
                ['workspace_id' => $convo->workspace_id, 'slug' => 'needs-human'],
                ['name' => 'Needs human', 'color' => '#A1431F'],
            );
            $convo->tags()->syncWithoutDetaching([$tag->id]);
        } catch (\Throwable $e) {
            Log::warning('[AI-AGENT] handoff tag failed: ' . $e->getMessage());
        }

        // Audit log — operator sees this in the conversation timeline.
        try {
            \App\Models\ConversationEvent::record(
                $convo->id, $convo->workspace_id, null,
                'ai_handoff',
                ['agent_id' => $agent->id, 'agent_name' => $agent->name, 'reason' => $reason],
                'rule'
            );
        } catch (\Throwable $e) {
            Log::warning('[AI-AGENT] handoff event failed: ' . $e->getMessage());
        }

        // Notify all workspace members (operators) so someone picks it up.
        try {
            $userIds = \DB::table('workspace_user')
                ->where('workspace_id', $convo->workspace_id)
                ->whereIn('role', ['owner', 'admin', 'manager', 'agent'])
                ->pluck('user_id');
            $reasonLabel = match (true) {
                $reason === 'reply_limit'    => 'AI hit reply limit',
                $reason === 'low_quality'    => 'AI replies are getting worse',
                $reason === 'out_of_credits' => 'Workspace ran out of credits',
                str_starts_with($reason, 'keyword:') => 'Customer asked for a human ("' . substr($reason, 8) . '")',
                default                      => 'AI requested human takeover',
            };
            foreach ($userIds as $uid) {
                \App\Models\InboxNotification::create([
                    'user_id'         => $uid,
                    'workspace_id'    => $convo->workspace_id,
                    'conversation_id' => $convo->id,
                    'type'            => 'ai_handoff',
                    'severity'        => 'warning',
                    'title'           => 'AI handed off — please take over',
                    'message'         => $reasonLabel . '. Conversation #' . $convo->id . ' needs a human.',
                    'action_url'      => '/team-inbox',
                ]);
            }
        } catch (\Throwable $e) {
            Log::warning('[AI-AGENT] handoff notify failed: ' . $e->getMessage());
        }

        // Tell the CUSTOMER a human is taking over — previously the handoff only
        // tagged + notified the TEAM, so the customer got silence after the AI
        // stopped. Best-effort: a failure here never blocks the handoff. Message
        // is workspace-configurable with a sane default.
        try {
            $ackText = trim((string) (optional(\App\Models\Workspace::find($convo->workspace_id))->ai_handoff_customer_message
                ?: 'Thanks for your patience — I\'m connecting you with a team member now. Please hold on a moment.'));

            $toNumber = InboxMessage::query()
                ->where('conversation_id', $convo->id)->where('direction', 'in')
                ->orderByDesc('id')->value('from_number');
            if (!$toNumber && $convo->raw_jid) {
                $toNumber = preg_replace('/\D+/', '', (string) $convo->raw_jid);
            }
            $toNumber = preg_replace('/\D+/', '', (string) ($toNumber ?: ''));

            if ($ackText !== '' && $toNumber !== '') {
                $device = $convo->device_id ? \App\Models\Device::find($convo->device_id) : null;
                $fromNumber = $device
                    ? preg_replace('/\D+/', '', (string) ($device->country_code . $device->phone_number))
                    : '';
                $ackMsg = InboxMessage::create([
                    'conversation_id' => $convo->id,
                    'user_id'         => $convo->user_id,
                    'direction'       => 'out',
                    'from_number'     => $fromNumber,
                    'to_number'       => $toNumber,
                    'body'            => $ackText,
                    'status'          => 'pending',
                    'sent_at'         => now(),
                    'meta'            => array_filter([
                        'source'     => 'ai_handoff_ack',
                        'target_jid' => $convo->raw_jid ?: null,
                    ]),
                ]);
                $this->dispatcher->send($ackMsg, $convo->platform ?? 'W');
                $convo->update([
                    'preview'          => mb_substr($ackText, 0, 191),
                    'last_message_at'  => now(),
                    'last_outbound_at' => now(),
                ]);
            }
        } catch (\Throwable $e) {
            Log::warning('[AI-AGENT] handoff customer ack failed: ' . $e->getMessage());
        }

        Log::info('[AI-AGENT] ✓ handoff complete', [
            'agent_id' => $agent->id, 'conv_id' => $convo->id, 'reason' => $reason,
        ]);
    }
}
