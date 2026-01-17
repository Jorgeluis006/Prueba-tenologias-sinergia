<?php
require_once __DIR__ . '/BaseModel.php';

class Patient extends BaseModel
{
    // Lista paginada, con búsqueda sencilla por nombre o correo
    public function paginate(int $page = 1, int $perPage = 10, ?string $search = null): array
    {
        $pagina = max(1, $page);
        $porPagina = max(1, $perPage);
        $offset = ($pagina - 1) * $porPagina;

        // Armamos condiciones de forma natural
        $condiciones = 'WHERE 1=1';
        $params = [];
        if ($search) {
            $condiciones .= ' AND (p.nombre1 LIKE :q OR p.apellido1 LIKE :q OR p.correo LIKE :q)';
            $params[':q'] = '%' . $search . '%';
        }

        // Total de registros para la paginación
        $countSql = "SELECT COUNT(*) FROM paciente p $condiciones";
        $countStmt = $this->db->prepare($countSql);
        $countStmt->execute($params);
        $total = (int)$countStmt->fetchColumn();

        // Selección de pacientes con joins para mostrar nombres amigables
        $sql = "SELECT p.*, td.nombre AS tipo_documento, g.nombre AS genero, d.nombre AS departamento, m.nombre AS municipio
                FROM paciente p
                JOIN tipos_documento td ON td.id = p.tipo_documento_id
                JOIN genero g ON g.id = p.genero_id
                JOIN departamentos d ON d.id = p.departamento_id
                JOIN municipios m ON m.id = p.municipio_id
                $condiciones
                ORDER BY p.created_at DESC
                LIMIT :offset, :limit";

        $stmt = $this->db->prepare($sql);
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v, PDO::PARAM_STR);
        }
        $stmt->bindValue(':offset', (int)$offset, PDO::PARAM_INT);
        $stmt->bindValue(':limit', (int)$porPagina, PDO::PARAM_INT);
        $stmt->execute();
        $pacientes = $stmt->fetchAll();

        return [
            'data' => $pacientes,
            'page' => $pagina,
            'per_page' => $porPagina,
            'total' => $total,
            'pages' => (int)ceil($total / $porPagina),
        ];
    }

    // Devuelve un paciente por su id (o null si no existe)
    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM paciente WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    // Alta de paciente (devuelve el id creado)
    public function create(array $data): int
    {
        $sql = 'INSERT INTO paciente (
            tipo_documento_id, numero_documento, nombre1, nombre2, apellido1, apellido2,
            genero_id, departamento_id, municipio_id, correo, foto_url
        ) VALUES (
            :tipo_documento_id, :numero_documento, :nombre1, :nombre2, :apellido1, :apellido2,
            :genero_id, :departamento_id, :municipio_id, :correo, :foto_url
        )';
        $stmt = $this->db->prepare($sql);
        $payload = [
            'tipo_documento_id' => $data['tipo_documento_id'],
            'numero_documento' => $data['numero_documento'],
            'nombre1' => $data['nombre1'],
            'nombre2' => $data['nombre2'] ?? null,
            'apellido1' => $data['apellido1'],
            'apellido2' => $data['apellido2'] ?? null,
            'genero_id' => $data['genero_id'],
            'departamento_id' => $data['departamento_id'],
            'municipio_id' => $data['municipio_id'],
            'correo' => $data['correo'],
            'foto_url' => $data['foto_url'] ?? null,
        ];
        $stmt->execute($payload);
        return (int)$this->db->lastInsertId();
    }

    // Actualiza un paciente existente
    public function updateById(int $id, array $data): bool
    {
        $sql = 'UPDATE paciente SET
            tipo_documento_id = :tipo_documento_id,
            numero_documento = :numero_documento,
            nombre1 = :nombre1,
            nombre2 = :nombre2,
            apellido1 = :apellido1,
            apellido2 = :apellido2,
            genero_id = :genero_id,
            departamento_id = :departamento_id,
            municipio_id = :municipio_id,
            correo = :correo,
            foto_url = :foto_url
            WHERE id = :id';
        $stmt = $this->db->prepare($sql);
        $payload = [
            'tipo_documento_id' => $data['tipo_documento_id'],
            'numero_documento' => $data['numero_documento'],
            'nombre1' => $data['nombre1'],
            'nombre2' => $data['nombre2'] ?? null,
            'apellido1' => $data['apellido1'],
            'apellido2' => $data['apellido2'] ?? null,
            'genero_id' => $data['genero_id'],
            'departamento_id' => $data['departamento_id'],
            'municipio_id' => $data['municipio_id'],
            'correo' => $data['correo'],
            'foto_url' => $data['foto_url'] ?? null,
            'id' => $id,
        ];
        return $stmt->execute($payload);
    }

    // Elimina un paciente por id (true si se borró)
    public function deleteById(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM paciente WHERE id = :id');
        return $stmt->execute(['id' => $id]);
    }
}
