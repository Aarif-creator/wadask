<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminAiKey;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Admin /api-keys — global AI provider keys. SnapNest-style UX:
 * every provider pre-seeded, admin types key + saves + toggles
 * Active. No install / destroy step.
 *
 *   GET   /admin/api-keys              → list providers
 *   PATCH /admin/api-keys/{id}         → save key + default_model + extra_config
 *   POST  /admin/api-keys/{id}/toggle  → activate / deactivate
 */
class AdminAiKeyController extends Controller
{
    /**
     * Default model dropdowns per provider.
     *
     * VERIFIED 2026-05-23 against each provider's public model catalog:
     *   OpenAI:    developers.openai.com/api/docs/models
     *   Anthropic: docs.anthropic.com/en/docs/about-claude/models
     *   Gemini:    ai.google.dev/gemini-api/docs/models
     *   Mistral:   docs.mistral.ai/models/overview
     *   ElevenLabs: elevenlabs.io/docs/overview/models
     *
     * Stale entries (deprecated / retired) removed. Latest flagship +
     * cost-tier variants kept. A small number of legacy aliases retained
     * where the provider still accepts them — they're below the dividing
     * "// legacy" comment so admin can spot which to migrate off.
     */
    public const MODELS = [
        'openai' => [
            // GPT-6 line — current flagships (newest first = default choice).
            // Sol = production-recommended, Astra = frontier, Luna = high-volume.
            'gpt-6.1-sol', 'gpt-6-astra', 'gpt-6-sol', 'gpt-6-luna',
            // GPT-5.x line — still fully supported
            'gpt-5.6-sol', 'gpt-5.6-terra', 'gpt-5.6-luna', 'gpt-5.5', 'gpt-5.5-pro',
            // GPT-4.1 — still recommended for tooling / function-calling
            'gpt-4.1', 'gpt-4.1-mini',
            // legacy (still callable but receiving fewer updates)
            'gpt-4o', 'gpt-4o-mini',
        ],
        'anthropic' => [
            // Current flagships (newest first) — Claude 5.5 family. Opus 5.5 is
            // the default choice; Fable 5.1 is Anthropic's most capable overall.
            'claude-opus-5-5', 'claude-fable-5-1', 'claude-sonnet-5-5', 'claude-haiku-5-5',
            // Claude 5.0 family — still fully supported.
            'claude-opus-5', 'claude-sonnet-5', 'claude-haiku-4-5',
            // Opus 4.x — legacy, still supported.
            'claude-opus-4-8',
        ],
        'gemini' => [
            // Gemini 4 Argon = current flagship (GA Oct 2026); 3.8 Flash = balanced.
            // NOTE: the 2.5-* line retired Oct 2026 and 3.5-flash 404s for NEW keys,
            // so prefer the "-latest" aliases which always resolve to the current gen.
            'gemini-4-argon', 'gemini-flash-latest', 'gemini-3.8-flash',
            'gemini-pro-latest', 'gemini-3.5-flash-lite', 'gemini-3.1-flash-lite',
        ],
        'mistral' => [
            // Mistral Large 4 = newest; aliases resolve to current generation.
            'mistral-large-4', 'mistral-large-latest', 'mistral-medium-latest',
            'mistral-small-latest', 'codestral-latest',
            // Specific dated builds
            'ministral-14b-latest', 'ministral-8b-latest',
        ],
        'elevenlabs' => [
            // Eleven v3 = current flagship (70+ languages)
            'eleven_v3',
            // Still active
            'eleven_multilingual_v2', 'eleven_turbo_v2_5', 'eleven_flash_v2_5',
        ],
        'deepgram' => [
            // Nova = Deepgram's realtime STT family; the AI voice-call bridge
            // streams to nova-2. (Model is informational here — the call bridge
            // reads only the key; it pins nova-2 in its own request.)
            'nova-3', 'nova-2',
        ],
        // OpenRouter — ONE key, 400+ models across every major lab, all through
        // the OpenAI-compatible /chat/completions API. This is a curated top-20;
        // operators can paste ANY id from openrouter.ai/models (the model field
        // accepts a stored value that isn't in this list). IDs follow the
        // provider/model convention — verify exact strings at openrouter.ai/models.
        'openrouter' => [
            // Anthropic (Claude)
            'anthropic/claude-opus-5.5', 'anthropic/claude-sonnet-5.5', 'anthropic/claude-haiku-5.5',
            // OpenAI (GPT)
            'openai/gpt-6-astra', 'openai/gpt-6-sol', 'openai/gpt-5.6-sol', 'openai/gpt-4.1',
            // Google (Gemini)
            'google/gemini-4-argon', 'google/gemini-3.8-flash', 'google/gemini-3.5-flash-lite',
            // Meta (Llama)
            'meta-llama/llama-4-maverick', 'meta-llama/llama-3.3-70b-instruct',
            // DeepSeek
            'deepseek/deepseek-v4-pro', 'deepseek/deepseek-v4.1-flash',
            // Others — Qwen, Mistral, xAI, Z.ai
            'qwen/qwen-2.5-72b-instruct', 'mistralai/mistral-large',
            'x-ai/grok-4.7', 'z-ai/glm-4.6',
        ],
        // ── Native AI brands (each = its own API + key). All below are
        //    OpenAI-compatible (/chat/completions), routed via AiAgentService::OAI_BASE.
        'deepseek'   => ['deepseek-v4-pro', 'deepseek-flash'],
        'xai'        => ['grok-4.7', 'grok-4.6', 'grok-4.5', 'grok-4.3'],
        'perplexity' => ['sonar-pro', 'sonar', 'sonar-reasoning-pro'],
        'groq'       => ['llama-3.3-70b-versatile', 'llama-4-maverick-17b-128e-instruct', 'moonshotai/kimi-k2-instruct'],
        'together'   => ['meta-llama/Llama-3.3-70B-Instruct-Turbo', 'deepseek-ai/DeepSeek-V3', 'Qwen/Qwen2.5-72B-Instruct-Turbo'],
        'fireworks'  => ['accounts/fireworks/models/gpt-oss-120b', 'accounts/fireworks/models/glm-5p3'],
        'qwen'       => ['qwen-max', 'qwen-plus', 'qwen-turbo'],
        'moonshot'   => ['kimi-k2-0905-preview', 'moonshot-v1-128k', 'moonshot-v1-32k'],
        'zai'        => ['glm-4.6', 'glm-4.5', 'glm-4.5-air'],
        'cohere'     => ['command-a-03-2025', 'command-r-plus', 'command-r'],
        'nvidia'     => ['deepseek-ai/deepseek-v4.1-flash', 'nvidia/nemotron-3-super-120b-a12b', 'moonshotai/kimi-k2.6'],
        'llama'      => ['Llama-4-Maverick-17B-128E-Instruct-FP8', 'Llama-3.3-70B-Instruct'],
        'huggingface'=> ['meta-llama/Llama-3.3-70B-Instruct', 'deepseek-ai/DeepSeek-V3'],
        'baidu'      => ['ernie-4.5-turbo-128k', 'ernie-4.5-8k'],
        'ai21'       => ['jamba-large', 'jamba-mini'],
        'reka'       => ['reka-core', 'reka-flash'],
        'yi'         => ['yi-lightning', 'yi-large'],
    ];

