<?php

namespace App\Http\Controllers\LinkedIn;

use App\Http\Controllers\Controller;
use App\Models\LinkedInAccount;
use App\Models\LinkedInScheduledPost;
use App\Models\Workspace;
use App\Services\LinkedIn\LinkedInScheduledPostSweeper;
use App\Services\LinkedIn\LinkedInTokenRefreshSweeper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * LinkedIn composer + scheduler. No scheduler daemon in this app, so due posts
 * are swept INLINE on each page load (like Threads / Instagram). Composing
 * writes a linkedin_scheduled_posts row; a past/blank schedule publishes now.
 */
class LinkedInPostsController extends Controller
{
    public function index(Request $request)
    {
        $ws = $this->workspace($request);

        // Inline sweepers — publish anything due + flag tokens near expiry.
        try { (new LinkedInScheduledPostSweeper())->run(); } catch (\Throwable $e) {}
        try { (new LinkedInTokenRefreshSweeper())->run(); } catch (\Throwable $e) {}

        $accounts = LinkedInAccount::forWorkspace($ws->id)->orderByDesc('id')->get();
        $posts    = LinkedInScheduledPost::forWorkspace($ws->id)->with('account')->orderByDesc('id')->limit(100)->get();

        return view('user.linkedin.posts', compact('accounts', 'posts'));
    }

    /** Dedicated composer page (sectioned card + live preview, like Instagram). */
    public function create(Request $request)
    {
        $ws = $this->workspace($request);
        $accounts = LinkedInAccount::forWorkspace($ws->id)->connected()->orderByDesc('id')->get();
        if ($accounts->isEmpty()) {
            return redirect()->route('user.linkedin.posts')
                ->with('error', __('Connect a LinkedIn account first.'));
        }

        return view('user.linkedin.create', compact('accounts'));
    }

    public function store(Request $request)
    {
        $ws = $this->workspace($request);

        $data = $request->validate([
            'linkedin_account_id' => 'required|integer',
            'media_type'          => 'required|in:text,image,video,article,carousel',
            'text'                => 'nullable|string|max:3000',
            'link_url'            => 'nullable|url|max:1024',
            'visibility'          => 'nullable|in:PUBLIC,CONNECTIONS',
            'scheduled_at'        => 'nullable|date',
            'send_date'           => 'nullable|date',
            'send_time'           => 'nullable',
            'timezone'            => 'nullable|string|max:64',
            'media'               => 'nullable|file|mimes:jpg,jpeg,png,gif,mp4,mov|max:204800', // 200MB
            'carousel'            => 'nullable|array|max:20',
            'carousel.*'          => 'file|mimes:jpg,jpeg,png,gif|max:204800',
        ]);

        $scheduledAt = $this->resolveSchedule($data);

        $account = LinkedInAccount::forWorkspace($ws->id)->connected()->findOrFail($data['linkedin_account_id']);

        // Monthly scheduled-post limit (mirrors the Threads guard).
        $limit = (int) $ws->effectiveLimit('linkedin_scheduled_posts', 30);
        if ($limit > 0) {
            $used = LinkedInScheduledPost::forWorkspace($ws->id)
                ->where('created_at', '>=', now()->startOfMonth())->count();
            if ($used >= $limit) {
                return back()->with('error', __('You have reached your scheduled LinkedIn posts limit for this month.'));
            }
        }

        $type = $data['media_type'];

        // Validate per-type requirements.
        if (in_array($type, ['image', 'video'], true) && ! $request->hasFile('media')) {
            return back()->with('error', __('Please attach media for this post type.'));
        }
        if ($type === 'article' && empty($data['link_url'])) {
            return back()->with('error', __('Please provide a link URL for an article post.'));
        }
        if ($type === 'text' && trim((string) ($data['text'] ?? '')) === '') {
            return back()->with('error', __('Write something to post.'));
        }
        $carouselFiles = (array) $request->file('carousel', []);
        if ($type === 'carousel' && count($carouselFiles) < 2) {
            return back()->with('error', __('A carousel needs at least 2 images.'));
        }

        // Uploaded media → public disk. We keep BOTH the storage-relative path
        // (for the binary upload to LinkedIn) and a public URL (for the calendar
        // / aggregator thumbnail).
        $mediaPath  = null;
        $imageUrl   = null;
        $videoUrl   = null;
        $mediaUrls  = null;
        $mediaPaths = null;
        if ($type === 'carousel') {
            $mediaUrls = [];
            $mediaPaths = [];
            foreach ($carouselFiles as $file) {
                $p = $file->store('linkedin', 'public');
                $mediaPaths[] = $p;
                $mediaUrls[]  = url(Storage::disk('public')->url($p));
            }
            $imageUrl = $mediaUrls[0] ?? null;   // first image = card/calendar thumbnail
        } elseif ($request->hasFile('media')) {
            $file      = $request->file('media');
            $mediaPath = $file->store('linkedin', 'public');
            $publicUrl = url(Storage::disk('public')->url($mediaPath));
            if (str_starts_with((string) $file->getMimeType(), 'video')) {
                $videoUrl = $publicUrl;
            } else {
                $imageUrl = $publicUrl;
            }
        }

        $post = LinkedInScheduledPost::create([
            'workspace_id'        => $ws->id,
            'linkedin_account_id' => $account->id,
            'media_type'          => $type,
            'text'                => $data['text'] ?? null,
            'link_url'            => $type === 'article' ? ($data['link_url'] ?? null) : null,
            'image_url'           => $imageUrl,
            'video_url'           => $videoUrl,
            'media_path'          => $mediaPath,
            'media_urls'          => $mediaUrls,
            'media_paths'         => $mediaPaths,
            'visibility'          => $data['visibility'] ?? 'PUBLIC',
            'scheduled_at'        => $scheduledAt,
            'status'              => 'scheduled',
        ]);

        // Publish now when there's no future schedule.
        if (! $scheduledAt || $scheduledAt->isPast()) {
            (new LinkedInScheduledPostSweeper())->publishOne($post);
            $post->refresh();
            return back()->with($post->status === 'published' ? 'status' : 'error',
                $post->status === 'published' ? __('Posted to LinkedIn.') : __('Could not post: ') . $post->last_error);
        }

        return back()->with('status', __('LinkedIn post scheduled.'));
    }

    public function destroy(Request $request, int $post)
    {
        $ws = $this->workspace($request);
        LinkedInScheduledPost::forWorkspace($ws->id)->whereKey($post)
            ->where('status', '!=', 'published')->delete();

        return back()->with('status', __('Post removed.'));
    }

    private function workspace(Request $request): Workspace
    {
        return Workspace::findOrFail((int) $request->user()->current_workspace_id);
    }

    /** Resolve a schedule time from either scheduled_at, or send_date+send_time(+timezone). */
    private function resolveSchedule(array $data): ?\Illuminate\Support\Carbon
    {
        if (! empty($data['scheduled_at'])) {
            return \Illuminate\Support\Carbon::parse($data['scheduled_at']);
        }
        if (! empty($data['send_date']) && ! empty($data['send_time'])) {
            $tz = $data['timezone'] ?? config('app.timezone', 'UTC');
            try {
                return \Illuminate\Support\Carbon::parse($data['send_date'].' '.$data['send_time'], $tz)->utc();
            } catch (\Throwable $e) {
                return null;
            }
        }
        return null;
    }
}
