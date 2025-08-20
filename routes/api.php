<?php
// =====================
// API ROUTER PRINCIPAL
// =====================
// Este archivo enruta las peticiones entrantes a los controladores correspondientes.
// Todas las respuestas usan jsonResponse() para mantener formato uniforme.
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$method = $_SERVER['REQUEST_METHOD'];

// =====================
// PROTECCIÓN GLOBAL DE AUTENTICACIÓN
// =====================
session_start();
$uriLibre = (
    preg_match('#^/login$#', $uri) ||
    preg_match('#^/logout$#', $uri) ||
    preg_match('#^/me$#', $uri) ||
    ($method === 'POST' && preg_match('#^/register/?$#', $uri))
);
if (!$uriLibre && (!isset($_SESSION['usuario']) || empty($_SESSION['usuario']))) {
    require_once __DIR__ . '/../views/jsonResponse.php';
    jsonResponse(['error' => 'Debe estar autenticado para acceder a este recurso'], 401, false);
}

// =====================
// RUTA DE LOGIN
// =====================
// POST /register       -> Registro de usuario (UsuarioController@login)
// POST /login          -> Login de usuario (UsuarioController@login)
// GET /me              -> Ver datos de sesión actual (UsuarioController@me)
// POST /logout         -> Cierre de sesión (UsuarioController@logout)
if (preg_match('#^/register/?$#', $uri)) {
    require_once __DIR__ . '/../controllers/UsuarioController.php';
    $controller = new UsuarioController();
    if ($method === 'POST') {
        $controller->post();
    } else {
        jsonResponse(['error' => 'Método no permitido'], 405, false);
    }
}
if (preg_match('#^/login$#', $uri)) {
    require_once __DIR__ . '/../controllers/UsuarioController.php';
    $controller = new UsuarioController();
    if ($method === 'POST') {
        $controller->login();
    } else {
        jsonResponse(['error' => 'Método no permitido'], 405, false);
    }
}
if (preg_match('#^/me$#', $uri)) {
    require_once __DIR__ . '/../controllers/UsuarioController.php';
    $controller = new UsuarioController();
    if ($method === 'GET') {
        $controller->me();
    } else {
        jsonResponse(['error' => 'Método no permitido'], 405, false);
    }
} elseif (preg_match('#^/logout$#', $uri)) {
    require_once __DIR__ . '/../controllers/UsuarioController.php';
    $controller = new UsuarioController();
    if ($method === 'POST') {
        $controller->logout();
    } else {
        jsonResponse(['error' => 'Método no permitido'], 405, false);
    }
}

// =====================
// RUTAS DE USUARIOS
// =====================
// GET    /usuarios           -> Listar usuarios (UsuarioController@get)
// GET    /usuarios/{id}      -> Obtener usuario por ID (UsuarioController@get)
// POST   /usuarios           -> Crear usuario (UsuarioController@post)
// PUT    /usuarios/{id}      -> Actualizar usuario (UsuarioController@put)
// DELETE /usuarios/{id}      -> Eliminar usuario (UsuarioController@delete)
if (preg_match('#^/usuarios/?([0-9]*)$#', $uri, $matches)) {
    // Controlador de usuarios
    require_once __DIR__ . '/../controllers/UsuarioController.php';
    $controller = new UsuarioController();
    $id = $matches[1] ?: null;
    if ($method === 'GET') {
        $controller->get($id);
    } elseif ($method === 'PUT' && $id) {
        $controller->put($id);
    } elseif ($method === 'DELETE' && $id) {
        $controller->delete($id);
    } else {
        jsonResponse(['error' => 'Método no permitido'], 405, false);
    }
}

// =====================
// RUTAS DE OFERTAS LABORALES
// =====================
// GET    /ofertas           -> Listar ofertas activas (OfertaLaboralController@get)
// GET    /ofertas/{id}      -> Obtener oferta por ID (OfertaLaboralController@get)
// POST   /ofertas           -> Crear oferta (OfertaLaboralController@post)
// PUT    /ofertas/{id}      -> Editar oferta (OfertaLaboralController@put)
// PUT  /ofertas/{id}/baja -> Dar de baja oferta (OfertaLaboralController@baja)
if (preg_match('#^/ofertas/?([0-9]*)$#', $uri, $matches)) {
    // Controlador de ofertas laborales
    require_once __DIR__ . '/../controllers/OfertaLaboralController.php';
    $controller = new OfertaLaboralController();
    $id = $matches[1] ?: null;
    if ($method === 'GET') {
        $controller->get($id);
    } elseif ($method === 'POST' && !$id) {
        $controller->post();
    } elseif ($method === 'PUT' && $id) {
        $controller->put($id);
    } else {
        jsonResponse(['error' => 'Método no permitido'], 405, false);
    }
} elseif (preg_match('#^/ofertas/([0-9]+)/baja$#', $uri, $matches)) {
    // PATCH /ofertas/{id}/baja -> Dar de baja oferta
    require_once __DIR__ . '/../controllers/OfertaLaboralController.php';
    $controller = new OfertaLaboralController();
    if ($method === 'PUT') {
        $controller->baja($matches[1]);
    } else {
        jsonResponse(['error' => 'Método no permitido'], 405, false);
    }
}

