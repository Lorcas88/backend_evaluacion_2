<?php
require_once __DIR__ . '/../models/AntecedenteLaboral.php';
require_once __DIR__ . '/../views/jsonResponse.php';

class AntecedenteLaboralController {
    private function validarLaboral($data, $isUpdate = false) {
        $errores = [];
        if (!$isUpdate) {
            if (empty($data['candidato_id'])) $errores['candidato_id'] = 'El candidato_id es obligatorio.';
            if (empty($data['empresa'])) $errores['empresa'] = 'La empresa es obligatoria.';
            if (empty($data['cargo'])) $errores['cargo'] = 'El cargo es obligatorio.';
        }
        if (isset($data['empresa']) && strlen($data['empresa']) > 150) $errores['empresa'] = 'Máximo 150 caracteres.';
        if (isset($data['cargo']) && strlen($data['cargo']) > 150) $errores['cargo'] = 'Máximo 150 caracteres.';
        if (isset($data['candidato_id']) && (!is_numeric($data['candidato_id']) || $data['candidato_id'] <= 0)) $errores['candidato_id'] = 'candidato_id inválido.';
        if (isset($data['fecha_inicio']) && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $data['fecha_inicio'])) $errores['fecha_inicio'] = 'Formato de fecha_inicio inválido (YYYY-MM-DD).';
        if (isset($data['fecha_termino']) && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $data['fecha_termino'])) $errores['fecha_termino'] = 'Formato de fecha_termino inválido (YYYY-MM-DD).';
        return $errores;
    }

    public function post() {
        $input = json_decode(file_get_contents('php://input'), true);
        if (!$input) jsonResponse(['error' => 'JSON inválido'], 400, false);
        $errores = $this->validarLaboral($input);
        if (!empty($errores)) jsonResponse(['error' => $errores], 422, false);
        $model = new AntecedenteLaboral();
        $id = $model->crear($input);
        if ($id) {
            $nuevo = $model->getById($id);
            jsonResponse(['data' => $nuevo, 'message' => 'Antecedente laboral creado correctamente'], 201);
        } else {
            jsonResponse(['error' => 'No se pudo crear el antecedente'], 500, false);
        }
    }

    public function put($id) {
        $input = json_decode(file_get_contents('php://input'), true);
        if (!$input) jsonResponse(['error' => 'JSON inválido'], 400, false);
        $errores = $this->validarLaboral($input, true);
        if (!empty($errores)) jsonResponse(['error' => $errores], 422, false);
        $model = new AntecedenteLaboral();
        $existe = $model->getById($id);
        if (!$existe) jsonResponse(['error' => 'Antecedente no encontrado'], 404, false);
        $ok = $model->actualizar($id, $input);
        if ($ok) {
            $actualizado = $model->getById($id);
            jsonResponse(['data' => $actualizado, 'message' => 'Antecedente laboral actualizado correctamente'], 200);
        } else {
            jsonResponse(['error' => 'No se pudo actualizar el antecedente'], 500, false);
        }
    }
}
