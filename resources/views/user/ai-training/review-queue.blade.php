<x-layouts.user :title="__('AI Downvote Review Queue')" nav-key="ai-assistants">
    <main class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-7 py-7 space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <a href="{{ url('/ai-training') }}" class="text-[12px] text-ink-500 hover:text-wa-deep">← {{ __('Back to AI Training') }}</a>
                <h1 class="font-serif text-[28px] leading-tight text-ink-900 mt-1">{{ __('Downvote Review Queue') }}</h1>
                <p class="text-[13px] text-ink-600">{{ __('Save corrected answers as high-priority MySQL RAG overrides.') }}</p>
            </div>
        </div>

        <div class="space-y-4">
            @forelse ($items as $item)
                <div class="rounded-2xl border border-paper-200 bg-paper-0 p-5 shadow-card space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <div class="text-[12px] font-mono text-ink-500">
                            {{ $item->assistant?->name ?: __('Workspace') }} · {{ ucfirst($item->source) }} · {{ $item->created_at?->diffForHumans() }}
                        </div>
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold {{ $item->status === 'resolved' ? 'bg-wa-mint/60 text-wa-deep' : 'bg-accent-amber/20 text-ink-800' }}">
                            {{ ucfirst($item->status) }}
                        </span>
                    </div>
                    <div>
                        <div class="text-[11px] font-mono uppercase text-ink-500">{{ __('Question') }}</div>
                        <div class="text-[14px] font-semibold text-ink-900">{{ $item->question }}</div>
                    </div>
                    <div>
                        <div class="text-[11px] font-mono uppercase text-ink-500">{{ __('Downvoted Answer') }}</div>
                        <div class="text-[13px] text-ink-600 bg-paper-50 rounded-lg p-3 border border-paper-200">{{ $item->original_answer }}</div>
                    </div>
                    <form method="POST" action="{{ route('user.ai-training.review-queue.resolve', $item->id) }}" class="space-y-2">
                        @csrf
                        <label class="block space-y-1">
                            <span class="text-[12px] font-semibold">{{ __('Corrected Answer (High-Priority Override)') }}</span>
                            <textarea name="corrected_answer" rows="2" required class="w-full rounded-lg border border-paper-200 px-3 py-2 text-[13px]">{{ $item->corrected_answer }}</textarea>
                        </label>
                        <button type="submit" class="px-4 py-1.5 rounded-full bg-wa-deep hover:bg-wa-teal text-paper-0 text-[12px] font-semibold">
                            {{ $item->status === 'resolved' ? __('Update Override') : __('Save Override') }}
                        </button>
                    </form>
                </div>
            @empty
                <div class="rounded-2xl border border-paper-200 bg-paper-0 p-10 text-center text-[13px] text-ink-500">
                    {{ __('No downvoted replies in the review queue.') }}
                </div>
            @endforelse
        </div>
    </main>
</x-layouts.user>
