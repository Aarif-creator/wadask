<?php

namespace App\Http\Controllers;

use App\Services\Social\SocialPostAggregator;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;

/**
 * Unified cross-channel social publishing surface — ONE "All Posts" list and a
 * scheduling Calendar spanning Instagram + Facebook + TikTok, via
 * {@see SocialPostAggregator}. Read-only aggregation; every action (edit /
 * publish now / cancel) links to the channel's own existing post routes so the
 * per-channel publish logic stays the single source of truth.
 */
class SocialPostsController extends Controller
{
    public function __construct(private SocialPostAggregator $agg) {}

    private function wsId(): int
    {
        return (int) (Auth::user()?->current_workspace_id ?? 0);
    }

    private function tz(): string
    {
        return safe_timezone(config('app.timezone'), 'Asia/Calcutta');
    }

    public function posts(Request $request)
    {
        $wsId = $this->wsId();
        $status  = $request->query('status');   // scheduled|published|failed|draft|processing
        $channel = $request->query('platform'); // instagram|facebook|tiktok

        $all = $this->agg->collect($wsId, [
            'channels' => $channel && in_array($channel, SocialPostAggregator::CHANNELS, true) ? [$channel] : SocialPostAggregator::CHANNELS,
        ]);

        // KPI counts across ALL (pre status-filter).
        $counts = [
            'all'       => $all->count(),
            'scheduled' => $all->where('status', 'scheduled')->count(),
            'published' => $all->where('status', 'published')->count(),
            'draft'     => $all->where('status', 'draft')->count(),
            'failed'    => $all->where('status', 'failed')->count(),
        ];

        $posts = $status ? $all->where('status', $status)->values() : $all;

        return view('user.social.posts', [
            'posts'    => $posts,
            'counts'   => $counts,
            'status'   => $status,
            'channel'  => $channel,
            'channels' => $this->connectedChannels($wsId),
        ]);
    }

    /**
     * JSON snapshot of the (filtered) posts for the live poller — the page
     * refreshes each card's status/badge/actions from this without a reload
     * (a scheduled post the sweeper published, a TikTok that finished processing).
     */
    public function postsData(Request $request)
    {
        $wsId    = $this->wsId();
        $status  = $request->query('status');
        $channel = $request->query('platform');
        $tz      = $this->tz();

        $all = $this->agg->collect($wsId, [
            'channels' => $channel && in_array($channel, SocialPostAggregator::CHANNELS, true) ? [$channel] : SocialPostAggregator::CHANNELS,
        ]);
        $posts = $status ? $all->where('status', $status)->values() : $all;

        return response()->json([
            'counts' => [
                'all'       => $all->count(),
                'scheduled' => $all->where('status', 'scheduled')->count(),
                'published' => $all->where('status', 'published')->count(),
                'draft'     => $all->where('status', 'draft')->count(),
                'failed'    => $all->where('status', 'failed')->count(),
            ],
            'posts' => $posts->map(function ($p) use ($tz) {
                [$cls, $lbl] = SocialPostAggregator::statusStyle($p['status']);
                $when = $p['scheduled_at'] ?: $p['published_at'];

                return [
                    'uid'          => $p['uid'],
                    'status'       => $p['status'],
                    'status_label' => $lbl,
                    'status_class' => $cls,
                    'when_label'   => $when ? $when->timezone($tz)->format('j M Y, g:i A') : null,
                    'error'        => $p['status'] === 'failed' ? \Illuminate\Support\Str::limit((string) $p['error'], 120) : null,
                ];
            })->values(),
        ]);
    }

