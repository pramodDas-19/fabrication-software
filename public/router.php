<?php
$uri = urldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
$publicDir = __DIR__;
$rootDir = dirname(__DIR__);

if ($uri !== '/' && file_exists($publicDir . $uri) && !is_dir($publicDir . $uri)) {
    return false;
}

if ($uri !== '/' && file_exists($rootDir . $uri) && !is_dir($rootDir . $uri)) {
    require $rootDir . $uri;
    exit;
}

return false;
