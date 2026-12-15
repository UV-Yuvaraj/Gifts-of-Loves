<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Gifts of Loves · Coming soon</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link href="https://fonts.bunny.net/css?family=fraunces:500,600|plus-jakarta-sans:400,600&display=swap" rel="stylesheet">
    <style>
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; font-family: 'Plus Jakarta Sans', sans-serif; color: #2a0d22;
            background: radial-gradient(900px 500px at 100% 0%, #fecdd3, transparent 60%), radial-gradient(700px 400px at 0% 100%, #fde6b0, transparent 60%), #fff5f6; }
        main { text-align: center; padding: 2rem; }
        img { width: 72px; filter: drop-shadow(0 10px 20px rgba(225,29,72,.35)); }
        h1 { font-family: Fraunces, serif; font-size: clamp(2.2rem, 6vw, 3.6rem); margin: 1rem 0 .4rem; letter-spacing: -.03em; }
        h1 em { color: #e11d48; font-weight: 500; }
        p { opacity: .7; margin: 0 0 2rem; }
        a { display: inline-block; padding: .8rem 1.4rem; border-radius: 999px; background: linear-gradient(135deg, #e11d48, #9f1239); color: #fff; text-decoration: none; font-weight: 600; box-shadow: 0 12px 24px -10px #e11d48; }
    </style>
</head>
<body>
<main>
    <img src="{{ asset('favicon.svg') }}" alt="">
    <h1>Gifts <em>of</em> Loves</h1>
    <p>Personalized gifts, handmade with love. Our shop is being wrapped. Opening soon ♥</p>
    <a href="{{ url('/admin') }}">Open the studio →</a>
</main>
</body>
</html>
