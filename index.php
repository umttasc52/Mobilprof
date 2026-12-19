<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <meta name="theme-color" content="#0b0b10">
  <meta name="description" content="MobilProf — Coming soon.">
  <title>MobilProf — Coming Soon</title>
  <style>
    :root {
      color-scheme: dark;
      --background: #0b0b10;
      --foreground: #f7f5ff;
      --muted: #aaa4bb;
      --accent: #8b6cff;
    }

    * { box-sizing: border-box; }

    html, body {
      width: 100%;
      min-height: 100%;
      margin: 0;
    }

    body {
      min-height: 100vh;
      min-height: 100svh;
      display: flex;
      align-items: center;
      justify-content: center;
      padding:
        max(24px, env(safe-area-inset-top))
        max(20px, env(safe-area-inset-right))
        max(24px, env(safe-area-inset-bottom))
        max(20px, env(safe-area-inset-left));
      overflow-x: hidden;
      background:
        radial-gradient(ellipse at 50% 45%, rgba(117, 75, 255, .18) 0%, transparent 52%),
        var(--background);
      color: var(--foreground);
      font-family: Inter, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
      -webkit-font-smoothing: antialiased;
      text-rendering: optimizeLegibility;
    }

    main {
      width: min(100%, 1100px);
      text-align: center;
      padding: 24px 12px;
    }

    h1 {
      margin: 0;
      font-size: clamp(2.8rem, 10vw, 8rem);
      line-height: 1.04;
      letter-spacing: -.075em;
      font-weight: 800;
      overflow-wrap: anywhere;
    }

    p {
      margin: clamp(16px, 3vw, 26px) 0 0;
      color: var(--muted);
      font-size: clamp(.78rem, 1.8vw, 1.15rem);
      font-weight: 650;
      letter-spacing: clamp(.2em, 1vw, .38em);
      line-height: 1.6;
      text-transform: uppercase;
    }

    .accent {
      width: clamp(42px, 6vw, 60px);
      height: 3px;
      margin: clamp(22px, 4vw, 32px) auto 0;
      border-radius: 999px;
      background: var(--accent);
      box-shadow: 0 0 24px rgba(139, 108, 255, .72);
    }

    @media (max-width: 480px) {
      main { padding-inline: 4px; }
      h1 { font-size: clamp(2.65rem, 12vw, 3.8rem); }
      p { letter-spacing: .2em; }
    }

    @media (min-width: 900px) {
      main { padding: 56px 32px; }
    }

    @media (prefers-reduced-motion: no-preference) {
      main { animation: appear .7s ease-out both; }
      @keyframes appear {
        from { opacity: 0; transform: translateY(10px); }
        to { opacity: 1; transform: translateY(0); }
      }
    }
  </style>
</head>
<body>
  <main>
    <h1>MobilProf</h1>
    <p>Coming Soon</p>
    <div class="accent" aria-hidden="true"></div>
  </main>
</body>
</html>