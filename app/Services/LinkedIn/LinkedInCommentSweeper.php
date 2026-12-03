<?php

namespace App\Services\LinkedIn;

use App\Models\LinkedInAccount;
use App\Models\LinkedInReplyLog;
use App\Models\LinkedInReplyRule;
use App\Models\LinkedInScheduledPost;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * Polls comments on recently-published LinkedIn posts and auto-replies by rule.
 * Runs from the Node heartbeat + inline on the replies page. Self-throttled and
 * a no-op unless a workspace has an ACTIVE rule — so it costs nothing by default.
 * Mirrors ThreadsReplySweeper. Needs the Community Management product.
 */
class LinkedInCommentSweeper
{
    public function run(): void
    {
        // One sweep per ~2 min across the host.
        if (! Cache::add('linkedin_comment_sweep_lock', 1, 120)) {
            return;
        }
        if (! \Schema::hasTable('linkedin_reply_rules')) {
            return;
        }

        // Only workspaces that actually have an active rule.
        $wsIds = LinkedInReplyRule::query()->where('active', true)->distinct()->pluck('workspace_id');
        foreach ($wsIds as $wsId) {
            try {
                $this->sweepWorkspace((int) $wsId);
            } catch (\Throwable $e) {
                Log::warning('[LINKEDIN] comment sweep ws ' . $wsId . ': ' . $e->getMessage());
            }
        }
    }

    private function sweepWorkspace(int $wsId): void
    {
        $rules = LinkedInReplyRule::forWorkspace($wsId)->where('active', true)->get();
        if ($rules->isEmpty()) {
            return;
        }

        // Accounts referenced by the rules (null = all connected accounts).
        $accounts = LinkedInAccount::forWorkspace($wsId)->connected()->get();
        foreach ($accounts as $account) {
            $svc = new LinkedInService($account);
            $myUrn = $account->authorUrn();

            $posts = LinkedInScheduledPost::forWorkspace($wsId)
                ->where('linkedin_account_id', $account->id)
                ->where('status', 'published')
                ->whereNotNull('provider_post_urn')
                ->where('published_at', '>=', now()->subDays(7))
                ->orderByDesc('id')->limit(15)->get();

            foreach ($posts as $post) {
                $comments = $svc->getComments((string) $post->provider_post_urn);
                foreach ($comments as $c) {
                    $commentUrn = (string) ($c['$URN'] ?? $c['id'] ?? '');
                    $text       = (string) ($c['message']['text'] ?? '');
                    $actor      = (string) ($c['actor'] ?? '');
                    if ($commentUrn === '' || $actor === $myUrn) {
                        continue;   // skip our own comments
                    }
                    // Dedupe — already processed?
                    if (LinkedInReplyLog::where('linkedin_account_id', $account->id)->where('comment_urn', $commentUrn)->exists()) {
                        continue;
                    }

                    $rule = $rules->first(fn ($r) =>
                        (! $r->linkedin_account_id || (int) $r->linkedin_account_id === $account->id)
                        && (! $r->post_urn || $r->post_urn === $post->provider_post_urn)
                        && $r->matches($text)
                    );

                    if (! $rule) {
                        LinkedInReplyLog::create(['workspace_id' => $wsId, 'linkedin_account_id' => $account->id, 'comment_urn' => $commentUrn, 'action' => 'none']);
                        continue;
                    }

                    $replyText = $this->resolveReply($rule, $text, $wsId);
                    $res = $replyText !== '' ? $svc->replyToComment((string) $post->provider_post_urn, $replyText) : ['ok' => false, 'error' => 'empty reply'];

                    LinkedInReplyLog::create([
                        'workspace_id' => $wsId, 'linkedin_account_id' => $account->id, 'comment_urn' => $commentUrn,
                        'action' => ($res['ok'] ?? false) ? 'replied' : 'error', 'rule_id' => $rule->id,
                        'note' => ($res['ok'] ?? false) ? null : mb_substr((string) ($res['error'] ?? ''), 0, 500),
                    ]);
                    if ($res['ok'] ?? false) {
                        $rule->increment('matched_count');
                    }
                }
            }
        }
    }

    /** AI-generated reply when enabled + a provider key exists; else the fixed text. */
    private function resolveReply(LinkedInReplyRule $rule, string $commentText, int $wsId): string
    {
        $fixed = (string) ($rule->reply_text ?? '');
        if (! $rule->use_ai) {
            return $fixed;
        }
        // Shared AI comment replier (generic AI, or answer as a chosen AI agent).
        $ai = app(\App\Services\Social\CommentAiReplier::class)->reply($wsId, 'linkedin', $commentText, $rule->ai_prompt, $rule->ai_agent_id ?: null, 1250);
        if ($ai !== '') {
            return $ai;
        }
        return $fixed;
    }
}
