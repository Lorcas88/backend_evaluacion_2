<?php
require_once __DIR__ . '/../config/database.php';

class Postulacion {
    private $conn;
    private $table = 'Postulacion';

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    public function getByCandidato($candidato_id) {
        $stmt = $this->conn->prepare("SELECT * FROM $this->table WHERE candidato_id = ?");
        $stmt->execute([$candidato_id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getByOferta($oferta_id) {
        $stmt = $this->conn->prepare("SELECT * FROM $this->table WHERE oferta_laboral_id = ?");
        $stmt->execute([$oferta_id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // ...otros métodos CRUD según necesidad...
    // Crear nueva postulación
    public function crear($data) {
        try {
            $this->conn->beginTransaction();
            $sql = "INSERT INTO $this->table (candidato_id, oferta_laboral_id, comentario)
                    VALUES (:candidato_id, :oferta_laboral_id, :comentario)";
            $stmt = $this->conn->prepare($sql);
            $stmt->bindValue(':candidato_id', $data['candidato_id']);
            $stmt->bindValue(':oferta_laboral_id', $data['oferta_laboral_id']);
            $stmt->bindValue(':comentario', $data['comentario'] ?? null);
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

    // Actualizar postulación
    public function actualizar($id, $data) {
        try {
            $this->conn->beginTransaction();
            $campos = [];
            $params = [':id' => $id];
            foreach ([
                'candidato_id','oferta_laboral_id','estado_postulacion','comentario'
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
            $sql = "UPDATE $this->table SET ".implode(", ", $campos).", fecha_actualizacion = CURRENT_TIMESTAMP WHERE id = :id";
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

    // Obtener postulación por id
    public function getById($id) {
        $stmt = $this->conn->prepare("SELECT * FROM $this->table WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
}
