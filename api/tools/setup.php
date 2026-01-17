<?php
// Ejecuta migraciones y seeders sin necesidad de cliente MySQL externo
$config = require __DIR__ . '/../config/config.php';

function runSqlFile(PDO $pdo, string $path): void
{
    if (!file_exists($path)) {
        throw new RuntimeException('No se encontró el archivo: ' . $path);
    }
    $sql = file_get_contents($path);
    // Quitar comentarios estilo -- ... y líneas vacías
    $lines = preg_split('/\r?\n/', $sql);
    $clean = [];
    foreach ($lines as $line) {
        $trim = trim($line);
        if ($trim === '' || str_starts_with($trim, '--')) continue;
        $clean[] = $line;
    }
    $sql = implode("\n", $clean);
    // Separar por ; cuidando bloques simples (no soporta procedimientos complejos)
    $statements = array_filter(array_map('trim', explode(';', $sql)));
    foreach ($statements as $stmt) {
        if ($stmt === '') continue;
        $pdo->exec($stmt);
    }
}

try {
    $host = $config['db']['host'];
    $port = $config['db']['port'] ?? 3306;
    $user = $config['db']['user'];
    $pass = $config['db']['pass'];
    $charset = $config['db']['charset'] ?? 'utf8mb4';
    $dbName = $config['db']['name'];

    // Conexión al servidor (sin seleccionar BD) para poder crearla
    $dsnServer = sprintf('mysql:host=%s;port=%d;charset=%s', $host, $port, $charset);
    $pdoServer = new PDO($dsnServer, $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    echo "Conexión al servidor OK\n";

    // Ejecutar migraciones (incluye CREATE DATABASE y USE ...)
    runSqlFile($pdoServer, __DIR__ . '/../database/migrations.sql');
    echo "Migraciones OK\n";

    // Conexión ya con la BD creada para los seeders
    $dsnDb = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s', $host, $port, $dbName, $charset);
    $pdoDb = new PDO($dsnDb, $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    runSqlFile($pdoDb, __DIR__ . '/../database/seeders.sql');
    echo "Seeders OK\n";
    echo "Listo.\n";
} catch (Throwable $e) {
    fwrite(STDERR, "Error al ejecutar setup: " . $e->getMessage() . "\n");
    exit(1);
}
