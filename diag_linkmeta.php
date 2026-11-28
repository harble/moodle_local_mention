<?php
// Temporary diagnostic page for local_mention link card backend.
// Open on the live site while logged in as admin:
//   https://your-site/local/mention/diag_linkmeta.php?url=https%3A%2F%2Fwww.php.net%2F
require_once(__DIR__ . '/../../config.php');

require_login();

$url = required_param('url', PARAM_URL);
$t0 = microtime(true);

header('Content-Type: text/plain; charset=utf-8');
echo "URL: {$url}\n";

try {
    $data = \local_mention\external\link_metadata::execute($url);
    echo "Elapsed: " . round(microtime(true) - $t0, 2) . "s\n\n";
    echo "success=" . var_export($data['success'] ?? null, true) . "\n";
    echo "type=" . ($data['type'] ?? '') . "\n";
    echo "title=" . var_export($data['title'] ?? '', true) . "\n";
    echo "description=" . var_export($data['description'] ?? '', true) . "\n";
    echo "image=" . var_export($data['image'] ?? '', true) . "\n";
    echo "sitename=" . var_export($data['sitename'] ?? '', true) . "\n";
    echo "domain=" . ($data['domain'] ?? '') . "\n";
    echo "error=" . ($data['error'] ?? '') . "\n";
} catch (\Throwable $e) {
    echo "Elapsed: " . round(microtime(true) - $t0, 2) . "s\n";
    echo "EXCEPTION CLASS: " . get_class($e) . "\n";
    echo "EXCEPTION MESSAGE: " . $e->getMessage() . "\n";
    echo "EXCEPTION FILE: " . $e->getFile() . ':' . $e->getLine() . "\n";
    if ($e instanceof \moodle_exception) {
        echo "DEBUGINFO: " . var_export($e->debuginfo, true) . "\n";
    }
    echo "TRACE:\n" . $e->getTraceAsString() . "\n";
}