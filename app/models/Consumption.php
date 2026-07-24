<?php
/**
 * Consumption Model - Handles consumption tracking operations
 * Author: Amazon Q Developer
 * Date: 2024
 */

class Consumption {
    private $db;
    private $table = 'consumption_logs';

    public function __construct($database) {
        $this->db = $database->connect();
    }

    public function create($data) {
        try {
            // Start transaction
            $this->db->beginTransaction();
            
            // Insert consumption log
            $query = "INSERT INTO {$this->table} (flock_id, inventory_id, quantity_consumed, consumption_date, notes) 
                     VALUES (:flock_id, :inventory_id, :quantity_consumed, :consumption_date, :notes)";
            
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':flock_id', $data['flock_id']);
            $stmt->bindParam(':inventory_id', $data['inventory_id']);
            $stmt->bindParam(':quantity_consumed', $data['quantity_consumed']);
            $stmt->bindParam(':consumption_date', $data['consumption_date']);
            $stmt->bindParam(':notes', $data['notes']);
            
            $result = $stmt->execute();
            
            if ($result) {
                // Update inventory stock
                $updateQuery = "UPDATE inventory SET current_stock_quantity = current_stock_quantity - :quantity WHERE id = :inventory_id";
                $updateStmt = $this->db->prepare($updateQuery);
                $updateStmt->bindParam(':quantity', $data['quantity_consumed']);
                $updateStmt->bindParam(':inventory_id', $data['inventory_id']);
                $updateResult = $updateStmt->execute();
                
                if ($updateResult) {
                    $this->db->commit();
                    return true;
                } else {
                    $this->db->rollback();
                    return false;
                }
            } else {
                $this->db->rollback();
                return false;
            }
        } catch (PDOException $e) {
            $this->db->rollback();
            error_log("Consumption creation error: " . $e->getMessage());
            return false;
        }
    }

    public function getAll($limit = 10, $offset = 0, $flockId = null) {
        try {
            $whereClause = '';
            if ($flockId) {
                $whereClause = "WHERE c.flock_id = :flock_id";
            }
            
            $query = "SELECT c.*, f.flock_name, i.item_name, i.unit_of_measure 
                     FROM {$this->table} c 
                     JOIN flocks f ON c.flock_id = f.id 
                     JOIN inventory i ON c.inventory_id = i.id 
                     {$whereClause} 
                     ORDER BY c.consumption_date DESC, c.created_at DESC 
                     LIMIT :limit OFFSET :offset";
            
            $stmt = $this->db->prepare($query);
            
            if ($flockId) {
                $stmt->bindParam(':flock_id', $flockId);
            }
            
            $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
            $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
            $stmt->execute();
            
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Get consumption logs error: " . $e->getMessage());
            return [];
        }
    }

    public function findById($id) {
        try {
            $query = "SELECT c.*, f.flock_name, i.item_name, i.unit_of_measure 
                     FROM {$this->table} c 
                     JOIN flocks f ON c.flock_id = f.id 
                     JOIN inventory i ON c.inventory_id = i.id 
                     WHERE c.id = :id";
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':id', $id);
            $stmt->execute();
            
            return $stmt->fetch();
        } catch (PDOException $e) {
            error_log("Find consumption log error: " . $e->getMessage());
            return false;
        }
    }

    public function delete($id) {
        try {
            // Get consumption details before deletion
            $consumption = $this->findById($id);
            if (!$consumption) {
                return false;
            }
            
            // Start transaction
            $this->db->beginTransaction();
            
            // Restore inventory stock
            $restoreQuery = "UPDATE inventory SET current_stock_quantity = current_stock_quantity + :quantity WHERE id = :inventory_id";
            $restoreStmt = $this->db->prepare($restoreQuery);
            $restoreStmt->bindParam(':quantity', $consumption['quantity_consumed']);
            $restoreStmt->bindParam(':inventory_id', $consumption['inventory_id']);
            $restoreResult = $restoreStmt->execute();
            
            if ($restoreResult) {
                // Delete consumption log
                $deleteQuery = "DELETE FROM {$this->table} WHERE id = :id";
                $deleteStmt = $this->db->prepare($deleteQuery);
                $deleteStmt->bindParam(':id', $id);
                $deleteResult = $deleteStmt->execute();
                
                if ($deleteResult) {
                    $this->db->commit();
                    return true;
                } else {
                    $this->db->rollback();
                    return false;
                }
            } else {
                $this->db->rollback();
                return false;
            }
        } catch (PDOException $e) {
            $this->db->rollback();
            error_log("Consumption deletion error: " . $e->getMessage());
            return false;
        }
    }

    public function getTotalCount($flockId = null) {
        try {
            $whereClause = '';
            if ($flockId) {
                $whereClause = "WHERE flock_id = :flock_id";
            }
            
            $query = "SELECT COUNT(*) as total FROM {$this->table} {$whereClause}";
            $stmt = $this->db->prepare($query);
            
            if ($flockId) {
                $stmt->bindParam(':flock_id', $flockId);
            }
            
            $stmt->execute();
            $result = $stmt->fetch();
            return $result['total'];
        } catch (PDOException $e) {
            error_log("Count consumption logs error: " . $e->getMessage());
            return 0;
        }
    }

    public function getConsumptionStats($days = 30) {
        try {
            $query = "SELECT 
                        COUNT(*) as total_logs,
                        SUM(quantity_consumed) as total_consumed,
                        AVG(quantity_consumed) as avg_consumption
                      FROM {$this->table} 
                      WHERE consumption_date >= DATE_SUB(CURDATE(), INTERVAL :days DAY)";
            
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':days', $days);
            $stmt->execute();
            
            return $stmt->fetch();
        } catch (PDOException $e) {
            error_log("Consumption stats error: " . $e->getMessage());
            return ['total_logs' => 0, 'total_consumed' => 0, 'avg_consumption' => 0];
        }
    }

    public function getFeedConversionRatio($flockId, $days = 30) {
        try {
            // Get total feed consumed
            $feedQuery = "SELECT SUM(c.quantity_consumed) as total_feed
                         FROM {$this->table} c
                         JOIN inventory i ON c.inventory_id = i.id
                         WHERE c.flock_id = :flock_id 
                         AND c.consumption_date >= DATE_SUB(CURDATE(), INTERVAL :days DAY)
                         AND i.item_name LIKE '%feed%'";
            
            $feedStmt = $this->db->prepare($feedQuery);
            $feedStmt->bindParam(':flock_id', $flockId);
            $feedStmt->bindParam(':days', $days);
            $feedStmt->execute();
            $feedResult = $feedStmt->fetch();
            
            // Get total eggs produced (assuming average egg weight of 60g)
            $eggQuery = "SELECT SUM(eggs_collected) * 0.06 as total_egg_weight
                        FROM production_logs
                        WHERE flock_id = :flock_id 
                        AND log_date >= DATE_SUB(CURDATE(), INTERVAL :days DAY)";
            
            $eggStmt = $this->db->prepare($eggQuery);
            $eggStmt->bindParam(':flock_id', $flockId);
            $eggStmt->execute();
            $eggResult = $eggStmt->fetch();
            
            $totalFeed = $feedResult['total_feed'] ?? 0;
            $totalEggWeight = $eggResult['total_egg_weight'] ?? 0;
            
            $fcr = ($totalEggWeight > 0) ? ($totalFeed / $totalEggWeight) : 0;
            
            return [
                'total_feed' => $totalFeed,
                'total_egg_weight' => $totalEggWeight,
                'fcr' => $fcr
            ];
        } catch (PDOException $e) {
            error_log("FCR calculation error: " . $e->getMessage());
            return ['total_feed' => 0, 'total_egg_weight' => 0, 'fcr' => 0];
        }
    }
}
?>