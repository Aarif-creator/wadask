<?php

namespace App\Services\X;

use App\Models\XAccount;
use App\Models\XScheduledPost;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * Publishes due X (Twitter) posts. No scheduler daemon in this app — fires
 * INLINE, cache-gated, from the X posts page load, exactly like the Threads /
 * LinkedIn sweepers. Each due post runs POST /2/tweets (media uploaded first).
 */
class XScheduledPostSweeper
{
    public function run(): void
    {
        if (! Cache::add('x_post_sweep_lock', 1, 60)) {
            return;
        }

        $due = XScheduledPost::query()
            ->where('status', 'scheduled')
            ->where('pending', false)
            ->whereNotNull('scheduled_at')
            ->where('scheduled_at', '<=', now())
            ->orderBy('scheduled_at')
            ->limit(10)
            ->get();

        foreach ($due as $post) {
            $this->publishOne($post);
        }
    }

    public function publishOne(XScheduledPost $post): void
    {
        $claimed = XScheduledPost::where('id', $post->id)
            ->where('status', 'scheduled')->where('pending', false)
            ->update(['pending' => true, 'status' => 'processing']);
        if (! $claimed) {
            return;
        }
        $post->refresh();

        $account = XAccount::find($post->x_account_id);
        if (! $account || ! $account->isLive()) {
            $post->update(['status' => 'failed', 'pending' => false, 'last_error' => 'X account not connected']);
            return;
        }

        try {
            $svc  = new XService($account);
            $text = (string) ($post->text ?? '');
            // media_path (channel composer) or public URL (unified calendar).
            $mediaRef = (string) ($post->media_path ?: ($post->media_type === 'video' ? $post->video_url : $post->image_url));

            $res = match ($post->media_type) {
                'image' => $svc->publishWithMedia($mediaRef, 'image', $text),
                'video' => $svc->publishWithMedia($mediaRef, 'video', $text),
                default => $svc->publishText($text),
            };

            if ($res['ok'] ?? false) {
                $post->update([
                    'status'            => 'published',
                    'pending'           => false,
                    'provider_tweet_id' => $res['tweet_id'] ?? null,
                    'published_at'      => now(),
                    'last_error'        => null,
                ]);
            } else {
                $post->update([
                    'status'     => 'failed',
                    'pending'    => false,
                    'last_error' => mb_substr((string) ($res['error'] ?? 'publish failed'), 0, 500),
                ]);
            }
        } catch (\Throwable $e) {
            Log::error('[X] publishOne threw: ' . $e->getMessage(), ['post' => $post->id]);
            $post->update(['status' => 'failed', 'pending' => false, 'last_error' => mb_substr($e->getMessage(), 0, 500)]);
        }
    }
}