    /**
     * The credential field schema each provider's edit form renders.
     * Mirrors the PaymentGateway driver pattern so the UX is uniform.
     */
    private const FIELD_SCHEMA = [
        'openai' => [
            'api_key' => [
                'label' => 'API key',
                'type' => 'password',
                'hint' => 'Find at platform.openai.com/api-keys',
                'required' => true,
            ],
            'organization' => [
                'label' => 'Organization ID',
                'type' => 'text',
                'hint' => 'Optional. e.g. org-xxxxxxxxxxxx',
            ],
            'max_tokens' => [
                'label' => 'Max tokens per request',
                'type' => 'text',
                'placeholder' => 'e.g. 4096',
                'hint' => 'Optional ceiling — a single AI request can never burn more than this many output tokens. Leave blank for the model default.',
            ],
        ],
        'anthropic' => [
            'api_key' => [
                'label' => 'API key',
                'type' => 'password',
                'hint' => 'Find at console.anthropic.com/settings/keys',
                'required' => true,
            ],
            'max_tokens' => [
                'label' => 'Max tokens per request',
                'type' => 'text',
                'placeholder' => 'e.g. 4096',
                'hint' => 'Optional ceiling — a single AI request can never burn more than this many output tokens. Leave blank for the model default.',
            ],
        ],
        'gemini' => [
            'api_key' => [
                'label' => 'API key',
                'type' => 'password',
                'hint' => 'Generate at aistudio.google.com/app/apikey',
                'required' => true,
            ],
            'project_id' => [
                'label' => 'Project ID',
                'type' => 'text',
                'hint' => 'Optional. For Vertex AI billing.',
            ],
            'max_tokens' => [
                'label' => 'Max tokens per request',
                'type' => 'text',
                'placeholder' => 'e.g. 4096',
                'hint' => 'Optional ceiling — a single AI request can never burn more than this many output tokens. Leave blank for the model default.',
            ],
        ],
        'mistral' => [
            'api_key' => [
                'label' => 'API key',
                'type' => 'password',
                'hint' => 'Generate at console.mistral.ai/api-keys',
                'required' => true,
            ],
            'max_tokens' => [
                'label' => 'Max tokens per request',
                'type' => 'text',
                'placeholder' => 'e.g. 4096',
                'hint' => 'Optional ceiling — a single AI request can never burn more than this many output tokens. Leave blank for the model default.',
            ],
        ],
        'openrouter' => [
            'api_key' => [
                'label' => 'API key',
                'type' => 'password',
                'hint' => 'Create at openrouter.ai/keys — one key unlocks all 20 models (Claude, GPT, Gemini, Llama, DeepSeek, Mistral, Grok…).',
                'required' => true,
            ],
            'max_tokens' => [
                'label' => 'Max tokens per request',
                'type' => 'text',
                'placeholder' => 'e.g. 4096',
                'hint' => 'Optional ceiling — a single AI request can never burn more than this many output tokens. Leave blank for the model default.',
            ],
        ],
        // ── Custom / Other — point at ANY OpenAI-compatible endpoint (self-hosted
        //    vLLM / Ollama / LM Studio, Azure OpenAI, or any other vendor). The
        //    base URL + key + model name are supplied by the admin; the system
        //    calls {base_url}/chat/completions exactly like the built-in brands.
        //    Gated behind the "Custom AI model endpoint" plan feature.
        'custom' => [
            'api_key' => [
                'label' => 'API key',
                'type' => 'password',
                'hint' => 'The bearer token your endpoint expects. For a keyless local endpoint, enter any placeholder (e.g. "local").',
                'required' => true,
            ],
            'base_url' => [
                'label' => 'API endpoint (base URL)',
                'type' => 'text',
                'placeholder' => 'e.g. https://your-host/v1',
                'hint' => 'OpenAI-compatible base URL. The system POSTs to {base_url}/chat/completions. Do not include /chat/completions.',
                'required' => true,
            ],
            'price' => [
                'label' => 'Price / note',
                'type' => 'text',
                'placeholder' => 'e.g. $0.50 / 1M tokens',
                'hint' => 'Optional — a label shown on the card for your own reference (e.g. the vendor price). Not billed automatically.',
            ],
            'max_tokens' => [
                'label' => 'Max tokens per request',
                'type' => 'text',
                'placeholder' => 'e.g. 4096',
                'hint' => 'Optional ceiling — a single AI request can never burn more than this many output tokens. Leave blank for the model default.',
            ],
        ],
        // ── Native AI brands — each an OpenAI-compatible endpoint with its own key.
        'deepseek'   => ['api_key' => ['label' => 'API key', 'type' => 'password', 'hint' => 'Create at platform.deepseek.com/api_keys', 'required' => true]],
        'xai'        => ['api_key' => ['label' => 'API key', 'type' => 'password', 'hint' => 'Create at console.x.ai (xAI / Grok)', 'required' => true]],
        'perplexity' => ['api_key' => ['label' => 'API key', 'type' => 'password', 'hint' => 'Create at perplexity.ai/settings/api', 'required' => true]],
        'groq'       => ['api_key' => ['label' => 'API key', 'type' => 'password', 'hint' => 'Create at console.groq.com/keys (fastest inference)', 'required' => true]],
        'qwen'       => ['api_key' => ['label' => 'API key', 'type' => 'password', 'hint' => 'Alibaba DashScope — create at dashscope.console.aliyun.com', 'required' => true]],
        'moonshot'   => ['api_key' => ['label' => 'API key', 'type' => 'password', 'hint' => 'Moonshot / Kimi — platform.moonshot.ai/console/api-keys', 'required' => true]],
        'zai'        => ['api_key' => ['label' => 'API key', 'type' => 'password', 'hint' => 'Z.ai / GLM — z.ai/manage-apikey/apikey-list', 'required' => true]],
        'cohere'     => ['api_key' => ['label' => 'API key', 'type' => 'password', 'hint' => 'Create at dashboard.cohere.com/api-keys', 'required' => true]],
        'nvidia'     => ['api_key' => ['label' => 'API key', 'type' => 'password', 'hint' => 'NVIDIA NIM — build.nvidia.com', 'required' => true]],
        'llama'      => ['api_key' => ['label' => 'API key', 'type' => 'password', 'hint' => 'Meta Llama API — llama.developer.meta.com', 'required' => true]],
        'huggingface'=> ['api_key' => ['label' => 'API key', 'type' => 'password', 'hint' => 'Hugging Face — huggingface.co/settings/tokens', 'required' => true]],
        'baidu'      => ['api_key' => ['label' => 'API key', 'type' => 'password', 'hint' => 'Baidu Ernie (Qianfan) — console.bce.baidu.com/qianfan', 'required' => true]],
        'ai21'       => ['api_key' => ['label' => 'API key', 'type' => 'password', 'hint' => 'AI21 (Jamba) — studio.ai21.com/account/api-key', 'required' => true]],
        'reka'       => ['api_key' => ['label' => 'API key', 'type' => 'password', 'hint' => 'Reka — platform.reka.ai', 'required' => true]],
        'yi'         => ['api_key' => ['label' => 'API key', 'type' => 'password', 'hint' => '01.AI (Yi) — platform.01.ai', 'required' => true]],
        'elevenlabs' => [
            'api_key' => [
                'label' => 'API key',
                'type' => 'password',
                'hint' => 'Find at elevenlabs.io/app/settings/api-keys',
                'required' => true,
            ],
            'voice_id' => [
                'label' => 'Default voice ID',
                'type' => 'text',
                'hint' => 'Optional. Voice used when caller hasn\'t picked one.',
            ],
        ],
        'deepgram' => [
            'api_key' => [
                'label' => 'API key',
                'type' => 'password',
                'hint' => 'Create at console.deepgram.com → API Keys. Powers AI voice-call speech-to-text (so the assistant can hear the caller).',
                'required' => true,
            ],
        ],
    ];

