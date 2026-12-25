<?php
$manifestPath = __DIR__ . '/build/manifest.json';
$manifest = file_exists($manifestPath) ? json_decode(file_get_contents($manifestPath), true) : [];

// Collect all CSS files emitted in manifest (including style.css when cssCodeSplit is false)
$cssFiles = [];
foreach ($manifest as $entry) {
    if (!empty($entry['file']) && str_ends_with($entry['file'], '.css')) {
        $cssFiles[$entry['file']] = true;
    }
    foreach (($entry['css'] ?? []) as $c) {
        $cssFiles[$c] = true;
    }
}

$appEntry = $manifest['resources/js/app.js'] ?? [];
$appJs = $appEntry['file'] ?? '';
$preloadChunks = [];
foreach (($appEntry['imports'] ?? []) as $impKey) {
    if (!empty($manifest[$impKey]['file'])) {
        $preloadChunks[] = $manifest[$impKey]['file'];
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="#065f46">
    <meta name="description" content="AksiKita — Platform Kolaborasi Relawan, Manajemen Shift & E-Sertifikat Terverifikasi">
    <title>AksiKita — Platform Kolaborasi Relawan Indonesia</title>
    <link rel="preload" as="image" href="images/hero-1.webp">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">
    <?php foreach (array_keys($cssFiles) as $cssFile): ?>
    <link rel="stylesheet" href="build/<?= htmlspecialchars($cssFile, ENT_QUOTES, 'UTF-8') ?>">
    <?php endforeach; ?>
    <?php foreach ($preloadChunks as $chunkFile): ?>
    <link rel="modulepreload" href="build/<?= htmlspecialchars($chunkFile, ENT_QUOTES, 'UTF-8') ?>">
    <?php endforeach; ?>
</head>
<body>
    <div id="app"></div>
    <?php if ($appJs): ?>
    <script type="module" src="build/<?= htmlspecialchars($appJs, ENT_QUOTES, 'UTF-8') ?>"></script>
    <?php endif; ?>
</body>
</html>
