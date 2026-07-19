<?php
namespace App\Models;

use App\Core\Model;
use PDO;

class User extends Model {
    protected $table = 'users';

    // Finds a user by their email address
    public function findByEmail($email) {
        $sql = "SELECT * FROM {$this->table} WHERE email = :email LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['email' => $email]);
        return $stmt->fetch();
    }

    // Finds a user by their remember me token
    public function findByRememberToken($token) {
        $sql = "SELECT * FROM {$this->table} WHERE remember_token = :token LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['token' => $token]);
        return $stmt->fetch();
    }

    // Updates a user's remember token
    public function updateRememberToken($id, $token) {
        return $this->update($id, ['remember_token' => $token]);
    }

    // Stores password reset token details
    public function setPasswordResetToken($email, $token, $expiry) {
        $sql = "UPDATE {$this->table} SET reset_token = :token, reset_expires_at = :expiry WHERE email = :email";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            'token' => $token,
            'expiry' => $expiry,
            'email' => $email
        ]);
    }

    // Finds a user by a valid, unexpired password reset token
    public function findByResetToken($token) {
        $sql = "SELECT * FROM {$this->table} WHERE reset_token = :token AND reset_expires_at > :now LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'token' => $token,
            'now' => date('Y-m-d H:i:s')
        ]);
        return $stmt->fetch();
    }

    // Resets the user's password and clears reset token fields
    public function resetPassword($id, $passwordHash) {
        return $this->update($id, [
            'password_hash' => $passwordHash,
            'reset_token' => null,
            'reset_expires_at' => null
        ]);
    }
}
