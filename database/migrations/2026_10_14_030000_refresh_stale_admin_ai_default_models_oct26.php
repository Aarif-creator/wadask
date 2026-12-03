<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Oct-2026 refresh of admin_ai_keys.default_model onto the current flagships.
 *
 * admin_ai_keys rows are seeded once and never overwritten, so an install made
 * before this model refresh keeps its original default_model — by now several
 * of those are RETIRED (they 404 at call time, which surfaces as the AI simply
 * not replying): anthropic on claude-sonnet-4-*, gemini on the 2.5-* / 2.0-*
 * line (retired Oct 2026), deepseek on deepseek-chat (retired Jul 2026).
 *
 * Same conservative policy as 2026_06_18_020000 (never clobber a deliberate,
 * working admin choice):
 *   - a row with NO key in use yet (is_active = 0) is refreshed to the current
 *     default — harmless, gives admins a current starting point;
 *   - an ACTIVE row is refreshed ONLY if its default_model is a known RETIRED
 *     string (it would 404 regardless). Active rows on any other value are left
 *     untouched.
 * default_model is not a secret (only api_key is encrypted), so a plain update
 * is correct here.
 */
return new class extends Migration {
    public function up(): void
    {
        // Current per-provider defaults (kept in sync with AdminAiKeySeeder +
        // AiAgentService::fallbackModel). Alias forms ("-latest") preferred so a
        // default stays valid across the next provider rev without another bump.
        $current = [
            'openai'     => 'gpt-5.6-mini',
            'anthropic'  => 'claude-sonnet-5-5',
            'gemini'     => 'gemini-flash-latest',
            'mistral'    => 'mistral-large-latest',
            'elevenlabs' => 'eleven_v3',
            'deepgram'   => 'nova-3',
            'deepseek'   => 'deepseek-v4-flash',
            'xai'        => 'grok-4-fast',
        ];

        // Known RETIRED / removed model strings per provider — an active row on
        // one of these would error, so it is safe (and necessary) to move it.
        $retired = [
            'openai'     => ['gpt-3.5-turbo', 'gpt-4', 'gpt-4-turbo', 'gpt-4-32k', 'gpt-4-0613'],
            'anthropic'  => [
                'claude-3-5-sonnet-latest', 'claude-3-5-sonnet', 'claude-3-5-sonnet-20240620',
                'claude-3-5-sonnet-20241022', 'claude-3-5-haiku-20241022', 'claude-3-opus',
                'claude-3-opus-20240229', 'claude-3-sonnet-20240229', 'claude-2.1', 'claude-2.0',
                'claude-sonnet-4-20250514', 'claude-sonnet-4-6', 'claude-opus-4-6', 'claude-opus-4-7',
            ],
            'gemini'     => [
                'gemini-1.5-pro', 'gemini-1.5-flash', 'gemini-1.0-pro', 'gemini-pro',
                'gemini-2.0-flash-exp', 'gemini-2.0-flash', 'gemini-2.0-flash-lite',
                'gemini-2.5-pro', 'gemini-2.5-flash', 'gemini-2.5-flash-lite',
            ],
            'mistral'    => [],
            'elevenlabs' => ['eleven_monolingual_v1', 'eleven_multilingual_v1'],
            'deepgram'   => [],
            'deepseek'   => ['deepseek-chat', 'deepseek-reasoner'],
            'xai'        => ['grok-2-latest', 'grok-2', 'grok-beta', 'grok-3'],
        ];

        foreach ($current as $provider => $default) {
            $row = DB::table('admin_ai_keys')->where('provider', $provider)->first();
            if (! $row) {
                continue;
            }
            $noKeyInUse = empty($row->is_active);
            $isRetired  = in_array($row->default_model, $retired[$provider] ?? [], true);
            if (($noKeyInUse || $isRetired) && $row->default_model !== $default) {
                DB::table('admin_ai_keys')
                    ->where('provider', $provider)
                    ->update(['default_model' => $default]);
            }
        }
    }

    public function down(): void
    {
        // No-op: prior values were stale/retired; there is nothing useful to
        // restore them to.
    }
};
