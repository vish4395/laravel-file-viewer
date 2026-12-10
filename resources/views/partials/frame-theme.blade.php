{{-- Document frames follow the theme of the viewer page that embeds them (same origin). --}}
<script>
    (function () {
        function apply(theme) {
            if (theme === 'light' || theme === 'dark' || theme === 'system') document.documentElement.setAttribute('data-fv-theme', theme);
        }
        try {
            var host = window.parent && window.parent !== window ? window.parent.document : null;
            if (host) {
                apply(host.documentElement.getAttribute('data-fv-theme'));
                host.addEventListener('fv:theme', function (e) { apply(e.detail && e.detail.theme); });
            }
        } catch (e) { /* cross-origin parent: keep the system theme */ }
    })();
</script>
