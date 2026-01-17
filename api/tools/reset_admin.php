<?php
// Pequeña utilidad para fijar la contraseña del admin a un valor conocido.
// Uso: php tools/reset_admin.php [nueva_password]

require_once __DIR__ . '/../database/connection.php';

function run(): void
{
    $pass = $GLOBALS['argv'][1] ?? 'admin123';
    $hash = password_hash($pass, PASSWORD_BCRYPT);
    try {
        $pdo = db();
        $stmt = $pdo->prepare("UPDATE users SET password_hash = :h WHERE email = 'admin@demo.com'");
        $stmt->execute([':h' => $hash]);
        echo "Contraseña actualizada para admin@demo.com -> '{$pass}'\n";
    } catch (Throwable $e) {
        fwrite(STDERR, "No se pudo actualizar la contraseña: {$e->getMessage()}\n");
        exit(1);
    }
}

run();
