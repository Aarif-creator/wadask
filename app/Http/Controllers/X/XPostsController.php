<?php

namespace App\Http\Controllers\X;

use App\Http\Controllers\Controller;
use App\Models\Workspace;
use App\Models\XAccount;
use App\Models\XScheduledPost;
use App\Services\X\XScheduledPostSweeper;
use App\Services\X\XTokenRefreshSweeper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * X (Twitter) composer + scheduler. No scheduler daemon, so due posts are swept
 * INLINE on each page load (like Threads / LinkedIn). The token sweeper runs
 * FIRST (X tokens are ~2h) so a due post publishes with a fresh token.
 */
class XPostsController extends Controller
{
    public function index(Request $request)
    {
        $ws = $this->workspace($request);

        // Tokens first (short-lived), then publish anything due.
        try { (new XTokenRefreshSweeper())->run(); } catch (\Throwable $e) {}
        try { (new XScheduledPostSweeper())->run(); } catch (\Throwable $e) {}

        $accounts = XAccount::forWorkspace($ws->id)->orderByDesc('id')->get();
        $posts    = XScheduledPost::forWorkspace($ws->id)->with('account')->orderByDesc('id')->limit(100)->get();

        return view('user.x.posts', compact('accounts', 'posts'));
    }

    /** Dedicated composer page (sectioned card + live preview, like Instagram). */
    public function create(Request $request)
    {
        $ws = $this->workspace($request);
        $accounts = XAccount::forWorkspace($ws->id)->connected()->orderByDesc('id')->get();
        if ($accounts->isEmpty()) {
            return redirect()->route('user.x.posts')->with('error', __('Connect an X account first.'));
        }

        return view('user.x.create', compact('accounts'));
    }

    public function store(Request $request)
    {
        $ws = $this->workspace($request);

        $data = $request->validate([
            'x_account_id' => 'required|integer',
            'media_type'   => 'required|in:text,image,video',
            'text'         => 'nullable|string|max:280',
            'scheduled_at' => 'nullable|date',
            'send_date'    => 'nullable|date',
            'send_time'    => 'nullable',
            'timezone'     => 'nullable|string|max:64',
            'media'        => 'nullable|file|mimes:jpg,jpeg,png,gif,mp4,mov|max:204800', // 200MB
        ]);

        $scheduledAt = $this->resolveSchedule($data);

        $account = XAccount::forWorkspace($ws->id)->connected()->findOrFail($data['x_account_id']);

        $limit = (int) $ws->effectiveLimit('x_scheduled_posts', 30);
        if ($limit > 0) {
            $used = XScheduledPost::forWorkspace($ws->id)
                ->where('created_at', '>=', now()->startOfMonth())->count();
            if ($used >= $limit) {
                return back()->with('error', __('You have reached your scheduled X posts limit for this month.'));
            }
        }

        $type = $data['media_type'];
        if (in_array($type, ['image', 'video'], true) && ! $request->hasFile('media')) {
            return back()->with('error', __('Please attach media for this post type.'));
        }
        if ($type === 'text' && trim((string) ($data['text'] ?? '')) === '') {
            return back()->with('error', __('Write something to post.'));
        }

        $mediaPath = null;
        $imageUrl  = null;
        $videoUrl  = null;
        if ($request->hasFile('media')) {
            $file      = $request->file('media');
            $mediaPath = $file->store('x', 'public');
            $publicUrl = url(Storage::disk('public')->url($mediaPath));
            if (str_starts_with((string) $file->getMimeType(), 'video')) {
                $videoUrl = $publicUrl;
            } else {
                $imageUrl = $publicUrl;
            }
        }

        $post = XScheduledPost::create([
            'workspace_id' => $ws->id,
            'x_account_id' => $account->id,
            'media_type'   => $type,
            'text'         => $data['text'] ?? null,
            'image_url'    => $imageUrl,
            'video_url'    => $videoUrl,
            'media_path'   => $mediaPath,
            'scheduled_at' => $scheduledAt,
            'status'       => 'scheduled',
        ]);

        if (! $scheduledAt || $scheduledAt->isPast()) {
            (new XScheduledPostSweeper())->publishOne($post);
            $post->refresh();
            return back()->with($post->status === 'published' ? 'status' : 'error',
                $post->status === 'published' ? __('Posted to X.') : __('Could not post: ') . $post->last_error);
        }

        return back()->with('status', __('X post scheduled.'));
    }

    public function destroy(Request $request, int $post)
    {
        $ws = $this->workspace($request);
        XScheduledPost::forWorkspace($ws->id)->whereKey($post)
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
