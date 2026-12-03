<?php

namespace App\Services\X;

use App\Models\XAccount;
use App\Models\XReplyLog;
use App\Models\XReplyRule;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * Polls mentions of connected X accounts and auto-replies by rule. Reading
 * mentions is a METERED X API call (pay-per-use), so this runs on a HARD
 * throttle (one poll per account per ~10 min) and only for accounts with an
 * ACTIVE rule — it costs nothing unless a rule exists. A since_id cursor bounds
 * each read to new mentions.
 */
class XMentionSweeper
{
    private const POLL_SECONDS = 600;   // per-account minimum gap between metered reads

    public function run(): void
    {
        // Global 60s gate so the 30s heartbeat doesn't double-enter.
        if (! Cache::add('x_mention_sweep_lock', 1, 60)) {
            return;
        }
        if (! \Schema::hasTable('x_reply_rules')) {
            return;
        }

        $wsIds = XReplyRule::query()->where('active', true)->distinct()->pluck('workspace_id');
        foreach ($wsIds as $wsId) {
            try {
                $this->sweepWorkspace((int) $wsId);
            } catch (\Throwable $e) {
                Log::warning('[X] mention sweep ws ' . $wsId . ': ' . $e->getMessage());
            }
        }
    }

    private function sweepWorkspace(int $wsId): void
    {
        $rules = XReplyRule::forWorkspace($wsId)->where('active', true)->get();
        if ($rules->isEmpty()) {
            return;
        }

        $accounts = XAccount::forWorkspace($wsId)->connected()->get();
        foreach ($accounts as $account) {
            // Per-account hard throttle — mentions reads cost money.
            if (! Cache::add('x_mention_poll_' . $account->id, 1, self::POLL_SECONDS)) {
                continue;
            }

            $acctRules = $rules->filter(fn ($r) => ! $r->x_account_id || (int) $r->x_account_id === $account->id);
            if ($acctRules->isEmpty()) {
                continue;
            }
            $sinceId = $acctRules->max('last_seen_tweet_id') ?: null;

            $svc  = new XService($account);
            $res  = $svc->mentions((string) $account->x_user_id, $sinceId, 10);
            $data = (array) ($res['data'] ?? []);
            if (empty($data)) {
                continue;
            }

            $newest = $sinceId;
            foreach ($data as $m) {
                $mentionId = (string) ($m['id'] ?? '');
                $text      = (string) ($m['text'] ?? '');
                $authorId  = (string) ($m['author_id'] ?? '');
                if ($mentionId === '' || $authorId === (string) $account->x_user_id) {
                    continue;   // skip our own tweets
                }
                if (! $newest || (strlen($mentionId) > strlen($newest)) || ($mentionId > $newest)) {
                    $newest = $mentionId;
                }
                if (XReplyLog::where('x_account_id', $account->id)->where('mention_tweet_id', $mentionId)->exists()) {
                    continue;
                }

                $rule = $acctRules->first(fn ($r) => $r->matches($text));
                if (! $rule) {
                    XReplyLog::create(['workspace_id' => $wsId, 'x_account_id' => $account->id, 'mention_tweet_id' => $mentionId, 'action' => 'none']);
                    continue;
                }

                $replyText = $this->resolveReply($rule, $text, $wsId);
                $r = $replyText !== '' ? $svc->publishText($replyText, ['reply_to' => $mentionId]) : ['ok' => false, 'error' => 'empty reply'];

                XReplyLog::create([
                    'workspace_id' => $wsId, 'x_account_id' => $account->id, 'mention_tweet_id' => $mentionId,
                    'action' => ($r['ok'] ?? false) ? 'replied' : 'error', 'rule_id' => $rule->id,
                    'reply_tweet_id' => $r['tweet_id'] ?? null,
                    'note' => ($r['ok'] ?? false) ? null : mb_substr((string) ($r['error'] ?? ''), 0, 500),
                ]);
                if ($r['ok'] ?? false) {
                    $rule->increment('matched_count');
                }
            }

            // Advance every rule's cursor so the next poll only reads newer mentions.
            if ($newest && $newest !== $sinceId) {
                XReplyRule::whereIn('id', $acctRules->pluck('id'))->update(['last_seen_tweet_id' => $newest]);
            }
        }
    }

    private function resolveReply(XReplyRule $rule, string $mentionText, int $wsId): string
    {
        $fixed = (string) ($rule->reply_text ?? '');
        if (! $rule->use_ai) {
            return $fixed;
        }
        // Shared AI comment replier (generic AI, or answer as a chosen AI agent).
        $ai = app(\App\Services\Social\CommentAiReplier::class)->reply($wsId, 'x', $mentionText, $rule->ai_prompt, $rule->ai_agent_id ?: null, 280);
        if ($ai !== '') {
            return $ai;
        }
        return mb_substr($fixed, 0, 280);
    }
}
