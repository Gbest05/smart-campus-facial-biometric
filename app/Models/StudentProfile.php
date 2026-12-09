<?php
namespace App\Models;

use App\Core\Model;
use PDO;

class StudentProfile extends Model {
    protected $table = 'student_profiles';

    // Finds a student profile by user ID
    public function findByUserId($userId) {
        $sql = "SELECT * FROM {$this->table} WHERE user_id = :user_id LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['user_id' => $userId]);
        return $stmt->fetch();
    }

    // Finds a student profile by matric number
    public function findByMatricNumber($matricNumber) {
        $sql = "SELECT * FROM {$this->table} WHERE matric_number = :matric LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['matric' => $matricNumber]);
        return $stmt->fetch();
    }

    // Fetches full student profile details including user status, department, and faculty names
    public function getProfileWithDetails($userId) {
        $sql = "SELECT sp.*, u.email, u.status, u.role, 
                       f.name as faculty_name, f.code as faculty_code,
                       d.name as department_name, d.code as department_code
                FROM {$this->table} sp
                JOIN users u ON sp.user_id = u.id
                JOIN faculties f ON sp.faculty_id = f.id
                JOIN departments d ON sp.department_id = d.id
                WHERE sp.user_id = :user_id LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['user_id' => $userId]);
        return $stmt->fetch();
    }

    // Updates face enrollment status flag
    public function updateFaceEnrolledStatus($userId, $status = 1) {
        $sql = "UPDATE {$this->table} SET face_enrolled = :status, updated_at = :now WHERE user_id = :user_id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            'status' => $status,
            'user_id' => $userId,
            'now' => date('Y-m-d H:i:s')
        ]);
    }

    // Saves the enrolled 128-D biometric face embedding JSON in the database
    public function saveFaceEmbedding($userId, string $embeddingJson) {
        $sql = "UPDATE {$this->table} SET face_embedding = :embedding, face_enrolled = 1, updated_at = :now WHERE user_id = :user_id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            'embedding' => $embeddingJson,
            'user_id' => $userId,
            'now' => date('Y-m-d H:i:s')
        ]);
    }

    // Retrieves the enrolled biometric face embedding array for a user
    public function getFaceEmbedding($userId): ?array {
        $sql = "SELECT face_embedding FROM {$this->table} WHERE user_id = :user_id LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['user_id' => $userId]);
        $raw = $stmt->fetchColumn();
        if (empty($raw)) {
            return null;
        }
        $decoded = json_decode($raw, true);
        return is_array($decoded) ? $decoded : null;
    }

    // Clears face enrollment and stored embedding (forces re-enrollment)
    public function clearFaceEmbedding($userId) {
        $sql = "UPDATE {$this->table} SET face_embedding = NULL, face_enrolled = 0, updated_at = :now WHERE user_id = :user_id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            'user_id' => $userId,
            'now' => date('Y-m-d H:i:s')
        ]);
    }
}
