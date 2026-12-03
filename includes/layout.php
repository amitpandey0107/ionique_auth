<?php
/**
 * Shared page shell. Usage:
 *   page_start('Title');  ...content...  page_end();
 */

function page_start(string $title, string $bodyClass = ''): void
{
    $app = e(config('app.name'));
    $t   = e($title);
    echo <<<HTML
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex">
  <title>{$t} · {$app}</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Space+Grotesk:wght@500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="{$bodyClass}">
  <div class="bg" aria-hidden="true">
    <span class="orb orb-1"></span><span class="orb orb-2"></span><span class="orb orb-3"></span>
    <span class="grid"></span>
  </div>
HTML;
}

function brand_mark(): string
{
    $app = e(config('app.name'));
    return <<<HTML
<a class="brand" href="index.php" aria-label="{$app} home">
  <span class="brand-logo" aria-hidden="true">
    <svg viewBox="0 0 32 32" width="28" height="28"><defs><linearGradient id="lg" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#38e1ff"/><stop offset="1" stop-color="#7c5cff"/></linearGradient></defs><circle cx="16" cy="16" r="13" fill="none" stroke="url(#lg)" stroke-width="2.5"/><circle cx="16" cy="16" r="5" fill="url(#lg)"/><circle cx="16" cy="3" r="2" fill="#38e1ff"/><circle cx="27.3" cy="22.5" r="2" fill="#7c5cff"/><circle cx="4.7" cy="22.5" r="2" fill="#5aa8ff"/></svg>
  </span>
  <span class="brand-name">{$app}</span>
</a>
HTML;
}

function page_end(): void
{
    $year = date('Y');
    $app  = e(config('app.name'));
    echo <<<HTML
  <footer class="site-footer">© {$year} {$app}. All rights reserved.</footer>
  <script src="assets/js/app.js" defer></script>
</body>
</html>
HTML;
}