    public function index()
    {
        // Ensure every supported provider has a row so the page lists ALL of them
        // (not only the ones that already have a saved key). A provider newly
        // added to FIELD_SCHEMA appears immediately in an empty "add key" state,
        // inactive until a key is saved. Existing rows keep their state.
        $names = [
            'openai' => 'OpenAI', 'anthropic' => 'Anthropic', 'gemini' => 'Google Gemini',
            'mistral' => 'Mistral', 'deepseek' => 'DeepSeek', 'xai' => 'xAI (Grok)',
            'perplexity' => 'Perplexity', 'groq' => 'Groq', 'qwen' => 'Alibaba Qwen',
            'moonshot' => 'Moonshot (Kimi)', 'zai' => 'Z.ai (GLM)', 'cohere' => 'Cohere',
            'nvidia' => 'NVIDIA', 'llama' => 'Meta Llama', 'huggingface' => 'Hugging Face',
            'baidu' => 'Baidu (Ernie)', 'ai21' => 'AI21 (Jamba)', 'reka' => 'Reka',
            'yi' => '01.AI (Yi)', 'openrouter' => 'OpenRouter',
            'custom' => 'Custom / Other (OpenAI-compatible)',
            'elevenlabs' => 'ElevenLabs', 'deepgram' => 'Deepgram',
        ];
        // 'custom' is a field TEMPLATE, not a real provider — admins add their own
        // custom endpoints (provider = custom_xxx) via the "Add custom model"
        // button, so never auto-create a bare 'custom' row here.
        foreach (array_keys(self::FIELD_SCHEMA) as $i => $slug) {
            if ($slug === 'custom') continue;
            AdminAiKey::firstOrCreate(
                ['provider' => $slug],
                ['name' => $names[$slug] ?? ucfirst($slug), 'is_active' => false, 'sort_order' => $i],
            );
        }

        $providers = AdminAiKey::orderBy('sort_order')->orderBy('id')->get()->map(function (AdminAiKey $k) {
            // Admin-added custom endpoints (custom_xxx) all share the 'custom'
            // field template and have no preset model catalog (free-text model).
            $k->is_custom            = self::isCustomProvider($k->provider);
            $k->fields_schema        = self::FIELD_SCHEMA[$k->provider] ?? ($k->is_custom ? self::FIELD_SCHEMA['custom'] : []);
            $k->extra_config_decoded = $k->extra_config_array;
            $k->model_choices        = self::MODELS[$k->provider] ?? [];
            return $k;
        });

        $stats = [
            'total'    => $providers->count(),
            'active'   => $providers->where('is_active', true)->count(),
            'ready'    => $providers->filter(fn ($p) => $p->is_active && !empty($p->api_key))->count(),
            'no_key'   => $providers->filter(fn ($p) => empty($p->api_key))->count(),
        ];

        return view('admin.api-keys.index', compact('providers', 'stats'));
    }

