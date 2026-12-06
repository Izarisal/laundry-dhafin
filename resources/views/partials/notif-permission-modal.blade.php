{{--
  Popup izin notifikasi (Landing Page + Portal Pelanggan).
  - Muncul sekali; pilihan disimpan di localStorage ('dl_notif_pref' = granted | later).
  - Tidak muncul bila browser tidak mendukung Notification API, izin sudah diberikan/diblokir,
    atau pengunjung adalah admin.
  Butuh: partials/landing-head (kelas .btn, warna navy/royal/sun/mist).
--}}
@unless (auth()->check() && auth()->user()->isAdmin())
<div id="notifModal" class="fixed inset-0 z-[70] hidden items-end justify-center p-4 sm:items-center" role="dialog" aria-modal="true" aria-labelledby="notifTitle" aria-describedby="notifDesc">
    <div data-notif-backdrop class="absolute inset-0 bg-ink/50 opacity-0 backdrop-blur-sm transition-opacity duration-200"></div>

    <div data-notif-card class="relative w-full max-w-sm translate-y-4 rounded-3xl bg-white p-6 text-center opacity-0 shadow-lift transition duration-200 sm:p-7">
        {{-- Tampilan awal --}}
        <div data-notif-ask>
            <span class="mx-auto grid h-16 w-16 place-items-center rounded-2xl bg-mist text-navy">
                <svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/></svg>
            </span>
            <h2 id="notifTitle" class="mt-4 font-display text-xl font-bold text-navy">Mau dikabari soal cucianmu?</h2>
            <p id="notifDesc" class="mt-2 text-sm text-ink/70">Aktifkan notifikasi agar kamu langsung tahu saat cucian selesai dicuci, disetrika, dan siap diantar atau diambil.</p>
            <div class="mt-6 flex flex-col gap-2">
                <button type="button" data-notif-yes class="btn btn-sun w-full">Aktifkan Notifikasi</button>
                <button type="button" data-notif-later class="btn w-full text-ink/70 hover:bg-ice">Nanti Saja</button>
            </div>
        </div>

        {{-- Berhasil --}}
        <div data-notif-ok hidden>
            <span class="mx-auto grid h-16 w-16 place-items-center rounded-full bg-emerald-50 text-emerald-600">
                <svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12 5 5L20 7"/></svg>
            </span>
            <h2 class="mt-4 font-display text-xl font-bold text-navy">Notifikasi aktif</h2>
            <p class="mt-2 text-sm text-ink/70">Kami akan mengabari kamu setiap ada update status cucian.</p>
            <button type="button" data-notif-close class="btn btn-navy mt-6 w-full">Oke</button>
        </div>

        {{-- Diblokir --}}
        <div data-notif-blocked hidden>
            <span class="mx-auto grid h-16 w-16 place-items-center rounded-2xl bg-sun-soft text-amber-700">
                <svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 8v4m0 4h.01"/></svg>
            </span>
            <h2 class="mt-4 font-display text-xl font-bold text-navy">Izin tidak diberikan</h2>
            <p class="mt-2 text-sm text-ink/70">Notifikasi diblokir oleh browser. Kamu tetap bisa melihat update lewat ikon lonceng, atau izinkan lewat pengaturan situs di browser.</p>
            <button type="button" data-notif-close class="btn btn-navy mt-6 w-full">Mengerti</button>
        </div>
    </div>
</div>

<script>
(function () {
    const KEY = 'dl_notif_pref';
    const modal = document.getElementById('notifModal');
    if (!modal) return;

    const get = () => { try { return localStorage.getItem(KEY); } catch (e) { return null; } };
    const set = v => { try { localStorage.setItem(KEY, v); } catch (e) {} };

    // Browser tanpa Notification API (mis. Safari iOS di luar PWA): jangan tampilkan popup.
    if (!('Notification' in window)) return;
    if (Notification.permission === 'granted') { if (!get()) set('granted'); return; }
    if (Notification.permission === 'denied' || get()) return;

    const backdrop = modal.querySelector('[data-notif-backdrop]');
    const card = modal.querySelector('[data-notif-card]');
    const panes = { ask: '[data-notif-ask]', ok: '[data-notif-ok]', blocked: '[data-notif-blocked]' };
    let opener = null;

    function show(name) {
        Object.entries(panes).forEach(([k, sel]) => { modal.querySelector(sel).hidden = k !== name; });
    }
    function open() {
        opener = document.activeElement;
        modal.classList.remove('hidden'); modal.classList.add('flex');
        requestAnimationFrame(() => {
            backdrop.classList.remove('opacity-0');
            card.classList.remove('opacity-0', 'translate-y-4');
        });
        modal.querySelector('[data-notif-yes]').focus();
    }
    function close() {
        backdrop.classList.add('opacity-0');
        card.classList.add('opacity-0', 'translate-y-4');
        setTimeout(() => { modal.classList.add('hidden'); modal.classList.remove('flex'); }, 200);
        document.removeEventListener('keydown', onKey);
        if (opener && opener.focus) opener.focus();
    }
    function later() { set('later'); close(); }
    function onKey(e) {
        if (e.key === 'Escape') { later(); return; }
        if (e.key !== 'Tab') return;                       // jebakan fokus sederhana
        const f = Array.from(modal.querySelectorAll('button')).filter(b => b.offsetParent !== null);
        if (!f.length) return;
        const first = f[0], last = f[f.length - 1];
        if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
        else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
    }

    async function aktifkan() {
        let hasil;
        try {
            // Safari lama memakai callback, browser modern mengembalikan Promise.
            hasil = await new Promise(res => {
                const r = Notification.requestPermission(res);
                if (r && typeof r.then === 'function') r.then(res);
            });
        } catch (e) { hasil = 'denied'; }

        if (hasil === 'granted') {
            set('granted');
            show('ok');
            modal.querySelector('[data-notif-ok] [data-notif-close]').focus();
            try { new Notification('Dhafin Laundry', { body: 'Notifikasi aktif. Kamu akan dikabari saat status cucian berubah.', icon: '/assets-admin/img/favicon/android-chrome-192x192.png' }); } catch (e) {}
            setTimeout(close, 3500);
        } else if (hasil === 'denied') {
            set('later');
            show('blocked');
            modal.querySelector('[data-notif-blocked] [data-notif-close]').focus();
        } else {
            later();                                       // dialog browser ditutup tanpa memilih
        }
    }

    modal.querySelector('[data-notif-yes]').addEventListener('click', aktifkan);
    modal.querySelector('[data-notif-later]').addEventListener('click', later);
    modal.querySelectorAll('[data-notif-close]').forEach(b => b.addEventListener('click', close));
    backdrop.addEventListener('click', () => { if (!modal.querySelector('[data-notif-ask]').hidden) later(); else close(); });
    document.addEventListener('keydown', onKey);

    show('ask');
    setTimeout(open, 1200);                                // beri jeda agar halaman terbaca dulu
})();
</script>
@endunless
