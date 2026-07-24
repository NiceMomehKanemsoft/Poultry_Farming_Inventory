<?php
/**
 * Flock Model - Handles flock management operations
 * Author: Amazon Q Developer
 * Date: 2024
 */

class Flock {
    private $db;
    private $table = 'flocks';

    public function __construct($database) {
        $this->db = $database->connect();
    }

    public function create($data) {
        try {
            $query = "INSERT INTO {$this->table} (flock_name, breed, start_date, current_size, notes, image_path) 
                     VALUES (:flock_name, :breed, :start_date, :current_size, :notes, :image_path)";
            
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':flock_name', $data['flock_name']);
            $stmt->bindParam(':breed', $data['breed']);
            $stmt->bindParam(':start_date', $data['start_date']);
            $stmt->bindParam(':current_size', $data['current_size']);
            $stmt->bindParam(':notes', $data['notes']);
            $stmt->bindParam(':image_path', $data['image_path']);
            
            return $stmt->execute();
        } catch (PDOException $e) {
            error_log("Flock creation error: " . $e->getMessage());
            return false;
        }
    }

    public function getAll($limit = 10, $offset = 0, $search = '') {
        try {
            $whereClause = '';
            if (!empty($search)) {
                $whereClause = "WHERE flock_name LIKE :search OR breed LIKE :search";
            }
            
            $query = "SELECT *, DATEDIFF(CURDATE(), start_date) as age_days FROM {$this->table} {$whereClause} ORDER BY created_at DESC LIMIT :limit OFFSET :offset";
            $stmt = $this->db->prepare($query);
            
            if (!empty($search)) {
                $searchTerm = "%{$search}%";
                $stmt->bindParam(':search', $searchTerm);
            }
            
            $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
            $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
            $stmt->execute();
            
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Get flocks error: " . $e->getMessage());
            return [];
        }
    }

    public function findById($id) {
        try {
            $query = "SELECT *, DATEDIFF(CURDATE(), start_date) as age_days FROM {$this->table} WHERE id = :id";
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':id', $id);
            $stmt->execute();
            
            return $stmt->fetch();
        } catch (PDOException $e) {
            error_log("Find flock error: " . $e->getMessage());
            return false;
        }
    }

    public function update($id, $data) {
        try {
            $query = "UPDATE {$this->table} SET 
                     flock_name = :flock_name, 
                     breed = :breed, 
                     start_date = :start_date, 
                     current_size = :current_size, 
                     notes = :notes";
            
            if (isset($data['image_path'])) {
                $query .= ", image_path = :image_path";
            }
            
            $query .= " WHERE id = :id";
            
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':id', $id);
            $stmt->bindParam(':flock_name', $data['flock_name']);
            $stmt->bindParam(':breed', $data['breed']);
            $stmt->bindParam(':start_date', $data['start_date']);
            $stmt->bindParam(':current_size', $data['current_size']);
            $stmt->bindParam(':notes', $data['notes']);
            
            if (isset($data['image_path'])) {
                $stmt->bindParam(':image_path', $data['image_path']);
            }
            
            return $stmt->execute();
        } catch (PDOException $e) {
            error_log("Flock update error: " . $e->getMessage());
            return false;
        }
    }

    public function delete($id) {
        try {
            $query = "DELETE FROM {$this->table} WHERE id = :id";
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':id', $id);
            
            return $stmt->execute();
        } catch (PDOException $e) {
            error_log("Flock deletion error: " . $e->getMessage());
            return false;
        }
    }

    public function getTotalCount($search = '') {
        try {
            $whereClause = '';
            if (!empty($search)) {
                $whereClause = "WHERE flock_name LIKE :search OR breed LIKE :search";
            }
            
            $query = "SELECT COUNT(*) as total FROM {$this->table} {$whereClause}";
            $stmt = $this->db->prepare($query);
            
            if (!empty($search)) {
                $searchTerm = "%{$search}%";
                $stmt->bindParam(':search', $searchTerm);
            }
            
            $stmt->execute();
            $result = $stmt->fetch();
            return $result['total'];
        } catch (PDOException $e) {
            error_log("Count flocks error: " . $e->getMessage());
            return 0;
        }
    }

    public function getFlockStats() {
        try {
            $query = "SELECT 
                        COUNT(*) as total_flocks,
                        SUM(current_size) as total_birds,
                        AVG(age_days) as avg_age_days
                      FROM {$this->table}";
            $stmt = $this->db->prepare($query);
            $stmt->execute();
            
            return $stmt->fetch();
        } catch (PDOException $e) {
            error_log("Flock stats error: " . $e->getMessage());
            return ['total_flocks' => 0, 'total_birds' => 0, 'avg_age_days' => 0];
        }
    }

    public function getActiveFlocks() {
        try {
            $query = "SELECT id, flock_name FROM {$this->table} WHERE current_size > 0 ORDER BY flock_name";
            $stmt = $this->db->prepare($query);
            $stmt->execute();
            
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Get active flocks error: " . $e->getMessage());
            return [];
        }
    }
}
?>