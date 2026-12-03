{{-- "Ask CRM Copilot" launcher — floating pill (bottom-left) on CRM pages so the
     copilot is found where people work, not only via the menu. Shown only to
     users who can open /ai-crm: manager+ workspace role, plan with AI agents,
     and the feature not switched off by the admin. Each page gets a suggested
     question that fits it; it opens /ai-crm with that question prefilled. --}}
@php
    $copilotPaths = [
        'contacts*'  => __('Find contacts I have not talked to in 30 days'),
        'deals*'     => __('Show my open deals and what stage they are in'),
        'companies*' => __('Which companies have the most open deal value?'),
        'payments*'  => __('How much is still outstanding, and from whom?'),
        'invoices*'  => __('List unpaid invoices older than 30 days'),
        'tasks*'     => __('What tasks are overdue?'),
        'projects*'  => __('Summarise the status of my projects'),
        'proposals*' => __('Which proposals are still waiting for a reply?'),
        'estimates*' => __('List estimates sent this month'),
        'crm*'       => __('Give me a sales report for this month'),
    ];
    $copilotAsk = null;
    foreach ($copilotPaths as $pattern => $q) {
        if (request()->is($pattern)) { $copilotAsk = $q; break; }
    }
    $copilotShow = false;
    if ($copilotAsk !== null) {
        $u = auth()->user();
        $role = $u?->workspaceRole();
        $ws = $u?->currentWorkspace;
        $copilotShow = in_array($role, ['owner', 'admin', 'manager'], true)
            && $ws && \App\Services\PlanLimitGuard::hasFeature($ws, 'access_ai_agents')
            && \App\Support\FeatureRegistry::visible('ai-crm');
    }
@endphp
@if ($copilotShow)
    <a href="{{ url('/ai-crm') . '?q=' . rawurlencode($copilotAsk) }}"
        title="{{ __('Ask the CRM Copilot in plain words. It can find contacts, create deals, move stages, run reports and more.') }}"
        class="fixed z-[60] left-4 bottom-4 sm:left-6 sm:bottom-6 inline-flex items-center gap-2 pl-3 pr-4 py-2.5 rounded-full bg-ink-900 text-paper-0 shadow-2xl hover:bg-wa-deep transition text-[12.5px] font-semibold">
        <svg viewBox="0 0 16 16" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.4"><rect x="3" y="4" width="10" height="8" rx="2"/><path d="M6 13l2-2h3"/><circle cx="6.2" cy="7.5" r="0.9"/><circle cx="9.8" cy="7.5" r="0.9"/><path d="M8 2v2"/></svg>
        {{ __('Ask CRM Copilot') }}
    </a>
@endif
