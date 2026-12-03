<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\WaTemplate;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * Admin-authored WhatsApp template BLUEPRINTS ("pre-built templates").
 *
 * A blueprint is a WaTemplate with is_prebuilt=1 and NO workspace/user/Meta id.
 * It is never submitted to Meta from here — tenants clone it into their own
 * workspace and submit THAT copy (TemplatesController::prebuiltSubmit) to their
 * own WABA. So this controller is pure CRUD over the blueprint fields; the same
 * builder fields a tenant fills on /templates/create, minus the WABA account +
 * Meta submission.
 */
class PrebuiltTemplatesController extends Controller
{
    public function index(): View
    {
        $blueprints = WaTemplate::query()->prebuilt()->orderByDesc('id')->get();
        return view('admin.prebuilt-templates.index', compact('blueprints'));
    }

    public function create(): View
    {
        return view('admin.prebuilt-templates.form', [
            'blueprint' => null,
            'mode'      => 'create',
        ]);
    }

    public function edit(int $id): View
    {
        $blueprint = WaTemplate::query()->prebuilt()->findOrFail($id);
        return view('admin.prebuilt-templates.form', [
            'blueprint' => $blueprint,
            'mode'      => 'edit',
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $bp   = new WaTemplate();
        $this->fillBlueprint($bp, $data, $request);
        $bp->save();

        return redirect()->route('admin.prebuilt-templates.index')
            ->with('status', 'Pre-built template "' . $bp->template_name . '" created.');
    }

    public function update(int $id, Request $request): RedirectResponse
    {
        $bp   = WaTemplate::query()->prebuilt()->findOrFail($id);
        $data = $this->validated($request, $id);
        $this->fillBlueprint($bp, $data, $request);
        $bp->save();

        return redirect()->route('admin.prebuilt-templates.index')
            ->with('status', 'Pre-built template "' . $bp->template_name . '" updated.');
    }

    public function destroy(int $id): RedirectResponse
    {
        $bp = WaTemplate::query()->prebuilt()->findOrFail($id);
        $name = $bp->template_name;
        $bp->delete();

        return redirect()->route('admin.prebuilt-templates.index')
            ->with('status', 'Pre-built template "' . $name . '" deleted.');
    }

    // -----------------------------------------------------------------

    private function validated(Request $request, ?int $ignoreId = null): array
    {
        return $request->validate([
            // Meta template names: lowercase letters, digits, underscores only.
            'template_name'  => ['required', 'string', 'max:512', 'regex:/^[a-z0-9_]+$/'],
            'category'       => 'nullable|string|max:40',
            'language'       => 'required|string|max:10',
            'template_type'  => 'required|in:standard,media,carousel,auth',
            'header'         => 'nullable|string|max:60',
            'attachment_type'=> 'nullable|in:none,image,video,document',
            'header_media'   => 'nullable|file|max:20480', // 20MB
            'template_body'  => 'required|string|max:1024',
            'footer'         => 'nullable|string|max:60',
            'buttons'        => 'nullable|array|max:10',
            'buttons.*.type' => 'nullable|in:quick_reply,url,phone_number',
            'buttons.*.text' => 'nullable|string|max:25',
            'buttons.*.value'=> 'nullable|string|max:2000',
        ]);
    }

    private function fillBlueprint(WaTemplate $bp, array $data, Request $request): void
    {
        $type   = $data['template_type'];
        $attach = $data['attachment_type'] ?? 'none';

        // Media header upload → store on our disk (blueprints carry a permanent
        // local image, just like a tenant upload; cloned forward on submit).
        $attachmentFile = $bp->attachment_file;
        if ($request->hasFile('header_media') && in_array($attach, ['image', 'video', 'document'], true)) {
            $attachmentFile = $request->file('header_media')->store('wa-templates', media_disk());
        }

        // Normalise buttons: drop empty rows.
        $buttons = [];
        foreach (($data['buttons'] ?? []) as $b) {
            $t = $b['type'] ?? '';
            $txt = trim((string) ($b['text'] ?? ''));
            if ($t === '' || $txt === '') continue;
            $buttons[] = [
                'type'  => $t,
                'text'  => $txt,
                'value' => trim((string) ($b['value'] ?? '')),
            ];
        }

        $bp->is_prebuilt        = true;
        $bp->workspace_id       = null;
        $bp->user_id            = null;
        $bp->provider_config_id = null;
        $bp->meta_template_id   = null;
        $bp->meta_status        = null;
        $bp->channel            = 'waba';
        $bp->status             = 'draft';
        $bp->template_name      = $data['template_name'];
        $bp->category           = $data['category'] ?? 'marketing';
        $bp->meta_category      = strtolower($data['category'] ?? 'marketing');
        $bp->language           = $data['language'];
        $bp->template_type      = $type;
        $bp->header             = $data['header'] ?: null;
        $bp->attachment_type    = $type === 'media' ? ($attach !== 'none' ? $attach : null) : null;
        $bp->attachment_file    = $type === 'media' ? $attachmentFile : null;
        $bp->template_body      = $data['template_body'];
        $bp->footer             = $data['footer'] ?: null;
        $bp->buttons            = $buttons ?: null;
    }
}
