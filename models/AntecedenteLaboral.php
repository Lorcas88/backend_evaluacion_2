<?php
require_once __DIR__ . '/../config/database.php';

class AntecedenteLaboral {
    private $conn;
    private $table = 'AntecedenteLaboral';

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    public function crear($data) {
        try {
            $this->conn->beginTransaction();
            $sql = "INSERT INTO $this->table (candidato_id, empresa, cargo, funciones, fecha_inicio, fecha_termino)
                    VALUES (:candidato_id, :empresa, :cargo, :funciones, :fecha_inicio, :fecha_termino)";
            $stmt = $this->conn->prepare($sql);
            $stmt->bindValue(':candidato_id', $data['candidato_id']);
            $stmt->bindValue(':empresa', $data['empresa']);
            $stmt->bindValue(':cargo', $data['cargo']);
            $stmt->bindValue(':funciones', $data['funciones'] ?? null);
            $stmt->bindValue(':fecha_inicio', $data['fecha_inicio'] ?? null);
            $stmt->bindValue(':fecha_termino', $data['fecha_termino'] ?? null);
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
                'candidato_id','empresa','cargo','funciones','fecha_inicio','fecha_termino'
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
