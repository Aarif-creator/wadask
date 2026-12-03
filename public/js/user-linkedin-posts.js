// LinkedIn post composer — type tabs, media dropzone, visibility + schedule
// tabs, and a live preview. Static file (served from /public/js, no build step).
(function () {
    'use strict';

    function init() {
        var form = document.querySelector('[data-li-composer]');
        if (!form) return;

        var typeInput = form.querySelector('[data-li-type-input]');
        var textEl    = form.querySelector('[data-li-text]');
        var countEl   = form.querySelector('[data-li-count]');
        var linkEl    = form.querySelector('[data-li-link]');
        var fileEl    = form.querySelector('[data-li-file]');
        var thumbs    = form.querySelector('[data-li-thumbs]');
        var visInput  = form.querySelector('[data-li-vis-input]');
        var subLabel  = document.querySelector('[data-li-submit-label]');

        var pvName   = form.querySelector('[data-li-pv-name]');
        var pvAvatar = form.querySelector('[data-li-pv-avatar]');
        var pvText   = form.querySelector('[data-li-pv-text]');
        var pvMedia  = form.querySelector('[data-li-pv-media]');
        var pvImg    = form.querySelector('[data-li-pv-img]');
        var pvLink   = form.querySelector('[data-li-pv-link]');
        var pvLinkUrl= form.querySelector('[data-li-pv-linkurl]');
        var pvGlobe  = form.querySelector('[data-li-pv-globe]');
        var pvPeople = form.querySelector('[data-li-pv-people]');
        var emptyText = pvText ? pvText.textContent : '';

        function setActive(buttons, active) {
            buttons.forEach(function (b) {
                var on = b === active;
                b.classList.toggle('border-wa-deep', on);
                b.classList.toggle('bg-wa-deep/5', on);
                b.classList.toggle('text-wa-deep', on);
                b.classList.toggle('border-paper-200', !on);
                b.classList.toggle('text-ink-600', !on);
            });
        }

        // ── Type tabs → toggle media / link sections + preview ──
        var type = 'text';
        function applyType(t) {
            type = t;
            if (typeInput) typeInput.value = t;
            form.querySelectorAll('[data-li-field]').forEach(function (el) {
                var want = el.getAttribute('data-li-field');
                el.hidden = !((want === 'media' && (t === 'image' || t === 'video'))
                    || (want === 'carousel' && t === 'carousel')
                    || (want === 'article' && t === 'article'));
            });
            syncPreview();
        }
        var typeBtns = Array.prototype.slice.call(form.querySelectorAll('[data-li-type]'));
        typeBtns.forEach(function (btn) {
            btn.addEventListener('click', function () { setActive(typeBtns, btn); applyType(btn.getAttribute('data-li-type')); });
        });

        // ── Text → count + preview ──
        function syncText() {
            if (countEl && textEl) countEl.textContent = textEl.value.length + ' / 3000';
            if (pvText) pvText.textContent = (textEl && textEl.value.trim()) ? textEl.value : emptyText;
        }
        if (textEl) textEl.addEventListener('input', syncText);

        // ── Media dropzone → thumb + preview ──
        function showMedia(src) {
            if (!pvMedia || !pvImg) return;
            if (src) { pvImg.src = src; pvMedia.hidden = false; } else { pvMedia.hidden = true; }
        }
        if (fileEl) {
            fileEl.addEventListener('change', function () {
                if (thumbs) thumbs.innerHTML = '';
                var f = fileEl.files && fileEl.files[0];
                if (!f) { if (thumbs) thumbs.classList.add('hidden'); showMedia(null); return; }
                var url = URL.createObjectURL(f);
                var isVideo = /^video/.test(f.type);
                if (thumbs) {
                    thumbs.classList.remove('hidden');
                    var wrap = document.createElement('span');
                    wrap.className = 'relative w-16 h-16 rounded-lg overflow-hidden border border-paper-200 bg-paper-100';
                    wrap.innerHTML = isVideo ? '<video src="' + url + '" class="w-full h-full object-cover"></video>'
                                             : '<img src="' + url + '" class="w-full h-full object-cover">';
                    thumbs.appendChild(wrap);
                }
                showMedia(isVideo ? null : url);
            });
        }

        // ── Carousel → thumbnails + first image in preview ──
        var cfile = form.querySelector('[data-li-cfile]');
        var cthumbs = form.querySelector('[data-li-cthumbs]');
        if (cfile) {
            cfile.addEventListener('change', function () {
                if (cthumbs) cthumbs.innerHTML = '';
                var files = Array.prototype.slice.call(cfile.files || []);
                if (!files.length) { if (cthumbs) cthumbs.classList.add('hidden'); showMedia(null); return; }
                if (cthumbs) cthumbs.classList.remove('hidden');
                files.forEach(function (f, i) {
                    var url = URL.createObjectURL(f);
                    if (cthumbs) {
                        var w = document.createElement('span');
                        w.className = 'relative w-16 h-16 rounded-lg overflow-hidden border border-paper-200 bg-paper-100';
                        w.innerHTML = '<img src="' + url + '" class="w-full h-full object-cover">';
                        cthumbs.appendChild(w);
                    }
                    if (i === 0) showMedia(url);
                });
            });
        }

        // ── Link → preview card ──
        function syncLink() {
            if (!pvLink) return;
            var v = linkEl ? linkEl.value.trim() : '';
            pvLink.hidden = !(type === 'article' && v);
            if (pvLinkUrl) pvLinkUrl.textContent = v;
        }
        if (linkEl) linkEl.addEventListener('input', syncLink);

        // ── Visibility tabs ──
        var visBtns = Array.prototype.slice.call(form.querySelectorAll('[data-li-vis]'));
        visBtns.forEach(function (btn) {
            btn.addEventListener('click', function () {
                setActive(visBtns, btn);
                var v = btn.getAttribute('data-li-vis');
                if (visInput) visInput.value = v;
                if (pvGlobe && pvPeople) { pvGlobe.classList.toggle('hidden', v !== 'PUBLIC'); pvPeople.classList.toggle('hidden', v === 'PUBLIC'); }
            });
        });

        // ── When tabs ──
        var later = form.querySelector('[data-li-when-later]');
        var whenBtns = Array.prototype.slice.call(form.querySelectorAll('[data-li-when]'));
        whenBtns.forEach(function (btn) {
            btn.addEventListener('click', function () {
                setActive(whenBtns, btn);
                var isLater = btn.getAttribute('data-li-when') === 'later';
                if (later) later.hidden = !isLater;
                if (subLabel) subLabel.textContent = isLater ? 'Schedule post' : 'Publish now';
            });
        });

        // ── Account → preview identity ──
        var account = form.querySelector('[data-li-account]');
        if (account) {
            account.addEventListener('change', function () {
                var opt = account.options[account.selectedIndex];
                if (pvName) pvName.textContent = opt.getAttribute('data-name') || '';
                var av = opt.getAttribute('data-avatar') || '';
                if (pvAvatar && av) { pvAvatar.style.backgroundImage = "url('" + av + "')"; pvAvatar.innerHTML = ''; }
            });
        }

        function syncPreview() { syncText(); syncLink(); }
        syncPreview();

        // Timezone: preselect the browser tz when available.
        try {
            var tz = Intl.DateTimeFormat().resolvedOptions().timeZone || '';
            var sel = form.querySelector('select[name="timezone"]');
            if (sel && tz && Array.prototype.some.call(sel.options, function (o) { return o.value === tz; })) sel.value = tz;
        } catch (e) {}
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
