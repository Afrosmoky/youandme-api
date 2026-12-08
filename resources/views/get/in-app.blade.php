{{-- /get inside a social app's built-in browser (Instagram, Messenger...):
     one button that opens the store app. Self-contained on purpose, no fonts,
     images or scripts from anywhere: it must draw at once on a slow phone. --}}
@php
    $isIos = $platform === \App\Support\DevicePlatform::Ios;
@endphp
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex">
    <meta name="theme-color" content="#0E0E0E">
    <title>Pobierz Ja i Ty</title>
    <style>
        * { box-sizing: border-box; }
        html, body { margin: 0; height: 100%; }
        body {
            background: #0E0E0E; color: #F5EDE0;
            font-family: Georgia, 'Times New Roman', serif;
            display: flex; align-items: center; justify-content: center;
            padding: 32px 24px; text-align: center;
        }
        main { width: 100%; max-width: 380px; }
        .brand { color: #D4AF37; font-size: 34px; letter-spacing: 0.02em; margin: 0 0 8px; }
        .lead { color: #A89882; font-size: 17px; line-height: 1.5; margin: 0 0 36px; }
        .button {
            display: block; width: 100%; padding: 20px 24px;
            background: #D4AF37; color: #0E0E0E; border-radius: 4px;
            font-size: 20px; font-weight: bold; text-decoration: none;
        }
        .button:active { background: #6B0F1A; color: #F5EDE0; }
        .help { color: #A89882; font-size: 15px; line-height: 1.55; margin: 32px 0 0; }
        .help strong { color: #F5EDE0; font-weight: normal; }
    </style>
</head>
<body>
<main>
    <h1 class="brand">Ja&nbsp;i&nbsp;Ty</h1>
    <p class="lead">Aplikacja dla dwojga.</p>

    <a class="button" href="{{ $storeHref }}" data-store="{{ $isIos ? 'ios' : 'android' }}">
        {{ $isIos ? 'Pobierz z App Store' : 'Pobierz z Google Play' }}
    </a>

    <p class="help">
        Nie działa? Otwórz tę stronę w&nbsp;przeglądarce:
        @if ($isIos)
            stuknij <strong>⋯</strong> w&nbsp;rogu ekranu i&nbsp;wybierz <strong>Otwórz w&nbsp;Safari</strong>.
        @else
            stuknij <strong>⋮</strong> w&nbsp;rogu ekranu i&nbsp;wybierz <strong>Otwórz w&nbsp;Chrome</strong>.
        @endif
    </p>
</main>
</body>
</html>
