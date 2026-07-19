<?php
namespace App\Models;

use App\Core\Model;
use PDO;

class AuditLog extends Model {
    protected $table = 'audit_logs';

    // Inserts a new audit log record
    public static function log($userId, $action, $details = null) {
        $db = \App\Core\Database::getInstance()->getConnection();
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        
        $sql = "INSERT INTO audit_logs (user_id, action, details, ip_address) VALUES (:user_id, :action, :details, :ip)";
        $stmt = $db->prepare($sql);
        return $stmt->execute([
            'user_id' => $userId,
            'action' => $action,
            'details' => $details,
            'ip' => $ip
        ]);
    }

    // Fetches recent audit logs with user emails
    public function getRecentWithUser($limit = 100) {
        $sql = "SELECT al.*, u.email 
                FROM {$this->table} al
                LEFT JOIN users u ON al.user_id = u.id
                ORDER BY al.created_at DESC 
                LIMIT :limit";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
