// X post composer — type tabs, media dropzone, schedule tabs, live preview.
// Static file (served from /public/js, no build step).
(function () {
    'use strict';

    function init() {
        var form = document.querySelector('[data-x-composer]');
        if (!form) return;

        var typeInput = form.querySelector('[data-x-type-input]');
        var textEl    = form.querySelector('[data-x-text]');
        var countEl   = form.querySelector('[data-x-count]');
        var fileEl    = form.querySelector('[data-x-file]');
        var thumbs    = form.querySelector('[data-x-thumbs]');
        var subLabel  = document.querySelector('[data-x-submit-label]');

        var pvName   = form.querySelector('[data-x-pv-name]');
        var pvHandle = form.querySelector('[data-x-pv-handle]');
        var pvAvatar = form.querySelector('[data-x-pv-avatar]');
        var pvText   = form.querySelector('[data-x-pv-text]');
        var pvMedia  = form.querySelector('[data-x-pv-media]');
        var pvImg    = form.querySelector('[data-x-pv-img]');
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

        // Type tabs
        var typeBtns = Array.prototype.slice.call(form.querySelectorAll('[data-x-type]'));
        typeBtns.forEach(function (btn) {
            btn.addEventListener('click', function () {
                setActive(typeBtns, btn);
                var t = btn.getAttribute('data-x-type');
                if (typeInput) typeInput.value = t;
                form.querySelectorAll('[data-x-field]').forEach(function (el) {
                    el.hidden = !(el.getAttribute('data-x-field') === 'media' && (t === 'image' || t === 'video'));
                });
            });
        });

        // Text → count + preview
        function syncText() {
            if (countEl && textEl) countEl.textContent = textEl.value.length + ' / 280';
            if (pvText) pvText.textContent = (textEl && textEl.value.trim()) ? textEl.value : emptyText;
        }
        if (textEl) textEl.addEventListener('input', syncText);

        // Media dropzone
        function showMedia(src) {
            if (!pvMedia || !pvImg) return;
            if (src) { pvImg.src = src; pvMedia.classList.remove('hidden'); } else { pvMedia.classList.add('hidden'); }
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

        // When tabs
        var later = form.querySelector('[data-x-when-later]');
        var whenBtns = Array.prototype.slice.call(form.querySelectorAll('[data-x-when]'));
        whenBtns.forEach(function (btn) {
            btn.addEventListener('click', function () {
                setActive(whenBtns, btn);
                var isLater = btn.getAttribute('data-x-when') === 'later';
                if (later) later.hidden = !isLater;
                if (subLabel) subLabel.textContent = isLater ? 'Schedule post' : 'Publish now';
            });
        });

        // Account → preview identity
        var account = form.querySelector('[data-x-account]');
        if (account) {
            account.addEventListener('change', function () {
                var opt = account.options[account.selectedIndex];
                if (pvName) pvName.textContent = opt.getAttribute('data-name') || '';
                if (pvHandle) pvHandle.textContent = '@' + (opt.getAttribute('data-handle') || '');
                var av = opt.getAttribute('data-avatar') || '';
                if (pvAvatar && av) { pvAvatar.style.backgroundImage = "url('" + av + "')"; pvAvatar.innerHTML = ''; }
            });
        }

        syncText();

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
