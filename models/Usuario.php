<?php
require_once __DIR__ . '/../config/database.php';

class Usuario {
    private $conn;
    private $table = 'Usuario';

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    public function getById($id) {
        $stmt = $this->conn->prepare("SELECT * FROM $this->table WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function getAll() {
        $stmt = $this->conn->query("SELECT * FROM $this->table");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // ...otros métodos CRUD según necesidad...

    // Eliminar usuario (DELETE físico)
    public function eliminar($id) {
        $stmt = $this->conn->prepare("DELETE FROM $this->table WHERE id = ?");
        return $stmt->execute([$id]);
    }
    // Crear nuevo usuario
    public function crear($data) {
    $sql = "INSERT INTO $this->table (nombre, apellido, email, contrasena, fecha_nacimiento, telefono, direccion, rol)
        VALUES (:nombre, :apellido, :email, :contrasena, :fecha_nacimiento, :telefono, :direccion, :rol)";
    $stmt = $this->conn->prepare($sql);
    $stmt->bindValue(':nombre', $data['nombre']);
    $stmt->bindValue(':apellido', $data['apellido']);
    $stmt->bindValue(':email', $data['email']);
    $stmt->bindValue(':contrasena', password_hash($data['contrasena'], PASSWORD_DEFAULT));
    $stmt->bindValue(':fecha_nacimiento', $data['fecha_nacimiento'] ?? null);
    $stmt->bindValue(':telefono', $data['telefono'] ?? null);
    $stmt->bindValue(':direccion', $data['direccion'] ?? null);
    $stmt->bindValue(':rol', $data['rol']);
    if ($stmt->execute()) {
        return $this->conn->lastInsertId();
    }
    return false;
    }

    // Actualizar usuario
    public function actualizar($id, $data) {
        $campos = [];
        $params = [':id' => $id];
        foreach ([
            'nombre','apellido','email','contrasena','fecha_nacimiento','telefono','direccion','rol','estado'
        ] as $campo) {
            if (isset($data[$campo])) {
                if ($campo === 'contrasena') {
                    $campos[] = "$campo = :$campo";
                    $params[":$campo"] = password_hash($data[$campo], PASSWORD_DEFAULT);
                } else {
                    $campos[] = "$campo = :$campo";
                    $params[":$campo"] = $data[$campo];
                }
            }
        }
        if (empty($campos)) return false;
        $sql = "UPDATE $this->table SET ".implode(", ", $campos)." WHERE id = :id";
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute($params);
    }
}
