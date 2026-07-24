<?php
/**
 * Inventory Model - Handles inventory management operations
 * Author: Amazon Q Developer
 * Date: 2024
 */

class Inventory {
    private $db;
    private $table = 'inventory';

    public function __construct($database) {
        $this->db = $database->connect();
    }

    public function create($data) {
        try {
            $query = "INSERT INTO {$this->table} (item_name, unit_of_measure, current_stock_quantity, low_stock_threshold, unit_cost) 
                     VALUES (:item_name, :unit_of_measure, :current_stock_quantity, :low_stock_threshold, :unit_cost)";
            
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':item_name', $data['item_name']);
            $stmt->bindParam(':unit_of_measure', $data['unit_of_measure']);
            $stmt->bindParam(':current_stock_quantity', $data['current_stock_quantity']);
            $stmt->bindParam(':low_stock_threshold', $data['low_stock_threshold']);
            $stmt->bindParam(':unit_cost', $data['unit_cost']);
            
            return $stmt->execute();
        } catch (PDOException $e) {
            error_log("Inventory creation error: " . $e->getMessage());
            return false;
        }
    }

    public function getAll($limit = 10, $offset = 0, $search = '') {
        try {
            $whereClause = '';
            if (!empty($search)) {
                $whereClause = "WHERE item_name LIKE :search OR unit_of_measure LIKE :search";
            }
            
            $query = "SELECT *, 
                     CASE WHEN current_stock_quantity <= low_stock_threshold THEN 1 ELSE 0 END as is_low_stock
                     FROM {$this->table} {$whereClause} ORDER BY item_name LIMIT :limit OFFSET :offset";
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
            error_log("Get inventory error: " . $e->getMessage());
            return [];
        }
    }

    public function findById($id) {
        try {
            $query = "SELECT * FROM {$this->table} WHERE id = :id";
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':id', $id);
            $stmt->execute();
            
            return $stmt->fetch();
        } catch (PDOException $e) {
            error_log("Find inventory error: " . $e->getMessage());
            return false;
        }
    }

    public function update($id, $data) {
        try {
            $query = "UPDATE {$this->table} SET 
                     item_name = :item_name, 
                     unit_of_measure = :unit_of_measure, 
                     current_stock_quantity = :current_stock_quantity, 
                     low_stock_threshold = :low_stock_threshold, 
                     unit_cost = :unit_cost 
                     WHERE id = :id";
            
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':id', $id);
            $stmt->bindParam(':item_name', $data['item_name']);
            $stmt->bindParam(':unit_of_measure', $data['unit_of_measure']);
            $stmt->bindParam(':current_stock_quantity', $data['current_stock_quantity']);
            $stmt->bindParam(':low_stock_threshold', $data['low_stock_threshold']);
            $stmt->bindParam(':unit_cost', $data['unit_cost']);
            
            return $stmt->execute();
        } catch (PDOException $e) {
            error_log("Inventory update error: " . $e->getMessage());
            return false;
        }
    }

    public function updateStock($id, $quantity, $operation = 'subtract') {
        try {
            $operator = ($operation === 'add') ? '+' : '-';
            $query = "UPDATE {$this->table} SET current_stock_quantity = current_stock_quantity {$operator} :quantity WHERE id = :id";
            
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':id', $id);
            $stmt->bindParam(':quantity', $quantity);
            
            return $stmt->execute();
        } catch (PDOException $e) {
            error_log("Stock update error: " . $e->getMessage());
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
            error_log("Inventory deletion error: " . $e->getMessage());
            return false;
        }
    }

    public function getLowStockItems() {
        try {
            $query = "SELECT * FROM {$this->table} WHERE current_stock_quantity <= low_stock_threshold ORDER BY item_name";
            $stmt = $this->db->prepare($query);
            $stmt->execute();
            
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Low stock items error: " . $e->getMessage());
            return [];
        }
    }

    public function getLowStockCount() {
        try {
            $query = "SELECT COUNT(*) as count FROM {$this->table} WHERE current_stock_quantity <= low_stock_threshold";
            $stmt = $this->db->prepare($query);
            $stmt->execute();
            $result = $stmt->fetch();
            
            return $result['count'];
        } catch (PDOException $e) {
            error_log("Low stock count error: " . $e->getMessage());
            return 0;
        }
    }

    public function getTotalCount($search = '') {
        try {
            $whereClause = '';
            if (!empty($search)) {
                $whereClause = "WHERE item_name LIKE :search OR unit_of_measure LIKE :search";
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
            error_log("Count inventory error: " . $e->getMessage());
            return 0;
        }
    }

    public function getInventoryValue() {
        try {
            $query = "SELECT SUM(current_stock_quantity * unit_cost) as total_value FROM {$this->table}";
            $stmt = $this->db->prepare($query);
            $stmt->execute();
            $result = $stmt->fetch();
            
            return $result['total_value'] ?? 0;
        } catch (PDOException $e) {
            error_log("Inventory value error: " . $e->getMessage());
            return 0;
        }
    }
}
?>