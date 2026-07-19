<?php
namespace App\Models;

use App\Core\Model;
use PDO;

class Setting extends Model {
    protected $table = 'settings';
    protected $primaryKey = 'key';

    // Fetches all settings as key-value pairs
    public function getKeyValuePairs() {
        $sql = "SELECT key, value FROM {$this->table}";
        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        $results = $stmt->fetchAll();

        $settings = [];
        foreach ($results as $row) {
            $settings[$row['key']] = $row['value'];
        }
        return $settings;
    }

    // Gets a single setting value
    public function get($key, $default = null) {
        $sql = "SELECT value FROM {$this->table} WHERE key = :key LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['key' => $key]);
        $val = $stmt->fetchColumn();
        return $val !== false ? $val : $default;
    }

    // Sets a setting key-value pair
    public function set($key, $value) {
        $sql = "INSERT OR REPLACE INTO {$this->table} (key, value) VALUES (:key, :value)";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            'key' => $key,
            'value' => $value
        ]);
    }
}
