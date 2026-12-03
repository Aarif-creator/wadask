/*
 * Native email channel — connect modal glue.
 *
 * Opened from the Channels hub by any [data-email-connect-open] trigger (or the
 * #connect-email hash after the /email redirect). Step 1 lists connected
 * mailboxes + a provider grid; picking a tile fills step 2 from the server-side
 * catalogue. Connect + manage (pause / resume / remove / check-now) all go over
 * fetch to the /email routes, which answer JSON, so the hub never reloads
 * mid-connect. Password auth only for now.
 */
(function () {
    'use strict';

    var modal = document.getElementById('native-email-connect-modal');
    if (!modal || modal.dataset.wired) { return; }
    modal.dataset.wired = '1';

    var chooser = modal.querySelector('[data-email-step="choose"]');
    var form    = modal.querySelector('[data-email-connect-form]');
    var banner  = modal.querySelector('[data-email-banner]');
    var connectUrl = modal.getAttribute('data-connect-url') || '/email/connect';
    var oauthUrl   = modal.getAttribute('data-oauth-url') || '/email/oauth';
    var lastFocus = null;

    function csrf() {
        var m = document.querySelector('meta[name="csrf-token"]');
        return m ? m.content : '';
    }

    var catalogue = {};
    try {
        catalogue = JSON.parse(document.getElementById('email-provider-catalogue').textContent) || {};
    } catch (e) { catalogue = {}; }

    function field(name) { return form.querySelector('[data-field="' + name + '"]'); }

    function setBanner(kind, html) {
        if (!banner) { return; }
        banner.className = 'mx-6 mt-5 rounded-xl border px-4 py-3 text-[12.5px] leading-relaxed ' + (
            kind === 'ok'
                ? 'border-wa-green/40 bg-wa-bubble/40 text-wa-deep'
                : 'border-accent-coral/40 bg-accent-coral/10 text-[#A1431F]'
        );
        banner.innerHTML = html;
        banner.classList.remove('hidden');
    }
    function clearBanner() { if (banner) { banner.classList.add('hidden'); banner.innerHTML = ''; } }

    function open() {
        lastFocus = document.activeElement;
        modal.classList.remove('hidden');
        modal.classList.add('flex');
        document.documentElement.style.overflow = 'hidden';
        showChooser();
    }
    function close() {
        modal.classList.add('hidden');
        modal.classList.remove('flex');
        document.documentElement.style.overflow = '';
        clearBanner();
        if (lastFocus && lastFocus.focus) { lastFocus.focus(); }
    }
    function showChooser() {
        chooser.classList.remove('hidden');
        form.classList.add('hidden');
        form.classList.remove('flex');
    }

    function set(name, value) {
        var el = field(name);
        if (el) { el.value = (value === null || value === undefined) ? '' : value; }
    }

    function choose(btn) {
        clearBanner();
        var key = btn.getAttribute('data-email-provider');
        var p = catalogue[key] || {};

        set('provider', key);
        set('imap', btn.getAttribute('data-imap'));
        set('imap-port', btn.getAttribute('data-imap-port'));
        set('smtp', btn.getAttribute('data-smtp'));
        set('smtp-port', btn.getAttribute('data-smtp-port'));

        var label = field('chosen-label');
        if (label) { label.textContent = btn.getAttribute('data-label') || ''; }

        var guide = field('guide');
        if (guide) { guide.textContent = p.guide || ''; }

        var link = field('guide-link');
        if (link) {
            if (p.guide_url) { link.href = p.guide_url; link.classList.remove('hidden'); }
            else { link.classList.add('hidden'); }
        }

        var noteWrap = field('note-wrap');
        var note = field('note');
        if (noteWrap && note) {
            if (p.note) { note.textContent = p.note; noteWrap.classList.remove('hidden'); }
            else { noteWrap.classList.add('hidden'); }
        }

        var pwLabel = field('password-label');
        if (pwLabel && pwLabel.childNodes[0]) {
            pwLabel.childNodes[0].nodeValue = (p.accepts_account_password ? 'Account or app password' : 'App password') + ' ';
        }

        var regionWrap = field('region-wrap');
        var region = field('region');
        if (regionWrap && region) {
            region.innerHTML = '';
            if (p.regions) {
                Object.keys(p.regions).forEach(function (code) {
                    var o = document.createElement('option');
                    o.value = code;
                    o.textContent = p.regions[code].label;
                    region.appendChild(o);
                });
                regionWrap.classList.remove('hidden');
            } else {
                regionWrap.classList.add('hidden');
            }
        }

        chooser.classList.add('hidden');
        form.classList.remove('hidden');
        var first = form.querySelector('input[name="email_address"]');
        if (first) { first.focus(); }
    }

    async function submitConnect(e) {
        e.preventDefault();
        clearBanner();

        var btn = form.querySelector('[data-email-submit]');
        var lbl = form.querySelector('[data-email-submit-label]');
        var original = lbl ? lbl.textContent : '';
        if (btn) { btn.disabled = true; }
        if (lbl) { lbl.textContent = 'Connecting…'; }

        try {
            var res = await fetch(connectUrl, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrf(),
                    'Accept': 'application/json'
                },
                body: new FormData(form)
            });
            var data = {};
            try { data = await res.json(); } catch (err) { data = {}; }

            if (res.ok && data.ok) {
                setBanner('ok', (data.message || 'Mailbox connected.'));
                setTimeout(function () { window.location.reload(); }, 700);
                return;
            }
            setBanner('error', (data.error || 'Could not connect this mailbox. Check the address, password and server details.'));
        } catch (err) {
            setBanner('error', 'Could not reach the server. Try again.');
        } finally {
            if (btn) { btn.disabled = false; }
            if (lbl) { lbl.textContent = original || 'Connect mailbox'; }
        }
    }

    // Manage actions on a connected mailbox row.
    async function rowAction(url, method, confirmMsg) {
        if (confirmMsg && !window.confirm(confirmMsg)) { return; }
        try {
            var res = await fetch(url, {
                method: method,
                headers: {
                    'X-CSRF-TOKEN': csrf(),
                    'Accept': 'application/json'
                }
            });
            var data = {};
            try { data = await res.json(); } catch (e) { data = {}; }

            if (data && data.message) { setBanner(data.ok ? 'ok' : 'error', data.message); }
            // Reload so the row reflects the new state (and new mail from a fetch).
            setTimeout(function () { window.location.reload(); }, data && data.ok ? 600 : 1200);
        } catch (e) {
            setBanner('error', 'Could not reach the server. Try again.');
        }
    }

    // One-click OAuth: POST for an authorize URL, open it in a popup. A redirect
    // would blank out if the modal is inside an iframe, and Google/Microsoft
    // forbid framing anyway. The popup posts back (oauth-result) to reload.
    async function startOAuth(btn) {
        var provider = btn.getAttribute('data-email-oauth');
        clearBanner();
        btn.disabled = true;
        try {
            var res = await fetch(oauthUrl + '/' + provider + '/start', {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': csrf(), 'Accept': 'application/json' }
            });
            var data = {};
            try { data = await res.json(); } catch (e) { data = {}; }

            if (!data.ok) { setBanner('error', data.error || 'Could not start sign-in.'); return; }

            var w = window.open(data.url, '_blank', 'popup,width=560,height=720');
            if (!w) { setBanner('error', 'Allow pop-ups for this site to sign in.'); }
        } catch (e) {
            setBanner('error', 'Could not reach the server. Try again.');
        } finally {
            btn.disabled = false;
        }
    }

    modal.addEventListener('click', function (e) {
        if (e.target === modal) { close(); return; }
        var t;
        if (e.target.closest('[data-email-modal-close]')) { close(); return; }
        if (e.target.closest('[data-email-back]')) { showChooser(); return; }
        t = e.target.closest('[data-email-oauth]');
        if (t && !t.disabled) { startOAuth(t); return; }
        t = e.target.closest('[data-email-provider]');
        if (t) { choose(t); return; }
        t = e.target.closest('[data-email-fetch]');
        if (t) { rowAction(t.getAttribute('data-email-fetch'), 'POST', null); return; }
        t = e.target.closest('[data-email-toggle]');
        if (t) { rowAction(t.getAttribute('data-email-toggle'), 'POST', null); return; }
        t = e.target.closest('[data-email-delete]');
        if (t) { rowAction(t.getAttribute('data-email-delete'), 'DELETE', 'Remove this mailbox? Its connected threads stay in the inbox.'); return; }
    });

    if (form) { form.addEventListener('submit', submitConnect); }

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && !modal.classList.contains('hidden')) { close(); }
    });

    document.addEventListener('click', function (e) {
        if (e.target.closest('[data-email-connect-open]')) {
            e.preventDefault();
            open();
        }
    });

    // The OAuth popup reports back here when the sign-in finishes.
    window.addEventListener('message', function (e) {
        if (e.origin !== window.location.origin) { return; }
        var d = e.data || {};
        if (d.type !== 'wadesk:device-connected' || d.channel !== 'email') { return; }
        if (d.ok) {
            setBanner('ok', d.message || 'Mailbox connected.');
            setTimeout(function () { window.location.reload(); }, 600);
        } else if (d.message) {
            setBanner('error', d.message);
        }
    });

    // Opened straight from the sidebar "Email" link (/email → /devices#connect-email).
    if ((location.hash || '') === '#connect-email') {
        open();
    }
})();