    public function calendar(Request $request)
    {
        $wsId = $this->wsId();
        $tz   = $this->tz();
        $channel = $request->query('platform');
        $anchor = $request->query('date') ? Carbon::parse($request->query('date'), $tz) : Carbon::now($tz);

        // Month grid: Sun→Sat, full weeks covering the month.
        $gridStart = $anchor->copy()->startOfMonth()->startOfWeek(Carbon::SUNDAY);
        $gridEnd   = $anchor->copy()->endOfMonth()->endOfWeek(Carbon::SATURDAY);

        $posts = $this->agg->collect($wsId, [
            'channels'       => $channel && in_array($channel, SocialPostAggregator::CHANNELS, true) ? [$channel] : SocialPostAggregator::CHANNELS,
            'scheduled_only' => true,
            'from'           => $gridStart->copy()->utc(),
            'to'             => $gridEnd->copy()->utc(),
        ]);

        // Group by local Y-m-d for placement in the grid.
        $byDay = $posts->groupBy(fn ($p) => $p['scheduled_at']->copy()->timezone($tz)->format('Y-m-d'));

        // Build the day cells.
        $cells = [];
        for ($d = $gridStart->copy(); $d->lte($gridEnd); $d->addDay()) {
            $key = $d->format('Y-m-d');
            $cells[] = [
                'date'      => $d->copy(),
                'in_month'  => $d->month === $anchor->month,
                'is_today'  => $d->isToday(),
                'key'       => $key,
                'posts'     => $byDay->get($key, collect()),
            ];
        }

        // All scheduled (for the "upcoming" list) regardless of grid window.
        $upcoming = $this->agg->collect($wsId, ['statuses' => ['scheduled'], 'scheduled_only' => true])
            ->sortBy(fn ($p) => $p['scheduled_at']->timestamp)->take(12)->values();

        return view('user.social.calendar', [
            'weeks'    => array_chunk($cells, 7),
            'anchor'   => $anchor,
            'prev'     => $anchor->copy()->subMonth()->format('Y-m-d'),
            'next'     => $anchor->copy()->addMonth()->format('Y-m-d'),
            'today'    => Carbon::now($tz)->format('Y-m-d'),
            'tz'       => $tz,
            'channel'  => $channel,
            'channels' => $this->connectedChannels($wsId),
            'accounts' => $this->accounts($wsId),
            'upcoming' => $upcoming,
            'monthCount' => $posts->count(),
        ]);
    }

    /**
     * Schedule (or publish-now) a post from the calendar drawer into the chosen
     * channel's own table. Media is stored to media_storage → public URL (every
     * channel needs a fetchable https link). Instagram rows are picked up by its
     * inline ScheduledPostSweeper; Facebook/TikTok rows land as scheduled for the
     * per-channel flow. Returns JSON for the AJAX drawer.
     */
    public function schedule(Request $request)
    {
        $wsId = $this->wsId();
        $data = $request->validate([
            // Cross-publishing: targets[] = "channel:account_id" (one post per
            // account). The single channel + account_id pair is still accepted.
            'targets'      => 'nullable|array|max:50',
            'targets.*'    => ['string', 'regex:/^(instagram|facebook|tiktok|threads|linkedin|x):\d+$/'],
            'channel'      => 'required_without:targets|nullable|in:instagram,facebook,tiktok,threads,linkedin,x',
            'account_id'   => 'required_without:targets|nullable|integer',
            'caption'      => 'nullable|string|max:4000',
            'scheduled_at' => 'nullable|date',
            'publish_now'  => 'nullable|boolean',
            'media'        => 'nullable|file|image|max:8192',
            'media_video'  => 'nullable|file|mimetypes:video/mp4,video/quicktime|max:102400',
        ]);

        $when = ! empty($data['publish_now'])
            ? Carbon::now($this->tz())
            : ($data['scheduled_at'] ? Carbon::parse($data['scheduled_at'], $this->tz()) : null);
        if (! $when) {
            return response()->json(['ok' => false, 'error' => 'Pick a date & time, or choose Publish now.'], 422);
        }
        $whenUtc = $when->copy()->utc();

        // Media → media_storage → public URL.
        $imageUrl = null;
        $videoUrl = null;
        if ($request->hasFile('media')) {
            $imageUrl = media_url($this->storeMedia($request->file('media'), $wsId));
        }
        if ($request->hasFile('media_video')) {
            $videoUrl = media_url($this->storeMedia($request->file('media_video'), $wsId));
        }
        $targets = [];
        foreach ((array) ($data['targets'] ?? []) as $t) {
            [$ch, $id] = explode(':', $t, 2);
            $targets[$ch.':'.(int) $id] = [$ch, (int) $id];
        }
        if (! $targets) {
            $targets[$data['channel'].':'.(int) $data['account_id']] = [$data['channel'], (int) $data['account_id']];
        }

        $caption = (string) ($data['caption'] ?? '');
        $results = [];
        foreach ($targets as $key => [$ch, $accId]) {
            $err = $this->targetError($ch, $caption, $imageUrl, $videoUrl);
            if ($err !== null) {
                $results[] = ['target' => $key, 'channel' => $ch, 'ok' => false, 'error' => $err];
                continue;
            }
            try {
                $ref = match ($ch) {
                    'instagram' => $this->scheduleInstagram($wsId, $accId, $caption, $imageUrl, $videoUrl, $whenUtc),
                    'facebook'  => $this->scheduleFacebook($wsId, $accId, $caption, $imageUrl, $videoUrl, $whenUtc),
                    'tiktok'    => $this->scheduleTiktok($wsId, $accId, $caption, $videoUrl ?: $imageUrl, $whenUtc),
                    'threads'   => $this->scheduleThreads($wsId, $accId, $caption, $imageUrl, $videoUrl, $whenUtc),
                    'linkedin'  => $this->scheduleLinkedIn($wsId, $accId, $caption, $imageUrl, $videoUrl, $whenUtc),
                    'x'         => $this->scheduleX($wsId, $accId, $caption, $imageUrl, $videoUrl, $whenUtc),
                };
                $results[] = ['target' => $key, 'channel' => $ch, 'ok' => true, 'ref' => $ref];
            } catch (\Throwable $e) {
                $msg = $e instanceof \Illuminate\Database\Eloquent\ModelNotFoundException ? 'Account not found.' : $e->getMessage();
                $results[] = ['target' => $key, 'channel' => $ch, 'ok' => false, 'error' => $msg];
            }
        }

        $done = array_values(array_filter($results, fn ($r) => $r['ok']));
        $failed = array_values(array_filter($results, fn ($r) => ! $r['ok']));
        if (! $done) {
            $first = $failed[0]['error'] ?? 'Could not schedule.';

            return response()->json([
                'ok'      => false,
                'error'   => count($failed) > 1 ? 'Nothing was scheduled. '.$this->summarizeFailures($failed) : $first,
                'results' => $results,
            ], 422);
        }

        return response()->json([
            'ok'           => true,
            'ref'          => $done[0]['ref'],
            'scheduled'    => count($done),
            'failed'       => count($failed),
            'failures'     => $failed ? $this->summarizeFailures($failed) : null,
            'results'      => $results,
            'scheduled_at' => $when->format('D j M, g:i A'),
        ]);
    }

