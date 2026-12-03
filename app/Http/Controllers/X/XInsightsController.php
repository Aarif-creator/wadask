<?php

namespace App\Http\Controllers\X;

use App\Models\Workspace;
use App\Models\XAccount;
use App\Models\XScheduledPost;
use App\Services\X\XService;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/**
 * X post insights — per-post public metrics (impressions, likes, reposts,
 * replies, quotes). These are METERED X API reads, so results are cached 15 min;
 * `?refresh=1` forces a fresh (billable) read.
 */
class XInsightsController extends Controller
{
    public function index(Request $request)
    {
        $ws = Workspace::findOrFail((int) $request->user()->current_workspace_id);

        $accounts = XAccount::forWorkspace($ws->id)->connected()->get();
        $posts    = XScheduledPost::forWorkspace($ws->id)->with('account')
            ->where('status', 'published')->whereNotNull('provider_tweet_id')
            ->orderByDesc('published_at')->limit(25)->get();

        $metrics = [];
        foreach ($accounts as $acc) {
            $ids = $posts->where('x_account_id', $acc->id)->pluck('provider_tweet_id')->filter()->values()->all();
            if (empty($ids)) {
                continue;
            }
            $cacheKey = 'x_metrics_' . $acc->id . '_' . md5(implode(',', $ids));
            $data = $request->boolean('refresh') ? null : Cache::get($cacheKey);
            if ($data === null) {
                $data = (new XService($acc))->tweetMetrics($ids);
                Cache::put($cacheKey, $data, now()->addMinutes(15));
            }
            $metrics += $data;
        }

        return view('user.x.insights', compact('accounts', 'posts', 'metrics'));
    }
}
