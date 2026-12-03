<?php

namespace App\Http\Controllers\Mailtrixy;

use App\Http\Controllers\Controller;
use App\Models\Conversation;
use App\Models\InboxMessage;
use App\Models\WorkspaceEmailAccount;
use App\Services\Mailtrixy\MailtrixyClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Laravel callbacks for the Node email flow engine
 * (node/services/emailFlowService.js). Like WeChat, the Node engine delegates
 * every SEND back here (/api/email/flow-send) so the MailTrixy bridge secret
 * stays managed in one place — Node holds no mail credentials. `node` resolves
 * smart AI / webhook nodes; `log` mirrors an already-sent flow message. All
 * X-Node-Token guarded.
 */
class EmailFlowNodeController extends Controller
{
    private function unauthorized(Request $request): bool
    {
        $expected = (string) node_token();

        return $expected === '' || ! hash_equals($expected, (string) $request->header('X-Node-Token', ''));
    }

    /** POST /api/email/flow-send — send a flow message via the MailTrixy bridge + mirror it. */
    public function send(Request $request): JsonResponse
    {
        if ($this->unauthorized($request)) {
            return response()->json(['ok' => false], 401);
        }
        $accountId = (int) $request->input('accountId', 0);
        $mtxConvId = trim((string) $request->input('conversationId', ''));

        // NATIVE email flow (own IMAP/SMTP — App\Models\EmailAccount). The handoff
        // sent accountId past the offset; route the send through the native
        // EmailClient + inbox instead of the MailTrixy bridge.
        if ($accountId >= \App\Services\Email\EmailFlowBridge::NATIVE_ID_OFFSET) {
            return $this->sendNative($request, $accountId - \App\Services\Email\EmailFlowBridge::NATIVE_ID_OFFSET, $mtxConvId);
        }

        $acct = $accountId > 0 ? WorkspaceEmailAccount::find($accountId) : null;
        if (! $acct || $mtxConvId === '' || ! ctype_digit($mtxConvId)) {
            return response()->json(['ok' => false, 'error' => 'account/conversation missing']);
        }
        // An unlinked mailbox must not keep sending through the bridge — same
        // rule as InboxDispatcher::dispatchMailtrixy.
        if ($acct->status !== 'connected') {
            return response()->json(['ok' => false, 'error' => 'account not connected']);
        }

        $client = MailtrixyClient::fromSettings();
        if (! $client->isConfigured()) {
            return response()->json(['ok' => false, 'error' => 'email bridge not configured']);
        }

        $kind = (string) $request->input('kind', 'text');
        $text = (string) $request->input('text', '');
        $body = $text;

        if ($kind === 'menu') {
            // Buttons render as a numbered list in the email body — the Node
            // engine resumes on a reply matching the label OR the 1-based number.
            $lines = [];
            $i = 0;
            foreach ((array) $request->input('options', []) as $o) {
                $title = trim(is_array($o) ? (string) ($o['title'] ?? $o['content'] ?? '') : (string) $o);
                if ($title !== '') {
                    $lines[] = (++$i).'. '.mb_substr($title, 0, 200);
                }
            }
            if ($lines) {
                $body = trim($text."\n\n".implode("\n", $lines));
            }
        } elseif ($kind === 'media') {
            // MailTrixy's reply contract carries text/html only — attachments
            // can't cross the bridge, so ship the media as a link line.
            $url = trim((string) $request->input('mediaUrl', ''));
            if ($url !== '') {
                $body = trim(($text !== '' ? $text."\n\n" : '').$url);
            }
        }

        if (trim($body) === '') {
            return response()->json(['ok' => false, 'error' => 'empty body']);
        }

        $html = nl2br(e($body));
        $res  = $client->reply($mtxConvId, $body, $html);
        $ok   = ($res['ok'] ?? false) === true;
        if ($ok) {
            $this->mirror($acct, $mtxConvId, $body, $res['message_id'] ?? null);
        } else {
            Log::warning('[EMAIL-FLOW-NODE] flow-send failed', [
                'account' => $acct->id, 'mtx_conversation' => $mtxConvId,
                'error'   => (string) ($res['error'] ?? ''),
            ]);
        }

        return response()->json([
            'ok'         => (bool) $ok,
            'message_id' => $res['message_id'] ?? null,
            'error'      => $ok ? '' : (string) ($res['error'] ?? ''),
        ]);
    }

