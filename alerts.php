<?php
/**
 * Alerts Page - Low stock alerts and notifications
 * Author: Amazon Q Developer
 * Date: 2024
 */

require_once 'config/config.php';
require_once 'config/database.php';
require_once 'app/controllers/AuthController.php';
require_once 'app/models/Inventory.php';

$auth = new AuthController();
$auth->requireAuth();

$db = new Database();
$inventoryModel = new Inventory($db);

// Get low stock items
$lowStockItems = $inventoryModel->getLowStockItems();
$lowStockCount = count($lowStockItems);

$currentUser = $auth->getCurrentUser();
$flashMessage = $auth->getFlashMessage();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Alerts - <?php echo APP_NAME; ?></title>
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
                <li><a href="dashboard.php" class="fz-14"><i class="fas fa-tachometer-alt"></i>Dashboard</a></li>
                <li><a href="flocks.php" class="fz-14"><i class="fas fa-dove"></i>Flocks</a></li>
                <li><a href="production.php" class="fz-14"><i class="fas fa-egg"></i>Production</a></li>
                <li><a href="inventory.php" class="fz-14"><i class="fas fa-boxes"></i>Inventory</a></li>
                <li><a href="consumption.php" class="fz-14"><i class="fas fa-utensils"></i>Consumption</a></li>
                <li><a href="sales.php" class="fz-14"><i class="fas fa-cash-register"></i>Sales</a></li>
                <li><a href="expenses.php" class="fz-14"><i class="fas fa-receipt"></i>Expenses</a></li>
                <li><a href="reports.php" class="fz-14"><i class="fas fa-chart-bar"></i>Reports</a></li>
                <li><a href="alerts.php" class="active fz-14"><i class="fas fa-exclamation-triangle"></i>Alerts <?php if($lowStockCount > 0): ?><span class="badge badge-danger"><?php echo $lowStockCount; ?></span><?php endif; ?></a></li>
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
                    <h4 class="fz-16 mb-0 ms-3">Alerts & Notifications</h4>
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

                <!-- Alert Summary -->
                <div class="row mb-4">
                    <div class="col-lg-4 col-md-6 mb-3">
                        <div class="metric-card">
                            <div class="metric-value text-<?php echo $lowStockCount > 0 ? 'danger' : 'success'; ?>">
                                <?php echo $lowStockCount; ?>
                            </div>
                            <div class="metric-label">Low Stock Items</div>
                        </div>
                    </div>
                    <div class="col-lg-4 col-md-6 mb-3">
                        <div class="metric-card">
                            <div class="metric-value text-info">0</div>
                            <div class="metric-label">System Alerts</div>
                        </div>
                    </div>
                    <div class="col-lg-4 col-md-6 mb-3">
                        <div class="metric-card">
                            <div class="metric-value text-warning">0</div>
                            <div class="metric-label">Pending Actions</div>
                        </div>
                    </div>
                </div>

                <!-- Low Stock Alerts -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="fz-15 mb-0">
                            <i class="fas fa-exclamation-triangle text-warning me-2"></i>
                            Low Stock Alerts
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php if ($lowStockCount === 0): ?>
                            <div class="text-center py-4">
                                <i class="fas fa-check-circle text-success fa-3x mb-3"></i>
                                <h6 class="fz-15 text-success">All Good!</h6>
                                <p class="fz-14 text-muted">No low stock alerts at this time.</p>
                            </div>
                        <?php else: ?>
                            <div class="alert alert-warning fz-14 mb-3">
                                <i class="fas fa-info-circle me-2"></i>
                                The following items are running low on stock and need immediate attention.
                            </div>
                            
                            <div class="table-responsive">
                                <table class="table table-striped table-hover">
                                    <thead>
                                        <tr>
                                            <th class="fz-14">Item Name</th>
                                            <th class="fz-14">Current Stock</th>
                                            <th class="fz-14">Threshold</th>
                                            <th class="fz-14">Unit</th>
                                            <th class="fz-14">Shortage</th>
                                            <th class="fz-14">Priority</th>
                                            <th class="fz-14">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($lowStockItems as $item): 
                                            $shortage = $item['low_stock_threshold'] - $item['current_stock_quantity'];
                                            $priority = $item['current_stock_quantity'] <= 0 ? 'Critical' : 
                                                       ($item['current_stock_quantity'] <= ($item['low_stock_threshold'] * 0.5) ? 'High' : 'Medium');
                                            $priorityClass = $priority === 'Critical' ? 'danger' : 
                                                           ($priority === 'High' ? 'warning' : 'info');
                                        ?>
                                        <tr>
                                            <td class="fz-14">
                                                <strong><?php echo htmlspecialchars($item['item_name']); ?></strong>
                                            </td>
                                            <td class="fz-14">
                                                <span class="text-<?php echo $item['current_stock_quantity'] <= 0 ? 'danger' : 'warning'; ?>">
                                                    <?php echo number_format($item['current_stock_quantity'], 2); ?>
                                                </span>
                                            </td>
                                            <td class="fz-14"><?php echo number_format($item['low_stock_threshold'], 2); ?></td>
                                            <td class="fz-14"><?php echo htmlspecialchars($item['unit_of_measure']); ?></td>
                                            <td class="fz-14">
                                                <span class="text-danger">
                                                    <?php echo number_format($shortage, 2); ?>
                                                </span>
                                            </td>
                                            <td class="fz-14">
                                                <span class="badge badge-<?php echo $priorityClass; ?> fz-13">
                                                    <?php echo $priority; ?>
                                                </span>
                                            </td>
                                            <td class="fz-14">
                                                <div class="btn-group" role="group">
                                                    <a href="edit_inventory.php?id=<?php echo $item['id']; ?>" 
                                                       class="btn btn-sm btn-outline-primary fz-13" 
                                                       title="Update Stock">
                                                        <i class="fas fa-plus"></i>
                                                    </a>
                                                    <a href="inventory.php" 
                                                       class="btn btn-sm btn-outline-secondary fz-13" 
                                                       title="View Details">
                                                        <i class="fas fa-eye"></i>
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                            
                            <div class="mt-3">
                                <a href="inventory.php" class="btn btn-primary fz-14">
                                    <i class="fas fa-boxes me-2"></i>Manage Inventory
                                </a>
                                <button class="btn btn-outline-secondary fz-14 ms-2" onclick="window.print()">
                                    <i class="fas fa-print me-2"></i>Print Report
                                </button>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Additional Alert Types (Future Implementation) -->
                <div class="row mt-4">
                    <div class="col-lg-6">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="fz-15 mb-0">
                                    <i class="fas fa-heartbeat text-info me-2"></i>
                                    Health Alerts
                                </h5>
                            </div>
                            <div class="card-body">
                                <div class="text-center py-3">
                                    <i class="fas fa-check-circle text-success fa-2x mb-2"></i>
                                    <p class="fz-14 text-muted mb-0">No health alerts</p>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-6">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="fz-15 mb-0">
                                    <i class="fas fa-calendar-alt text-warning me-2"></i>
                                    Schedule Reminders
                                </h5>
                            </div>
                            <div class="card-body">
                                <div class="text-center py-3">
                                    <i class="fas fa-check-circle text-success fa-2x mb-2"></i>
                                    <p class="fz-14 text-muted mb-0">No pending reminders</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Sidebar toggle
        document.getElementById('sidebarToggle').addEventListener('click', function() {
            document.getElementById('sidebar').classList.toggle('collapsed');
            document.getElementById('main-content').classList.toggle('expanded');
        });

        // Auto-refresh alerts every 5 minutes
        setInterval(function() {
            location.reload();
        }, 300000);
    </script>
</body>
</html>