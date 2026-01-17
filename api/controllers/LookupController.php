<?php
require_once __DIR__ . '/../helpers/Response.php';
require_once __DIR__ . '/../database/connection.php';

class LookupController
{

 private PDO $db;

public function __construct()
{
    $this->db = db();
}

   
    public function departamentos(): void
    {
     $consulta = $this->db->query('SELECT id, nombre FROM departamentos ORDER BY nombre');
     Response::json($consulta->fetchAll());
    }

   
    public function municipios(): void
    {
        $parametros = [];
        $filtro = '';
        if (isset($_GET['departamento_id']) && $_GET['departamento_id'] !== '') {
        $filtro = 'WHERE departamento_id = :departamento_id';
         $parametros[':departamento_id'] = (int)$_GET['departamento_id'];
        }
        $sql = 'SELECT id, departamento_id, nombre FROM municipios ' . $filtro . ' ORDER BY nombre';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($parametros);
        Response::json($stmt->fetchAll());
    }

   
    public function generos(): void
    {
      $consulta = $this->db->query('SELECT id, nombre FROM genero ORDER BY nombre');
        Response::json($consulta->fetchAll());
    }

    
public function tiposDocumento(): void
    {
     $consulta = $this->db->query('SELECT id, nombre FROM tipos_documento ORDER BY nombre');
     Response::json($consulta->fetchAll());
    }
}