    /** POST /api/email/flow-node — resolve a smart node (ai / webhook). */
    public function node(Request $request): JsonResponse
    {
        if ($this->unauthorized($request)) {
            return response()->json(['ok' => false], 401);
        }
        $type = (string) ($request->input('action') ?: $request->input('type', ''));
        if ($type === 'ai' || $type === 'email_ai') {
            return $this->handleAi($request);
        }
        if ($type === 'webhook') {
            return $this->handleWebhook($request);
        }

        return response()->json(['ok' => true, 'type' => $type, 'text' => '']);
    }

    /** POST /api/email/flow-log — mirror a flow message into the inbox (no send). */
    public function log(Request $request): JsonResponse
    {
        if ($this->unauthorized($request)) {
            return response()->json(['ok' => false], 401);
        }
        $accountId = (int) $request->input('accountId', 0);
        $mtxConvId = trim((string) $request->input('conversationId', ''));
        $body      = (string) ($request->input('body', '') ?: $request->input('text', ''));

        // NATIVE email flow — mirror onto the native thread (no send).
        if ($accountId >= \App\Services\Email\EmailFlowBridge::NATIVE_ID_OFFSET) {
            $this->mirrorNative($accountId - \App\Services\Email\EmailFlowBridge::NATIVE_ID_OFFSET, $mtxConvId, $body, (string) $request->input('source', 'flow'));

            return response()->json(['ok' => true]);
        }

        $acct = $accountId > 0 ? WorkspaceEmailAccount::find($accountId) : null;

        // Same guard as send() / InboxDispatcher::dispatchMailtrixy: a
        // non-numeric MailTrixy conversation id (or an unlinked mailbox) would
        // mint a thread whose raw_jid can never be replied on.
        if ($acct && $mtxConvId !== '' && ctype_digit($mtxConvId)
            && $acct->status === 'connected' && trim($body) !== '') {
            $this->mirror($acct, $mtxConvId, $body, null, (string) $request->input('source', 'flow'));
        }

        return response()->json(['ok' => true]);
    }

    // ───────────────────────── native email flow ─────────────────────────

    /** Send a native-email flow message through the real native path + inbox. */
    private function sendNative(Request $request, int $boxId, string $convId): JsonResponse
    {
        $box  = $boxId > 0 ? \App\Models\EmailAccount::find($boxId) : null;
        $conv = ctype_digit($convId) ? Conversation::find((int) $convId) : null;

        if (! $box || ! $conv || (int) $conv->workspace_id !== (int) $box->workspace_id) {
            return response()->json(['ok' => false, 'error' => 'native account/conversation missing']);
        }
        if (! $box->active) {
            return response()->json(['ok' => false, 'error' => 'mailbox paused']);
        }

        // A real SMTP send takes a few seconds; the Node flow-send callback can
        // drop its connection before it returns. Finish the send + status update
        // regardless, so the message never strands as 'pending'.
        @ignore_user_abort(true);
        @set_time_limit(60);

        $body = $this->flowBody($request);
        $body = $this->personalizeNative($body, $conv);
        if (trim($body) === '') {
            return response()->json(['ok' => false, 'error' => 'empty body']);
        }

        // Send through InboxDispatcher (→ EmailClient for a native thread): it
        // threads the reply, records the outbound Message-ID, and this row is the
        // inbox mirror. One proven path, no copy that can drift.
        // Keep the HTML body for the real SMTP send (InboxDispatcher → EmailClient
        // reads $im->body). Flag the HTML into meta.email.html so the team inbox
        // renders it as an email (iframe) instead of printing the raw markup.
        $looksHtml = $body !== strip_tags($body);
        $im = new InboxMessage();
        $im->conversation_id = $conv->id;
        $im->direction       = 'out';
        $im->body            = $body;
        $im->status          = 'pending';
        if (Schema::hasColumn('inbox_messages', 'provider')) {
            $im->provider = 'email';
        }
        $im->meta = $looksHtml ? ['source' => 'flow', 'email' => ['html' => $body]] : ['source' => 'flow'];
        $im->save();

        try {
            $res = app(\App\Services\InboxDispatcher::class)->send($im);
            $ok  = (bool) ($res['ok'] ?? false);
            $im->status = $ok ? 'sent' : 'failed';
            // The provider Message-ID lives in meta (there is no wa_message_id
            // column on inbox_messages), same as the SMS/campaign mirrors.
            if (! empty($res['provider_id'])) {
                $meta = is_array($im->meta) ? $im->meta : [];
                $meta['wa_message_id'] = (string) $res['provider_id'];
                $im->meta = $meta;
            }
            $im->save();

            return response()->json(['ok' => $ok, 'message_id' => $res['provider_id'] ?? null, 'error' => $ok ? '' : (string) ($res['error'] ?? '')]);
        } catch (\Throwable $e) {
            $im->status = 'failed';
            $im->save();
            Log::warning('[EMAIL-FLOW-NODE] native send failed: ' . $e->getMessage());

            return response()->json(['ok' => false, 'error' => 'send failed']);
        }
    }

