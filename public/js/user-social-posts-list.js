// Social posts list — status tab filtering (LinkedIn / X list pages).
// Static file (served from /public/js, no build step).
(function () {
    'use strict';

    function init() {
        document.querySelectorAll('[data-social-list]').forEach(function (root) {
            var tabs  = Array.prototype.slice.call(root.querySelectorAll('[data-status-tab]'));
            var cards = Array.prototype.slice.call(root.querySelectorAll('[data-post-card]'));
            var shown = root.querySelector('[data-shown-count]');
            if (!tabs.length) return;

            function apply(status) {
                var n = 0;
                cards.forEach(function (c) {
                    var ok = status === 'all' || c.getAttribute('data-post-status') === status;
                    c.hidden = !ok;
                    if (ok) n++;
                });
                if (shown) shown.textContent = n;
                tabs.forEach(function (t) {
                    var on = t.getAttribute('data-status-tab') === status;
                    t.classList.toggle('text-wa-deep', on);
                    t.classList.toggle('font-semibold', on);
                    t.classList.toggle('border-wa-deep', on);
                    t.classList.toggle('text-ink-600', !on);
                    t.classList.toggle('border-transparent', !on);
                });
            }

            tabs.forEach(function (t) {
                t.addEventListener('click', function () { apply(t.getAttribute('data-status-tab')); });
            });
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
