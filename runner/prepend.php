<?php
// Runs before every snippet: turns the request settings of an editor into the
// superglobals a real web request would have, so $_GET / $_POST lessons work
// from the command line.
(static function (): void {
    $file = getcwd() . DIRECTORY_SEPARATOR . '.request.json';
    if (!is_file($file)) {
        return;
    }
    $r = json_decode((string) file_get_contents($file), true) ?: [];
    @unlink($file);

    $get = $post = $cookie = [];
    parse_str((string) ($r['get'] ?? ''), $get);
    parse_str((string) ($r['post'] ?? ''), $post);
    parse_str(str_replace('; ', '&', (string) ($r['cookie'] ?? '')), $cookie);

    $method = in_array($r['method'] ?? 'GET', ['GET', 'POST', 'PUT', 'PATCH', 'DELETE'], true) ? $r['method'] : 'GET';
    $path   = '/' . ltrim((string) ($r['path'] ?? '/'), '/');
    $query  = (string) ($r['get'] ?? '');

    $_GET     = $get;
    $_POST    = $method === 'POST' ? $post : [];
    $_COOKIE  = $cookie;
    $_REQUEST = array_merge($_GET, $_POST);
    $_FILES   = [];

    $_SERVER = array_merge($_SERVER, [
        'REQUEST_METHOD'  => $method,
        'REQUEST_URI'     => $path . ($query !== '' ? '?' . $query : ''),
        'QUERY_STRING'    => $query,
        'SCRIPT_NAME'     => '/index.php',
        'PHP_SELF'        => '/index.php',
        'HTTP_HOST'       => 'localhost:8080',
        'SERVER_NAME'     => 'localhost',
        'SERVER_PORT'     => '8080',
        'REMOTE_ADDR'     => '127.0.0.1',
        'HTTP_USER_AGENT' => 'Mozilla/5.0 (PHP Training simulated browser)',
        'HTTP_ACCEPT'     => 'text/html',
        'REQUEST_TIME'    => time(),
    ]);
    unset($_SERVER['argv'], $_SERVER['argc']);
})();

// Buffer output like a web server does, so header(), setcookie() and
// session_start() still work after the first echo.
ob_start(null, 65536);