// =====================
// RUTAS DE POSTULACIONES
// =====================
// GET    /postulaciones/candidato/{id} -> Ver postulaciones de un candidato (PostulacionController@getByCandidato)
// GET    /postulaciones/oferta/{id}    -> Ver postulantes de una oferta (PostulacionController@getByOferta)
// POST   /postulaciones                -> Postular a una oferta (PostulacionController@post)
// PUT    /postulaciones/{id}           -> Actualizar estado de postulación (PostulacionController@put)
if (preg_match('#^/postulaciones/candidato/([0-9]+)$#', $uri, $matches)) {
    // Consultar postulaciones por candidato
    require_once __DIR__ . '/../controllers/PostulacionController.php';
    $controller = new PostulacionController();
    if ($method === 'GET') {
        $controller->getByCandidato($matches[1]);
    } else {
        jsonResponse(['error' => 'Método no permitido'], 405, false);
    }
} elseif (preg_match('#^/postulaciones/oferta/([0-9]+)$#', $uri, $matches)) {
    // Consultar postulantes por oferta
    require_once __DIR__ . '/../controllers/PostulacionController.php';
    $controller = new PostulacionController();
    if ($method === 'GET') {
        $controller->getByOferta($matches[1]);
    } else {
        jsonResponse(['error' => 'Método no permitido'], 405, false);
    }
} elseif (preg_match('#^/postulaciones/?([0-9]*)$#', $uri, $matches)) {
    // Crear o actualizar postulaciones
    require_once __DIR__ . '/../controllers/PostulacionController.php';
    $controller = new PostulacionController();
    $id = $matches[1] ?: null;
    if ($method === 'POST' && !$id) {
        $controller->post();
    } elseif ($method === 'PUT' && $id) {
        $controller->put($id);
    } else {
        jsonResponse(['error' => 'Método no permitido'], 405, false);
    }
}

// =====================
// RUTAS DE ANTECEDENTES ACADÉMICOS
// =====================
// POST   /antecedentes-academicos      -> Crear antecedente académico (AntecedenteAcademicoController@post)
// PUT    /antecedentes-academicos/{id} -> Editar antecedente académico (AntecedenteAcademicoController@put)
if (preg_match('#^/antecedentes-academicos/?([0-9]*)$#', $uri, $matches)) {
    // Controlador de antecedentes académicos
    require_once __DIR__ . '/../controllers/AntecedenteAcademicoController.php';
    $controller = new AntecedenteAcademicoController();
    $id = $matches[1] ?: null;
    if ($method === 'POST' && !$id) {
        $controller->post();
    } elseif ($method === 'PUT' && $id) {
        $controller->put($id);
    } else {
        jsonResponse(['error' => 'Método no permitido'], 405, false);
    }
}

// =====================
// RUTAS DE ANTECEDENTES LABORALES
// =====================
// POST   /antecedentes-laborales      -> Crear antecedente laboral (AntecedenteLaboralController@post)
// PUT    /antecedentes-laborales/{id} -> Editar antecedente laboral (AntecedenteLaboralController@put)
if (preg_match('#^/antecedentes-laborales/?([0-9]*)$#', $uri, $matches)) {
    // Controlador de antecedentes laborales
    require_once __DIR__ . '/../controllers/AntecedenteLaboralController.php';
    $controller = new AntecedenteLaboralController();
    $id = $matches[1] ?: null;
    if ($method === 'POST' && !$id) {
        $controller->post();
    } elseif ($method === 'PUT' && $id) {
        $controller->put($id);
    } else {
        jsonResponse(['error' => 'Método no permitido'], 405, false);
    }
}

// =====================
// RUTA POR DEFECTO (404)
// =====================
// Si la ruta no coincide con ninguna anterior, responder 404 uniforme
else {
    require_once __DIR__ . '/../views/jsonResponse.php';
    jsonResponse(['error' => 'Endpoint no encontrado'], 404, false);
}
