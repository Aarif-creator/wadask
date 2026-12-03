<?php

namespace App\Http\Controllers\Email;

use App\Http\Controllers\Controller;
use App\Models\EmailTemplate;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Email templates — the visual (GrapesJS) builder, the library, and a small
 * JSON list the campaign builder reads to offer "Template" as an email
 * campaign's content.
 */
class EmailTemplateController extends Controller
{
    private function wsId(): int
    {
        return (int) (Auth::user()->current_workspace_id ?? 0);
    }

    /** The template library. */
    public function index(): View
    {
        $templates = EmailTemplate::query()
            ->forWorkspace($this->wsId())
            ->orderByDesc('id')
            ->get();

        return view('user.email-templates.index', compact('templates'));
    }

    /** The builder, for a new template. */
    public function create(): View
    {
        return view('user.email-templates.builder', ['template' => null]);
    }

    /** The builder, re-opening an existing template. */
    public function edit(int $id): View
    {
        $template = EmailTemplate::query()->forWorkspace($this->wsId())->findOrFail($id);

        return view('user.email-templates.builder', compact('template'));
    }

    /** Save a new template (AJAX from the builder). */
    public function store(Request $request): JsonResponse
    {
        $data = $this->validated($request);

        $tpl = EmailTemplate::create([
            'workspace_id' => $this->wsId(),
            'created_by'   => Auth::id(),
            'name'         => $data['name'],
            'subject'      => $data['subject'] ?? null,
            'html'         => $data['html'] ?? '',
            'mjml'         => $data['mjml'] ?? null,
            'status'       => 'ready',
        ]);

        return response()->json(['ok' => true, 'id' => $tpl->id, 'redirect' => url('/email-templates')]);
    }

    /** Update an existing template (AJAX from the builder). */
    public function update(Request $request, int $id): JsonResponse
    {
        $tpl  = EmailTemplate::query()->forWorkspace($this->wsId())->findOrFail($id);
        $data = $this->validated($request);

        $tpl->forceFill([
            'name'    => $data['name'],
            'subject' => $data['subject'] ?? null,
            'html'    => $data['html'] ?? '',
            'mjml'    => $data['mjml'] ?? null,
        ])->save();

        return response()->json(['ok' => true, 'id' => $tpl->id, 'redirect' => url('/email-templates')]);
    }

    public function destroy(int $id): RedirectResponse
    {
        $tpl = EmailTemplate::query()->forWorkspace($this->wsId())->find($id);
        if ($tpl) {
            $tpl->delete();
        }

        return back()->with('status', __('Template deleted.'));
    }

    /** JSON list for the campaign builder's email Template picker. */
    public function apiList(): JsonResponse
    {
        $rows = EmailTemplate::query()
            ->forWorkspace($this->wsId())
            ->orderByDesc('id')
            ->get(['id', 'name', 'subject', 'html']);

        return response()->json(['ok' => true, 'templates' => $rows]);
    }

    /** @return array{name:string, subject:?string, html:?string, mjml:?string} */
    private function validated(Request $request): array
    {
        return $request->validate([
            'name'    => 'required|string|max:191',
            'subject' => 'nullable|string|max:255',
            'html'    => 'nullable|string|max:5000000',
            'mjml'    => 'nullable|string|max:5000000',
        ]);
    }
}
