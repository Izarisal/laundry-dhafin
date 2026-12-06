{{--
  Aset visual bersama untuk halaman publik (landing, login, register).
  - Font: Bricolage Grotesque (judul) + Plus Jakarta Sans (isi)
  - Tailwind CSS v4 via CDN (tanpa build). Untuk produksi, ganti dengan @vite('resources/css/app.css')
    dan pindahkan blok @theme di bawah ke resources/css/app.css.
--}}
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,600;12..96,800&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>

<style type="text/tailwindcss">
    @theme {
        --font-display: 'Bricolage Grotesque', ui-sans-serif, system-ui, sans-serif;
        --font-sans: 'Plus Jakarta Sans', ui-sans-serif, system-ui, sans-serif;

        --color-brand: #0D7C7A;
        --color-brand-dark: #0A5E5C;
        --color-brand-light: #7DD3D0;
        --color-ink: #0B2E2D;
        --color-mint: #F4FBF9;
        --color-lemon: #FFD93D;
        --color-lilac: #E4DCFF;
        --color-peach: #FFE0CC;
        --color-sky: #D6F0FF;
        --color-blush: #FFD9E8;

        --shadow-hard: 4px 4px 0 0 #0B2E2D;
        --shadow-hard-sm: 2px 2px 0 0 #0B2E2D;
        --shadow-hard-lg: 7px 7px 0 0 #0B2E2D;
    }
</style>

<style>
    html { scroll-behavior: smooth; scroll-padding-top: 5rem; }
    body { font-family: 'Plus Jakarta Sans', ui-sans-serif, system-ui, sans-serif; color: #0B2E2D; }
    .dot-pattern {
        background-image: radial-gradient(#0D7C7A22 1.5px, transparent 1.5px);
        background-size: 22px 22px;
    }
    .dot-pattern-light {
        background-image: radial-gradient(#ffffff22 1.5px, transparent 1.5px);
        background-size: 22px 22px;
    }
    @keyframes lw-marquee { from { transform: translateX(0); } to { transform: translateX(-50%); } }
    .lw-marquee-track { display: flex; width: max-content; animation: lw-marquee 28s linear infinite; }
    @keyframes lw-float { 0%,100% { transform: translateY(0); } 50% { transform: translateY(-8px); } }
    .lw-float { animation: lw-float 4s ease-in-out infinite; }
    @media (prefers-reduced-motion: reduce) {
        .lw-marquee-track, .lw-float { animation: none; }
        html { scroll-behavior: auto; }
    }
    .btn-hard { transition: transform .12s ease, box-shadow .12s ease; }
    .btn-hard:hover { transform: translate(-2px, -2px); box-shadow: 6px 6px 0 0 #0B2E2D; }
    .btn-hard:active { transform: translate(2px, 2px); box-shadow: 0 0 0 0 #0B2E2D; }
</style>
