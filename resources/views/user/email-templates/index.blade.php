<x-layouts.user :title="__('Email templates')" nav-key="wa-templates" page="user-email-templates">
    <main class="max-w-none mx-auto px-4 sm:px-6 lg:px-7 py-7">

        {{-- Header — same shape as the Template library header. --}}
        <div class="flex flex-wrap items-center justify-between gap-4 mb-5">
            <div class="flex items-center gap-3">
                <span class="w-11 h-11 rounded-xl grid place-items-center bg-wa-bubble shrink-0">
                    <x-lucide name="mail" class="w-6 h-6 text-wa-deep" />
                </span>
                <div>
                    <h1 class="font-serif text-[22px] leading-tight">{{ __('Email templates') }}</h1>
                    <div class="font-mono text-[10px] uppercase tracking-[0.16em] text-ink-500 mt-0.5">{{ __('Drag-and-drop builder · reusable in campaigns & flows') }}</div>
                </div>
            </div>
            <a href="{{ route('user.email-templates.create') }}"
                class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-wa-deep text-paper-0 text-[12.5px] font-semibold hover:bg-wa-teal">
                <x-lucide name="plus" class="w-4 h-4" />{{ __('New template') }}
            </a>
        </div>

        @if (session('status'))
            <div class="mb-4 px-4 py-2.5 rounded-xl bg-wa-bubble border border-wa-green/30 text-[12.5px] text-wa-deep">{{ session('status') }}</div>
        @endif

        @if ($templates->isEmpty())
            <div class="rounded-2xl border border-dashed border-paper-300 px-6 py-16 text-center">
                <span class="w-12 h-12 rounded-2xl grid place-items-center bg-paper-50 text-wa-deep mx-auto mb-3"><x-lucide name="mail" class="w-6 h-6" /></span>
                <div class="font-serif text-[18px]">{{ __('No email templates yet') }}</div>
                <p class="text-[12.5px] text-ink-600 mt-1.5 max-w-md mx-auto">{{ __('Build a reusable email with the drag-and-drop editor, then send it from an email campaign or flow.') }}</p>
                <a href="{{ route('user.email-templates.create') }}" class="inline-flex items-center gap-2 mt-4 px-4 py-2 rounded-full bg-wa-deep text-paper-0 text-[12px] font-semibold">
                    <x-lucide name="plus" class="w-4 h-4" />{{ __('Create your first template') }}
                </a>
            </div>
        @else
            {{-- Same card grid as the Template library. --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-4" id="et-grid">
                @foreach ($templates as $tpl)
                    <div class="tpl-card bg-white border border-paper-200 rounded-[14px] p-4 transition flex flex-col hover:border-wa-deep hover:shadow-soft hover:-translate-y-px">
                        {{-- Header: name + channel badge (mirrors the WhatsApp card). --}}
                        <div class="flex items-start justify-between gap-2 mb-2">
                            <span class="text-[13px] font-semibold text-ink-900 break-words">{{ $tpl->name }}</span>
                            <span class="shrink-0 text-[10px] font-medium px-2 py-0.5 rounded bg-[#EEF2FF] text-[#4F46E5]">{{ __('Email') }}</span>
                        </div>
                        <div class="flex items-center gap-1.5 mb-2 text-[10.5px] font-mono text-ink-500 flex-wrap">
                            <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-full font-semibold bg-[#EEF2FF] text-[#4F46E5]">
                                <x-lucide name="mail" class="w-3 h-3" />{{ __('HTML email') }}
                            </span>
                            <span class="inline-flex items-center gap-1.5"><span class="w-1.5 h-1.5 rounded-full bg-wa-green"></span>{{ __('Ready') }}</span>
                            @if (trim((string) $tpl->subject) !== '')
                                <span>·</span>
                                <span class="truncate max-w-[180px]" title="{{ $tpl->subject }}">{{ $tpl->subject }}</span>
                            @endif
                        </div>

                        {{-- Preview — the rendered email, scaled to FILL the box width
                             (JS/ResizeObserver), cropped, in a sandboxed iframe so its CSS
                             can't leak. This is the email equivalent of the chat-bubble
                             mockup on the WhatsApp card. --}}
                        <div class="tpl-preview h-56 rounded-xl border border-paper-200 bg-white overflow-hidden relative">
                            <iframe scrolling="no" tabindex="-1" aria-hidden="true"
                                class="pointer-events-none border-0 absolute top-0 left-0"
                                style="width:200%;height:200%;max-width:none;transform:scale(0.5);transform-origin:top left;background:#ffffff"
                                srcdoc="{{ $tpl->html ?: '<div style=&quot;font-family:sans-serif;color:#9ca3af;padding:24px&quot;>Empty template</div>' }}"></iframe>
                        </div>

                        {{-- Footer: Edit (dashed pill, flex-1) + Delete (icon) — same as /templates. --}}
                        <div class="mt-3 flex items-center gap-2">
                            <a href="{{ route('user.email-templates.edit', $tpl->id) }}"
                                class="flex-1 border border-dashed border-wa-deep text-wa-deep bg-transparent text-[11px] font-medium py-[7px] rounded-full transition hover:bg-wa-deep hover:text-paper-0 hover:border-solid text-center">{{ __('Edit template') }}</a>
                            <form method="POST" action="{{ route('user.email-templates.destroy', $tpl->id) }}"
                                onsubmit="return confirm('{{ __('Delete this template?') }}');">
                                @csrf @method('DELETE')
                                <button type="submit"
                                    class="w-8 h-8 rounded-full border border-paper-200 bg-paper-0 hover:bg-accent-coral/10 hover:border-accent-coral hover:text-accent-coral grid place-items-center"
                                    title="{{ __('Delete') }}">
                                    <x-lucide name="trash-2" class="w-3.5 h-3.5" />
                                </button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </main>

</x-layouts.user>
