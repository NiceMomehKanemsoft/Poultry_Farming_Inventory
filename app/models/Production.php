<?php
/**
 * Production Model - Handles production tracking operations
 * Author: Amazon Q Developer
 * Date: 2024
 */

class Production {
    private $db;
    private $table = 'production_logs';

    public function __construct($database) {
        $this->db = $database->connect();
    }

    public function create($data) {
        try {
            $query = "INSERT INTO {$this->table} (flock_id, log_date, eggs_collected, mortality_count, notes) 
                     VALUES (:flock_id, :log_date, :eggs_collected, :mortality_count, :notes)";
            
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':flock_id', $data['flock_id']);
            $stmt->bindParam(':log_date', $data['log_date']);
            $stmt->bindParam(':eggs_collected', $data['eggs_collected']);
            $stmt->bindParam(':mortality_count', $data['mortality_count']);
            $stmt->bindParam(':notes', $data['notes']);
            
            return $stmt->execute();
        } catch (PDOException $e) {
            error_log("Production log creation error: " . $e->getMessage());
            return false;
        }
    }

    public function getAll($limit = 10, $offset = 0, $flockId = null) {
        try {
            $whereClause = '';
            if ($flockId) {
                $whereClause = "WHERE p.flock_id = :flock_id";
            }
            
            $query = "SELECT p.*, f.flock_name 
                     FROM {$this->table} p 
                     JOIN flocks f ON p.flock_id = f.id 
                     {$whereClause} 
                     ORDER BY p.log_date DESC, p.created_at DESC 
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
            error_log("Get production logs error: " . $e->getMessage());
            return [];
        }
    }

    public function findById($id) {
        try {
            $query = "SELECT p.*, f.flock_name 
                     FROM {$this->table} p 
                     JOIN flocks f ON p.flock_id = f.id 
                     WHERE p.id = :id";
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':id', $id);
            $stmt->execute();
            
            return $stmt->fetch();
        } catch (PDOException $e) {
            error_log("Find production log error: " . $e->getMessage());
            return false;
        }
    }

    public function update($id, $data) {
        try {
            $query = "UPDATE {$this->table} SET 
                     flock_id = :flock_id, 
                     log_date = :log_date, 
                     eggs_collected = :eggs_collected, 
                     mortality_count = :mortality_count, 
                     notes = :notes 
                     WHERE id = :id";
            
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':id', $id);
            $stmt->bindParam(':flock_id', $data['flock_id']);
            $stmt->bindParam(':log_date', $data['log_date']);
            $stmt->bindParam(':eggs_collected', $data['eggs_collected']);
            $stmt->bindParam(':mortality_count', $data['mortality_count']);
            $stmt->bindParam(':notes', $data['notes']);
            
            return $stmt->execute();
        } catch (PDOException $e) {
            error_log("Production log update error: " . $e->getMessage());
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
            error_log("Production log deletion error: " . $e->getMessage());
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
            error_log("Count production logs error: " . $e->getMessage());
            return 0;
        }
    }

    public function getProductionStats($days = 30) {
        try {
            $query = "SELECT 
                        SUM(eggs_collected) as total_eggs,
                        SUM(mortality_count) as total_mortality,
                        AVG(eggs_collected) as avg_daily_eggs,
                        COUNT(DISTINCT log_date) as days_logged
                      FROM {$this->table} 
                      WHERE log_date >= DATE_SUB(CURDATE(), INTERVAL :days DAY)";
            
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':days', $days);
            $stmt->execute();
            
            return $stmt->fetch();
        } catch (PDOException $e) {
            error_log("Production stats error: " . $e->getMessage());
            return ['total_eggs' => 0, 'total_mortality' => 0, 'avg_daily_eggs' => 0, 'days_logged' => 0];
        }
    }

    public function getEggProductionTrend($days = 7) {
        try {
            $query = "SELECT 
                        log_date,
                        SUM(eggs_collected) as daily_eggs
                      FROM {$this->table} 
                      WHERE log_date >= DATE_SUB(CURDATE(), INTERVAL :days DAY)
                      GROUP BY log_date
                      ORDER BY log_date";
            
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':days', $days);
            $stmt->execute();
            
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Egg production trend error: " . $e->getMessage());
            return [];
        }
    }

    public function getMortalityRate($flockId = null, $days = 30) {
        try {
            $whereClause = "WHERE log_date >= DATE_SUB(CURDATE(), INTERVAL :days DAY)";
            if ($flockId) {
                $whereClause .= " AND flock_id = :flock_id";
            }
            
            $query = "SELECT 
                        SUM(mortality_count) as total_mortality,
                        COUNT(*) as total_logs
                      FROM {$this->table} 
                      {$whereClause}";
            
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':days', $days);
            
            if ($flockId) {
                $stmt->bindParam(':flock_id', $flockId);
            }
            
            $stmt->execute();
            $result = $stmt->fetch();
            
            return [
                'total_mortality' => $result['total_mortality'] ?? 0,
                'mortality_rate' => $result['total_logs'] > 0 ? ($result['total_mortality'] / $result['total_logs']) : 0
            ];
        } catch (PDOException $e) {
            error_log("Mortality rate error: " . $e->getMessage());
            return ['total_mortality' => 0, 'mortality_rate' => 0];
        }
    }
}
?>