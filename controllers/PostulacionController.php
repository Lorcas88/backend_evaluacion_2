<?php
require_once __DIR__ . '/../models/Postulacion.php';
require_once __DIR__ . '/../views/jsonResponse.php';

class PostulacionController {
    public function getByCandidato($candidato_id) {
        if (!isset($_SESSION['usuario']) || strtolower($_SESSION['usuario']['rol']) !== 'candidato' || $_SESSION['usuario']['id'] != $candidato_id) {
            jsonResponse(['error' => 'No autorizado'], 403, false);
        }
        $postulacion = new Postulacion();
        $data = $postulacion->getByCandidato($candidato_id);
        if ($data) {
                jsonResponse(['data' => $data], 200);
        } else {
            jsonResponse(['success' => false, 'error' => 'No se encontraron postulaciones para el candidato'], 404);
        }
    }
    public function getByOferta($oferta_id) {
        if (!isset($_SESSION['usuario']) || strtolower($_SESSION['usuario']['rol']) !== 'reclutador') {
            jsonResponse(['error' => 'No autorizado'], 403, false);
        }
        $postulacion = new Postulacion();
        $data = $postulacion->getByOferta($oferta_id);
        if ($data) {
                jsonResponse(['data' => $data], 200);
        } else {
            jsonResponse(['success' => false, 'error' => 'No se encontraron postulantes para la oferta'], 404);
        }
    }
    // Validación de datos para Postulacion
    private function validarPostulacion($data, $isUpdate = false) {
        $errores = [];
        if (!$isUpdate) {
            if (empty($data['candidato_id'])) $errores['candidato_id'] = 'El candidato_id es obligatorio.';
            if (empty($data['oferta_laboral_id'])) $errores['oferta_laboral_id'] = 'El oferta_laboral_id es obligatorio.';
        }
        if (isset($data['estado_postulacion'])) {
            $estPostulacion = strtolower($data['estado_postulacion']);
            $validos = ['postulando', 'revisando', 'entrevista psicológica', 'entrevista personal', 'seleccionado', 'descartado'];
            if (!in_array($estPostulacion, $validos)) {
                $errores['estado_postulacion'] = 'Estado de postulacion inválido.';
            }
        }
        if (isset($data['candidato_id']) && (!is_numeric($data['candidato_id']) || $data['candidato_id'] <= 0)) $errores['candidato_id'] = 'candidato_id inválido.';
        if (isset($data['oferta_laboral_id']) && (!is_numeric($data['oferta_laboral_id']) || $data['oferta_laboral_id'] <= 0)) $errores['oferta_laboral_id'] = 'oferta_laboral_id inválido.';
        return $errores;
    }

    public function post() {
        if (!isset($_SESSION['usuario']) || strtolower($_SESSION['usuario']['rol']) !== 'candidato') {
            jsonResponse(['error' => 'No autorizado'], 403, false);
        }
        $input = json_decode(file_get_contents('php://input'), true);
        if (!$input) jsonResponse(['error' => 'JSON inválido'], 400, false);
        $errores = $this->validarPostulacion($input);
        if (!empty($errores)) jsonResponse(['error' => $errores], 422, false);
        // Validar que la oferta no esté en estado Baja
        if (isset($input['oferta_laboral_id'])) {
            require_once __DIR__ . '/../models/OfertaLaboral.php';
            $oferta = new OfertaLaboral();
            $ofertaData = $oferta->getById($input['oferta_laboral_id']);
            if (!$ofertaData) {
                jsonResponse(['error' => 'La oferta laboral no existe'], 404, false);
            }
            if (isset($ofertaData['estado']) && strtolower($ofertaData['estado']) === 'baja') {
                jsonResponse(['error' => 'No se puede postular a una oferta dada de baja'], 422, false);
            }
        }
        $postulacion = new Postulacion();
        $id = $postulacion->crear($input);
        if ($id) {
            $nueva = $postulacion->getById($id);
            jsonResponse(['data' => $nueva, 'message' => 'Postulación creada correctamente'], 201);
        } else {
            jsonResponse(['error' => 'No se pudo crear la postulacion'], 500, false);
        }
    }

    public function put($id) {
        if (!isset($_SESSION['usuario']) || strtolower($_SESSION['usuario']['rol']) !== 'reclutador') {
            jsonResponse(['error' => 'No autorizado'], 403, false);
        }
        $input = json_decode(file_get_contents('php://input'), true);
        if (!$input) jsonResponse(['error' => 'JSON inválido'], 400, false);
        $errores = $this->validarPostulacion($input, true);
        if (!empty($errores)) jsonResponse(['error' => $errores], 422, false);
        $postulacion = new Postulacion();
        $existe = $postulacion->getById($id);
        if (!$existe) jsonResponse(['error' => 'Postulación no encontrada'], 404, false);
        // Si se intenta cambiar el estado, exigir comentario
        if (isset($input['estado_postulacion'])) {
            $estadoActual = isset($existe['estado_postulacion']) ? strtolower($existe['estado_postulacion']) : null;
            $estadoNuevo = strtolower($input['estado_postulacion']);
            if ($estadoActual !== null && $estadoNuevo !== $estadoActual) {
                if (empty($input['comentario'])) {
                    jsonResponse(['error' => 'Debe ingresar un comentario para cambiar el estado de la postulación'], 422, false);
                }
            }
        }
        $ok = $postulacion->actualizar($id, $input);
        if ($ok) {
            $actualizada = $postulacion->getById($id);
            jsonResponse(['data' => $actualizada, 'message' => 'Postulación actualizada correctamente'], 200);
        } else {
            jsonResponse(['error' => 'No se pudo actualizar la postulacion'], 500, false);
        }
    }
}