    public function update(Request $request, int $id)
    {
        $row      = AdminAiKey::findOrFail($id);
        $isCustom = self::isCustomProvider($row->provider);
        $fields   = self::FIELD_SCHEMA[$row->provider] ?? ($isCustom ? self::FIELD_SCHEMA['custom'] : []);

        $data = $request->validate([
            'name'          => ['nullable', 'string', 'max:120'],
            'default_model' => ['nullable', 'string', 'max:120'],
            'api_key'       => ['nullable', 'string', 'max:1024'],
            'sort_order'    => ['nullable', 'integer', 'min:0'],
            'extra'         => ['nullable', 'array'],
            'extra.*'       => ['nullable', 'string', 'max:500'],
        ]);

        // API key — only overwrite if a non-empty value was submitted.
        // Lets the password placeholder ("leave blank to keep") work.
        if (!empty($data['api_key'])) {
            $row->api_key = $data['api_key'];
        }

        // Custom cards carry an editable display name; built-ins keep theirs.
        if ($isCustom && !empty($data['name'])) {
            $row->name = $data['name'];
        }
        $row->default_model = $data['default_model'] ?? $row->default_model;
        $row->sort_order    = $data['sort_order'] ?? $row->sort_order;

        // Merge extra_config — only overwrite a key when the form
        // submitted a non-empty value (so blank fields don't wipe).
        $existing = $row->extra_config_array;
        $incoming = $data['extra'] ?? [];
        foreach ($fields as $key => $spec) {
            if ($key === 'api_key') continue;
            if (array_key_exists($key, $incoming) && $incoming[$key] !== '') {
                $existing[$key] = $incoming[$key];
            }
        }
        $row->extra_config = json_encode($existing, JSON_UNESCAPED_UNICODE);

        // Auto-activate the moment a usable key is on the row. Admins kept
        // hitting Save expecting the provider to turn ON, but it stayed DISABLED
        // (Activate was a separate click), so every AI picker showed "no
        // providers enabled". Saving with a key now enables it. (Toggle still
        // lets them deactivate.)
        if (!empty($row->api_key)) {
            $row->is_active = true;
        }
        $row->save();

        return back()->with('success', $row->name . ($row->is_active ? ' saved + activated.' : ' settings saved.'));
    }

