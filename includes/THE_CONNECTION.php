<?php

require_once __DIR__ . '/config.php';

class Database
{
    private $conn;

    public function connectDB()
    {
        if ($this->conn === null) {
            try {
                $this->conn = db_pdo();
            } catch (PDOException $exception) {
                error_log('Connection error: ' . $exception->getMessage());
                throw new Exception('Database connection failed.');
            }
        }

        return $this->conn;
    }

    public function closeConnection() {
        $this->conn = null;
    }
}
