<?php
require_once __DIR__ . '/../database/connection.php';

class BaseModel
{
    protected PDO $db;

    public function __construct()
    {
        $this->db = db();
    }
}
