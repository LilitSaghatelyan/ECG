<?php
function renderHeader(string $title, string $activePage = 'index', string $pageClass = ''): void
{
    $navItems = [
        'index' => ['href' => 'index.php', 'label' => 'Գլխավոր'],
        'analyses' => ['href' => 'analyses.php', 'label' => 'Անալիզներ'],
    ];

    $faviconPath = 'assets/img/favicon.png';

    $faviconSvg = <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64">
  <defs>
    <linearGradient id="g" x1="0" x2="1" y1="0" y2="1">
      <stop offset="0%" stop-color="#06b6d4"/>
      <stop offset="100%" stop-color="#8b5cf6"/>
    </linearGradient>
  </defs>
  <rect x="4" y="4" width="56" height="56" rx="14" fill="#ffffff"/>
  <rect x="4.5" y="4.5" width="55" height="55" rx="13.5" fill="none" stroke="#dbeafe"/>
  <path d="M10 34h10l5-10 7 20 6-15 4 10h12" fill="none" stroke="url(#g)" stroke-width="5" stroke-linecap="round" stroke-linejoin="round"/>
  <circle cx="49" cy="17" r="4" fill="#22c55e"/>
</svg>
SVG;

    $faviconFallback = 'data:image/svg+xml;base64,' . base64_encode($faviconSvg);
    $faviconHref = file_exists(__DIR__ . '/../' . $faviconPath) ? $faviconPath : $faviconFallback;
?>
<!DOCTYPE html>
<html lang="hy">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($title) ?></title>

    <link rel="icon" type="image/png" href="<?= htmlspecialchars($faviconHref) ?>">
    <link rel="shortcut icon" href="<?= htmlspecialchars($faviconHref) ?>">
    <link rel="apple-touch-icon" href="<?= htmlspecialchars($faviconHref) ?>">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css?v=61">
</head>
<body class="<?= htmlspecialchars($pageClass) ?>">
    <div class="page-shell">
        <div class="container">
            <header class="topbar">
                <a class="brand" href="index.php">
                    <div class="brand-logo">ECG</div>
                    <div class="brand-text">
                        <h1>ECG Dashboard</h1>
                        <p>Թվային ազդանշանի վերլուծություն</p>
                    </div>
                </a>

                <nav class="nav">
                    <?php foreach ($navItems as $key => $item): ?>
                        <a class="nav-link <?= $activePage === $key ? 'active' : '' ?>" href="<?= htmlspecialchars($item['href']) ?>">
                            <?= htmlspecialchars($item['label']) ?>
                        </a>
                    <?php endforeach; ?>
                </nav>
            </header>
<?php
}

function renderFooter(): void
{
?>
        </div>
    </div>
</body>
</html>
<?php
}