    /** Per-channel caption limits (characters). */
    private const CAPTION_LIMITS = ['x' => 280, 'threads' => 500, 'instagram' => 2200, 'tiktok' => 2200, 'linkedin' => 3000];

    /** Why this post can't go to $channel, or null when it can. */
    private function targetError(string $channel, string $caption, ?string $img, ?string $vid): ?string
    {
        if (! $img && ! $vid && in_array($channel, ['instagram', 'tiktok'], true)) {
            return ucfirst($channel === 'tiktok' ? 'TikTok' : 'Instagram').' needs an image or video.';
        }
        if (in_array($channel, ['threads', 'linkedin', 'x'], true) && ! $img && ! $vid && trim($caption) === '') {
            return 'Write something or attach media.';
        }
        $max = self::CAPTION_LIMITS[$channel] ?? null;
        if ($max && mb_strlen($caption) > $max) {
            return self::CHANNEL_NAMES[$channel].' allows '.$max.' characters (this caption has '.mb_strlen($caption).').';
        }

        return null;
    }

    private const CHANNEL_NAMES = ['instagram' => 'Instagram', 'facebook' => 'Facebook', 'tiktok' => 'TikTok', 'threads' => 'Threads', 'linkedin' => 'LinkedIn', 'x' => 'X'];

    private function summarizeFailures(array $failed): string
    {
        return collect($failed)->map(fn ($f) => (self::CHANNEL_NAMES[$f['channel']] ?? $f['channel']).': '.$f['error'])->unique()->implode(' ');
    }

    private function scheduleInstagram(int $ws, int $accId, string $caption, ?string $img, ?string $vid, Carbon $whenUtc): string
    {
        abort_unless(\App\Models\InstagramAccount::where('workspace_id', $ws)->whereKey($accId)->exists(), 422, 'Instagram account not found.');
        $id = \DB::table('instagram_scheduled_posts')->insertGetId([
            'workspace_id' => $ws, 'instagram_account_id' => $accId,
            'media_type'   => $vid ? 'reel' : 'image',
            'image_url'    => $img, 'video_url' => $vid,
            'caption'      => $caption, 'scheduled_at' => $whenUtc,
            'status'       => 'scheduled', 'created_at' => now(), 'updated_at' => now(),
        ]);

        return 'instagram:'.$id;
    }