    /** Mirror a native-email flow message onto its thread (no send). */
    private function mirrorNative(int $boxId, string $convId, string $body, string $source): void
    {
        $box  = $boxId > 0 ? \App\Models\EmailAccount::find($boxId) : null;
        $conv = ctype_digit($convId) ? Conversation::find((int) $convId) : null;
        if (! $box || ! $conv || trim($body) === '') {
            return;
        }

        try {
            $body = $this->personalizeNative($body, $conv);
            // HTML bodies render as a real email in the inbox (meta.email.html);
            // the body column keeps a readable text version for the list preview.
            $looksHtml = $body !== strip_tags($body);
            $text = $looksHtml
                ? trim(html_entity_decode(strip_tags($body), ENT_QUOTES | ENT_HTML5, 'UTF-8'))
                : $body;
            $im = new InboxMessage();
            $im->conversation_id = $conv->id;
            $im->direction       = 'out';
            $im->body            = $text;
            $im->status          = 'sent';
            if (Schema::hasColumn('inbox_messages', 'provider')) {
                $im->provider = 'email';
            }
            $im->meta = $looksHtml ? ['source' => $source, 'email' => ['html' => $body]] : ['source' => $source];
            $im->save();
            $conv->forceFill(['preview' => Str::limit($text, 120), 'last_message_at' => now()])->save();
        } catch (\Throwable $e) {
            Log::warning('[EMAIL-FLOW-NODE] native mirror failed: ' . $e->getMessage());
        }
    }

    /** The flow message body — text, a numbered menu, or media shown as a link. */
    private function flowBody(Request $request): string
    {
        $kind = (string) $request->input('kind', 'text');
        $text = (string) $request->input('text', '');
        $body = $text;

        if ($kind === 'menu') {
            $lines = [];
            $i = 0;
            foreach ((array) $request->input('options', []) as $o) {
                $title = trim(is_array($o) ? (string) ($o['title'] ?? $o['content'] ?? '') : (string) $o);
                if ($title !== '') {
                    $lines[] = (++$i) . '. ' . mb_substr($title, 0, 200);
                }
            }
            if ($lines) {
                $body = trim($text . "\n\n" . implode("\n", $lines));
            }
        } elseif ($kind === 'media') {
            $url = trim((string) $request->input('mediaUrl', ''));
            if ($url !== '') {
                $body = trim(($text !== '' ? $text . "\n\n" : '') . $url);
            }
        }

        return $body;
    }

    /**
     * Resolve any remaining {{token}} against the thread's contact, via the same
     * resolver campaigns use (contact columns, custom_attributes, workspace
     * attributes, system tokens). The Node engine already filled flow vars that
     * were seeded at handoff; this is the backstop so {{first_name}} and the like
     * never ship unresolved.
     */
    private function personalizeNative(string $body, Conversation $conv): string
    {
        if ($body === '' || ! str_contains($body, '{{')) {
            return $body;
        }
        try {
            $c   = $conv->contact_id ? \App\Models\Contact::find($conv->contact_id) : null;
            $arr = [
                'name'              => trim((string) (optional($c)->name ?: $conv->title ?: '')),
                'first_name'        => trim((string) (optional($c)->first_name ?? '')),
                'last_name'         => trim((string) (optional($c)->last_name ?? '')),
                'email'             => trim((string) (optional($c)->email ?: \App\Models\EmailAccount::peerFromJid((string) $conv->raw_jid))),
                'phone'             => trim((string) (optional($c)->mobile ?? '')),
                'custom_attributes' => is_array(optional($c)->custom_attributes) ? $c->custom_attributes : [],
            ];
            if ($arr['first_name'] === '' && $arr['name'] !== '') {
                $arr['first_name'] = (string) (explode(' ', $arr['name'])[0] ?? '');
            }
            $resolver = app(\App\Services\TemplateOverrideResolver::class);

            return (string) preg_replace_callback(
                \App\Services\TemplateOverrideResolver::TOKEN_RE,
                fn ($m) => $resolver->lookup(trim((string) $m[1]), $arr, (int) $conv->workspace_id),
                $body
            );
        } catch (\Throwable $e) {
            return $body;
        }
    }