    public function toggle(int $id)
    {
        $row = AdminAiKey::findOrFail($id);

        if (!$row->is_active && empty($row->api_key)) {
            return back()->with('error', 'Add an API key before activating.');
        }
        $row->update(['is_active' => !$row->is_active]);

        return back()->with('success', $row->is_active ? 'Activated.' : 'Deactivated.');
    }

    /**
     * Create a new custom AI endpoint from the "Add custom model" modal. Each
     * one is its own admin_ai_keys row keyed by a unique custom_xxx slug so an
     * admin can add as many OpenAI-compatible endpoints as they like, each
     * showing as its own card. Active immediately (it has a key).
     */
    public function storeCustom(Request $request)
    {
        $data = $request->validate([
            'name'          => ['required', 'string', 'max:120'],
            'default_model' => ['required', 'string', 'max:120'],
            'base_url'      => ['required', 'string', 'max:500', 'regex:#^https?://#i'],
            'api_key'       => ['required', 'string', 'max:1024'],
            'price'         => ['nullable', 'string', 'max:120'],
        ]);

        $row = new AdminAiKey();
        $row->provider      = 'custom_'.Str::lower(Str::random(10));
        $row->name          = $data['name'];
        $row->default_model = $data['default_model'];
        $row->api_key       = $data['api_key'];
        $row->is_active     = true;
        $row->sort_order    = (int) (AdminAiKey::max('sort_order') ?? 0) + 1;
        $row->extra_config  = json_encode(array_filter([
            'base_url' => trim($data['base_url']),
            'price'    => trim((string) ($data['price'] ?? '')),
        ], fn ($v) => $v !== ''), JSON_UNESCAPED_UNICODE);
        $row->save();

        return back()->with('success', $row->name.' custom model added + activated.');
    }

    /** Delete a custom endpoint card. Guarded so only custom_xxx rows can go. */
    public function destroyCustom(int $id)
    {
        $row = AdminAiKey::findOrFail($id);
        if (!self::isCustomProvider($row->provider)) {
            return back()->with('error', 'Only custom models can be deleted.');
        }
        $name = $row->name;
        $row->delete();

        return back()->with('success', $name.' removed.');
    }

    /** True for an admin-added custom endpoint (provider slug custom_xxx). */
    public static function isCustomProvider(string $provider): bool
    {
        return str_starts_with($provider, 'custom');
    }

    public static function fieldSchemaFor(string $provider): array
    {
        if (self::isCustomProvider($provider)) {
            return self::FIELD_SCHEMA['custom'];
        }
        return self::FIELD_SCHEMA[$provider] ?? [];
    }
}