    private function scheduleFacebook(int $ws, int $pageId, string $caption, ?string $img, ?string $vid, Carbon $whenUtc): string
    {
        $page = \App\Models\FacebookPage::forWorkspace($ws)->connected()->findOrFail($pageId);
        $post = \App\Models\FacebookPost::create([
            'workspace_id' => $ws, 'facebook_page_id' => $page->id, 'user_id' => Auth::id(),
            'type'         => $vid ? 'video' : ($img ? 'photo' : 'text'),
            'status'       => 'scheduled', 'message' => $caption,
            'media_json'   => array_filter(['photos' => $img ? [$img] : null, 'video' => $vid]),
            'scheduled_publish_time' => $whenUtc,
        ]);

        return 'facebook:'.$post->id;
    }

    private function scheduleTiktok(int $ws, int $accId, string $caption, ?string $media, Carbon $whenUtc): string
    {
        $acc = \App\Models\TiktokAccount::where('workspace_id', $ws)->findOrFail($accId);
        $post = \App\Models\TiktokPost::create([
            'workspace_id' => $ws, 'tiktok_account_id' => $acc->id, 'user_id' => Auth::id(),
            'type'         => 'video', 'status' => 'scheduled', 'caption' => $caption,
            'media_json'   => array_filter(['video_url' => $media]),
            'scheduled_at' => $whenUtc,
        ]);

        return 'tiktok:'.$post->id;
    }

    private function scheduleThreads(int $ws, int $accId, string $caption, ?string $img, ?string $vid, Carbon $whenUtc): string
    {
        abort_unless(\App\Models\ThreadsAccount::where('workspace_id', $ws)->whereKey($accId)->exists(), 422, 'Threads account not found.');
        $post = \App\Models\ThreadsScheduledPost::create([
            'workspace_id'       => $ws, 'threads_account_id' => $accId,
            'media_type'         => $vid ? 'video' : ($img ? 'image' : 'text'),
            'image_url'          => $img, 'video_url' => $vid,
            'text'               => $caption, 'scheduled_at' => $whenUtc,
            'status'             => 'scheduled',
        ]);

        return 'threads:'.$post->id;
    }

    private function scheduleLinkedIn(int $ws, int $accId, string $caption, ?string $img, ?string $vid, Carbon $whenUtc): string
    {
        abort_unless(\App\Models\LinkedInAccount::where('workspace_id', $ws)->whereKey($accId)->exists(), 422, 'LinkedIn account not found.');
        $post = \App\Models\LinkedInScheduledPost::create([
            'workspace_id'        => $ws, 'linkedin_account_id' => $accId,
            'media_type'          => $vid ? 'video' : ($img ? 'image' : 'text'),
            'image_url'           => $img, 'video_url' => $vid,
            'text'                => $caption, 'visibility' => 'PUBLIC',
            'scheduled_at'        => $whenUtc, 'status' => 'scheduled',
        ]);

        return 'linkedin:'.$post->id;
    }

    private function scheduleX(int $ws, int $accId, string $caption, ?string $img, ?string $vid, Carbon $whenUtc): string
    {
        abort_unless(\App\Models\XAccount::where('workspace_id', $ws)->whereKey($accId)->exists(), 422, 'X account not found.');
        $post = \App\Models\XScheduledPost::create([
            'workspace_id' => $ws, 'x_account_id' => $accId,
            'media_type'   => $vid ? 'video' : ($img ? 'image' : 'text'),
            'image_url'    => $img, 'video_url' => $vid,
            'text'         => $caption, 'scheduled_at' => $whenUtc,
            'status'       => 'scheduled',
        ]);

        return 'x:'.$post->id;
    }

    private function storeMedia(\Illuminate\Http\UploadedFile $file, int $ws): string
    {
        $ext = strtolower($file->getClientOriginalExtension() ?: 'bin');
        $path = 'social/scheduled/'.$ws.'/'.\Illuminate\Support\Str::random(20).'.'.$ext;
        media_storage()->put($path, file_get_contents($file->getRealPath()));

        return $path;
    }

