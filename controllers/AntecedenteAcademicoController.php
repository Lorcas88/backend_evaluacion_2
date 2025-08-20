<?php
require_once __DIR__ . '/../models/AntecedenteAcademico.php';
require_once __DIR__ . '/../views/jsonResponse.php';

class AntecedenteAcademicoController {
    private function validarAcademico($data, $isUpdate = false) {
        $errores = [];
        if (!$isUpdate) {
            if (empty($data['candidato_id'])) $errores['candidato_id'] = 'El candidato_id es obligatorio.';
            if (empty($data['institucion'])) $errores['institucion'] = 'La institucion es obligatoria.';
            if (empty($data['titulo_obtenido'])) $errores['titulo_obtenido'] = 'El título obtenido es obligatorio.';
        }
        if (isset($data['institucion']) && strlen($data['institucion']) > 150) $errores['institucion'] = 'Máximo 150 caracteres.';
        if (isset($data['titulo_obtenido']) && strlen($data['titulo_obtenido']) > 150) $errores['titulo_obtenido'] = 'Máximo 150 caracteres.';
        if (isset($data['anio_ingreso']) && (!is_numeric($data['anio_ingreso']) || strlen($data['anio_ingreso']) != 4)) $errores['anio_ingreso'] = 'Año de ingreso inválido.';
        if (isset($data['anio_egreso']) && (!is_numeric($data['anio_egreso']) || strlen($data['anio_egreso']) != 4)) $errores['anio_egreso'] = 'Año de egreso inválido.';
        if (isset($data['candidato_id']) && (!is_numeric($data['candidato_id']) || $data['candidato_id'] <= 0)) $errores['candidato_id'] = 'candidato_id inválido.';
        return $errores;
    }

    public function post() {
        $input = json_decode(file_get_contents('php://input'), true);
        if (!$input) jsonResponse(['error' => 'JSON inválido'], 400, false);
        $errores = $this->validarAcademico($input);
        if (!empty($errores)) jsonResponse(['error' => $errores], 422, false);
        $model = new AntecedenteAcademico();
        $id = $model->crear($input);
        if ($id) {
            $nuevo = $model->getById($id);
            jsonResponse(['data' => $nuevo, 'message' => 'Antecedente académico creado correctamente'], 201);
        } else {
            jsonResponse(['error' => 'No se pudo crear el antecedente'], 500, false);
        }
    }

    public function put($id) {
        $input = json_decode(file_get_contents('php://input'), true);
        if (!$input) jsonResponse(['error' => 'JSON inválido'], 400, false);
        $errores = $this->validarAcademico($input, true);
        if (!empty($errores)) jsonResponse(['error' => $errores], 422, false);
        $model = new AntecedenteAcademico();
        $existe = $model->getById($id);
        if (!$existe) jsonResponse(['error' => 'Antecedente no encontrado'], 404, false);
        $ok = $model->actualizar($id, $input);
        if ($ok) {
            $actualizado = $model->getById($id);
            jsonResponse(['data' => $actualizado, 'message' => 'Antecedente académico actualizado correctamente'], 200);
        } else {
            jsonResponse(['error' => 'No se pudo actualizar el antecedente'], 500, false);
        }
    }
}
