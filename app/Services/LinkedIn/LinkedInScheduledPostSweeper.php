<?php

namespace App\Services\LinkedIn;

use App\Models\LinkedInAccount;
use App\Models\LinkedInScheduledPost;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * Publishes due LinkedIn posts. No scheduler daemon in this app — this fires
 * INLINE, cache-gated, from the LinkedIn posts page load, exactly like the
 * Threads / Instagram sweepers. Each due post runs through /v2/ugcPosts.
 */
class LinkedInScheduledPostSweeper
{
    public function run(): void
    {
        // One sweep per 60s across the whole app.
        if (! Cache::add('linkedin_post_sweep_lock', 1, 60)) {
            return;
        }

        $due = LinkedInScheduledPost::query()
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

    public function publishOne(LinkedInScheduledPost $post): void
    {
        // Claim it so a concurrent request can't double-publish.
        $claimed = LinkedInScheduledPost::where('id', $post->id)
            ->where('status', 'scheduled')->where('pending', false)
            ->update(['pending' => true, 'status' => 'processing']);
        if (! $claimed) {
            return;
        }
        $post->refresh();

        $account = LinkedInAccount::find($post->linkedin_account_id);
        if (! $account || ! $account->isLive()) {
            $post->update(['status' => 'failed', 'pending' => false, 'last_error' => 'LinkedIn account not connected']);
            return;
        }

        try {
            $svc        = new LinkedInService($account);
            $text       = (string) ($post->text ?? '');
            $visibility = (string) ($post->visibility ?: 'PUBLIC');

            // Media reference: the channel composer stores a storage-relative
            // path (media_path); the unified social calendar stores only a public
            // URL (image_url/video_url). Prefer the local path, fall back to the
            // URL — LinkedInService::readMediaBytes handles both.
            $mediaRef = (string) ($post->media_path ?: ($post->media_type === 'video' ? $post->video_url : $post->image_url));

            // Carousel: 2+ images → newer /rest/posts multiImage flow. Prefer the
            // stored storage paths, fall back to the public URLs.
            $carousel = [];
            if ($post->media_type === 'carousel') {
                $carousel = ! empty($post->media_paths) ? (array) $post->media_paths : (array) ($post->media_urls ?? []);
            }

            $res = match ($post->media_type) {
                'image'    => $svc->publishMedia($mediaRef, 'image', $text, $visibility),
                'video'    => $svc->publishMedia($mediaRef, 'video', $text, $visibility),
                'carousel' => $svc->publishMultiImage($carousel, $text, $visibility),
                'article'  => $svc->publishArticle($text, (string) $post->link_url, '', '', $visibility),
                default    => $svc->publishText($text, $visibility),
            };

            if ($res['ok'] ?? false) {
                $post->update([
                    'status'            => 'published',
                    'pending'           => false,
                    'provider_post_urn' => $res['urn'] ?? null,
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
            Log::error('[LINKEDIN] publishOne threw: ' . $e->getMessage(), ['post' => $post->id]);
            $post->update(['status' => 'failed', 'pending' => false, 'last_error' => mb_substr($e->getMessage(), 0, 500)]);
        }
    }
}
