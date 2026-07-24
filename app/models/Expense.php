<?php
/**
 * Expense Model - Handles expense management operations
 * Author: Amazon Q Developer
 * Date: 2024
 */

class Expense {
    private $db;
    private $table = 'expenses';

    public function __construct($database) {
        $this->db = $database->connect();
    }

    public function create($data) {
        try {
            $query = "INSERT INTO {$this->table} (expense_type, amount, expense_date, description, receipt_path) 
                     VALUES (:expense_type, :amount, :expense_date, :description, :receipt_path)";
            
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':expense_type', $data['expense_type']);
            $stmt->bindParam(':amount', $data['amount']);
            $stmt->bindParam(':expense_date', $data['expense_date']);
            $stmt->bindParam(':description', $data['description']);
            $stmt->bindParam(':receipt_path', $data['receipt_path']);
            
            return $stmt->execute();
        } catch (PDOException $e) {
            error_log("Expense creation error: " . $e->getMessage());
            return false;
        }
    }

    public function getAll($limit = 10, $offset = 0, $search = '') {
        try {
            $whereClause = '';
            if (!empty($search)) {
                $whereClause = "WHERE expense_type LIKE :search OR description LIKE :search";
            }
            
            $query = "SELECT * FROM {$this->table} {$whereClause} ORDER BY expense_date DESC, created_at DESC LIMIT :limit OFFSET :offset";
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
            error_log("Get expenses error: " . $e->getMessage());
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
            error_log("Find expense error: " . $e->getMessage());
            return false;
        }
    }

    public function update($id, $data) {
        try {
            $query = "UPDATE {$this->table} SET 
                     expense_type = :expense_type, 
                     amount = :amount, 
                     expense_date = :expense_date, 
                     description = :description";
            
            if (isset($data['receipt_path'])) {
                $query .= ", receipt_path = :receipt_path";
            }
            
            $query .= " WHERE id = :id";
            
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':id', $id);
            $stmt->bindParam(':expense_type', $data['expense_type']);
            $stmt->bindParam(':amount', $data['amount']);
            $stmt->bindParam(':expense_date', $data['expense_date']);
            $stmt->bindParam(':description', $data['description']);
            
            if (isset($data['receipt_path'])) {
                $stmt->bindParam(':receipt_path', $data['receipt_path']);
            }
            
            return $stmt->execute();
        } catch (PDOException $e) {
            error_log("Expense update error: " . $e->getMessage());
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
            error_log("Expense deletion error: " . $e->getMessage());
            return false;
        }
    }

    public function getTotalCount($search = '') {
        try {
            $whereClause = '';
            if (!empty($search)) {
                $whereClause = "WHERE expense_type LIKE :search OR description LIKE :search";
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
            error_log("Count expenses error: " . $e->getMessage());
            return 0;
        }
    }

    public function getExpenseStats($days = 30) {
        try {
            $query = "SELECT 
                        COUNT(*) as total_expenses,
                        SUM(amount) as total_amount,
                        AVG(amount) as avg_expense_amount
                      FROM {$this->table} 
                      WHERE expense_date >= DATE_SUB(CURDATE(), INTERVAL :days DAY)";
            
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':days', $days);
            $stmt->execute();
            
            return $stmt->fetch();
        } catch (PDOException $e) {
            error_log("Expense stats error: " . $e->getMessage());
            return ['total_expenses' => 0, 'total_amount' => 0, 'avg_expense_amount' => 0];
        }
    }

    public function getExpensesByCategory($days = 30) {
        try {
            $query = "SELECT 
                        expense_type,
                        SUM(amount) as total_amount,
                        COUNT(*) as count
                      FROM {$this->table} 
                      WHERE expense_date >= DATE_SUB(CURDATE(), INTERVAL :days DAY)
                      GROUP BY expense_type
                      ORDER BY total_amount DESC";
            
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':days', $days);
            $stmt->execute();
            
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Expenses by category error: " . $e->getMessage());
            return [];
        }
    }
}
?>