// "Write with AI" strip under post composers (user/social/_ai-assist.blade.php).
// Write asks for a short brief, then drafts the post; Improve / Shorten rewrite
// the current text; Hashtags appends suggestions. Every change can be undone.
// Posts to /social/ai/compose with the strip's channel so length + style match.
function setup(root) {
    const ta = document.querySelector(root.dataset.target);
    if (!ta) return;
    const csrf = (document.querySelector('meta[name="csrf-token"]') || {}).content || '';
    const status = root.querySelector('[data-ai-status]');
    const undoBtn = root.querySelector('[data-ai-undo]');
    const brief = root.querySelector('[data-ai-brief]');
    const briefInput = root.querySelector('[data-ai-brief-input]');
    const buttons = Array.from(root.querySelectorAll('button'));
    let previous = null;

    const say = (msg, bad) => {
        status.textContent = msg || '';
        status.classList.toggle('text-accent-coral', !!bad);
    };
    const setText = (val) => {
        previous = ta.value;
        ta.value = val;
        // Let counters / previews bound to the textarea update.
        ta.dispatchEvent(new Event('input', { bubbles: true }));
        undoBtn.classList.remove('hidden');
    };

    const run = async (action, extra = {}) => {
        buttons.forEach((b) => { b.disabled = true; });
        say('Writing...');
        try {
            const r = await fetch(root.dataset.url, {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest' },
                body: JSON.stringify({ channel: root.dataset.channel, action, text: ta.value, ...extra }),
            });
            const j = await r.json().catch(() => ({}));
            if (!r.ok || !j.ok) {
                const first = j.errors ? Object.values(j.errors)[0] : null;
                say((first && first[0]) || j.error || `Failed (HTTP ${r.status})`, true);
                return;
            }
            if (action === 'hashtags') {
                setText(ta.value.replace(/\s+$/, '') + (ta.value.trim() ? '\n\n' : '') + j.text);
            } else {
                setText(j.text);
            }
            say(j.max && ta.value.length > j.max ? `${ta.value.length} characters, over the ${j.max} limit` : '', j.max && ta.value.length > j.max);
            brief.classList.add('hidden');
        } catch (e) {
            say('Failed: ' + e.message, true);
        } finally {
            buttons.forEach((b) => { b.disabled = false; });
        }
    };

    root.querySelectorAll('[data-ai-act]').forEach((b) => b.addEventListener('click', () => {
        const act = b.dataset.aiAct;
        if (act === 'write') {
            brief.classList.toggle('hidden');
            if (!brief.classList.contains('hidden')) briefInput.focus();
            return;
        }
        if (!ta.value.trim()) { say('Write something first, or use Write.', true); return; }
        run(act);
    }));
    const go = () => {
        const v = briefInput.value.trim();
        if (!v) { say('Say what the post is about.', true); briefInput.focus(); return; }
        run('write', { brief: v });
    };
    root.querySelector('[data-ai-brief-go]').addEventListener('click', go);
    briefInput.addEventListener('keydown', (e) => { if (e.key === 'Enter') { e.preventDefault(); go(); } });

    undoBtn.addEventListener('click', () => {
        if (previous === null) return;
        ta.value = previous;
        previous = null;
        ta.dispatchEvent(new Event('input', { bubbles: true }));
        undoBtn.classList.add('hidden');
        say('');
    });
}

export default function init() {
    document.querySelectorAll('[data-social-ai]').forEach(setup);
}
