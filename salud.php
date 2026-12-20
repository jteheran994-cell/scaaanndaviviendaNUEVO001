<?php
header('Content-Type: text/plain; charset=utf-8');
$d = __DIR__ . '/datos';
$f = $d . '/database.sqlite';
$ok = is_dir($d) && is_writable($d) && is_file($f) && is_writable($f) && is_writable(sys_get_temp_dir());
if ($ok) {
    try {
        $p = new PDO('sqlite:' . $f);
        $p->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $p->query('SELECT COUNT(*) FROM submissions')->fetchColumn();
    } catch (Exception $e) { $ok = false; }
}
http_response_code($ok ? 200 : 503);
echo $ok ? 'ok' : 'fallo';