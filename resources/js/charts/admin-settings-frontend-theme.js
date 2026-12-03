// Admin > Settings > Frontend theme.
// Picking a theme card shows that theme's colour panel + reset box and swaps
// the live preview; every colour picker repaints the preview and the card
// mockup through --pv-* CSS variables (nothing is saved until Save).
export default function init() {
    const form = document.getElementById('ft-form');
    if (!form) return;
    const read = (id) => { try { return JSON.parse(document.getElementById(id)?.textContent || '{}'); } catch (e) { return {}; } };
    const roles = read('ft-roles');
    const meta = read('ft-meta');
    const cards = [...document.querySelectorAll('[data-ft-card]')];
    const preview = document.getElementById('ft-preview');
    const ROLE_VARS = ['bg', 'text', 'accent', 'onaccent'];

    // Current hex of every token of a theme, from its pickers.
    const tokenValues = (theme) => {
        const out = {};
        document.querySelectorAll(`[data-ft-color^="${theme}:"]`).forEach((inp) => {
            out[inp.dataset.ftColor.split(':')[1]] = inp.value;
        });
        return out;
    };

    // Resolve the theme's preview roles to hex and write them as --pv-* vars.
    const paint = (theme, el) => {
        if (!el) return;
        const r = roles[theme];
        if (!r) return;
        const vals = tokenValues(theme);
        const hex = (key) => vals[key] || key; // Default theme carries literal colours
        ROLE_VARS.forEach((k) => el.style.setProperty('--pv-' + k, hex(r[k])));
        (r.cards || []).forEach((k, i) => el.style.setProperty('--pv-c' + (i + 1), hex(k)));
        (r.swatches || []).forEach((k, i) => el.style.setProperty('--pv-s' + (i + 1), hex(k)));
    };

    const select = (theme) => {
        cards.forEach((c) => {
            const on = c.dataset.ftCard === theme;
            c.classList.toggle('border-wa-deep', on);
            c.classList.toggle('ring-2', on);
            c.classList.toggle('ring-wa-deep/15', on);
            c.classList.toggle('bg-wa-mint/20', on);
            c.classList.toggle('border-paper-200', !on);
            const dot = c.querySelector('[data-ft-dot]');
            if (dot) {
                dot.classList.toggle('border-wa-deep', on);
                dot.classList.toggle('border-paper-300', !on);
                const i = dot.querySelector('i');
                if (i) { i.classList.toggle('bg-wa-deep', on); i.classList.toggle('bg-transparent', !on); }
            }
        });
        document.querySelectorAll('[data-ft-panel]').forEach((p) => p.classList.toggle('hidden', p.dataset.ftPanel !== theme));
        document.querySelectorAll('[data-ft-reset]').forEach((p) => p.classList.toggle('hidden', p.dataset.ftReset !== theme));
        const m = meta[theme] || {};
        const set = (sel, txt) => { const el = document.querySelector(sel); if (el && txt) el.textContent = txt; };
        set('[data-ft-pv-name]', m.name);
        set('[data-ft-pv-eyebrow]', m.eyebrow);
        set('[data-ft-pv-headline]', m.headline);
        paint(theme, preview);
        try { history.replaceState(null, '', '?theme=' + encodeURIComponent(theme)); } catch (e) { /* not critical */ }
    };

    cards.forEach((c) => c.querySelector('input[type=radio]')?.addEventListener('change', () => select(c.dataset.ftCard)));

    document.querySelectorAll('[data-ft-color]').forEach((inp) => {
        const row = inp.closest('label');
        const hexOut = row?.querySelector('[data-ft-hex]');
        const undo = row?.querySelector('[data-ft-undo]');
        const sync = () => {
            const theme = inp.dataset.ftColor.split(':')[0];
            if (hexOut) hexOut.textContent = inp.value.toUpperCase();
            if (undo) undo.classList.toggle('invisible', inp.value.toUpperCase() === String(inp.dataset.default).toUpperCase());
            paint(theme, document.querySelector(`[data-ft-card="${theme}"]`));
            paint(theme, preview);
        };
        inp.addEventListener('input', sync);
        undo?.addEventListener('click', (e) => {
            e.preventDefault();
            inp.value = String(inp.dataset.default).toLowerCase();
            sync();
        });
    });
}
