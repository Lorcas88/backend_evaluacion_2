<?php
require_once __DIR__ . '/../models/Usuario.php';
require_once __DIR__ . '/../views/jsonResponse.php';

// Iniciar sesión PHP en cada request
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

class UsuarioController {
    public function get($id = null) {
        $usuario = new Usuario();
        if ($id) {
            $data = $usuario->getById($id);
            if ($data) {
                jsonResponse(['data' => $data], 200);
            } else {
                jsonResponse(['error' => 'Usuario no encontrado'], 404, false);
            }
        } else {
            $data = $usuario->getAll();
            jsonResponse(['data' => $data], 200);
        }
    }
    // Validación de datos para Usuario
    private function validarUsuario($data, $isUpdate = false) {
        $errores = [];
        if (!$isUpdate) {
            if (empty($data['nombre'])) $errores['nombre'] = 'El nombre es obligatorio.';
            if (empty($data['apellido'])) $errores['apellido'] = 'El apellido es obligatorio.';
            if (empty($data['email'])) $errores['email'] = 'El email es obligatorio.';
            if (empty($data['contrasena'])) $errores['contrasena'] = 'La contraseña es obligatoria.';
            if (empty($data['rol'])) $errores['rol'] = 'El rol es obligatorio.';
        }
        if (isset($data['email']) && !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) $errores['email'] = 'Email inválido.';
        if (isset($data['rol'])) {
            $rol = strtolower($data['rol']);
            $validos = ['admin','reclutador','candidato'];
            if (!in_array($rol, $validos)) {
                $errores['rol'] = 'Rol inválido.';
            }
        }
        if (isset($data['estado'])) {
            $estado = strtolower($data['estado']);
            $validos = ['activo', 'inactivo'];
            if (!in_array($estado, $validos)) {
                $errores['estado'] = 'Estado inválido.';
            }
        }
        if (isset($data['fecha_nacimiento']) && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $data['fecha_nacimiento'])) $errores['fecha_nacimiento'] = 'Formato de fecha inválido (YYYY-MM-DD).';
        return $errores;
    }

    public function post() {
        $input = json_decode(file_get_contents('php://input'), true);
        if (!$input) jsonResponse(['error' => 'JSON inválido'], 400, false);
        $errores = $this->validarUsuario($input);
        if (!empty($errores)) jsonResponse(['error' => $errores], 422, false);
        $usuario = new Usuario();
        $id = $usuario->crear($input);
        if ($id) {
            $nuevo = $usuario->getById($id);
            jsonResponse(['data' => $nuevo, 'message' => 'Usuario creado correctamente'], 201);
        } else {
            jsonResponse(['error' => 'No se pudo crear el usuario'], 500, false);
        }
    }

    public function put($id) {
        $input = json_decode(file_get_contents('php://input'), true);
        if (!$input) jsonResponse(['error' => 'JSON inválido'], 400, false);
        $errores = $this->validarUsuario($input, true);
        if (!empty($errores)) jsonResponse(['error' => $errores], 422, false);
        $usuario = new Usuario();
        $existe = $usuario->getById($id);
        if (!$existe) jsonResponse(['error' => 'Usuario no encontrado'], 404, false);
        $ok = $usuario->actualizar($id, $input);
        if ($ok) {
            $actualizado = $usuario->getById($id);
            jsonResponse(['data' => $actualizado, 'message' => 'Usuario actualizado correctamente'], 200);
        } else {
            jsonResponse(['error' => 'No se pudo actualizar el usuario'], 500, false);
        }
    }
    // Eliminar usuario (DELETE)
    public function delete($id) {
        $usuario = new Usuario();
        $existe = $usuario->getById($id);
        if (!$existe) jsonResponse(['success' => false, 'error' => 'Usuario no encontrado'], 404);
        if (method_exists($usuario, 'eliminar')) {
            $ok = $usuario->eliminar($id);
            if ($ok) {
                jsonResponse(['success' => true, 'mensaje' => 'Usuario eliminado correctamente'], 200);
            } else {
                jsonResponse(['success' => false, 'error' => 'No se pudo eliminar el usuario'], 500);
            }
        } else {
            jsonResponse(['success' => false, 'error' => 'Funcionalidad no implementada en el modelo'], 501);
        }
    }

    // Login: email y contraseña, retorna rol si es correcto
    public function login() {
        // Si ya hay sesión, no permitir login de nuevo
        if (isset($_SESSION['usuario'])) {
            $data = $_SESSION['usuario'];
            jsonResponse(['data' => null, 'message' => 'La sesión ya está abierta'], 200);
        }
        $input = json_decode(file_get_contents('php://input'), true);
        if (!$input) jsonResponse(['error' => 'JSON inválido'], 400, false);
        if (empty($input['email']) || empty($input['contrasena'])) {
            jsonResponse(['error' => 'Email y contraseña son obligatorios'], 422, false);
        }
        $usuarioModel = new Usuario();
        // Buscar usuario por email
        $usuarios = $usuarioModel->getAll();
        $usuario = null;
        foreach ($usuarios as $u) {
            if (strtolower($u['email']) === strtolower($input['email'])) {
                $usuario = $u;
                break;
            }
        }
        if (!$usuario) {
            jsonResponse(['error' => 'Credenciales incorrectas'], 401, false);
        }
        if (!password_verify($input['contrasena'], $usuario['contrasena'])) {
            jsonResponse(['error' => 'Credenciales incorrectas'], 401, false);
        }
        // Guardar usuario en sesión
        $data = [
            'id' => $usuario['id'],
            'nombre' => $usuario['nombre'],
            'apellido' => $usuario['apellido'],
            'email' => $usuario['email'],
            'rol' => $usuario['rol']
        ];
        $_SESSION['usuario'] = $data;
        jsonResponse(['data' => $data, 'message' => 'Login exitoso'], 200);
    }

    // Devuelve los datos del usuario autenticado (simulado por Authorization: Basic email:contrasena)
    public function me() {
        if (!isset($_SESSION['usuario'])) {
            jsonResponse(['error' => 'No autenticado'], 401, false);
        }
        jsonResponse(['data' => $_SESSION['usuario']], 200);
    }

    // Logout simulado (no hay sesión real, solo respuesta estándar)
    public function logout() {
        if (isset($_SESSION['usuario'])) {
            unset($_SESSION['usuario']);
            session_destroy();
            jsonResponse(['message' => 'Cierre de sesión exitoso'], 200);
        } else {
            jsonResponse(['error' => 'No hay sesión iniciada'], 400, false);
        }
    }
}
