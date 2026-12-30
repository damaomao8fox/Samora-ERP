<?php
$expected = '127.0.0.1:'.($_SERVER['SERVER_PORT'] ?? '');
if (($_SERVER['HTTP_HOST'] ?? '') !== $expected) {
    http_response_code(403); exit('Invalid local Host');
}
$uri = rawurldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
if (strpos($uri, "\0") !== false || strpos($uri, '\\') !== false || preg_match('~(?:^|/)\.\.?(/|$)~', $uri)) {
    http_response_code(400); exit('Invalid path');
}
if ($uri !== '/' && $uri !== '/index.php') {
    $basename = basename($uri);
    if ($basename[0] === '.' || preg_match('/\.(?:php[0-9]*|phtml|phar|cgi|asp|aspx)$/i', $basename)) {
        http_response_code(403); exit('Not a public asset');
    }
    $within = static function ($path, $base) {
        return $base !== false && strncasecmp($path, $base.DIRECTORY_SEPARATOR, strlen($base)+1) === 0;
    };
    // On Windows the persistent storage is separate from the installed application.
    // Serve only data explicitly saved on Laravel's public disk, without symlinks.
    // Inline SVG is allowed only for this immutable, bundled product mark.
    // Uploaded files are deliberately not consulted for this exact URL.
    if ($uri === '/storage/samora-erp.svg') {
        $logo = __DIR__.'/storage/app/public/samora-erp.svg';
        if (!is_file($logo)) { http_response_code(404); exit('Not found'); }
        header('Content-Type: image/svg+xml');
        header('X-Content-Type-Options: nosniff');
        header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; sandbox");
        header('Content-Length: '.filesize($logo));
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'HEAD') readfile($logo);
        return true;
    }
    if (stripos($uri, '/storage/') === 0) {
        $base = realpath(getenv('LARAVEL_STORAGE_PATH').'/app/public');
        $target = $base !== false ? realpath($base.'/'.substr($uri, 9)) : false;
        if ($target === false || !$within($target, $base) || !is_file($target)) {
            http_response_code(404); exit('Not found');
        }
        // Document files must go through the gated Laravel preview endpoint,
        // never through the public storage shortcut (even with the module on).
        $documents = realpath($base.'/documentFile');
        if ($documents !== false && $within($target, $documents)) {
            http_response_code(404); exit('Not found');
        }
        $type = (new finfo(FILEINFO_MIME_TYPE))->file($target) ?: 'application/octet-stream';
        header('X-Content-Type-Options: nosniff');
        $inline = in_array($type, ['image/png','image/jpeg','image/webp','image/gif','image/bmp','application/pdf'], true);
        header('Content-Type: '.($inline ? $type : 'application/octet-stream'));
        if (!$inline) header("Content-Disposition: attachment; filename*=UTF-8''".rawurlencode(basename($target)));
        header('Content-Length: '.filesize($target));
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'HEAD') readfile($target);
        return true;
    }
    $target = realpath(__DIR__.'/public'.$uri);
    if ($target !== false && is_file($target)) {
        if (!$within($target, realpath(__DIR__.'/public'))) { http_response_code(403); exit('Not a public asset'); }
        return false;
    }
}
require __DIR__.'/public/index.php';