    /** Connected accounts across channels (for the composer drawer). */
    private function accounts(int $wsId): array
    {
        $out = [];
        if (\Schema::hasTable('instagram_accounts')) {
            foreach (\DB::table('instagram_accounts')->where('workspace_id', $wsId)->get() as $a) {
                $out[] = ['channel' => 'instagram', 'id' => $a->id, 'label' => '@'.($a->username ?: $a->name ?: $a->id), 'avatar' => $a->profile_pic_url ?? null];
            }
        }
        foreach (\App\Models\FacebookPage::forWorkspace($wsId)->connected()->get() as $p) {
            $out[] = ['channel' => 'facebook', 'id' => $p->id, 'label' => $p->name ?: ('Page '.$p->page_id), 'avatar' => null];
        }
        if (\Schema::hasTable('tiktok_accounts')) {
            foreach (\App\Models\TiktokAccount::where('workspace_id', $wsId)->get() as $a) {
                $out[] = ['channel' => 'tiktok', 'id' => $a->id, 'label' => '@'.($a->username ?: $a->display_name ?: $a->id), 'avatar' => null];
            }
        }
        if (\Schema::hasTable('threads_accounts')) {
            foreach (\App\Models\ThreadsAccount::where('workspace_id', $wsId)->get() as $a) {
                $out[] = ['channel' => 'threads', 'id' => $a->id, 'label' => '@'.($a->username ?: $a->name ?: $a->threads_user_id), 'avatar' => $a->profile_pic_url ?? null];
            }
        }
        if (\Schema::hasTable('linkedin_accounts')) {
            foreach (\App\Models\LinkedInAccount::where('workspace_id', $wsId)->get() as $a) {
                $out[] = ['channel' => 'linkedin', 'id' => $a->id, 'label' => $a->label(), 'avatar' => $a->profile_pic_url ?? null];
            }
        }
        if (\Schema::hasTable('x_accounts')) {
            foreach (\App\Models\XAccount::where('workspace_id', $wsId)->get() as $a) {
                $out[] = ['channel' => 'x', 'id' => $a->id, 'label' => '@'.($a->username ?: $a->x_user_id), 'avatar' => $a->profile_image_url ?? null];
            }
        }

        return $out;
    }

    /** Which posting channels are connected (for the platform filter + New Post menu). */
    private function connectedChannels(int $wsId): array
    {
        $out = [];
        if (\Schema::hasTable('instagram_accounts') && \DB::table('instagram_accounts')->where('workspace_id', $wsId)->exists()) {
            $out[] = ['key' => 'instagram', 'label' => 'Instagram', 'create' => url('/instagram/posts/create'), 'list' => url('/instagram/posts')];
        }
        if (\App\Models\FacebookPage::forWorkspace($wsId)->connected()->exists()) {
            $out[] = ['key' => 'facebook', 'label' => 'Facebook', 'create' => url('/facebook/posts/create'), 'list' => url('/facebook/posts')];
        }
        if (\Schema::hasTable('tiktok_accounts') && \App\Models\TiktokAccount::where('workspace_id', $wsId)->exists()) {
            $out[] = ['key' => 'tiktok', 'label' => 'TikTok', 'create' => url('/tiktok/posts/create'), 'list' => url('/tiktok/posts')];
        }
        if (\Schema::hasTable('threads_accounts') && \App\Models\ThreadsAccount::where('workspace_id', $wsId)->exists()) {
            $out[] = ['key' => 'threads', 'label' => 'Threads', 'create' => url('/threads/posts'), 'list' => url('/threads/posts')];
        }
        if (\Schema::hasTable('linkedin_accounts') && \App\Models\LinkedInAccount::where('workspace_id', $wsId)->exists()) {
            $out[] = ['key' => 'linkedin', 'label' => 'LinkedIn', 'create' => url('/linkedin/posts'), 'list' => url('/linkedin/posts')];
        }
        if (\Schema::hasTable('x_accounts') && \App\Models\XAccount::where('workspace_id', $wsId)->exists()) {
            $out[] = ['key' => 'x', 'label' => 'X', 'create' => url('/x/posts'), 'list' => url('/x/posts')];
        }

        return $out;
    }
}
