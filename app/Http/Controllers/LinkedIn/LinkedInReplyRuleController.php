<?php

namespace App\Http\Controllers\LinkedIn;

use App\Http\Controllers\Controller;
use App\Models\LinkedInAccount;
use App\Models\LinkedInReplyLog;
use App\Models\LinkedInReplyRule;
use App\Models\Workspace;
use App\Services\LinkedIn\LinkedInCommentSweeper;
use Illuminate\Http\Request;

/** LinkedIn comment auto-reply rules (keyword → reply/AI). Mirrors ThreadsReplyRuleController. */
class LinkedInReplyRuleController extends Controller
{
    public function index(Request $request)
    {
        $ws = $this->ws($request);
        try { (new LinkedInCommentSweeper())->run(); } catch (\Throwable $e) {}

        $accounts = LinkedInAccount::forWorkspace($ws->id)->connected()->get();
        $rules    = LinkedInReplyRule::forWorkspace($ws->id)->orderByDesc('id')->get();
        $log      = LinkedInReplyLog::forWorkspace($ws->id)->orderByDesc('id')->limit(30)->get();

        return view('user.linkedin.replies', compact('accounts', 'rules', 'log') + ['agents' => \App\Services\Social\CommentAiReplier::agentOptions((int) (auth()->user()?->current_workspace_id ?? 0))]);
    }

    public function store(Request $request)
    {
        $ws = $this->ws($request);
        $data = $request->validate([
            'linkedin_account_id' => 'nullable|integer',
            'match_type'          => 'required|in:contains,exact,any',
            'keywords'            => 'nullable|string|max:1000',
            'reply_text'          => 'nullable|string|max:1250',
            'use_ai'              => 'sometimes|boolean',
            'ai_prompt'           => 'nullable|string|max:1000',
            'ai_agent_id'           => 'nullable|integer',
        ]);
        if ($data['match_type'] !== 'any' && empty($data['keywords'])) {
            return back()->with('error', __('Add at least one keyword, or choose "any comment".'));
        }
        if (! $request->boolean('use_ai') && empty($data['reply_text'])) {
            return back()->with('error', __('Write a reply, or turn on AI replies.'));
        }

        LinkedInReplyRule::create([
            'workspace_id'        => $ws->id,
            'linkedin_account_id' => $data['linkedin_account_id'] ?: null,
            'match_type'          => $data['match_type'],
            'keywords'            => $data['keywords'] ?? null,
            'reply_text'          => $data['reply_text'] ?? null,
            'use_ai'              => $request->boolean('use_ai'),
            'ai_prompt'           => $data['ai_prompt'] ?? null,
            'ai_agent_id'           => self::ownAgent($data['ai_agent_id'] ?? null),
            'active'              => true,
        ]);

        return back()->with('status', __('Reply rule added.'));
    }

    public function toggle(Request $request, int $rule)
    {
        $ws = $this->ws($request);
        $r  = LinkedInReplyRule::forWorkspace($ws->id)->findOrFail($rule);
        $r->update(['active' => ! $r->active]);

        return back()->with('status', __('Rule updated.'));
    }

    public function destroy(Request $request, int $rule)
    {
        $ws = $this->ws($request);
        LinkedInReplyRule::forWorkspace($ws->id)->whereKey($rule)->delete();

        return back()->with('status', __('Rule removed.'));
    }

    private function ws(Request $request): Workspace
    {
        return Workspace::findOrFail((int) $request->user()->current_workspace_id);
    }

    /** An AI agent id from this workspace, or null (never trust another workspace's id). */
    private static function ownAgent($id): ?int
    {
        $id = (int) $id;
        if (! $id) return null;

        return \App\Models\AiAgent::where('workspace_id', (int) (auth()->user()?->current_workspace_id ?? 0))->whereKey($id)->exists() ? $id : null;
    }
}
