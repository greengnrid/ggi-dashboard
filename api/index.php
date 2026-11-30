<?php
declare(strict_types=1);

$root = realpath(__DIR__ . '/..');
$uriPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$rel = ltrim($uriPath, '/');
if ($rel === '' || substr($rel, -1) === '/') {
    $rel .= 'index.php';
}

// Block direct execution of internal directories.
if (preg_match('#^(?:api|config|layout|sql|assets|docs|screenshots|frontend-reference)(?:/|$)#i', $rel)) {
    http_response_code(404);
    echo '404 Not Found';
    exit;
}

$target = realpath($root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $rel));
if (!$target || strpos($target, $root . DIRECTORY_SEPARATOR) !== 0 || substr($target, -4) !== '.php' || !is_file($target)) {
    http_response_code(404);
    echo '404 Not Found';
    exit;
}

$_SERVER['SCRIPT_NAME'] = '/' . $rel;
$_SERVER['PHP_SELF'] = '/' . $rel;
chdir(dirname($target));
require $target;
