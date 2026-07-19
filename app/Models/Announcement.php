<?php
namespace App\Models;

use App\Core\Model;
use PDO;

class Announcement extends Model {
    protected $table = 'announcements';

    // Fetches recent announcements with admin creator details
    public function getLatest($limit = 5) {
        $sql = "SELECT a.*, u.email as creator_email 
                FROM {$this->table} a
                JOIN users u ON a.created_by = u.id
                ORDER BY a.created_at DESC 
                LIMIT :limit";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
