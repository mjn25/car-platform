<?php

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Http\Request;

// Router script of PHP's built-in server for the concurrency tests
// (tests/Concurrency). It does exactly what public/index.php does, with ONE
// difference: the root of the public_media disk is pointed at a temporary
// directory (CONCURRENCY_MEDIA_ROOT) that the test process and the server
// workers share, so the pictures never land in public/media.
//
// Used only as:  php -S 127.0.0.1:<port> -t public tests/Concurrency/server.php

$root = dirname(__DIR__, 2);
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

if ($path !== '/' && is_file($root.'/public'.$path)) {
    return false; // a real static file: let the server deliver it
}

$mediaRoot = getenv('CONCURRENCY_MEDIA_ROOT');
if (! is_string($mediaRoot) || $mediaRoot === '' || ! is_dir($mediaRoot)) {
    http_response_code(500);
    exit('CONCURRENCY_MEDIA_ROOT is not set');
}

require $root.'/vendor/autoload.php';

$app = require $root.'/bootstrap/app.php';

$app->make(Kernel::class)->bootstrap();
$app['config']->set('filesystems.disks.public_media.root', $mediaRoot);

$app->handleRequest(Request::capture());
