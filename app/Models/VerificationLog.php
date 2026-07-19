<?php
namespace App\Models;

use App\Core\Model;
use PDO;

class VerificationLog extends Model {
    protected $table = 'verification_logs';

    // Logs a facial verification attempt
    public function logVerification($userId, $score, $status, $photoPath = null) {
        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
        $browser = $this->parseBrowser($userAgent);
        $device = $this->parseDevice($userAgent);
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        
        return $this->create([
            'user_id' => $userId,
            'date' => date('Y-m-d'),
            'time' => date('H:i:s'),
            'device' => $device,
            'browser' => $browser,
            'ip_address' => $ip,
            'score' => $score,
            'status' => $status,
            'photo_path' => $photoPath
        ]);
    }

    // Fetches verification history for a specific student
    public function getLogsForUser($userId) {
        $sql = "SELECT vl.*, sp.full_name, sp.matric_number 
                FROM {$this->table} vl
                JOIN student_profiles sp ON vl.user_id = sp.user_id
                WHERE vl.user_id = :user_id 
                ORDER BY vl.date DESC, vl.time DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['user_id' => $userId]);
        return $stmt->fetchAll();
    }

    // Advanced search and filters for administrator logs review
    public function getLogsFiltered($filters = []) {
        $sql = "SELECT vl.*, u.email, sp.full_name, sp.matric_number, d.name as department_name, f.name as faculty_name
                FROM {$this->table} vl
                JOIN users u ON vl.user_id = u.id
                JOIN student_profiles sp ON vl.user_id = sp.user_id
                JOIN departments d ON sp.department_id = d.id
                JOIN faculties f ON sp.faculty_id = f.id";
        
        $whereClauses = [];
        $params = [];

        // Date filters
        if (!empty($filters['date_range'])) {
            switch ($filters['date_range']) {
                case 'today':
                    $whereClauses[] = "vl.date = :today";
                    $params['today'] = date('Y-m-d');
                    break;
                case 'yesterday':
                    $whereClauses[] = "vl.date = :yesterday";
                    $params['yesterday'] = date('Y-m-d', strtotime('-1 day'));
                    break;
                case 'week':
                    $whereClauses[] = "vl.date >= :start_of_week";
                    $params['start_of_week'] = date('Y-m-d', strtotime('monday this week'));
                    break;
                case 'month':
                    $whereClauses[] = "vl.date >= :start_of_month";
                    $params['start_of_month'] = date('Y-m-01');
                    break;
            }
        }

        // Department filter
        if (!empty($filters['department_id'])) {
            $whereClauses[] = "sp.department_id = :dept_id";
            $params['dept_id'] = $filters['department_id'];
        }

        // Status filter (success / failed)
        if (!empty($filters['status'])) {
            $whereClauses[] = "vl.status = :status";
            $params['status'] = $filters['status'];
        }

        // Search query (matric number or student name)
        if (!empty($filters['search'])) {
            $whereClauses[] = "(sp.full_name LIKE :search OR sp.matric_number LIKE :search OR u.email LIKE :search)";
            $params['search'] = '%' . $filters['search'] . '%';
        }

        if (count($whereClauses) > 0) {
            $sql .= " WHERE " . implode(" AND ", $whereClauses);
        }

        $sql .= " ORDER BY vl.date DESC, vl.time DESC";

        if (isset($filters['limit'])) {
            $sql .= " LIMIT :limit";
            $stmt = $this->db->prepare($sql);
            // Bind value with type for limit
            foreach ($params as $k => $v) {
                $stmt->bindValue(':' . $k, $v);
            }
            $stmt->bindValue(':limit', (int)$filters['limit'], PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll();
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    // Helper to parse browser name from User Agent
    private function parseBrowser($userAgent) {
        if (strpos($userAgent, 'MSIE') !== false || strpos($userAgent, 'Trident') !== false) return 'Internet Explorer';
        if (strpos($userAgent, 'Edge') !== false || strpos($userAgent, 'Edg') !== false) return 'Edge';
        if (strpos($userAgent, 'Firefox') !== false) return 'Firefox';
        if (strpos($userAgent, 'Chrome') !== false) return 'Chrome';
        if (strpos($userAgent, 'Safari') !== false) return 'Safari';
        if (strpos($userAgent, 'Opera') !== false || strpos($userAgent, 'OPR') !== false) return 'Opera';
        return 'Unknown Browser';
    }

    // Helper to parse device type from User Agent
    private function parseDevice($userAgent) {
        if (preg_match('/(tablet|ipad|playbook|silk)|(android(?!.*mobi))/i', $userAgent)) return 'Tablet';
        if (preg_match('/(mobi|ipod|iphone|blackberry|opera mini|iemobile)/i', $userAgent)) return 'Mobile';
        return 'Desktop';
    }
}
