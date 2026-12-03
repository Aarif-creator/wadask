<?php

namespace App\Services\Email;

use App\Models\Contact;
use App\Models\Conversation;
use App\Models\EmailAccount;
use App\Models\Flow;
use App\Models\SystemSetting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * NATIVE email → Node flow handoff. The flow ENGINE already exists in Node
 * (node/services/emailFlowService.js) and is channel-agnostic about node
 * interpretation — it walks the graph, does real `await` on Delay, parks/resumes
 * sessions, and delegates every SEND back to PHP. This reuses that exact engine
 * for native mailboxes (App\Models\EmailAccount), rather than porting a second
 * interpreter in PHP.
 *
 * COEXISTENCE WITH THE MAILTRIXY BRIDGE. The Node engine keys a session by
 * `${accountId}_${conversationId}` and passes accountId back on every flow-send
 * callback. A native EmailAccount id and a MailTrixy WorkspaceEmailAccount id can
 * collide, so a native handoff sends accountId = NATIVE_ID_OFFSET + nativeId. The
 * callback (EmailFlowNodeController::send/log) sees an id past the offset, strips
 * it, and routes the send through the NATIVE EmailClient instead of MailTrixy.
 * conversationId is the real native Conversation id (numeric).
 */
class EmailFlowBridge
{
    /** Added to a native EmailAccount id so the Node callback can tell it apart. */
    public const NATIVE_ID_OFFSET = 1000000000;

    /**
     * Hand an inbound off to the Node email flow engine.
     *
     * @param  array|null  $flow  flow_data — REQUIRED to START a flow, omitted (null) to RESUME.
     * @return bool  true when a flow consumed the message (caller then skips PHP auto-reply).
     */
    public static function handoff(
        EmailAccount $box,
        Conversation $convo,
        string $text,
        ?array $flow = null,
        $flowId = null,
        array $vars = []
    ): bool {
        $nodeUrl = (string) (SystemSetting::get('baileys_server_url', '') ?: env('SERVER_URL', ''));
        if ($nodeUrl === '' || (int) $convo->id <= 0) {
            return false;
        }

        $appDomain = rtrim((string) (config('app.url') ?: url('/')), '/');

        try {
            $r = Http::withHeaders(['X-Node-Token' => node_token()])
                ->timeout(15)
                ->acceptJson()
                ->post(rtrim($nodeUrl, '/') . '/api/email-flow/inbound', array_filter([
                    'accountId'      => self::NATIVE_ID_OFFSET + (int) $box->id,
                    'conversationId' => (string) $convo->id,
                    'workspaceId'    => (int) $box->workspace_id,
                    'text'           => $text,
                    'flow'           => $flow,
                    'flowId'         => $flowId,
                    'vars'           => (object) $vars,
                    'appDomain'      => $appDomain,
                    'auth'           => ['base' => $appDomain, 'token' => node_token()],
                ], fn ($v) => $v !== null));

            if (! $r->successful()) {
                Log::warning('[EMAIL-FLOW-BRIDGE-NATIVE] Node ' . $r->status() . ': ' . mb_substr((string) $r->body(), 0, 150));

                return false;
            }

            return (bool) $r->json('consumed', false);
        } catch (\Throwable $e) {
            Log::warning('[EMAIL-FLOW-BRIDGE-NATIVE] Node unreachable: ' . mb_substr($e->getMessage(), 0, 150));

            return false;
        }
    }

    /**
     * A PUBLISHED, active flow_type='email' flow bound to this NATIVE mailbox
     * whose keyword trigger matches the inbound — the START path. Returns the
     * flow to START, or null to RESUME / fall through to keyword/AI.
     */
    public static function resolveStartFlow(EmailAccount $box, string $body): ?Flow
    {
        $text = mb_strtolower(trim($body));
        if ($text === '' || ! class_exists(Flow::class)) {
            return null;
        }

        $flows = Flow::query()
            ->where('workspace_id', $box->workspace_id)
            ->where('flow_type', 'email')
            ->where('is_published', true)
            ->where('is_active', true)
            ->where('trigger_device_id', $box->id)
            ->orderByDesc('updated_at')
            ->get();

        foreach ($flows as $flow) {
            $raw = trim((string) $flow->trigger_keywords);
            if ($raw === '') {
                continue;
            }
            foreach (preg_split('/\s*,\s*/', mb_strtolower($raw)) as $kw) {
                $kw = trim($kw);
                if ($kw === '') {
                    continue;
                }
                if (in_array($kw, ['any', '*', '.*', '.+'], true) || str_contains($text, $kw)) {
                    return $flow;
                }
            }
        }

        return null;
    }

    /**
     * Contact variables seeded into the flow so {{first_name}} / {{name}} /
     * {{email}} resolve in flow messages (the Node engine only knows flow vars,
     * not contact fields). Keeps the variable mapping working the same way
     * campaigns resolve it.
     *
     * @return array<string, string>
     */
    public static function contactVars(Conversation $convo): array
    {
        $vars = [
            'email' => EmailAccount::peerFromJid((string) $convo->raw_jid),
            'name'  => trim((string) ($convo->title ?? '')),
        ];

        try {
            $c = $convo->contact_id ? Contact::find($convo->contact_id) : null;
            if ($c) {
                $name  = trim((string) ($c->name ?? '')) ?: (string) $vars['name'];
                $first = trim((string) ($c->first_name ?? '')) ?: (string) (explode(' ', $name)[0] ?? '');
                $vars['name']       = $name;
                $vars['first_name'] = $first;
                $vars['last_name']  = trim((string) ($c->last_name ?? ''));
                if (trim((string) ($c->email ?? '')) !== '') {
                    $vars['email'] = (string) $c->email;
                }
                if (trim((string) ($c->mobile ?? '')) !== '') {
                    $vars['phone'] = (string) $c->mobile;
                }
            }
        } catch (\Throwable $e) {
            // Contact lookup is best-effort — a flow still runs without it.
        }

        if (empty($vars['first_name']) && ! empty($vars['name'])) {
            $vars['first_name'] = (string) (explode(' ', (string) $vars['name'])[0] ?? '');
        }

        return array_filter($vars, fn ($v) => $v !== null && $v !== '');
    }
}
