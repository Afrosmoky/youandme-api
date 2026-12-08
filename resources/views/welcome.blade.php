<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ja i Ty — aplikacja dla dwojga</title>
    <meta name="description" content="Codzienne pytanie, rytuał tygodnia i wspólne wspomnienia. Ja i Ty — aplikacja mobilna dla par, w App Store i Google Play.">
    <link rel="canonical" href="https://jaity.app/">
    @include('partials.og-meta')
    <meta name="theme-color" content="#0E0E0E">
    <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'%3E%3Ctext y='0.9em' font-size='90' fill='%23D4AF37'%3E%26hearts%3B%3C/text%3E%3C/svg%3E">
    <link rel="apple-touch-icon" href="/apple-touch-icon.png">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Belleza&family=Alegreya:ital,wght@0,400;0,500;0,700;1,400&display=swap" rel="stylesheet">

    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        ink: '#0E0E0E',
                        inkSoft: '#161313',
                        wineDeep: '#1A1212',
                        wine: '#6B0F1A',
                        gold: '#D4AF37',
                        goldLight: '#E8C56C',
                        cream: '#F5EDE0',
                        sand: '#A89882'
                    },
                    fontFamily: {
                        headline: ['Belleza', 'sans-serif'],
                        body: ['Alegreya', 'serif']
                    }
                }
            }
        }
    </script>

    <style>
        html { scroll-behavior: smooth; }
        body { background-color: #0E0E0E; }
        ::selection { background: #D4AF37; color: #0E0E0E; }

        .gold-glow {
            text-shadow: 0 0 18px rgba(212, 175, 55, 0.45), 0 0 50px rgba(212, 175, 55, 0.18);
            animation: glowPulse 4s ease-in-out infinite alternate;
        }
        @keyframes glowPulse {
            from { text-shadow: 0 0 14px rgba(212,175,55,0.35), 0 0 40px rgba(212,175,55,0.12); }
            to   { text-shadow: 0 0 22px rgba(212,175,55,0.55), 0 0 60px rgba(212,175,55,0.22); }
        }

        .reveal {
            opacity: 0;
            transform: translateY(26px);
            transition: opacity 0.9s ease, transform 0.9s ease;
        }
        .reveal.visible { opacity: 1; transform: translateY(0); }
        .reveal-d1 { transition-delay: 0.15s; }
        .reveal-d2 { transition-delay: 0.3s; }
        .reveal-d3 { transition-delay: 0.45s; }

        @media (prefers-reduced-motion: reduce) {
            .reveal { opacity: 1; transform: none; transition: none; }
            .gold-glow { animation: none; }
            html { scroll-behavior: auto; }
        }

        .corner { position: absolute; width: 56px; height: 56px; border-color: rgba(212,175,55,0.35); }
        .corner-tl { top: 1.5rem; left: 1.5rem; border-top: 1px solid; border-left: 1px solid; border-color: inherit; }
        .corner-tr { top: 1.5rem; right: 1.5rem; border-top: 1px solid; border-right: 1px solid; border-color: inherit; }
        .corner-bl { bottom: 1.5rem; left: 1.5rem; border-bottom: 1px solid; border-left: 1px solid; border-color: inherit; }
        .corner-br { bottom: 1.5rem; right: 1.5rem; border-bottom: 1px solid; border-right: 1px solid; border-color: inherit; }

        .hero-radial {
            background: radial-gradient(ellipse 70% 50% at 50% 42%, rgba(212,175,55,0.07), transparent 70%);
        }

    </style>
</head>
<body class="font-body text-cream antialiased overflow-x-hidden">

<!-- ===== HERO ===== -->
<header class="relative min-h-screen flex flex-col hero-radial">
    <span class="corner corner-tl" aria-hidden="true"></span>
    <span class="corner corner-tr" aria-hidden="true"></span>
    <span class="corner corner-bl" aria-hidden="true"></span>
    <span class="corner corner-br" aria-hidden="true"></span>

    <nav class="flex items-center justify-between px-8 sm:px-14 pt-10">
        <span class="font-headline text-2xl tracking-wide text-gold">Ja&nbsp;i&nbsp;Ty</span>
        <a href="#pobierz" class="hidden sm:inline-block text-sm text-sand hover:text-goldLight transition-colors tracking-wider uppercase">Pobierz aplikację</a>
    </nav>

    <div class="flex-1 flex flex-col items-center justify-center text-center px-6 pb-16">
        <p class="reveal text-sand tracking-[0.3em] uppercase text-xs sm:text-sm mb-7">Aplikacja dla dwojga</p>

        <h1 class="reveal reveal-d1 font-headline gold-glow text-gold leading-tight text-4xl sm:text-6xl lg:text-7xl max-w-4xl">
            Są pytania, których sobie nie&nbsp;zadajecie.<br>
            <span class="italic font-body text-cream text-3xl sm:text-5xl lg:text-6xl">Jeszcze.</span>
        </h1>

        <p class="reveal reveal-d2 mt-8 max-w-2xl text-lg sm:text-[22px] leading-relaxed text-cream/85">
            Ja i Ty podsuwa wam codziennie jedno pytanie i&nbsp;jeden pretekst do prawdziwej rozmowy —
            zanim wieczór zamieni się w&nbsp;scrollowanie osobno.
        </p>

        <div class="reveal reveal-d3 mt-12 flex flex-col items-center gap-4">
            <a href="#pobierz"
               class="inline-block bg-gold text-ink font-body font-bold text-lg px-10 py-4 rounded-sm tracking-wide
                  transition-all duration-300 hover:bg-goldLight hover:shadow-[0_0_30px_rgba(212,175,55,0.35)]
                  active:bg-wine active:text-cream">
                Pobierzcie aplikację
            </a>
        </div>
    </div>

    <a href="#czym-jest" aria-label="Przewiń niżej" class="absolute bottom-8 left-1/2 -translate-x-1/2 text-gold/60 hover:text-gold transition-colors">
        <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6 animate-bounce" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5" />
        </svg>
    </a>
</header>

<!-- ===== CZYM JEST ===== -->
<section id="czym-jest" class="py-12 sm:py-16 px-6">
    <div class="max-w-5xl mx-auto">
        <h2 class="reveal font-headline text-gold text-3xl sm:text-[40px] text-center mb-4">Mały rytuał. Codziennie.</h2>
        <p class="reveal reveal-d1 text-center text-sand max-w-2xl mx-auto mb-16 text-lg">
            Trzy proste rzeczy, które robicie razem — w aplikacji zaprojektowanej tylko dla was dwojga.
        </p>

        <div class="grid sm:grid-cols-3 gap-6">
            <div class="reveal bg-inkSoft border border-gold/15 rounded-sm p-8 text-center transition-all duration-300 hover:border-gold/40 hover:-translate-y-1">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-10 h-10 mx-auto text-gold mb-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M8.625 12a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H8.25m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H12m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0h-.375M21 12c0 4.556-4.03 8.25-9 8.25a9.764 9.764 0 01-2.555-.337A5.972 5.972 0 015.41 20.97a5.969 5.969 0 01-.474-.065 4.48 4.48 0 00.978-2.025c.09-.457-.133-.901-.467-1.226C3.93 16.178 3 14.189 3 12c0-4.556 4.03-8.25 9-8.25s9 3.694 9 8.25z" />
                </svg>
                <h3 class="font-headline text-cream text-xl mb-3">Codzienna karta dnia</h3>
                <p class="text-sand text-[17px] leading-relaxed">Jedno pytanie dziennie, które otwiera rozmowy, na które zwykle „nie ma czasu".</p>
            </div>

            <div class="reveal reveal-d1 bg-inkSoft border border-gold/15 rounded-sm p-8 text-center transition-all duration-300 hover:border-gold/40 hover:-translate-y-1">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-10 h-10 mx-auto text-gold mb-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5m-9-6h.008v.008H12v-.008zM12 15h.008v.008H12V15zm0 2.25h.008v.008H12v-.008zM9.75 15h.008v.008H9.75V15zm0 2.25h.008v.008H9.75v-.008zM7.5 15h.008v.008H7.5V15zm0 2.25h.008v.008H7.5v-.008zm6.75-4.5h.008v.008h-.008v-.008zm0 2.25h.008v.008h-.008V15zm0 2.25h.008v.008h-.008v-.008zm2.25-4.5h.008v.008H16.5v-.008zm0 2.25h.008v.008H16.5V15z" />
                </svg>
                <h3 class="font-headline text-cream text-xl mb-3">Rytuał tygodnia</h3>
                <p class="text-sand text-[17px] leading-relaxed">Co tydzień jedno wspólne wyzwanie — mały rytuał, który zostaje z wami na dłużej.</p>
            </div>

            <div class="reveal reveal-d2 bg-inkSoft border border-gold/15 rounded-sm p-8 text-center transition-all duration-300 hover:border-gold/40 hover:-translate-y-1">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-10 h-10 mx-auto text-gold mb-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12z" />
                </svg>
                <h3 class="font-headline text-cream text-xl mb-3">Wasze wspomnienia</h3>
                <p class="text-sand text-[17px] leading-relaxed">Odpowiedzi i chwile zapisują się na waszej wspólnej osi — prywatnej kronice was dwojga.</p>
            </div>
        </div>
    </div>
</section>

<!-- ===== POBIERZ ===== -->
{{-- Target of the QR redirect (/get) for desktops and for phones whose store
     listing is not live yet. Each store button appears once its STORE_URL_* is
     set (config/store.php), the same per-platform switch the redirect uses. --}}
@php
    $iosUrl = config('store.ios_url');
    $androidUrl = config('store.android_url');
    $hasIos = is_string($iosUrl) && $iosUrl !== '';
    $hasAndroid = is_string($androidUrl) && $androidUrl !== '';
@endphp
<section id="pobierz" class="py-12 sm:py-16 px-6 border-t border-gold/10">
    <div class="max-w-3xl mx-auto text-center">
        @if ($hasIos && $hasAndroid)
            <h2 class="reveal font-headline text-gold text-3xl sm:text-[40px] mb-4">Pobierzcie Ja&nbsp;i&nbsp;Ty</h2>
            <p class="reveal reveal-d1 text-sand max-w-2xl mx-auto mb-10 text-lg">
                Aplikacja jest w&nbsp;App Store i&nbsp;Google Play. Wystarczy jeden telefon i&nbsp;jedno konto dla Was dwojga.
            </p>
        @else
            <h2 class="reveal font-headline text-gold text-3xl sm:text-[40px] mb-4">Ja&nbsp;i&nbsp;Ty jest już prawie gotowe</h2>
            <p class="reveal reveal-d1 text-sand max-w-2xl mx-auto mb-10 text-lg">
                Wkrótce w&nbsp;App Store i&nbsp;Google Play.
            </p>
        @endif

        <div class="reveal reveal-d2 flex flex-col sm:flex-row items-center justify-center gap-4">
            {{-- Official store badges, unaltered (both stores' guidelines forbid
                 restyling them); same height side by side. --}}
            @if ($hasIos)
                <a href="{{ $iosUrl }}" rel="noopener" data-store="ios"
                   class="inline-block transition-opacity duration-300 hover:opacity-85">
                    <img src="/images/badges/app-store-pl.svg" alt="Pobierz w App Store" class="h-[54px] w-auto" width="162" height="54">
                </a>
            @endif
            @if ($hasAndroid)
                <a href="{{ $androidUrl }}" rel="noopener" data-store="android"
                   class="inline-block transition-opacity duration-300 hover:opacity-85">
                    <img src="/images/badges/google-play-pl.png" alt="Pobierz z Google Play" class="h-[54px] w-auto" width="183" height="54">
                </a>
            @endif
        </div>
    </div>
</section>

<!-- ===== STOPKA ===== -->
<footer class="py-7 px-6 border-t border-gold/10 bg-gradient-to-b from-ink to-wineDeep">
    <div class="max-w-4xl mx-auto flex flex-col items-center gap-6 text-center">
        <span class="font-headline text-2xl text-gold">Ja&nbsp;i&nbsp;Ty</span>

        <div class="flex items-center gap-8">
            {{-- TODO: Instagram and TikTok come back here with the real profile addresses. --}}
            <a href="mailto:kontakt@jaity.app" class="text-sand hover:text-goldLight transition-colors text-sm tracking-wider uppercase">kontakt@jaity.app</a>
        </div>

        <p class="text-sand/40 text-xs">© <span id="year">2026</span> Ja i Ty. Wszystkie prawa zastrzeżone.</p>
    </div>
</footer>

<script>
    // --- Fade-in na scroll ---
    const observer = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (entry.isIntersecting) {
                entry.target.classList.add('visible');
                observer.unobserve(entry.target);
            }
        });
    }, { threshold: 0.15 });
    document.querySelectorAll('.reveal').forEach((el) => observer.observe(el));

    document.getElementById('year').textContent = new Date().getFullYear();
</script>
</body>
</html>
