<?php
require_once __DIR__ . '/../models/OfertaLaboral.php';
require_once __DIR__ . '/../views/jsonResponse.php';

class OfertaLaboralController {
    public function get($id = null) {
        $oferta = new OfertaLaboral();
        if ($id) {
            $data = $oferta->getById($id);
            if ($data) {
                jsonResponse(['data' => $data], 200);
            } else {
                jsonResponse(['success' => false, 'error' => 'Oferta no encontrada'], 404);
            }
        } else {
            // Si es reclutador, solo ve sus ofertas
                if (isset($_SESSION['usuario']) && strtolower($_SESSION['usuario']['rol']) === 'reclutador') {
                $reclutadorId = $_SESSION['usuario']['id'];
                $data = $oferta->getAllByReclutador($reclutadorId);
                jsonResponse(['data' => $data], 200);
            } else {
                // Candidato: ve todas las vigentes
                $data = $oferta->getAllVigentes();
                jsonResponse(['data' => $data], 200);
            }
        }
    }
    // Validación de datos para OfertaLaboral
    private function validarOferta($data, $isUpdate = false) {
        $errores = [];
        // Campos obligatorios en creación
        if (!$isUpdate) {
            if (empty($data['titulo'])) $errores['titulo'] = 'El título es obligatorio.';
            if (empty($data['reclutador_id'])) $errores['reclutador_id'] = 'El reclutador_id es obligatorio.';
        }
        // Validaciones generales
        if (isset($data['titulo']) && strlen($data['titulo']) > 200) $errores['titulo'] = 'Máximo 200 caracteres.';
        if (isset($data['ubicacion']) && strlen($data['ubicacion']) > 150) $errores['ubicacion'] = 'Máximo 150 caracteres.';
        if (isset($data['salario']) && !is_numeric($data['salario'])) $errores['salario'] = 'El salario debe ser numérico.';
        if (isset($data['tipo_contrato'])) {
            $tipoContrato = strtolower($data['tipo_contrato']);
            $validos = ['indefinido','temporal','honorarios','práctica','practica'];
            if (!in_array($tipoContrato, $validos)) {
                $errores['tipo_contrato'] = 'Tipo de contrato inválido.';
            }
        }
        if (isset($data['estado'])) {
            $estado = strtolower($data['estado']);
            $validosEstado = ['vigente','cerrada','baja'];
            if (!in_array($estado, $validosEstado)) {
                $errores['estado'] = 'Estado inválido.';
            }
        }
        if (isset($data['fecha_cierre']) && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $data['fecha_cierre'])) $errores['fecha_cierre'] = 'Formato de fecha_cierre inválido (YYYY-MM-DD).';
        if (isset($data['reclutador_id']) && (!is_numeric($data['reclutador_id']) || $data['reclutador_id'] <= 0)) $errores['reclutador_id'] = 'reclutador_id inválido.';
        return $errores;
    }

    // Crear nueva oferta laboral
    public function post() {
        if (!isset($_SESSION['usuario']) || strtolower($_SESSION['usuario']['rol']) !== 'reclutador') {
            jsonResponse(['error' => 'No autorizado'], 403, false);
        }
        $input = json_decode(file_get_contents('php://input'), true);
        if (!$input) jsonResponse(['error' => 'JSON inválido'], 400, false);
        $errores = $this->validarOferta($input);
        if (!empty($errores)) jsonResponse(['error' => $errores], 422, false);
        $oferta = new OfertaLaboral();
        $id = $oferta->crear($input);
        if ($id) {
            $nueva = $oferta->getById($id);
            jsonResponse(['data' => $nueva, 'message' => 'Oferta creada correctamente'], 201);
        } else {
            jsonResponse(['error' => 'No se pudo crear la oferta'], 500, false);
        }
    }

    // Actualizar oferta laboral
    public function put($id) {
        if (!isset($_SESSION['usuario']) || strtolower($_SESSION['usuario']['rol']) !== 'reclutador') {
            jsonResponse(['error' => 'No autorizado'], 403, false);
        }
        $input = json_decode(file_get_contents('php://input'), true);
        if (!$input) jsonResponse(['error' => 'JSON inválido'], 400, false);
        $errores = $this->validarOferta($input, true);
        if (!empty($errores)) jsonResponse(['error' => $errores], 422, false);
        $oferta = new OfertaLaboral();
        $existe = $oferta->getById($id);
        if (!$existe) jsonResponse(['error' => 'Oferta no encontrada'], 404, false);
        $ok = $oferta->actualizar($id, $input);
        if ($ok) {
            $actualizada = $oferta->getById($id);
            jsonResponse(['data' => $actualizada, 'message' => 'Oferta actualizada correctamente'], 200);
        } else {
            jsonResponse(['error' => 'No se pudo actualizar la oferta'], 500, false);
        }
    }
    // Dar de baja una oferta laboral
    public function baja($id) {
        if (!isset($_SESSION['usuario']) || strtolower($_SESSION['usuario']['rol']) !== 'reclutador') {
            jsonResponse(['error' => 'No autorizado'], 403, false);
        }
        $oferta = new OfertaLaboral();
        $existe = $oferta->getById($id);
        if (!$existe) jsonResponse(['success' => false, 'error' => 'Oferta no encontrada'], 404);
        if (method_exists($oferta, 'darDeBaja')) {
            $ok = $oferta->darDeBaja($id);
            if ($ok) {
                $actualizada = $oferta->getById($id);
                    jsonResponse(['data' => $actualizada, 'message' => 'Oferta dada de baja correctamente'], 200);
            } else {
                jsonResponse(['success' => false, 'error' => 'No se pudo dar de baja la oferta'], 500);
            }
        } else {
            jsonResponse(['success' => false, 'error' => 'Funcionalidad no implementada en el modelo'], 501);
        }
    }
}
