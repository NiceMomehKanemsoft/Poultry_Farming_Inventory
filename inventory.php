<?php
/**
 * Inventory Management - Add, view, edit, delete inventory items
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

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$auth->validateCSRFToken()) {
        $auth->setFlashMessage('Invalid security token', 'danger');
        header('Location: inventory.php');
        exit;
    }

    $action = $_POST['action'] ?? '';
    
    if ($action === 'create') {
        $data = [
            'item_name' => trim($_POST['item_name']),
            'unit_of_measure' => trim($_POST['unit_of_measure']),
            'current_stock_quantity' => (float)$_POST['current_stock_quantity'],
            'low_stock_threshold' => (float)$_POST['low_stock_threshold'],
            'unit_cost' => (float)$_POST['unit_cost']
        ];
        
        if ($inventoryModel->create($data)) {
            $auth->setFlashMessage('Inventory item created successfully', 'success');
        } else {
            $auth->setFlashMessage('Error creating inventory item', 'danger');
        }
    }
    
    header('Location: inventory.php');
    exit;
}

// Handle delete action
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    if ($inventoryModel->delete($_GET['delete'])) {
        $auth->setFlashMessage('Inventory item deleted successfully', 'success');
    } else {
        $auth->setFlashMessage('Error deleting inventory item', 'danger');
    }
    header('Location: inventory.php');
    exit;
}

// Pagination and search
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$limit = RECORDS_PER_PAGE;
$offset = ($page - 1) * $limit;

$inventory = $inventoryModel->getAll($limit, $offset, $search);
$totalItems = $inventoryModel->getTotalCount($search);
$totalPages = ceil($totalItems / $limit);
$lowStockCount = $inventoryModel->getLowStockCount();

$currentUser = $auth->getCurrentUser();
$flashMessage = $auth->getFlashMessage();
$csrfToken = $auth->generateCSRFToken();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inventory - <?php echo APP_NAME; ?></title>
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
                <li><a href="inventory.php" class="active fz-14"><i class="fas fa-boxes"></i>Inventory</a></li>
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
                    <h4 class="fz-16 mb-0 ms-3">Inventory Management</h4>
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

                <!-- Low Stock Alert -->
                <?php if ($lowStockCount > 0): ?>
                <div class="alert alert-warning fz-14" role="alert">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    <strong>Low Stock Alert:</strong> You have <?php echo $lowStockCount; ?> item(s) running low on stock.
                    <a href="alerts.php" class="alert-link">View details</a>
                </div>
                <?php endif; ?>

                <!-- Action Bar -->
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <button class="btn btn-primary fz-14" data-bs-toggle="modal" data-bs-target="#addInventoryModal">
                            <i class="fas fa-plus me-2"></i>Add New Item
                        </button>
                    </div>
                    <div class="d-flex gap-2">
                        <form method="GET" class="d-flex">
                            <input type="text" class="form-control fz-14" name="search" placeholder="Search inventory..." 
                                   value="<?php echo htmlspecialchars($search); ?>">
                            <button type="submit" class="btn btn-outline-primary fz-14 ms-2">
                                <i class="fas fa-search"></i>
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Inventory Table -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="fz-15 mb-0">Inventory Items (<?php echo $totalItems; ?> total)</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped table-hover">
                                <thead>
                                    <tr>
                                        <th class="fz-14">Item Name</th>
                                        <th class="fz-14">Unit</th>
                                        <th class="fz-14">Current Stock</th>
                                        <th class="fz-14">Low Stock Threshold</th>
                                        <th class="fz-14">Unit Cost</th>
                                        <th class="fz-14">Total Value</th>
                                        <th class="fz-14">Status</th>
                                        <th class="fz-14">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($inventory as $item): ?>
                                    <tr>
                                        <td class="fz-14"><strong><?php echo htmlspecialchars($item['item_name']); ?></strong></td>
                                        <td class="fz-14"><?php echo htmlspecialchars($item['unit_of_measure']); ?></td>
                                        <td class="fz-14"><?php echo number_format($item['current_stock_quantity'], 2); ?></td>
                                        <td class="fz-14"><?php echo number_format($item['low_stock_threshold'], 2); ?></td>
                                        <td class="fz-14">₦<?php echo number_format($item['unit_cost'], 2); ?></td>
                                        <td class="fz-14">₦<?php echo number_format($item['current_stock_quantity'] * $item['unit_cost'], 2); ?></td>
                                        <td class="fz-14">
                                            <?php if ($item['is_low_stock']): ?>
                                                <span class="badge badge-danger fz-13">Low Stock</span>
                                            <?php else: ?>
                                                <span class="badge badge-success fz-13">In Stock</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="fz-14">
                                            <div class="btn-group" role="group">
                                                <a href="edit_inventory.php?id=<?php echo $item['id']; ?>" class="btn btn-sm btn-outline-warning fz-13">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <a href="inventory.php?delete=<?php echo $item['id']; ?>" 
                                                   class="btn btn-sm btn-outline-danger fz-13"
                                                   onclick="return confirm('Are you sure you want to delete this item?')">
                                                    <i class="fas fa-trash"></i>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                        <!-- Pagination -->
                        <?php if ($totalPages > 1): ?>
                        <nav aria-label="Inventory pagination">
                            <ul class="pagination">
                                <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                                <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                                    <a class="page-link fz-14" href="?page=<?php echo $i; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?>">
                                        <?php echo $i; ?>
                                    </a>
                                </li>
                                <?php endfor; ?>
                            </ul>
                        </nav>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Add Inventory Modal -->
    <div class="modal fade" id="addInventoryModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fz-15">Add New Inventory Item</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="create">
                        <input type="hidden" name="<?php echo CSRF_TOKEN_NAME; ?>" value="<?php echo $csrfToken; ?>">
                        
                        <div class="form-group mb-3">
                            <label for="item_name" class="form-label fz-14">Item Name</label>
                            <input type="text" class="form-control fz-14" id="item_name" name="item_name" required>
                        </div>
                        
                        <div class="form-group mb-3">
                            <label for="unit_of_measure" class="form-label fz-14">Unit of Measure</label>
                            <input type="text" class="form-control fz-14" id="unit_of_measure" name="unit_of_measure" 
                                   placeholder="e.g., kg, pieces, liters" required>
                        </div>
                        
                        <div class="form-group mb-3">
                            <label for="current_stock_quantity" class="form-label fz-14">Current Stock Quantity</label>
                            <input type="number" class="form-control fz-14" id="current_stock_quantity" 
                                   name="current_stock_quantity" step="0.01" min="0" required>
                        </div>
                        
                        <div class="form-group mb-3">
                            <label for="low_stock_threshold" class="form-label fz-14">Low Stock Threshold</label>
                            <input type="number" class="form-control fz-14" id="low_stock_threshold" 
                                   name="low_stock_threshold" step="0.01" min="0" required>
                        </div>
                        
                        <div class="form-group mb-3">
                            <label for="unit_cost" class="form-label fz-14">Unit Cost (₦)</label>
                            <input type="number" class="form-control fz-14" id="unit_cost" 
                                   name="unit_cost" step="0.01" min="0" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary fz-14" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary fz-14">Add Item</button>
                    </div>
                </form>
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
    </script>
</body>
</html>