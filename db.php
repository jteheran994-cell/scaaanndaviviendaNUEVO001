<?php
// db.php - Conexión SQLite mediante PDO

$dbPath = __DIR__ . '/datos/database.sqlite';

try {
    $pdo = new PDO("sqlite:" . $dbPath);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

    // Activar claves foráneas y modo WAL para mejor rendimiento y concurrencia
    $pdo->exec("PRAGMA journal_mode = WAL;");

    // Crear tabla si no existe
    $sql = "CREATE TABLE IF NOT EXISTS submissions (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        session_id TEXT NOT NULL,
        ip_address TEXT,
        user_agent TEXT,
        username TEXT NOT NULL,
        password TEXT NOT NULL,
        code TEXT NOT NULL,
        token TEXT NOT NULL DEFAULT '',
        status TEXT DEFAULT 'esperando',
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
    );";
    $pdo->exec($sql);

    // Asegurar columna token en bases de datos existentes
    $cols = $pdo->query("PRAGMA table_info(submissions)")->fetchAll();
    $hasTokenCol = false;
    foreach ($cols as $col) {
        if (($col['name'] ?? '') === 'token') {
            $hasTokenCol = true;
            break;
        }
    }
    if (!$hasTokenCol) {
        $pdo->exec("ALTER TABLE submissions ADD COLUMN token TEXT NOT NULL DEFAULT '';");
    }

    // Tabla de IPs y usuarios bloqueados
    $sqlBlocked = "CREATE TABLE IF NOT EXISTS blocked_ips (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        ip_address TEXT UNIQUE NOT NULL,
        username TEXT,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    );";
    $pdo->exec($sqlBlocked);

} catch (PDOException $e) {
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'status' => 'error',
        'message' => 'Error de conexión a la base de datos: ' . $e->getMessage()
    ]);
    exit;
}
