<!-- Bootstrap (bundle sudah termasuk Popper) untuk dropdown & alert dismiss -->
<script src="{{ asset('assets-admin/vendor/bootstrap/dist/js/bootstrap.bundle.min.js') }}"></script>

<script>
    // Sidebar mobile: buka/tutup
    (function () {
        var body = document.body;
        var toggle = function (open) { body.classList.toggle('lw-nav-open', open); };
        document.querySelectorAll('[data-lw-nav-toggle]').forEach(function (el) {
            el.addEventListener('click', function () { toggle(!body.classList.contains('lw-nav-open')); });
        });
        var overlay = document.getElementById('lwOverlay');
        if (overlay) overlay.addEventListener('click', function () { toggle(false); });
        document.addEventListener('keydown', function (e) { if (e.key === 'Escape') toggle(false); });
    })();
</script>
