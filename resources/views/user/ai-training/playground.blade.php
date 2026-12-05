<x-layouts.user :title="$assistant->name . ' — ' . __('Playground')" nav-key="ai-assistants">
    <main class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-7 py-7 space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <a href="{{ url('/ai-training') }}" class="text-[12px] text-ink-500 hover:text-wa-deep">← {{ __('Back to AI Training') }}</a>
                <h1 class="font-serif text-[28px] leading-tight text-ink-900 mt-1">{{ $assistant->name }} · {{ __('RAG Playground') }}</h1>
            </div>
            <a href="{{ route('user.ai-training.review-queue') }}" class="px-4 py-2 rounded-full border border-paper-200 bg-paper-0 hover:border-wa-deep text-[12.5px] font-medium">
                {{ __('Review Queue') }}
            </a>
        </div>

        <div class="grid lg:grid-cols-[1fr_360px] gap-6 items-start">
            <section class="rounded-2xl border border-paper-200 bg-paper-0 p-5 shadow-card space-y-4">
                <form id="pg-form" class="space-y-3">
                    <div class="grid sm:grid-cols-2 gap-3">
                        <label class="block space-y-1">
                            <span class="text-[11.5px] font-semibold">{{ __('Top K passages') }}</span>
                            <input type="number" name="top_k" value="5" min="1" max="20" class="w-full rounded-lg border border-paper-200 px-3 py-1.5 text-[13px] font-mono">
                        </label>
                        <label class="block space-y-1">
                            <span class="text-[11.5px] font-semibold">{{ __('Similarity threshold') }}</span>
                            <input type="number" name="threshold" value="0.05" step="0.01" min="0" max="1" class="w-full rounded-lg border border-paper-200 px-3 py-1.5 text-[13px] font-mono">
                        </label>
                    </div>
                    <label class="block space-y-1">
                        <span class="text-[12px] font-semibold">{{ __('Test question') }}</span>
                        <div class="flex gap-2">
                            <input name="question" required placeholder="{{ __('Ask anything in your knowledge base...') }}" class="flex-1 rounded-lg border border-paper-200 px-3 py-2 text-[13px]">
                            <button type="submit" class="px-5 py-2 rounded-full bg-wa-deep hover:bg-wa-teal text-paper-0 text-[12.5px] font-semibold">{{ __('Test') }}</button>
                        </div>
                    </label>
                </form>

                <div id="pg-result" class="hidden space-y-3 pt-3 border-t border-paper-200">
                    <div class="flex items-center justify-between gap-2">
                        <div class="font-mono text-[11px] text-ink-500">
                            {{ __('Tokens:') }} <span id="pg-tokens">0</span> · {{ __('Est. cost:') }} <span id="pg-cost">$0</span>
                        </div>
                        <button type="button" id="pg-downvote" class="px-3 py-1 rounded-full border border-accent-coral/40 text-accent-coral hover:bg-accent-coral/10 text-[11.5px] font-medium">
                            👎 {{ __('Downvote & Queue for Review') }}
                        </button>
                    </div>
                    <div id="pg-answer" class="rounded-xl bg-paper-50 border border-paper-200 p-4 text-[13.5px] text-ink-900 whitespace-pre-wrap"></div>
                    <div id="pg-images" class="grid sm:grid-cols-2 gap-3"></div>
                </div>
            </section>

            <aside class="rounded-2xl border border-paper-200 bg-paper-0 p-5 shadow-card space-y-3">
                <div class="font-mono text-[10.5px] uppercase tracking-[0.14em] text-ink-500">{{ __('Retrieved Passages & Cosine Scores') }}</div>
                <div id="pg-passages" class="space-y-2.5 text-[12px] text-ink-600">
                    {{ __('Run a test query to inspect matching MySQL RAG chunks.') }}
                </div>
            </aside>
        </div>
    </main>

    <script>
        (function () {
            const form = document.getElementById('pg-form');
            let lastQ = '', lastA = '';

            form.addEventListener('submit', async (e) => {
                e.preventDefault();
                lastQ = form.elements.question.value;
                const res = await fetch('{{ route("user.ai-training.playground.ask", $assistant->id) }}', {
                    method: 'POST',
                    headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                    body: new FormData(form),
                });
                const j = await res.json().catch(() => ({}));
                if (!res.ok || !j.ok) return;

                lastA = j.answer || '';
                document.getElementById('pg-result').classList.remove('hidden');
                document.getElementById('pg-tokens').textContent = j.tokens_estimate;
                document.getElementById('pg-cost').textContent = j.cost_estimate;
                document.getElementById('pg-answer').textContent = lastA;

                const imgWrap = document.getElementById('pg-images');
                imgWrap.innerHTML = (j.images || []).map(im => `
                    <figure class="rounded-xl border border-paper-200 overflow-hidden bg-paper-0">
                        <img src="${im.url}" class="w-full h-36 object-cover">
                        <figcaption class="p-2 text-[11px] text-ink-600">${im.caption || ''}</figcaption>
                    </figure>
                `).join('');

                const passWrap = document.getElementById('pg-passages');
                passWrap.innerHTML = (j.passages && j.passages.length)
                    ? j.passages.map(p => `
                        <div class="rounded-xl border border-paper-200 p-3 bg-paper-50 space-y-1">
                            <div class="flex items-center justify-between font-mono text-[10.5px]">
                                <span class="uppercase text-wa-deep font-semibold">${p.kind}</span>
                                <span>score: ${p.score}</span>
                            </div>
                            <div class="text-[12px] text-ink-800">${p.content.slice(0, 240)}${p.content.length > 240 ? '…' : ''}</div>
                        </div>
                    `).join('')
                    : '<div class="text-ink-400">{{ __("No passages exceeded the similarity threshold.") }}</div>';
            });

            document.getElementById('pg-downvote').addEventListener('click', async () => {
                if (!lastQ || !lastA) return;
                await fetch('{{ route("user.ai-training.review-queue.downvote") }}', {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    },
                    body: JSON.stringify({
                        assistant_id: {{ $assistant->id }},
                        question: lastQ,
                        original_answer: lastA,
                        source: 'playground',
                    }),
                });
                alert('{{ __("Sent to Downvote Review Queue.") }}');
            });
        })();
    </script>
</x-layouts.user>
