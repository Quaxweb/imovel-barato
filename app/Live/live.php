<?php

$liveReloadEnabled = require __DIR__ . '/settings.php';
$host = trim((string) parse_url('http://' . ($_SERVER['HTTP_HOST'] ?? ''), PHP_URL_HOST), '[]');
$remoteAddress = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
$documentRoot = (string) ($_SERVER['DOCUMENT_ROOT'] ?? '');
$localHosts = ['localhost', '127.0.0.1', '::1'];
$localInstall = true;

foreach (['public_html', 'www', 'public'] as $documentRootMarker) {
    if (stristr($documentRoot, $documentRootMarker) !== false) {
        $localInstall = false;
        break;
    }
}

if (
    $liveReloadEnabled !== true
    || !$localInstall
    || !in_array(strtolower($host), $localHosts, true)
    || !in_array($remoteAddress, ['127.0.0.1', '::1'], true)
) {
    http_response_code(404);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    header('Allow: GET');
    http_response_code(405);
    exit;
}

header('Content-Type: text/plain; charset=UTF-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

$root = dirname(dirname(__DIR__));
$patterns = [
    $root . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'css' . DIRECTORY_SEPARATOR . '*.css',
    $root . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'js' . DIRECTORY_SEPARATOR . '*.js',
    $root . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'Helpers' . DIRECTORY_SEPARATOR . '*.php',
];

$fingerprint = '';
$viewFiles = [];
$viewsPath = $root . DIRECTORY_SEPARATOR . 'views';
$viewIterator = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator($viewsPath, FilesystemIterator::SKIP_DOTS)
);

foreach ($viewIterator as $fileInfo) {
    if ($fileInfo->isFile() && strtolower($fileInfo->getExtension()) === 'php') {
        $viewFiles[] = $fileInfo->getPathname();
    }
}

sort($viewFiles, SORT_STRING);

foreach ($viewFiles as $file) {
    clearstatcache(true, $file);
    $stat = @stat($file);
    if ($stat === false) {
        error_log('Não foi possível verificar arquivo do watcher: ' . $file);
        continue;
    }

    $fingerprint .= $stat['mtime'] . $stat['size'];
}

foreach ($patterns as $pattern) {
    $files = glob($pattern);
    if (!$files) {
        continue;
    }

    sort($files, SORT_STRING);

    foreach ($files as $file) {
        clearstatcache(true, $file);
        $stat = @stat($file);
        if ($stat === false) {
            error_log('Não foi possível verificar arquivo do watcher: ' . $file);
            continue;
        }

        $fingerprint .= $stat['mtime'] . $stat['size'];
    }
}

echo $fingerprint;