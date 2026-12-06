{{--
  Lonceng notifikasi di navbar portal pelanggan.
  - Badge = jumlah belum dibaca; dropdown = 10 update terbaru.
  - Polling tiap 15 detik ke route('portal.notifikasi').
  - Bila izin browser 'granted', notifikasi baru juga ditampilkan sebagai Browser Push Notification.
--}}
@php $belumDibaca = auth()->user()->notifikasi()->belumDibaca()->count(); @endphp
<div id="bell" class="relative">
    <button type="button" id="bellBtn" aria-haspopup="true" aria-expanded="false" aria-controls="bellPanel"
        class="relative grid h-10 w-10 place-items-center rounded-full bg-mist text-navy transition hover:bg-royal hover:text-white">
        <span class="sr-only">Notifikasi, <span id="bellSr">{{ $belumDibaca }}</span> belum dibaca</span>
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/></svg>
        <span id="bellBadge" class="absolute -right-1 -top-1 min-w-5 rounded-full bg-sun px-1.5 text-center text-[11px] font-bold leading-5 text-ink ring-2 ring-white {{ $belumDibaca ? '' : 'hidden' }}" aria-hidden="true">{{ $belumDibaca > 9 ? '9+' : $belumDibaca }}</span>
    </button>

    <div id="bellPanel" hidden class="fixed inset-x-3 top-16 z-50 overflow-hidden rounded-2xl bg-white shadow-lift ring-1 ring-navy/10 sm:absolute sm:inset-x-auto sm:right-0 sm:top-12 sm:w-96">
        <div class="flex items-center justify-between border-b border-navy/10 px-4 py-3">
            <h2 class="font-display text-sm font-bold text-navy">Update cucian</h2>
            <button type="button" id="bellAll" class="rounded-full px-2.5 py-1 text-xs font-bold text-royal hover:bg-mist">Tandai semua dibaca</button>
        </div>
        <ul id="bellList" class="max-h-96 divide-y divide-navy/5 overflow-y-auto" aria-live="polite">
            <li class="px-4 py-8 text-center text-sm text-ink/60">Memuat...</li>
        </ul>
        <div id="bellPerm" hidden class="border-t border-navy/10 bg-sun-soft px-4 py-2.5 text-xs text-ink/80">
            Notifikasi browser belum aktif. <button type="button" id="bellEnable" class="font-bold text-navy underline">Aktifkan</button>
        </div>
    </div>
</div>

<script>
(function () {
    const URL_LIST = @json(route('portal.notifikasi'));
    const URL_ALL  = @json(route('portal.notifikasi.baca-semua'));
    const URL_ONE  = id => @json(url('pelanggan/notifikasi')) + '/' + id + '/baca';
    const URL_TAB  = @json(route('portal.dashboard', ['tab' => 'status']));
    const CSRF = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const LAST_KEY = 'dl_notif_last';              // id notifikasi terakhir yang sudah dimunculkan sebagai push

    const $ = id => document.getElementById(id);
    const btn = $('bellBtn'), panel = $('bellPanel'), list = $('bellList'), badge = $('bellBadge');

    const lastSeen = () => { try { const v = localStorage.getItem(LAST_KEY); return v === null ? null : parseInt(v, 10); } catch (e) { return null; } };
    const setLast = n => { try { localStorage.setItem(LAST_KEY, String(n)); } catch (e) {} };
    const post = url => fetch(url, { method: 'POST', credentials: 'same-origin', headers: { 'X-CSRF-TOKEN': CSRF, 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' } });

    function setBadge(n) {
        badge.textContent = n > 9 ? '9+' : n;
        badge.classList.toggle('hidden', n < 1);
        $('bellSr').textContent = n;
    }

    function render(items) {
        list.replaceChildren();
        if (!items.length) {
            const li = document.createElement('li');
            li.className = 'px-4 py-8 text-center text-sm text-ink/60';
            li.textContent = 'Belum ada update. Kami akan mengabari saat status cucianmu berubah.';
            list.appendChild(li);
            return;
        }
        items.forEach(n => {
            const li = document.createElement('li');
            const a = document.createElement('a');
            a.href = URL_TAB;
            a.className = 'flex gap-3 px-4 py-3 transition hover:bg-ice ' + (n.is_read ? '' : 'bg-mist/50');
            a.addEventListener('click', () => { if (!n.is_read) post(URL_ONE(n.id)); });

            const dot = document.createElement('span');
            dot.className = 'mt-1.5 h-2 w-2 shrink-0 rounded-full ' + (n.is_read ? 'bg-transparent' : 'bg-royal');
            const box = document.createElement('span');
            box.className = 'min-w-0';
            const t = document.createElement('span');
            t.className = 'block text-sm font-bold text-navy';
            t.textContent = n.judul;
            const p = document.createElement('span');
            p.className = 'block text-xs text-ink/70';
            p.textContent = n.pesan;
            const w = document.createElement('span');
            w.className = 'mt-0.5 block text-[11px] text-ink/50';
            w.textContent = n.waktu;
            box.append(t, p, w);
            a.append(dot, box);
            li.appendChild(a);
            list.appendChild(li);
        });
    }

    // Browser Push Notification untuk update yang belum pernah dimunculkan di browser ini.
    function push(items) {
        if (!items.length) return;
        const maxId = Math.max(...items.map(n => n.id));
        const last = lastSeen();
        if (last === null) { setLast(maxId); return; }          // kunjungan pertama: jangan banjiri notifikasi lama
        const baru = items.filter(n => n.id > last && !n.is_read).sort((a, b) => a.id - b.id);
        if (maxId > last) setLast(maxId);
        if (!('Notification' in window) || Notification.permission !== 'granted') return;
        baru.slice(-3).forEach(n => {
            try {
                const x = new Notification(n.judul, { body: n.pesan, tag: 'dl-' + n.id, icon: '/assets-admin/img/favicon/android-chrome-192x192.png' });
                x.onclick = () => { window.focus(); location.href = URL_TAB; x.close(); };
            } catch (e) {}
        });
    }

    async function muat() {
        try {
            const r = await fetch(URL_LIST, { credentials: 'same-origin', headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
            if (r.redirected || r.status === 401 || r.status === 419) return;
            if (!r.ok) return;
            const d = await r.json();
            setBadge(d.unread);
            render(d.items);
            push(d.items);
        } catch (e) { /* jaringan putus: coba lagi di siklus berikut */ }
    }

    function toggle(open) {
        panel.hidden = !open;
        btn.setAttribute('aria-expanded', open);
        if (open) {
            const perm = 'Notification' in window && Notification.permission === 'default';
            $('bellPerm').hidden = !perm;
        }
    }
    btn.addEventListener('click', e => { e.stopPropagation(); toggle(panel.hidden); });
    document.addEventListener('click', e => { if (!panel.hidden && !$('bell').contains(e.target)) toggle(false); });
    document.addEventListener('keydown', e => { if (e.key === 'Escape' && !panel.hidden) { toggle(false); btn.focus(); } });

    $('bellAll').addEventListener('click', async () => { await post(URL_ALL); muat(); });
    $('bellEnable').addEventListener('click', async () => {
        try { await Notification.requestPermission(); localStorage.setItem('dl_notif_pref', Notification.permission === 'granted' ? 'granted' : 'later'); } catch (e) {}
        toggle(false); muat();
    });

    muat();
    setInterval(() => { if (!document.hidden) muat(); }, 15000);
    document.addEventListener('visibilitychange', () => { if (!document.hidden) muat(); });
})();
</script>
