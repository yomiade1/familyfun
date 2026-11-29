<?php

/*
 * Router for PHP's built-in web server in the browser tests. It serves files
 * the way docker/nginx.conf does where the budget tests can tell: text is
 * gzipped, versioned files under /app/ may be kept by the browser, and
 * everything else goes to Laravel (also gzipped).
 *
 *   php -S 127.0.0.1:8123 -t public tests/Browser/router.php
 */
$public = realpath(__DIR__.'/../../public');
$uri = urldecode((string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
$gzip = str_contains($_SERVER['HTTP_ACCEPT_ENCODING'] ?? '', 'gzip');
$file = realpath($public.$uri);

// The security headers docker/nginx.conf sends: the same on every response
// (docker/headers-base.conf), and for static files their content security
// policy and framing rules: the classic games (/classic/) may be framed by
// this site, which the Play screen does (docker/headers-classic.conf);
// nothing else may (docker/headers.conf). Pages Laravel draws get theirs
// from App\Http\Middleware\SecurityHeaders, as in the Docker image.
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=(), usb=()');
$staticHeaders = function () use ($uri) {
    if (str_starts_with($uri, '/classic/')) {
        header('X-Frame-Options: SAMEORIGIN');
        header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline'; style-src 'self' 'unsafe-inline'; img-src 'self' data: blob:; font-src 'self' data:; media-src 'self' data: blob:; connect-src 'self'; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'self'");
    } else {
        header('X-Frame-Options: DENY');
        header("Content-Security-Policy: default-src 'self'; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'");
    }
};

if ($uri !== '/' && $file !== false && is_file($file) && str_starts_with($file, $public.DIRECTORY_SEPARATOR)) {
    $types = [
        'html' => 'text/html; charset=utf-8', 'css' => 'text/css', 'js' => 'text/javascript',
        'json' => 'application/json', 'svg' => 'image/svg+xml', 'txt' => 'text/plain',
        'woff2' => 'font/woff2', 'ttf' => 'font/ttf', 'ico' => 'image/x-icon', 'png' => 'image/png',
    ];
    $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
    if (! isset($types[$ext]) || str_ends_with($file, '.php')) {
        return false;
    }
    $staticHeaders();
    $modified = gmdate('D, d M Y H:i:s', filemtime($file)).' GMT';
    header('Content-Type: '.$types[$ext]);
    header('Last-Modified: '.$modified);
    if (str_starts_with($uri, '/app/')) {
        header('Cache-Control: public, max-age=31536000, immutable');
    }
    if ($uri === '/sw.js') {
        header('Cache-Control: no-cache');
    }
    if (($_SERVER['HTTP_IF_MODIFIED_SINCE'] ?? '') === $modified) {
        http_response_code(304);

        return true;
    }
    $body = file_get_contents($file);
    if ($gzip && in_array($ext, ['html', 'css', 'js', 'json', 'svg', 'txt', 'ttf'], true)) {
        header('Content-Encoding: gzip');
        header('Vary: Accept-Encoding');
        $body = gzencode($body, 6);
    }
    header('Content-Length: '.strlen($body));
    echo $body;

    return true;
}

if ($gzip) {
    ob_start('ob_gzhandler');
}
$_SERVER['SCRIPT_FILENAME'] = $public.'/index.php';
chdir($public);
require $public.'/index.php';
