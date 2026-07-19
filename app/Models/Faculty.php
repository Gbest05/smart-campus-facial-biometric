<?php
namespace App\Models;

use App\Core\Model;
use PDO;

class Faculty extends Model {
    protected $table = 'faculties';

    // Finds faculty by unique code
    public function findByCode($code) {
        $sql = "SELECT * FROM {$this->table} WHERE code = :code LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['code' => $code]);
        return $stmt->fetch();
    }
}
