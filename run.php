<?php
declare(strict_types=1);

/**
 * Code runner for the try-it editors.
 *
 * Each snippet runs in its own php.exe process, in a fresh folder seeded with
 * sample files, with a time limit, a memory limit, open_basedir locked to that
 * folder and the process/shell functions disabled. Meant for localhost only.
 */

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

$respond = static function (array $data, int $status = 200): never {
    http_response_code($status);
    echo json_encode($data, JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_SLASHES);
    exit;
};

$remote = $_SERVER['REMOTE_ADDR'] ?? '';
if (!in_array($remote, ['127.0.0.1', '::1'], true)) {
    $respond(['error' => 'The runner only accepts requests from this computer.'], 403);
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    $respond(['error' => 'POST only.'], 405);
}

$input = json_decode((string) file_get_contents('php://input'), true);
$code  = is_array($input) && is_string($input['code'] ?? null) ? $input['code'] : null;

if ($code === null || strlen($code) > 100_000) {
    $respond(['error' => 'No code received (or more than 100 KB).'], 400);
}

$request = [
    'method' => is_string($input['method'] ?? null) ? strtoupper($input['method']) : 'GET',
    'get'    => is_string($input['get'] ?? null) ? $input['get'] : '',
    'post'   => is_string($input['post'] ?? null) ? $input['post'] : '',
    'cookie' => is_string($input['cookie'] ?? null) ? $input['cookie'] : '',
    'path'   => is_string($input['path'] ?? null) ? $input['path'] : '/',
];

$base = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'php-training-runs';
if (!is_dir($base)) {
    mkdir($base, 0777, true);
}

// Old run folders are cleared out as we go so the temp dir never grows.
foreach (glob($base . DIRECTORY_SEPARATOR . 'r*', GLOB_ONLYDIR) ?: [] as $old) {
    if (filemtime($old) < time() - 600) {
        removeTree($old);
    }
}

$dir = $base . DIRECTORY_SEPARATOR . 'r' . bin2hex(random_bytes(6));
mkdir($dir);
foreach (glob(__DIR__ . '/seed/*') ?: [] as $file) {
    copy($file, $dir . DIRECTORY_SEPARATOR . basename($file));
}

file_put_contents($dir . DIRECTORY_SEPARATOR . 'main.php', $code);
file_put_contents($dir . DIRECTORY_SEPARATOR . '.request.json', json_encode($request));

$outFile = $base . DIRECTORY_SEPARATOR . basename($dir) . '.out';
$errFile = $base . DIRECTORY_SEPARATOR . basename($dir) . '.err';

$disabled = 'exec,shell_exec,system,passthru,proc_open,popen,pcntl_exec,pcntl_fork,'
    . 'dl,putenv,mail,curl_exec,curl_multi_exec,fsockopen,pfsockopen,stream_socket_client,'
    . 'stream_socket_server,socket_create,symlink,link';

$cmd = [
    PHP_BINARY,
    '-n',                                   // ignore php.ini, set everything here
    '-d', 'extension_dir=' . ini_get('extension_dir'),
];

$extDir = ini_get('extension_dir');
foreach (['mbstring', 'pdo_sqlite', 'sqlite3', 'fileinfo', 'openssl', 'sodium', 'intl'] as $ext) {
    if (extension_loaded($ext) || is_file($extDir . DIRECTORY_SEPARATOR . 'php_' . $ext . '.dll') || is_file($extDir . DIRECTORY_SEPARATOR . $ext . '.so')) {
        $cmd[] = '-d';
        $cmd[] = 'extension=' . $ext;
    }
}

array_push(
    $cmd,
    '-d', 'display_errors=stderr',
    '-d', 'html_errors=0',
    '-d', 'error_reporting=' . E_ALL,
    '-d', 'log_errors=0',
    '-d', 'memory_limit=128M',
    '-d', 'max_execution_time=5',
    '-d', 'output_buffering=0',
    '-d', 'date.timezone=' . (date_default_timezone_get() ?: 'UTC'),
    // Quoted: ';' (the Windows path separator) starts a comment in ini syntax.
    '-d', 'open_basedir="' . $dir . PATH_SEPARATOR . __DIR__ . DIRECTORY_SEPARATOR . 'runner"',
    '-d', 'session.save_path=' . $dir,
    '-d', 'sys_temp_dir=' . $dir,
    '-d', 'upload_tmp_dir=' . $dir,
    '-d', 'allow_url_fopen=0',
    '-d', 'disable_functions=' . $disabled,
    '-d', 'auto_prepend_file=' . __DIR__ . DIRECTORY_SEPARATOR . 'runner' . DIRECTORY_SEPARATOR . 'prepend.php',
    '-d', 'zend.assertions=1',
    'main.php',
);

$env = getenv();

$start = hrtime(true);
$proc  = proc_open($cmd, [
    0 => ['pipe', 'r'],
    1 => ['file', $outFile, 'w'],
    2 => ['file', $errFile, 'w'],
], $pipes, $dir, $env, ['bypass_shell' => true]);

if (!is_resource($proc)) {
    $respond(['error' => 'Could not start PHP.'], 500);
}

fclose($pipes[0]);

$timedOut = false;
$exit     = null;
$limitNs  = 6_000_000_000;

while (true) {
    $status = proc_get_status($proc);
    if (!$status['running']) {
        $exit = $status['exitcode'];
        break;
    }
    if (hrtime(true) - $start > $limitNs) {
        proc_terminate($proc, 9);
        $timedOut = true;
        break;
    }
    usleep(15_000);
}

$closed = proc_close($proc);
$exit ??= $closed;
$ms = (int) round((hrtime(true) - $start) / 1e6);

$read = static function (string $file): string {
    if (!is_file($file)) {
        return '';
    }
    $data = (string) file_get_contents($file, false, null, 0, 300_000);
    @unlink($file);
    return $data;
};

$stdout = $read($outFile);
$stderr = $read($errFile);

// Paths of the temporary folder mean nothing to the learner.
$stdout = str_replace($dir . DIRECTORY_SEPARATOR, '', $stdout);
$stderr = str_replace([$dir . DIRECTORY_SEPARATOR, $dir, __DIR__ . DIRECTORY_SEPARATOR . 'runner'], ['', '.', '(runner)'], $stderr);
$stderr = preg_replace('/^PHP /m', '', $stderr) ?? $stderr;

$files = [];
foreach (scandir($dir) ?: [] as $f) {
    if ($f !== '.' && $f !== '..' && $f !== 'main.php' && $f[0] !== '.' && !str_starts_with($f, 'sess_') && is_file($dir . DIRECTORY_SEPARATOR . $f)) {
        $files[] = $f;
    }
}

removeTree($dir);

$respond([
    'stdout'   => $stdout,
    'stderr'   => trim($stderr),
    'exit'     => $exit,
    'ms'       => $ms,
    'timedOut' => $timedOut,
    'files'    => $files,
]);

function removeTree(string $path): void
{
    foreach (scandir($path) ?: [] as $item) {
        if ($item === '.' || $item === '..') {
            continue;
        }
        $full = $path . DIRECTORY_SEPARATOR . $item;
        is_dir($full) ? removeTree($full) : @unlink($full);
    }
    @rmdir($path);
}
