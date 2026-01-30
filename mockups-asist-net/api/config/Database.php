<?php
class Database {
    private $db_file;
    private $conn = null;

    public function __construct() {
        date_default_timezone_set('America/Bogota');
        $this->db_file = 'C:/wamp64/www/YanguasEjercicios/mockups-asist-net/database/Asistnet.db';
    }

    public function getConnection() {
        if ($this->conn !== null) {
            return $this->conn;
        }

        try {
            if (!file_exists($this->db_file)) {
                throw new Exception("CRITICO: No se encuentra la BD en: " . $this->db_file);
            }

            $this->conn = new PDO("sqlite:" . $this->db_file);
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $this->conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
            $this->conn->exec('PRAGMA foreign_keys = ON;');
            
            return $this->conn;

        } catch (PDOException $e) {
            // Log interno, no mostrar al usuario para evitar JSON malformado
            error_log("Connection Error: " . $e->getMessage());
            throw new Exception("Error de conexión a base de datos");
        }
    }
    
    // Método auxiliar para depuración, fuera de getConnection
    public function getDbPath() {
        return $this->db_file;
    }
}
?>
