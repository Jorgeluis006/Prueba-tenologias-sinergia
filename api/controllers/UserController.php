<?php
require_once __DIR__ . '/../helpers/Response.php';
require_once __DIR__ . '/../helpers/JwtHelper.php';
require_once __DIR__ . '/../helpers/Validator.php';
require_once __DIR__ . '/../models/User.php';

class UserController
{
    // Modelo de usuarios y utilidades para tokens
    private User $usuarios;
    private JwtHelper $jwt;

    public function __construct(JwtHelper $jwt)
    {
        $this->usuarios = new User();
        $this->jwt = $jwt;
    }

    // Inicio de sesión: valida campos y devuelve token si todo va bien
    public function login(): void
    {
        $datos = json_decode(file_get_contents('php://input'), true) ?? [];
        $errores = Validator::required($datos, ['email', 'password']);
        if ($errores) {
            Response::json([
                'message' => 'Por favor completa correo y contraseña',
                'errors' => $errores,
            ], 422);
        }
        $usuario = $this->usuarios->findByEmail($datos['email']);
        if (!$usuario || !$this->usuarios->verifyPassword($usuario, $datos['password'])) {
            Response::json(['error' => 'Correo o contraseña incorrectos'], 401);
        }
        $token = $this->jwt->encode(['sub' => $usuario['id'], 'email' => $usuario['email']]);
        Response::json([
            'message' => 'Bienvenido',
            'token' => $token,
            'user' => [
                'id' => $usuario['id'],
                'nombre' => $usuario['nombre'],
                'email' => $usuario['email']
            ]
        ]);
    }

    // Perfil del usuario autenticado
    public function me(array $auth): void
    {
        $usuario = $this->usuarios->findByEmail($auth['email']);
        if (!$usuario) {
            Response::json(['error' => 'Usuario no encontrado'], 404);
        }
        Response::json([
            'id' => $usuario['id'],
            'nombre' => $usuario['nombre'],
            'email' => $usuario['email']
        ]);
    }
}
