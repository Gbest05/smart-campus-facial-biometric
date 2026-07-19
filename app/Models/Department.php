<?php
namespace App\Models;

use App\Core\Model;
use PDO;

class Department extends Model {
    protected $table = 'departments';

    // Finds department by unique code
    public function findByCode($code) {
        $sql = "SELECT * FROM {$this->table} WHERE code = :code LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['code' => $code]);
        return $stmt->fetch();
    }

    // Retrieves all departments with their parent faculty info
    public function allWithFaculty() {
        $sql = "SELECT d.*, f.name as faculty_name, f.code as faculty_code 
                FROM {$this->table} d
                JOIN faculties f ON d.faculty_id = f.id
                ORDER BY f.name ASC, d.name ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    // Retrieves all departments associated with a specific faculty
    public function getByFaculty($facultyId) {
        $sql = "SELECT * FROM {$this->table} WHERE faculty_id = :faculty_id ORDER BY name ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['faculty_id' => $facultyId]);
        return $stmt->fetchAll();
    }
}
