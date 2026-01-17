<?php
$config = require __DIR__ . '/../config/config.php';

function db(): PDO
{
 static $pdo = null;
    global $config;
    if ($pdo === null) {
    $port = $config['db']['port'] ?? 3306;
    $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s', $config['db']['host'], $port, $config['db']['name'], $config['db']['charset']);
    try {
      $pdo = new PDO($dsn, $config['db']['user'], $config['db']['pass'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
      ]);
    } catch (PDOException $e) {
   
      $msg = 'No fue posible conectar a MySQL. Verifica que el servicio esté activo, el puerto (' . $port . ') y las credenciales en config/config.php.';
      throw new PDOException($msg . ' Detalle: ' . $e->getMessage(), (int)$e->getCode(), $e);
    }
 }
    return $pdo;
}
