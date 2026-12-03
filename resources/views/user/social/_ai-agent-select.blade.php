{{-- "Answer as" picker for AI comment replies (Facebook / Threads / LinkedIn / X
     rules). Generic AI by default; choosing a team-inbox AI agent makes the reply
     use that agent's persona, knowledge base, catalog and web search.
     Params: $agents (id, name), $selected (int|null), $class (input classes). --}}
<label class="block">
    <span class="block text-[11px] font-mono uppercase tracking-wide text-ink-500 mb-1">{{ __('Answer as') }}</span>
    <select name="ai_agent_id" class="{{ $class ?? 'w-full border border-paper-200 rounded-lg px-3 py-2 text-[13px] bg-paper-0' }}">
        <option value="">{{ __('General AI (uses the instructions below)') }}</option>
        @foreach ($agents ?? [] as $ag)
            <option value="{{ $ag->id }}" @selected((int) ($selected ?? 0) === (int) $ag->id)>{{ __('AI agent:') }} {{ $ag->name }}</option>
        @endforeach
    </select>
    <span class="block text-[10.5px] text-ink-400 mt-1">{{ __('Pick an AI agent to reply with its knowledge base, product catalog and web search (as set in that agent\'s data access).') }}</span>
</label>
