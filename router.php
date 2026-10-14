<?php
$uri = urldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
$rootDir = __DIR__;

// Helper to get mime type for static files served outside public
function get_mime_type($filePath) {
    $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
    $mimeTypes = [
        'css'   => 'text/css',
        'js'    => 'application/javascript',
        'json'  => 'application/json',
        'png'   => 'image/png',
        'jpg'   => 'image/jpeg',
        'jpeg'  => 'image/jpeg',
        'gif'   => 'image/gif',
        'svg'   => 'image/svg+xml',
        'ico'   => 'image/x-icon',
        'woff'  => 'font/woff',
        'woff2' => 'font/woff2',
        'ttf'   => 'font/ttf',
    ];
    return $mimeTypes[$ext] ?? (function_exists('mime_content_type') ? mime_content_type($filePath) : 'application/octet-stream');
}

// 1. Root index / login / logout routing
if ($uri === '/' || $uri === '/index.php') {
    require $rootDir . '/public/index.php';
    exit;
}

if ($uri === '/login.php') {
    require $rootDir . '/public/login.php';
    exit;
}

if ($uri === '/logout.php') {
    require $rootDir . '/public/logout.php';
    exit;
}

// 2. Direct PHP/static file check in root directory (e.g. /src/views/inventory/inventory.php)
$targetRootFile = $rootDir . str_replace('/', DIRECTORY_SEPARATOR, $uri);

// Block direct downloading of sensitive files (.db, .sqlite, .sql, .env, etc.)
$blockedExtensions = ['db', 'sqlite', 'sqlite3', 'sql', 'env', 'git', 'md'];
$ext = strtolower(pathinfo($targetRootFile, PATHINFO_EXTENSION));
if (in_array($ext, $blockedExtensions, true) || basename($targetRootFile) === 'mysql_credentials.php') {
    http_response_code(403);
    echo "403 Forbidden: Access denied to protected file.";
    exit;
}

if ($uri !== '/' && file_exists($targetRootFile) && is_file($targetRootFile)) {
    if (pathinfo($targetRootFile, PATHINFO_EXTENSION) === 'php') {
        require $targetRootFile;
        exit;
    }
    header('Content-Type: ' . get_mime_type($targetRootFile));
    readfile($targetRootFile);
    exit;
}

// 3. Direct PHP/static file check in public directory (e.g. /api/purchase_data.php)
$targetPublicFile = $rootDir . '/public' . $uri;
if ($uri !== '/' && file_exists($targetPublicFile) && is_file($targetPublicFile)) {
    if (pathinfo($targetPublicFile, PATHINFO_EXTENSION) === 'php') {
        require $targetPublicFile;
        exit;
    }
    return false;
}

// 4. Short PHP path resolution (e.g. /inventory.php -> /src/views/inventory/inventory.php)
$baseName = basename($uri);
if (pathinfo($baseName, PATHINFO_EXTENSION) === 'php') {
    $matches = glob($rootDir . '/src/views/*/' . $baseName);
    if (!empty($matches) && file_exists($matches[0])) {
        require $matches[0];
        exit;
    }
}

// 5. Fallback to public index
if (file_exists($rootDir . '/public/index.php')) {
    require $rootDir . '/public/index.php';
    exit;
}

return false;
