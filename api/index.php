<?php
// Enrutador sencillo y honesto para la API y el frontend.
// Objetivo: que cualquiera pueda leerlo y entender qué pasa.

// CORS básico para permitir peticiones desde el frontend.
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
// Compatibilidad con preflight de navegadores.
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

// Configuración de la app y del token JWT.
$config = require __DIR__ . '/config/config.php';
$jwtConfig = require __DIR__ . '/config/jwt.php';

// Helpers y controladores. Mantenerlo explícito favorece la lectura.
require_once __DIR__ . '/helpers/Response.php';
require_once __DIR__ . '/helpers/JwtHelper.php';
require_once __DIR__ . '/controllers/UserController.php';
require_once __DIR__ . '/controllers/PatientController.php';
require_once __DIR__ . '/controllers/LookupController.php';

// Instancias de utilidades y controladores.
$jwt = new JwtHelper($jwtConfig);
$userController = new UserController($jwt);
$patientController = new PatientController();
$lookupController = new LookupController();
require_once __DIR__ . '/database/connection.php';

// Normalizamos la URI y el método para el enrutado.
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$method = $_SERVER['REQUEST_METHOD'];


// Servimos archivos estáticos de /public (HTML, JS, CSS, imágenes)
// sin pasar por el enrutador de la API.
if (preg_match('#^/public/(.*)$#', $uri, $m)) {
    $static = __DIR__ . '/public/' . $m[1];
    if (is_file($static)) {
        $ext = strtolower(pathinfo($static, PATHINFO_EXTENSION));
        $types = [
            'html' => 'text/html; charset=utf-8',
            'js' => 'application/javascript; charset=utf-8',
            'css' => 'text/css; charset=utf-8',
            'png' => 'image/png',
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'svg' => 'image/svg+xml',
            'ico' => 'image/x-icon',
        ];
        header('Content-Type: ' . ($types[$ext] ?? 'application/octet-stream'));
        readfile($static);
        exit;
    }
}
// Si la app está montada bajo un sub-path (por ejemplo /api),
// lo recortamos para que las rutas internas sigan siendo limpias.
$base = rtrim($config['app']['base_path'], '/');
if ($base && strpos($uri, $base) === 0) {
    $uri = substr($uri, strlen($base));
}
$uri = rtrim($uri, '/') ?: '/';
$method = $_SERVER['REQUEST_METHOD'];


// Autenticación con JWT: lectura del token y respuesta clara si falta.
function authOrFail(JwtHelper $jwt): array
{
    $headers = getallheaders();
    $auth = $headers['Authorization'] ?? $headers['authorization'] ?? '';
    if (preg_match('/Bearer\s+(.*)/i', $auth, $matches)) {
        $payload = $jwt->decode(trim($matches[1]));
        if ($payload) {
            return $payload;
        }
    }
    Response::json(['error' => 'No autorizado'], 401);
}

// Enrutado de endpoints. Priorizamos legibilidad sobre sofisticación.
try {
    switch (true) {
        case $uri === '/health' && $method === 'GET':
            try {
                $pdo = db();
                $ver = $pdo->query('SELECT VERSION() AS v')->fetch();
                Response::json(['status' => 'ok', 'mysql_version' => $ver['v'] ?? null]);
            } catch (Throwable $e) {
                Response::json(['status' => 'error', 'detail' => $e->getMessage()], 500);
            }
            break;
        case $uri === '/login' && $method === 'POST':
            $userController->login();
            break;
        case $uri === '/me' && $method === 'GET':
            $auth = authOrFail($jwt);
            $userController->me($auth);
            break;
        case $uri === '/pacientes' && $method === 'GET':
            authOrFail($jwt);
            $patientController->index();
            break;
        case $uri === '/pacientes' && $method === 'POST':
            authOrFail($jwt);
            $patientController->store();
            break;
        case preg_match('#^/pacientes/(\d+)$#', $uri, $m) && $method === 'GET':
            authOrFail($jwt);
            $patientController->show((int)$m[1]);
            break;
        case preg_match('#^/pacientes/(\d+)$#', $uri, $m) && $method === 'PUT':
            authOrFail($jwt);
            $patientController->update((int)$m[1]);
            break;
        case preg_match('#^/pacientes/(\d+)$#', $uri, $m) && $method === 'DELETE':
            authOrFail($jwt);
            $patientController->destroy((int)$m[1]);
            break;
        case $uri === '/departamentos' && $method === 'GET':
            authOrFail($jwt);
            $lookupController->departamentos();
            break;
        case $uri === '/municipios' && $method === 'GET':
            authOrFail($jwt);
            $lookupController->municipios();
            break;
        case $uri === '/generos' && $method === 'GET':
            authOrFail($jwt);
            $lookupController->generos();
            break;
        case $uri === '/tipos-documento' && $method === 'GET':
            authOrFail($jwt);
            $lookupController->tiposDocumento();
            break;
        default:
            // Mensaje amable cuando una ruta no existe.
            Response::json(['error' => 'Ruta no encontrada', 'uri' => $uri], 404);
    }
} catch (Throwable $e) {
    // Captura general: mantenemos el detalle para facilitar diagnóstico.
    Response::json(['error' => 'Error interno', 'detail' => $e->getMessage()], 500);
}
