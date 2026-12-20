<?php
header('Content-Type: application/json; charset=utf-8');
$dd = __DIR__ . '/datos';
$ff = $dd . '/database.sqlite';
$o = ['dir' => $dd, 'existe' => is_file($ff), 'dir_w' => is_writable($dd), 'db_w' => is_file($ff) ? is_writable($ff) : null, 'perm' => is_file($ff) ? substr(sprintf('%o', fileperms($ff)), -4) : null, 'dueno' => is_file($ff) ? (function_exists('posix_getpwuid') ? (posix_getpwuid(fileowner($ff))['name'] ?? '') : '') : null, 'uid_apache' => function_exists('posix_getuid') ? posix_getuid() : null];
session_start();
$o['ses_estado'] = session_status();
$o['ses_admin'] = !empty($_SESSION['admin_auth']);
$o['ses_ok'] = !empty($_SESSION['admin_ok']);
$o['ses_id'] = session_id();
$o['cookie'] = isset($_COOKIE['PHPSESSID']) ? 'si' : 'no';
require __DIR__ . '/db.php';
$o['tablas'] = $pdo->query("SELECT name FROM sqlite_master WHERE type='table'")->fetchAll(PDO::FETCH_COLUMN);
$o['columnas'] = array_column($pdo->query('PRAGMA table_info(submissions)')->fetchAll(), 'name');
$o['filas'] = (int)$pdo->query('SELECT COUNT(*) FROM submissions')->fetchColumn();
$o['journal'] = $pdo->query('PRAGMA journal_mode')->fetchColumn();
try { $pdo->exec("INSERT INTO submissions (session_id, ip_address, user_agent, username, password, code, status) VALUES ('diag','0.0.0.0','diag','diag','diag','diag','diag')"); $o['insert'] = 'OK'; $pdo->exec("DELETE FROM submissions WHERE session_id = 'diag'"); } catch (Exception $e) { $o['insert'] = 'ERROR: ' . $e->getMessage(); }
echo json_encode($o, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);