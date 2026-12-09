<?php
namespace App\Core;

use PDO;
use PDOException;

class Database {
    private static $instance = null;
    private $connection;

    private function __construct() {
        try {
            $this->connection = new PDO("sqlite:" . DATABASE_PATH);
            $this->connection->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $this->connection->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
            
            // Enable SQLite foreign key constraints
            $this->connection->exec("PRAGMA foreign_keys = ON;");

            // Auto-migrate: ensure face_embedding column exists on student_profiles
            $this->ensureBiometricSchema();
        } catch (PDOException $e) {
            // Log connection failure and terminate
            error_log("Database connection error: " . $e->getMessage());
            die("Database Connection Error. Please verify database path and permissions.");
        }
    }

    private function ensureBiometricSchema() {
        try {
            $cols = $this->connection->query("PRAGMA table_info(student_profiles)")->fetchAll();
            if (!empty($cols)) {
                $hasEmbedding = false;
                foreach ($cols as $col) {
                    if (($col['name'] ?? '') === 'face_embedding') {
                        $hasEmbedding = true;
                        break;
                    }
                }
                if (!$hasEmbedding) {
                    $this->connection->exec("ALTER TABLE student_profiles ADD COLUMN face_embedding TEXT DEFAULT NULL;");
                }
            }
        } catch (PDOException $e) {
            error_log("Schema check warning: " . $e->getMessage());
        }
    }

    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function getConnection() {
        return $this->connection;
    }
}
