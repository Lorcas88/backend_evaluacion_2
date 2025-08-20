<?php
require_once __DIR__ . '/../config/database.php';

class AntecedenteAcademico {
    private $conn;
    private $table = 'AntecedenteAcademico';

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    public function crear($data) {
        try {
            $this->conn->beginTransaction();
            $sql = "INSERT INTO $this->table (candidato_id, institucion, titulo_obtenido, anio_ingreso, anio_egreso)
                    VALUES (:candidato_id, :institucion, :titulo_obtenido, :anio_ingreso, :anio_egreso)";
            $stmt = $this->conn->prepare($sql);
            $stmt->bindValue(':candidato_id', $data['candidato_id']);
            $stmt->bindValue(':institucion', $data['institucion']);
            $stmt->bindValue(':titulo_obtenido', $data['titulo_obtenido']);
            $stmt->bindValue(':anio_ingreso', $data['anio_ingreso'] ?? null);
            $stmt->bindValue(':anio_egreso', $data['anio_egreso'] ?? null);
            if ($stmt->execute()) {
                $id = $this->conn->lastInsertId();
                $this->conn->commit();
                return $id;
            } else {
                $this->conn->rollBack();
                return false;
            }
        } catch (Exception $e) {
            $this->conn->rollBack();
            return false;
        }
    }

    public function actualizar($id, $data) {
        try {
            $this->conn->beginTransaction();
            $campos = [];
            $params = [':id' => $id];
            foreach ([
                'candidato_id','institucion','titulo_obtenido','anio_ingreso','anio_egreso'
            ] as $campo) {
                if (isset($data[$campo])) {
                    $campos[] = "$campo = :$campo";
                    $params[":$campo"] = $data[$campo];
                }
            }
            if (empty($campos)) {
                $this->conn->rollBack();
                return false;
            }
            $sql = "UPDATE $this->table SET ".implode(", ", $campos)." WHERE id = :id";
            $stmt = $this->conn->prepare($sql);
            $ok = $stmt->execute($params);
            if ($ok) {
                $this->conn->commit();
                return true;
            } else {
                $this->conn->rollBack();
                return false;
            }
        } catch (Exception $e) {
            $this->conn->rollBack();
            return false;
        }
    }

    public function getById($id) {
        $stmt = $this->conn->prepare("SELECT * FROM $this->table WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
}
