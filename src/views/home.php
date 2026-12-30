<?php
defined('MOBILPROF_ROOT') || exit;

$pageTitle = 'Coming Soon — MobilProf';
$pageDescription = 'MobilProf is coming soon.';
$pageCanonical = MOBILPROF_BASE_URL . '/';
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#080b12">
  <title>Coming Soon — MobilProf</title>
  <style>
    * { box-sizing: border-box; }
    html, body { min-height: 100%; margin: 0; }
    body {
      min-height: 100vh;
      display: grid;
      place-items: center;
      overflow: hidden;
      background: #080b12;
      color: #f4f6fb;
      font-family: Inter, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
    }
    main { padding: 24px; text-align: center; }
    h1 {
      margin: 0;
      font-size: clamp(2.8rem, 10vw, 6.5rem);
      line-height: 1;
      font-weight: 750;
      letter-spacing: -0.065em;
    }
    p {
      margin: 22px 0 0;
      color: #8d97aa;
      font-size: .82rem;
      letter-spacing: .28em;
      text-transform: uppercase;
    }
    .mark {
      width: 7px;
      height: 7px;
      display: inline-block;
      margin: 0 0 5px 8px;
      border-radius: 50%;
      background: #8b9cff;
      box-shadow: 0 0 18px #8b9cff;
    }
  </style>
</head>
<body>
  <main>
    <h1>Coming Soon<span class="mark" aria-hidden="true"></span></h1>
    <p>MobilProf</p>
  </main>
</body>
</html>