    // -----------------------------------------------------------------

    /** Mirror an outbound flow message onto the email thread in the inbox. */
    private function mirror(WorkspaceEmailAccount $acct, string $mtxConvId, string $body, $messageId = null, string $source = 'flow'): void
    {
        if (trim($body) === '') {
            return;
        }
        try {
            $wsId = (int) $acct->workspace_id;
            // provider MUST be in the create attributes — InboxMessage stamps its
            // provider from the parent conversation on create (see
            // MailtrixyIngestService), so a thread created without one would
            // stamp the workspace's WhatsApp engine.
            $conv = Conversation::firstOrCreate(
                ['workspace_id' => $wsId, 'channel' => 'email', 'raw_jid' => 'email:'.$acct->id.':'.$mtxConvId],
                ['title' => $acct->email ?: 'Email', 'provider' => 'email', 'origin' => 'email', 'status' => 'pending', 'inbox_status' => 'open', 'last_message_at' => now(), 'contact_digits' => null]
            );
            InboxMessage::create([
                'conversation_id' => $conv->id,
                'provider'        => 'email',
                'direction'       => 'out',
                'body'            => $body,
                'status'          => 'sent',
                'meta'            => ['email' => array_filter([
                    'mtx_conversation_id' => $mtxConvId,
                    'mtx_message_id'      => $messageId,
                    'mtx_account_id'      => (int) $acct->mailtrixy_account_id,
                    'source'              => $source,
                ], fn ($v) => $v !== null && $v !== '')],
                'sent_at'         => now(),
            ]);
            $update = ['preview' => Str::limit($body, 120), 'last_message_at' => now()];
            if (Schema::hasColumn('conversations', 'last_outbound_at')) {
                $update['last_outbound_at'] = now();
            }
            $conv->forceFill($update)->save();
        } catch (\Throwable $e) {
            Log::warning('[EMAIL-FLOW-NODE] mirror failed: '.$e->getMessage());
        }
    }

    private function subst(string $s, array $vars): string
    {
        return preg_replace_callback('/\{\{\s*([\w.]+)\s*\}\}/', function ($m) use ($vars) {
            $v = $vars[$m[1]] ?? '';

            return is_scalar($v) ? (string) $v : '';
        }, $s);
    }

    private function handleAi(Request $request): JsonResponse
    {
        $node = (array) $request->input('node', []);
        $vars = (array) $request->input('vars', []);
        $wsId = (int) $request->input('workspaceId', 0);

        $model = trim((string) ($node['model'] ?? $node['aiModel'] ?? '')) ?: 'gpt-4o-mini';
        $ml = strtolower($model);
        $provider = str_starts_with($ml, 'claude') ? 'anthropic'
            : (str_starts_with($ml, 'gemini') ? 'gemini'
            : ((str_starts_with($ml, 'mistral') || str_starts_with($ml, 'ministral') || str_starts_with($ml, 'open-mistral') || str_starts_with($ml, 'open-mixtral')) ? 'mistral' : 'openai'));

        $system = trim((string) ($node['system'] ?? $node['systemPrompt'] ?? $node['prompt'] ?? ''))
            ?: 'You are a helpful assistant replying inside an email conversation. Be concise and professional.';
        $system = $this->subst($system, $vars);

        $assistantId = (int) ($node['assistantId'] ?? $node['assistant_id'] ?? $node['knowledgeBaseId'] ?? 0);
        if ($assistantId > 0 && $wsId > 0) {
            try {
                $assistant = \App\Models\AiChatAssistant::where('workspace_id', $wsId)->find($assistantId);
                if ($assistant) {
                    $kb = app(\App\Services\AiChat\AiChatService::class)->contextFor($assistant);
                    if (trim($kb) !== '') {
                        $system .= "\n\n--- Knowledge base ---\n".$kb."\n--- End knowledge base ---";
                    }
                }
            } catch (\Throwable $e) {
                Log::warning('[EMAIL-FLOW-NODE] ai knowledge-base inject failed: '.$e->getMessage());
            }
        }

        $userPrompt = $this->subst((string) ($node['userPrompt'] ?? $node['user_prompt'] ?? ''), $vars);
        if (trim($userPrompt) === '') {
            $userPrompt = (string) ($vars['text'] ?? $vars['user_message'] ?? $vars['last_message'] ?? '');
        }

        $reply = (string) (app(\App\Services\AiChat\WebSearchService::class)->answer($assistant ?? null, $system, fn (string $system) => app(\App\Services\AiAgentService::class)->callProvider(
            provider: $provider, model: $model, workspaceId: $wsId,
            systemPrompt: $system, userPrompt: $userPrompt,
            maxTokens: (int) ($node['maxTokens'] ?? $node['max_tokens'] ?? 350),
            temperature: (float) ($node['temperature'] ?? 0.7), jsonMode: false,
        ), (int) $wsId) ?? '');

        $out = ['ok' => true, 'type' => 'ai', 'reply' => $reply];
        $save = trim((string) ($node['save'] ?? ''));
        if ($save !== '') {
            $out['vars'] = [$save => $reply];
        }

        return response()->json($out);
    }

