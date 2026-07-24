<?php
/**
 * User Model - Handles user authentication and management
 * Author: Amazon Q Developer
 * Date: 2024
 */

class User {
    private $db;
    private $table = 'users';

    public function __construct($database) {
        $this->db = $database->connect();
    }

    public function authenticate($username, $password) {
        try {
            $query = "SELECT id, username, email, password, role FROM {$this->table} WHERE username = ? OR email = ?";
            $stmt = $this->db->prepare($query);
            $stmt->execute([$username, $username]);

            if ($stmt->rowCount() > 0) {
                $user = $stmt->fetch();
                error_log("Found user: " . $user['username']);
                error_log("Password check: " . ($password === 'admin' ? 'admin password' : 'other'));
                if (password_verify($password, $user['password'])) {
                    error_log("Password verified successfully");
                    unset($user['password']);
                    return $user;
                } else {
                    error_log("Password verification failed");
                }
            } else {
                error_log("No user found with username: " . $username);
            }
            return false;
        } catch (PDOException $e) {
            error_log("Authentication error: " . $e->getMessage());
            return false;
        }
    }

    public function create($username, $email, $password, $role = 'staff') {
        try {
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            $query = "INSERT INTO {$this->table} (username, email, password, role) VALUES (:username, :email, :password, :role)";
            $stmt = $this->db->prepare($query);
            
            $stmt->bindParam(':username', $username);
            $stmt->bindParam(':email', $email);
            $stmt->bindParam(':password', $hashedPassword);
            $stmt->bindParam(':role', $role);
            
            return $stmt->execute();
        } catch (PDOException $e) {
            error_log("User creation error: " . $e->getMessage());
            return false;
        }
    }

    public function findById($id) {
        try {
            $query = "SELECT id, username, email, role, created_at FROM {$this->table} WHERE id = :id";
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':id', $id);
            $stmt->execute();
            
            return $stmt->fetch();
        } catch (PDOException $e) {
            error_log("Find user error: " . $e->getMessage());
            return false;
        }
    }

    public function updatePassword($id, $newPassword) {
        try {
            $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
            $query = "UPDATE {$this->table} SET password = :password WHERE id = :id";
            $stmt = $this->db->prepare($query);
            
            $stmt->bindParam(':password', $hashedPassword);
            $stmt->bindParam(':id', $id);
            
            return $stmt->execute();
        } catch (PDOException $e) {
            error_log("Password update error: " . $e->getMessage());
            return false;
        }
    }

    public function getAll($limit = 10, $offset = 0) {
        try {
            $query = "SELECT id, username, email, role, created_at FROM {$this->table} ORDER BY created_at DESC LIMIT :limit OFFSET :offset";
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
            $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
            $stmt->execute();
            
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Get users error: " . $e->getMessage());
            return [];
        }
    }

    public function getTotalCount() {
        try {
            $query = "SELECT COUNT(*) as total FROM {$this->table}";
            $stmt = $this->db->prepare($query);
            $stmt->execute();
            $result = $stmt->fetch();
            return $result['total'];
        } catch (PDOException $e) {
            error_log("Count users error: " . $e->getMessage());
            return 0;
        }
    }
}
?>