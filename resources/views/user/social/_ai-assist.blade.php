{{-- "Write with AI" strip for a post composer. Include under the caption box:
     @include('user.social._ai-assist', ['target' => '#caption', 'channel' => 'x'])
     target  = CSS selector of the textarea to read/write
     channel = social|facebook|instagram|tiktok|linkedin|x|threads (sets style + length)
     Behaviour lives in resources/js/charts/social-ai-assist.js (loaded by presence). --}}
<div data-social-ai data-target="{{ $target }}" data-channel="{{ $channel ?? 'social' }}"
    data-url="{{ route('user.social.ai.compose') }}" class="flex flex-wrap items-center gap-1.5">
    <span class="font-mono text-[10px] uppercase tracking-[0.14em] text-ink-500 mr-0.5">{{ __('AI') }}</span>
    <button type="button" data-ai-act="write" class="px-2.5 py-1 rounded-full border border-paper-200 bg-paper-0 hover:bg-paper-50 text-[11px] font-semibold text-wa-deep">{{ __('Write') }}</button>
    <button type="button" data-ai-act="improve" class="px-2.5 py-1 rounded-full border border-paper-200 bg-paper-0 hover:bg-paper-50 text-[11px] font-medium text-ink-700">{{ __('Improve') }}</button>
    <button type="button" data-ai-act="shorten" class="px-2.5 py-1 rounded-full border border-paper-200 bg-paper-0 hover:bg-paper-50 text-[11px] font-medium text-ink-700">{{ __('Shorten') }}</button>
    <button type="button" data-ai-act="hashtags" class="px-2.5 py-1 rounded-full border border-paper-200 bg-paper-0 hover:bg-paper-50 text-[11px] font-medium text-ink-700">{{ __('Hashtags') }}</button>
    <button type="button" data-ai-undo class="hidden px-2 py-1 text-[11px] text-ink-500 hover:text-ink-800 underline">{{ __('Undo') }}</button>
    <span data-ai-status class="text-[11px] text-ink-500"></span>
    <div data-ai-brief class="hidden basis-full mt-1 flex items-center gap-1.5">
        <input type="text" maxlength="1000" data-ai-brief-input placeholder="{{ __('What is the post about? e.g. Diwali sale, 20% off all plans till Sunday') }}"
            class="flex-1 min-w-0 rounded-lg border border-paper-200 bg-paper-0 px-2.5 py-1.5 text-[12px] focus:outline-none focus:border-wa-deep">
        <button type="button" data-ai-brief-go class="px-3 py-1.5 rounded-lg bg-wa-deep hover:bg-wa-teal text-paper-0 text-[11.5px] font-semibold">{{ __('Generate') }}</button>
    </div>
</div>