    private function handleWebhook(Request $request): JsonResponse
    {
        $node = (array) $request->input('node', []);
        $vars = (array) $request->input('vars', []);
        $url = trim($this->subst((string) ($node['url'] ?? ''), $vars));
        if ($url === '' || ! $this->isPublicHttpUrl($url)) {
            return response()->json(['ok' => false, 'type' => 'webhook', 'vars' => []]);
        }
        $method = strtoupper(trim((string) ($node['method'] ?? 'POST')));
        if (! in_array($method, ['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'HEAD'], true)) {
            $method = 'POST';
        }
        $contentType = (string) ($node['contentType'] ?? 'application/json');
        $saveAs = trim((string) ($node['variable'] ?? 'response')) ?: 'response';
        $headers = ['Content-Type' => $contentType];
        foreach ((array) ($node['headers'] ?? []) as $h) {
            $k = trim((string) ($h['key'] ?? ''));
            if ($k !== '') {
                $headers[$k] = $this->subst((string) ($h['value'] ?? ''), $vars);
            }
        }
        $body = $this->subst((string) ($node['body'] ?? ''), $vars);
        $outVars = [];
        try {
            $http = Http::withHeaders($headers)->timeout(15)->withoutRedirecting();
            if ($method === 'GET' || $method === 'HEAD') {
                $resp = $http->send($method, $url);
            } elseif (str_contains($contentType, 'json')) {
                $decoded = $body !== '' ? json_decode($body, true) : null;
                $resp = $http->withBody(is_array($decoded) ? json_encode($decoded) : $body, $contentType)->send($method, $url);
            } else {
                $resp = $http->withBody($body, $contentType)->send($method, $url);
            }
            $json = $resp->json();
            $outVars[$saveAs] = is_array($json) ? json_encode($json) : (string) $resp->body();
            if (is_array($json)) {
                $this->flattenInto($outVars, $saveAs, $json);
            }
        } catch (\Throwable $e) {
            Log::warning('[EMAIL-FLOW-NODE] webhook request failed: '.mb_substr($e->getMessage(), 0, 200));
        }

        return response()->json(['ok' => true, 'type' => 'webhook', 'vars' => $outVars]);
    }

    private function flattenInto(array &$bag, string $prefix, array $data): void
    {
        foreach ($data as $k => $v) {
            $key = $prefix.'.'.$k;
            if (is_array($v)) {
                $this->flattenInto($bag, $key, $v);
            } elseif (is_scalar($v) || $v === null) {
                $bag[$key] = $v === null ? '' : (string) $v;
            }
        }
    }

    private function isPublicHttpUrl(string $url): bool
    {
        $parts = parse_url($url);
        if (! $parts || ! in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true)) {
            return false;
        }
        $host = $parts['host'] ?? '';
        if ($host === '') {
            return false;
        }
        $ips = @gethostbynamel($host) ?: [];
        if (filter_var($host, FILTER_VALIDATE_IP)) {
            $ips = [$host];
        }
        if (empty($ips)) {
            return false;
        }
        foreach ($ips as $ip) {
            if (! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                return false;
            }
        }

        return true;
    }
}
