<?php
/**
 * Dashboard - Main application dashboard with KPIs and charts
 * Author: Amazon Q Developer
 * Date: 2024
 */

require_once 'config/config.php';
require_once 'config/database.php';
require_once 'app/controllers/AuthController.php';
require_once 'app/models/Flock.php';
require_once 'app/models/Inventory.php';
require_once 'app/models/Production.php';

$auth = new AuthController();
$auth->requireAuth();

$db = new Database();
$flockModel = new Flock($db);
$inventoryModel = new Inventory($db);
$productionModel = new Production($db);

// Get dashboard statistics
$flockStats = $flockModel->getFlockStats();
$lowStockCount = $inventoryModel->getLowStockCount();
$productionStats = $productionModel->getProductionStats(30);
$inventoryValue = $inventoryModel->getInventoryValue();
$eggTrend = $productionModel->getEggProductionTrend(7);

$currentUser = $auth->getCurrentUser();
$flashMessage = $auth->getFlashMessage();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - <?php echo APP_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
    <link rel="shortcut icon" href="assets/images/logo.png" type="image/x-icon">
</head>
<body>
    <div class="wrapper">
        <!-- Sidebar -->
        <nav class="sidebar" id="sidebar">
            <div class="sidebar-header">
                <h5 class="fz-15"><i class="fas fa-egg me-2"></i><?php echo APP_NAME; ?></h5>
            </div>
            <ul class="sidebar-menu">
                <li><a href="dashboard.php" class="active fz-14"><i class="fas fa-tachometer-alt"></i>Dashboard</a></li>
                <li><a href="flocks.php" class="fz-14"><i class="fas fa-dove"></i>Flocks</a></li>
                <li><a href="production.php" class="fz-14"><i class="fas fa-egg"></i>Production</a></li>
                <li><a href="inventory.php" class="fz-14"><i class="fas fa-boxes"></i>Inventory</a></li>
                <li><a href="consumption.php" class="fz-14"><i class="fas fa-utensils"></i>Consumption</a></li>
                <li><a href="sales.php" class="fz-14"><i class="fas fa-cash-register"></i>Sales</a></li>
                <li><a href="expenses.php" class="fz-14"><i class="fas fa-receipt"></i>Expenses</a></li>
                <li><a href="reports.php" class="fz-14"><i class="fas fa-chart-bar"></i>Reports</a></li>
                <li><a href="alerts.php" class="fz-14"><i class="fas fa-exclamation-triangle"></i>Alerts <?php if($lowStockCount > 0): ?><span class="badge badge-danger"><?php echo $lowStockCount; ?></span><?php endif; ?></a></li>
            </ul>
        </nav>

        <!-- Main Content -->
        <div class="main-content" id="main-content">
            <!-- Top Navigation -->
            <div class="topbar">
                <div class="d-flex align-items-center">
                    <button class="btn btn-link fz-16" id="sidebarToggle">
                        <i class="fas fa-bars"></i>
                    </button>
                    <h4 class="fz-16 mb-0 ms-3">Dashboard</h4>
                </div>
                <div class="topbar-actions">
                    <div class="dropdown">
                        <button class="btn btn-link dropdown-toggle fz-14" type="button" data-bs-toggle="dropdown">
                            <i class="fas fa-user-circle me-2"></i><?php echo htmlspecialchars($currentUser['username']); ?>
                        </button>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item fz-14" href="profile.php"><i class="fas fa-user me-2"></i>Profile</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item fz-14" href="logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- Content -->
            <div class="content">
                <?php if ($flashMessage): ?>
                    <div class="alert alert-<?php echo $flashMessage['type']; ?> fz-14" role="alert">
                        <?php echo htmlspecialchars($flashMessage['message']); ?>
                    </div>
                <?php endif; ?>

                <!-- KPI Cards -->
                <div class="row mb-4">
                    <div class="col-lg-3 col-md-6 mb-3">
                        <div class="metric-card">
                            <div class="metric-value"><?php echo number_format($flockStats['total_flocks'] ?? 0); ?></div>
                            <div class="metric-label">Total Flocks</div>
                        </div>
                    </div>
                    <div class="col-lg-3 col-md-6 mb-3">
                        <div class="metric-card">
                            <div class="metric-value"><?php echo number_format($flockStats['total_birds'] ?? 0); ?></div>
                            <div class="metric-label">Total Birds</div>
                        </div>
                    </div>
                    <div class="col-lg-3 col-md-6 mb-3">
                        <div class="metric-card">
                            <div class="metric-value"><?php echo number_format($productionStats['total_eggs'] ?? 0); ?></div>
                            <div class="metric-label">Eggs (30 days)</div>
                        </div>
                    </div>
                    <div class="col-lg-3 col-md-6 mb-3">
                        <div class="metric-card">
                            <div class="metric-value">₦<?php echo number_format($inventoryValue, 2); ?></div>
                            <div class="metric-label">Inventory Value</div>
                        </div>
                    </div>
                </div>

                <!-- Charts and Recent Activity -->
                <div class="row">
                    <div class="col-lg-8">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="fz-15 mb-0">Egg Production Trend (7 Days)</h5>
                            </div>
                            <div class="card-body">
                                <div class="chart-container">
                                    <canvas id="eggProductionChart"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-4">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="fz-15 mb-0">Quick Stats</h5>
                            </div>
                            <div class="card-body">
                                <div class="mb-3">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <span class="fz-14">Avg Daily Eggs</span>
                                        <strong class="fz-14"><?php echo number_format($productionStats['avg_daily_eggs'] ?? 0, 1); ?></strong>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <span class="fz-14">Mortality (30d)</span>
                                        <strong class="fz-14"><?php echo number_format($productionStats['total_mortality'] ?? 0); ?></strong>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <span class="fz-14">Low Stock Items</span>
                                        <span class="badge badge-<?php echo $lowStockCount > 0 ? 'danger' : 'success'; ?> fz-13">
                                            <?php echo $lowStockCount; ?>
                                        </span>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <span class="fz-14">Avg Flock Age</span>
                                        <strong class="fz-14"><?php echo number_format($flockStats['avg_age_days'] ?? 0); ?> days</strong>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <?php if ($lowStockCount > 0): ?>
                        <div class="card mt-3">
                            <div class="card-header">
                                <h5 class="fz-15 mb-0 text-warning">
                                    <i class="fas fa-exclamation-triangle me-2"></i>Low Stock Alert
                                </h5>
                            </div>
                            <div class="card-body">
                                <p class="fz-14 mb-2">You have <?php echo $lowStockCount; ?> item(s) running low on stock.</p>
                                <a href="alerts.php" class="btn btn-warning btn-sm fz-13">
                                    <i class="fas fa-eye me-1"></i>View Details
                                </a>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Recent Activity -->
                <div class="row mt-4">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="fz-15 mb-0">Recent Production Logs</h5>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-striped table-hover">
                                        <thead>
                                            <tr>
                                                <th class="fz-14">Date</th>
                                                <th class="fz-14">Flock</th>
                                                <th class="fz-14">Eggs Collected</th>
                                                <th class="fz-14">Mortality</th>
                                                <th class="fz-14">Notes</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php
                                            $recentLogs = $productionModel->getAll(5, 0);
                                            foreach ($recentLogs as $log):
                                            ?>
                                            <tr>
                                                <td class="fz-14"><?php echo date('M j, Y', strtotime($log['log_date'])); ?></td>
                                                <td class="fz-14"><?php echo htmlspecialchars($log['flock_name']); ?></td>
                                                <td class="fz-14"><?php echo number_format($log['eggs_collected']); ?></td>
                                                <td class="fz-14"><?php echo number_format($log['mortality_count']); ?></td>
                                                <td class="fz-14"><?php echo htmlspecialchars(substr($log['notes'] ?? '', 0, 50)); ?><?php echo strlen($log['notes'] ?? '') > 50 ? '...' : ''; ?></td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                                <div class="text-center mt-3">
                                    <a href="production.php" class="btn btn-primary btn-sm fz-14">
                                        <i class="fas fa-eye me-1"></i>View All Production Logs
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        // Sidebar toggle
        document.getElementById('sidebarToggle').addEventListener('click', function() {
            document.getElementById('sidebar').classList.toggle('collapsed');
            document.getElementById('main-content').classList.toggle('expanded');
        });

        // Egg Production Chart
        const ctx = document.getElementById('eggProductionChart').getContext('2d');
        const eggData = <?php echo json_encode($eggTrend); ?>;
        
        const labels = eggData.map(item => {
            const date = new Date(item.log_date);
            return date.toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
        });
        
        const data = eggData.map(item => item.daily_eggs);

        new Chart(ctx, {
            type: 'line',
            data: {
                labels: labels,
                datasets: [{
                    label: 'Daily Egg Production',
                    data: data,
                    borderColor: '#f39c12',
                    backgroundColor: 'rgba(243, 156, 18, 0.1)',
                    borderWidth: 3,
                    fill: true,
                    tension: 0.4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        labels: {
                            font: {
                                size: 14,
                                family: 'Montserrat'
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            font: {
                                size: 13,
                                family: 'Montserrat'
                            }
                        }
                    },
                    x: {
                        ticks: {
                            font: {
                                size: 13,
                                family: 'Montserrat'
                            }
                        }
                    }
                }
            }
        });
    </script>
</body>
</html>