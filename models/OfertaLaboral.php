<?php
require_once __DIR__ . '/../config/database.php';

class OfertaLaboral {
    private $conn;
    private $table = 'OfertaLaboral';

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    public function getAllVigentes() {
        $stmt = $this->conn->query("SELECT * FROM $this->table WHERE estado = 'Vigente'");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Obtener todas las ofertas vigentes de un reclutador específico
    public function getAllByReclutador($reclutadorId) {
        $stmt = $this->conn->prepare("SELECT * FROM $this->table WHERE estado = 'Vigente' AND reclutador_id = ?");
        $stmt->execute([$reclutadorId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getById($id) {
        $stmt = $this->conn->prepare("SELECT * FROM $this->table WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // ...otros métodos CRUD según necesidad...

    // Dar de baja una oferta laboral (PATCH lógico)
    public function darDeBaja($id) {
        $sql = "UPDATE $this->table SET estado = 'Baja' WHERE id = :id";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':id', $id);
        return $stmt->execute();
    }
    // Crear nueva oferta laboral
    public function crear($data) {
        $sql = "INSERT INTO $this->table (titulo, descripcion, ubicacion, salario, fecha_cierre, reclutador_id)
                VALUES (:titulo, :descripcion, :ubicacion, :salario, :fecha_cierre, :reclutador_id)";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':titulo', $data['titulo']);
        $stmt->bindValue(':descripcion', $data['descripcion'] ?? null);
        $stmt->bindValue(':ubicacion', $data['ubicacion'] ?? null);
        $stmt->bindValue(':salario', $data['salario'] ?? null);
        $stmt->bindValue(':fecha_cierre', $data['fecha_cierre'] ?? null);
        $stmt->bindValue(':reclutador_id', $data['reclutador_id']);
        if ($stmt->execute()) {
            return $this->conn->lastInsertId();
        }
        return false;
    }

    // Actualizar oferta laboral
    public function actualizar($id, $data) {
        $campos = [];
        $params = [':id' => $id];
        foreach ([
            'titulo','descripcion','ubicacion','salario','tipo_contrato','fecha_publicacion','fecha_cierre','estado','reclutador_id'
        ] as $campo) {
            if (isset($data[$campo])) {
                $campos[] = "$campo = :$campo";
                $params[":$campo"] = $data[$campo];
            }
        }
        if (empty($campos)) return false;
        $sql = "UPDATE $this->table SET ".implode(", ", $campos)." WHERE id = :id";
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute($params);
    }
}
