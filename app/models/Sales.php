<?php
/**
 * Sales Model - Handles sales management operations
 * Author: Amazon Q Developer
 * Date: 2024
 */

class Sales {
    private $db;
    private $table = 'sales';

    public function __construct($database) {
        $this->db = $database->connect();
    }

    public function create($data) {
        try {
            $query = "INSERT INTO {$this->table} (product_type, flock_id, quantity, unit_price, sale_date, customer_name, notes) 
                     VALUES (:product_type, :flock_id, :quantity, :unit_price, :sale_date, :customer_name, :notes)";
            
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':product_type', $data['product_type']);
            $stmt->bindParam(':flock_id', $data['flock_id']);
            $stmt->bindParam(':quantity', $data['quantity']);
            $stmt->bindParam(':unit_price', $data['unit_price']);
            $stmt->bindParam(':sale_date', $data['sale_date']);
            $stmt->bindParam(':customer_name', $data['customer_name']);
            $stmt->bindParam(':notes', $data['notes']);
            
            return $stmt->execute();
        } catch (PDOException $e) {
            error_log("Sales creation error: " . $e->getMessage());
            return false;
        }
    }

    public function getAll($limit = 10, $offset = 0, $search = '') {
        try {
            $whereClause = '';
            if (!empty($search)) {
                $whereClause = "WHERE s.customer_name LIKE :search OR s.product_type LIKE :search";
            }
            
            $query = "SELECT s.*, f.flock_name 
                     FROM {$this->table} s 
                     LEFT JOIN flocks f ON s.flock_id = f.id 
                     {$whereClause} 
                     ORDER BY s.sale_date DESC, s.created_at DESC 
                     LIMIT :limit OFFSET :offset";
            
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
            error_log("Get sales error: " . $e->getMessage());
            return [];
        }
    }

    public function findById($id) {
        try {
            $query = "SELECT s.*, f.flock_name 
                     FROM {$this->table} s 
                     LEFT JOIN flocks f ON s.flock_id = f.id 
                     WHERE s.id = :id";
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':id', $id);
            $stmt->execute();
            
            return $stmt->fetch();
        } catch (PDOException $e) {
            error_log("Find sale error: " . $e->getMessage());
            return false;
        }
    }

    public function update($id, $data) {
        try {
            $query = "UPDATE {$this->table} SET 
                     product_type = :product_type, 
                     flock_id = :flock_id, 
                     quantity = :quantity, 
                     unit_price = :unit_price, 
                     sale_date = :sale_date, 
                     customer_name = :customer_name, 
                     notes = :notes 
                     WHERE id = :id";
            
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':id', $id);
            $stmt->bindParam(':product_type', $data['product_type']);
            $stmt->bindParam(':flock_id', $data['flock_id']);
            $stmt->bindParam(':quantity', $data['quantity']);
            $stmt->bindParam(':unit_price', $data['unit_price']);
            $stmt->bindParam(':sale_date', $data['sale_date']);
            $stmt->bindParam(':customer_name', $data['customer_name']);
            $stmt->bindParam(':notes', $data['notes']);
            
            return $stmt->execute();
        } catch (PDOException $e) {
            error_log("Sales update error: " . $e->getMessage());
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
            error_log("Sales deletion error: " . $e->getMessage());
            return false;
        }
    }

    public function getTotalCount($search = '') {
        try {
            $whereClause = '';
            if (!empty($search)) {
                $whereClause = "WHERE customer_name LIKE :search OR product_type LIKE :search";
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
            error_log("Count sales error: " . $e->getMessage());
            return 0;
        }
    }

    public function getSalesStats($days = 30) {
        try {
            $query = "SELECT 
                        COUNT(*) as total_sales,
                        SUM(total_amount) as total_revenue,
                        AVG(total_amount) as avg_sale_amount,
                        SUM(CASE WHEN product_type = 'Eggs' THEN quantity ELSE 0 END) as total_eggs_sold,
                        SUM(CASE WHEN product_type = 'Meat' THEN quantity ELSE 0 END) as total_meat_sold
                      FROM {$this->table} 
                      WHERE sale_date >= DATE_SUB(CURDATE(), INTERVAL :days DAY)";
            
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':days', $days);
            $stmt->execute();
            
            return $stmt->fetch();
        } catch (PDOException $e) {
            error_log("Sales stats error: " . $e->getMessage());
            return ['total_sales' => 0, 'total_revenue' => 0, 'avg_sale_amount' => 0, 'total_eggs_sold' => 0, 'total_meat_sold' => 0];
        }
    }

    public function getSalesTrend($days = 7) {
        try {
            $query = "SELECT 
                        sale_date,
                        SUM(total_amount) as daily_revenue,
                        COUNT(*) as daily_sales
                      FROM {$this->table} 
                      WHERE sale_date >= DATE_SUB(CURDATE(), INTERVAL :days DAY)
                      GROUP BY sale_date
                      ORDER BY sale_date";
            
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':days', $days);
            $stmt->execute();
            
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Sales trend error: " . $e->getMessage());
            return [];
        }
    }
}
?>