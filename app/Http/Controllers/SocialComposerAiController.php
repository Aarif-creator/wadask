<?php

namespace App\Http\Controllers;

use App\Models\AdminAiKey;
use App\Services\AiAgentService;
use App\Services\AiKeyResolver;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * POST /social/ai/compose — the "Write with AI" strip shown under every post
 * composer (unified calendar drawer, TikTok, LinkedIn, X, Threads). One
 * endpoint, channel-aware prompts and length limits:
 *   write    — draft a post from a short brief
 *   improve  — rewrite the current text so it reads better
 *   shorten  — cut the current text to fit the channel
 *   hashtags — suggest hashtags to append
 * Key resolves workspace BYOK → admin (AiKeyResolver), plan-gated on the same
 * access_ai_agents feature as the Facebook composer AI.
 */
class SocialComposerAiController extends Controller
{
    private const CHANNELS = [
        'social'    => ['name' => 'social media', 'max' => 280,  'style' => 'It will be posted to several networks at once (including X), so keep it under 280 characters, with a strong first line and at most 2 hashtags.'],
        'facebook'  => ['name' => 'Facebook',     'max' => 2000, 'style' => 'Conversational, a hook on the first line, one call to action, 2-4 hashtags at the end.'],
        'instagram' => ['name' => 'Instagram',    'max' => 2200, 'style' => 'A hook first line, short lines with line breaks, a call to action, then 5-10 relevant hashtags.'],
        'tiktok'    => ['name' => 'TikTok',       'max' => 2200, 'style' => 'Short and punchy, casual tone, 3-6 trending-style hashtags.'],
        'linkedin'  => ['name' => 'LinkedIn',     'max' => 3000, 'style' => 'Professional but human, a strong opening line, short paragraphs, an insight or takeaway, 2-3 hashtags.'],
        'x'         => ['name' => 'X',            'max' => 280,  'style' => 'At most 280 characters including hashtags; one idea, punchy, at most 2 hashtags.'],
        'threads'   => ['name' => 'Threads',      'max' => 500,  'style' => 'At most 500 characters, conversational, few or no hashtags.'],
    ];

    public function __construct(private AiAgentService $ai)
    {
    }

    public function compose(Request $request): JsonResponse
    {
        $ws = Auth::user()?->currentWorkspace;
        if (! $ws || ! \App\Services\PlanLimitGuard::hasFeature($ws, 'access_ai_agents')) {
            return response()->json(['ok' => false, 'locked' => true, 'error' => __('AI tools are not included in your plan.')], 403);
        }

        $data = $request->validate([
            'channel' => 'required|in:'.implode(',', array_keys(self::CHANNELS)),
            'action'  => 'required|in:write,improve,shorten,hashtags',
            'text'    => 'nullable|string|max:5000',
            'brief'   => 'nullable|string|max:1000',
            'tone'    => 'nullable|string|max:40',
        ]);
        $ch    = self::CHANNELS[$data['channel']];
        $text  = trim((string) ($data['text'] ?? ''));
        $brief = trim((string) ($data['brief'] ?? ''));
        $tone  = trim((string) ($data['tone'] ?? ''));

        if ($data['action'] === 'write' && $brief === '' && $text === '') {
            return response()->json(['ok' => false, 'error' => __('Say what the post is about.')], 422);
        }
        if ($data['action'] !== 'write' && $text === '') {
            return response()->json(['ok' => false, 'error' => __('Write something first.')], 422);
        }

        $brand = trim((string) ($ws->name ?? ''));
        $system = "You are an expert {$ch['name']} copywriter".($brand !== '' ? " for {$brand}" : '').'. '
            .$ch['style'].' Output ONLY the post text: no quotes, no labels, no commentary, no markdown.'
            .($tone !== '' ? ' Tone: '.$tone.'.' : '');

        [$user, $maxTokens] = match ($data['action']) {
            'write'    => ["Write a {$ch['name']} post about:\n".($brief !== '' ? $brief : $text), 600],
            'improve'  => ["Rewrite this {$ch['name']} post so it is clearer and more engaging. Keep the meaning, the language and any links:\n\n".$text, 700],
            'shorten'  => ["Shorten this post to at most {$ch['max']} characters. Keep the key message, the language and any links:\n\n".$text, 400],
            'hashtags' => ["Suggest relevant hashtags for this {$ch['name']} post. Output only the hashtags on one line, separated by spaces:\n\n".$text, 120],
        };

        [$provider, $model] = $this->pickModel($ws);
        if (! $provider) {
            return response()->json(['ok' => false, 'error' => setup_hint(
                'No AI key configured. Add one in Admin > API keys (or your own key under AI keys).',
                'AI writing is unavailable. Add your own key under AI Keys, or contact support.'
            )], 422);
        }

        $out = $this->ai->callProvider($provider, $model, (int) $ws->id, $system, $user, $maxTokens, 0.7);
        $out = trim((string) $out);
        $out = trim($out, "\"'\u{201C}\u{201D}");
        if ($out === '') {
            return response()->json(['ok' => false, 'error' => __('The AI service did not return a result. Try again.')], 502);
        }
        if ($data['action'] === 'hashtags') {
            $tags = preg_match_all('/#[\p{L}\p{N}_]+/u', $out, $m) ? array_unique($m[0]) : [];
            $out = implode(' ', array_slice($tags, 0, 12));
            if ($out === '') {
                return response()->json(['ok' => false, 'error' => __('No hashtags came back. Try again.')], 502);
            }
        }

        return response()->json(['ok' => true, 'text' => $out, 'max' => $ch['max']]);
    }

    /** Admin OpenAI default model first (same as the Facebook composer), else the first provider with a key. */
    private function pickModel($ws): array
    {
        $admin = AdminAiKey::activeFor('openai');
        if (AiKeyResolver::keyFor($ws, 'openai')) {
            return ['openai', ($admin && ! empty($admin->default_model)) ? $admin->default_model : AiAgentService::fallbackModel('openai')];
        }
        foreach (['anthropic', 'gemini', 'deepseek', 'groq', 'mistral', 'openrouter', 'xai'] as $p) {
            if (AiKeyResolver::keyFor($ws, $p)) {
                return [$p, AiAgentService::fallbackModel($p)];
            }
        }

        return [null, null];
    }
}
