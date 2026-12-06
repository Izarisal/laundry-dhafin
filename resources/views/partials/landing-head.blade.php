{{--
  Aset visual landing page Dhafin Laundry (Royal Blue / Ice Blue / Amber).
  Sengaja terpisah dari partials/brand-head agar halaman login & register tidak berubah.
  Font: Sora (judul) + Figtree (isi). Tailwind v4 via CDN; untuk produksi pindahkan @theme ke resources/css/app.css.
  Leaflet.js + OpenStreetMap: tanpa API key.
--}}
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Figtree:wght@400;500;600;700&family=Sora:wght@600;700;800&display=swap" rel="stylesheet">
@unless ($noMap ?? false)
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
@endunless
<script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>

<style type="text/tailwindcss">
    @theme {
        --font-display: 'Sora', ui-sans-serif, system-ui, sans-serif;
        --font-sans: 'Figtree', ui-sans-serif, system-ui, sans-serif;

        --color-navy: #1E3A8A;
        --color-royal: #2563EB;
        --color-ice: #F0F7FF;
        --color-mist: #DBEAFE;
        --color-sun: #F59E0B;
        --color-sun-soft: #FEF3C7;
        --color-ink: #0F1B3D;

        --shadow-soft: 0 10px 30px -14px rgb(30 58 138 / .28);
        --shadow-lift: 0 22px 44px -18px rgb(30 58 138 / .38);
    }
</style>

<style>
    html { scroll-behavior: smooth; scroll-padding-top: 5rem; }
    body { font-family: 'Figtree', ui-sans-serif, system-ui, sans-serif; color: var(--color-ink); background: var(--color-ice); }
    :focus-visible { outline: 3px solid var(--color-royal); outline-offset: 2px; }

    .btn { display: inline-flex; align-items: center; justify-content: center; gap: .5rem; border-radius: 9999px; padding: .75rem 1.5rem; font-size: .875rem; font-weight: 700; transition: transform .18s ease, box-shadow .18s ease, background-color .18s ease; }
    .btn:hover { transform: translateY(-2px); }
    .btn-sun { background: var(--color-sun); color: var(--color-ink); box-shadow: 0 10px 24px -10px rgb(245 158 11 / .7); }
    .btn-sun:hover { background: #FBBF24; }
    .btn-navy { background: var(--color-navy); color: #fff; box-shadow: var(--shadow-soft); }
    .btn-navy:hover { background: var(--color-royal); }
    .btn-line { background: #fff; color: var(--color-navy); box-shadow: inset 0 0 0 1.5px rgb(30 58 138 / .25); }
    .btn-line:hover { box-shadow: inset 0 0 0 1.5px var(--color-royal); }
    .btn-glass { color: #fff; box-shadow: inset 0 0 0 1.5px rgb(255 255 255 / .45); }
    .btn-glass:hover { background: rgb(255 255 255 / .12); }

    .field { width: 100%; margin-top: .25rem; border-radius: .875rem; border: 1.5px solid #CBD5E1; background: #fff; padding: .65rem .9rem; font-size: .875rem; transition: border-color .15s, box-shadow .15s; }
    .field:focus { outline: none; border-color: var(--color-royal); box-shadow: 0 0 0 4px rgb(37 99 235 / .15); }

    /* Satu-satunya animasi dekoratif: air di dalam drum mesin cuci */
    @keyframes dl-wave { from { transform: translateX(0); } to { transform: translateX(-160px); } }
    .dl-wave { animation: dl-wave 5s linear infinite; }
    @media (prefers-reduced-motion: reduce) { .dl-wave { animation: none; } html { scroll-behavior: auto; } .btn:hover { transform: none; } }

    /* Peta: isolasi z-index Leaflet agar tidak menimpa navbar sticky */
    #peta { isolation: isolate; z-index: 0; }
    .leaflet-container { font-family: 'Figtree', ui-sans-serif, system-ui, sans-serif; }
    .dl-pin { background: none; border: 0; }
    .dl-legend { background: rgb(255 255 255 / .96); border-radius: .875rem; padding: .55rem .8rem; box-shadow: 0 6px 18px -6px rgb(30 58 138 / .35); font-size: .75rem; font-weight: 600; color: var(--color-ink); max-width: 15rem; line-height: 1.35; }
    .dl-legend i { display: inline-block; width: .85rem; height: .85rem; margin-right: .4rem; vertical-align: -2px; border-radius: 9999px; background: rgb(37 99 235 / .22); border: 2px solid var(--color-royal); }
</style>
