<?php

namespace App\Services\Social;

use App\Models\AiAgent;
use App\Models\Workspace;
use App\Services\AiAgentService;
use App\Services\AiChat\WebSearchService;
use App\Services\AiKeyResolver;
use Illuminate\Support\Facades\Log;

/**
 * Writes one public reply to a social comment / mention with AI. Shared by the
 * comment-rule engines of Facebook, Threads, LinkedIn and X.
 *
 * Two modes, picked per rule:
 *  - generic: the first AI provider the workspace has a key for (BYOK → admin),
 *    steered by the rule's own instructions;
 *  - AI agent: answers AS a team-inbox AI agent — its provider/model, persona,
 *    knowledge base, product catalog and web search, per the agent's
 *    data-access permissions.
 * Returns '' when no AI is available or generation fails, so callers fall back
 * to the rule's fixed reply text.
 */
class CommentAiReplier
{
    private const NAMES = ['facebook' => 'Facebook', 'threads' => 'Threads', 'linkedin' => 'LinkedIn', 'x' => 'X', 'instagram' => 'Instagram'];

    public function __construct(private AiAgentService $ai)
    {
    }

    public function reply(int $workspaceId, string $channel, string $comment, ?string $instructions = null, ?int $agentId = null, int $maxChars = 500): string
    {
        $ws = Workspace::find($workspaceId);
        $comment = trim(mb_substr($comment, 0, 1500));
        if (! $ws || $comment === '') return '';

        $name = self::NAMES[$channel] ?? ucfirst($channel);
        $frame = "You are replying PUBLICLY to a comment on our {$name} post, as the business. "
            . "Write ONE short, warm, helpful reply, at most {$maxChars} characters, in the commenter's language. "
            . "No hashtags unless natural. Never share private details publicly; invite them to message us if needed. "
            . "Output only the reply text.";
        $extra = trim((string) $instructions);

        $agent = $agentId ? AiAgent::where('workspace_id', $workspaceId)->where('is_active', true)->find($agentId) : null;
        $web = null;
        if ($agent) {
            $provider = (string) $agent->provider;
            $model = (string) $agent->model;
            $system = trim((string) $agent->system_prompt) . "\n\n" . $frame;
            $system .= $this->agentContext($agent, $workspaceId);
            if ($agent->canRead('web')) {
                $web = app(WebSearchService::class);
                if ($web->configured()) $system .= "\n\n" . $web->instruction(); else $web = null;
            }
            $maxTokens = max(150, min((int) $agent->max_tokens, 500));
            $temp = $agent->temperatureFloat();
        } else {
            $provider = null;
            foreach (['openai', 'anthropic', 'gemini', 'deepseek', 'groq', 'mistral', 'openrouter', 'xai'] as $p) {
                if (AiKeyResolver::keyFor($ws, $p)) { $provider = $p; break; }
            }
            if (! $provider) return '';
            $model = AiAgentService::fallbackModel($provider);
            $brand = trim((string) ($ws->name ?? ''));
            $system = ($brand !== '' ? "You manage social media for {$brand}. " : '') . $frame;
            $maxTokens = 250;
            $temp = 0.7;
        }
        if ($extra !== '') {
            $system .= "\n\nInstructions for this reply: " . $extra;
        }
        $user = "The comment:\n\"{$comment}\"\n\nWrite the reply.";

        try {
            $ask = fn (string $sys) => $this->ai->callProvider($provider, $model, $workspaceId, $sys, $user, $maxTokens, $temp);
            $out = $ask($system);
            if ($web) {
                $out = $web->resolve($out, fn (string $results) => $ask($system . "\n\n" . $results), $workspaceId);
            }
            $out = trim((string) $out, " \t\n\r\"\u{201C}\u{201D}");
            if ($out === '') {
                Log::info('[COMMENT-AI] empty reply', ['channel' => $channel, 'workspace_id' => $workspaceId, 'agent_id' => $agentId, 'provider' => $provider]);
                return '';
            }
            return mb_substr($out, 0, $maxChars);
        } catch (\Throwable $e) {
            Log::warning('[COMMENT-AI] failed: ' . $e->getMessage(), ['channel' => $channel, 'workspace_id' => $workspaceId]);
            return '';
        }
    }

    /** Knowledge base + catalog the agent is allowed to read (no per-customer data: this is a public reply). */
    private function agentContext(AiAgent $agent, int $workspaceId): string
    {
        $out = '';
        $kbId = (int) ($agent->knowledge_assistant_id ?? 0);
        if ($kbId > 0 && $agent->canRead('knowledge')) {
            try {
                $assistant = \App\Models\AiChatAssistant::where('workspace_id', $workspaceId)->find($kbId);
                if ($assistant) {
                    $ctx = app(\App\Services\AiChat\AiChatService::class)->contextFor($assistant);
                    if (trim($ctx) !== '') {
                        $out .= "\n\n--- Knowledge base ---\n" . $ctx . "\n--- End knowledge base ---\n"
                            . "Answer from the knowledge base when it is relevant; don't invent details.";
                    }
                }
            } catch (\Throwable $e) { /* best effort */ }
        }
        if ($agent->canRead('catalog')) {
            $block = $this->ai->catalogBlock($workspaceId);
            if ($block !== '') $out .= "\n\n" . $block;
        }
        return $out;
    }

    /** Active AI agents for a rule form's "Answer as" picker. */
    public static function agentOptions(int $workspaceId): \Illuminate\Support\Collection
    {
        return AiAgent::where('workspace_id', $workspaceId)->where('is_active', true)->orderBy('name')->get(['id', 'name']);
    }
}
