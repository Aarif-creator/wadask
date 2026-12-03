/*
 * Email template editor — GrapesJS + grapesjs-mjml (responsive email blocks:
 * sections, columns, text, image, button, divider, social…). Full-page builder,
 * bundled by Vite. Edits MJML, compiles to send-ready HTML on save, and stores
 * both so a template re-opens intact.
 *
 * Mounts on [data-email-designer]; no-op elsewhere.
 */
import grapesjs from 'grapesjs';
import mjmlPlugin from 'grapesjs-mjml';
import 'grapesjs/dist/css/grapes.min.css';

const root = document.querySelector('[data-email-designer]');

if (root) {
    const saveUrl = root.dataset.saveUrl;
    const listUrl = root.dataset.listUrl;
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';

    const starter = `<mjml>
  <mj-head>
    <mj-attributes>
      <mj-all font-family="Arial, Helvetica, sans-serif" />
      <mj-text color="#333333" line-height="1.6" font-size="15px" />
    </mj-attributes>
  </mj-head>
  <mj-body background-color="#f4f6f8">
    <mj-section background-color="#075e54" padding="26px 30px">
      <mj-column>
        <mj-text color="#ffffff" font-size="22px" font-weight="700">Hello {{first_name}},</mj-text>
      </mj-column>
    </mj-section>
    <mj-section background-color="#ffffff" padding="30px">
      <mj-column>
        <mj-text>Write your email here. Drag text, images, buttons, columns and dividers from the blocks panel on the right.</mj-text>
        <mj-button href="https://example.com" background-color="#25d366" color="#ffffff" border-radius="6px" font-weight="700" padding="20px 0 0">Shop now</mj-button>
      </mj-column>
    </mj-section>
    <mj-section padding="18px">
      <mj-column>
        <mj-text align="center" color="#9aa0a6" font-size="11px">You are receiving this because you subscribed.</mj-text>
      </mj-column>
    </mj-section>
  </mj-body>
</mjml>`;

    const state = document.getElementById('et-state');
    const setState = (msg, error = false) => {
        if (!state) return;
        state.textContent = msg;
        state.style.color = error ? '#b91c1c' : '';
    };

    const editor = grapesjs.init({
        container: '#gjs',
        height: '100%',
        width: 'auto',
        storageManager: false,
        fromElement: false,
        plugins: [mjmlPlugin],
        pluginsOpts: {
            [mjmlPlugin]: {
                resetBlocks: true,
                resetDevices: true,
                resetStyleManager: true,
                columnsPadding: '10px 0',
                useCustomTheme: false,
            },
        },
    });

    const initial = (document.getElementById('et-mjml')?.value || '').trim();
    try { editor.setComponents(initial || starter); }
    catch (e) { editor.setComponents(starter); }

    editor.on('load', () => {
        // Open the blocks panel so the drag sources are visible immediately.
        try { editor.runCommand('open-blocks'); } catch (e) { /* version fallback */ }
    });

    const compiled = () => {
        const mjml = editor.getHtml() || '';
        const result = editor.runCommand('mjml-code-to-html');
        if (!result || !result.html) {
            const errs = (result && result.errors) ? result.errors.map(e => e.formattedMessage || e.message).join(' ') : '';
            throw new Error(errs || 'Could not compile the email.');
        }
        return { mjml, html: result.html };
    };

    // Device switch (Desktop / Mobile).
    document.querySelectorAll('[data-et-device]').forEach((btn) => {
        btn.addEventListener('click', () => {
            document.querySelectorAll('[data-et-device]').forEach((b) => b.classList.toggle('bg-wa-deep', b === btn));
            document.querySelectorAll('[data-et-device]').forEach((b) => b.classList.toggle('text-paper-0', b === btn));
            editor.setDevice(btn.dataset.etDevice);
        });
    });

    // Variables — copy a token to paste into text / subject / button link.
    const varMenu = document.getElementById('et-var-menu');
    document.getElementById('et-var-toggle')?.addEventListener('click', (e) => {
        e.stopPropagation();
        varMenu?.classList.toggle('hidden');
    });
    document.querySelectorAll('[data-et-var]').forEach((btn) => {
        btn.addEventListener('click', async () => {
            try { await navigator.clipboard.writeText(btn.dataset.etVar); } catch (e) {}
            varMenu?.classList.add('hidden');
            setState('Variable copied — paste it into any text, the subject, or a button link.');
        });
    });
    document.addEventListener('click', (e) => {
        if (!e.target.closest('#et-var-wrap')) varMenu?.classList.add('hidden');
    });

    // Save.
    const saveBtn = document.getElementById('et-save');
    saveBtn?.addEventListener('click', async () => {
        const name = (document.getElementById('et-name')?.value || '').trim();
        if (!name) { setState('Give the template a name first.', true); return; }
        const subject = (document.getElementById('et-subject')?.value || '').trim();

        let out;
        try { out = compiled(); }
        catch (e) { setState(e.message || 'Could not compile the email.', true); return; }

        const orig = saveBtn.textContent;
        saveBtn.disabled = true;
        saveBtn.textContent = 'Saving…';
        setState('Saving…');
        try {
            const fd = new FormData();
            fd.append('name', name);
            fd.append('subject', subject);
            fd.append('html', out.html);
            fd.append('mjml', out.mjml);
            const res = await fetch(saveUrl, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': csrf, Accept: 'application/json' },
                body: fd,
            });
            const data = await res.json().catch(() => ({}));
            if (res.ok && data.ok) { window.location.href = data.redirect || listUrl; return; }
            setState(data.message || data.error || 'Could not save the template.', true);
        } catch (e) {
            setState('Could not reach the server. Try again.', true);
        } finally {
            saveBtn.disabled = false;
            saveBtn.textContent = orig;
        }
    });
}
