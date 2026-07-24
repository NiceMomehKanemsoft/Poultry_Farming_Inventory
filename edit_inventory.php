<?php
/**
 * Edit Inventory Item - Edit existing inventory item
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

// Get inventory item ID from URL
$itemId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$itemId) {
    header('Location: inventory.php');
    exit;
}

// Get inventory item data
$item = $inventoryModel->findById($itemId);

if (!$item) {
    $auth->setFlashMessage('Inventory item not found', 'danger');
    header('Location: inventory.php');
    exit;
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$auth->validateCSRFToken()) {
        $auth->setFlashMessage('Invalid security token', 'danger');
        header('Location: edit_inventory.php?id=' . $itemId);
        exit;
    }

    $data = [
        'item_name' => trim($_POST['item_name']),
        'unit_of_measure' => trim($_POST['unit_of_measure']),
        'current_stock_quantity' => (float)$_POST['current_stock_quantity'],
        'low_stock_threshold' => (float)$_POST['low_stock_threshold'],
        'unit_cost' => (float)$_POST['unit_cost']
    ];
    
    if ($inventoryModel->update($itemId, $data)) {
        $auth->setFlashMessage('Inventory item updated successfully', 'success');
        header('Location: inventory.php');
        exit;
    } else {
        $auth->setFlashMessage('Error updating inventory item', 'danger');
    }
}

$currentUser = $auth->getCurrentUser();
$flashMessage = $auth->getFlashMessage();
$csrfToken = $auth->generateCSRFToken();

// Calculate current values
$totalValue = $item['current_stock_quantity'] * $item['unit_cost'];
$isLowStock = $item['current_stock_quantity'] <= $item['low_stock_threshold'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Inventory Item - <?php echo APP_NAME; ?></title>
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
                <li><a href="alerts.php" class="fz-14"><i class="fas fa-exclamation-triangle"></i>Alerts</a></li>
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
                    <h4 class="fz-16 mb-0 ms-3">Edit Inventory Item</h4>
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

                <!-- Low Stock Warning -->
                <?php if ($isLowStock): ?>
                <div class="alert alert-warning fz-14" role="alert">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    <strong>Low Stock Alert:</strong> This item is currently below the low stock threshold.
                </div>
                <?php endif; ?>

                <!-- Breadcrumb -->
                <nav aria-label="breadcrumb" class="mb-4">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="dashboard.php" class="fz-14">Dashboard</a></li>
                        <li class="breadcrumb-item"><a href="inventory.php" class="fz-14">Inventory</a></li>
                        <li class="breadcrumb-item active fz-14">Edit Item</li>
                    </ol>
                </nav>

                <!-- Edit Form -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="fz-15 mb-0">Edit Inventory Item: <?php echo htmlspecialchars($item['item_name']); ?></h5>
                    </div>
                    <div class="card-body">
                        <form method="POST" id="inventoryForm">
                            <input type="hidden" name="<?php echo CSRF_TOKEN_NAME; ?>" value="<?php echo $csrfToken; ?>">
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group mb-3">
                                        <label for="item_name" class="form-label fz-14">Item Name</label>
                                        <input type="text" class="form-control fz-14" id="item_name" name="item_name" 
                                               value="<?php echo htmlspecialchars($item['item_name']); ?>" required>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group mb-3">
                                        <label for="unit_of_measure" class="form-label fz-14">Unit of Measure</label>
                                        <input type="text" class="form-control fz-14" id="unit_of_measure" name="unit_of_measure" 
                                               value="<?php echo htmlspecialchars($item['unit_of_measure']); ?>" 
                                               placeholder="e.g., kg, pieces, liters" required>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-4">
                                    <div class="form-group mb-3">
                                        <label for="current_stock_quantity" class="form-label fz-14">Current Stock Quantity</label>
                                        <input type="number" class="form-control fz-14" id="current_stock_quantity" 
                                               name="current_stock_quantity" value="<?php echo $item['current_stock_quantity']; ?>" 
                                               step="0.01" min="0" required>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group mb-3">
                                        <label for="low_stock_threshold" class="form-label fz-14">Low Stock Threshold</label>
                                        <input type="number" class="form-control fz-14" id="low_stock_threshold" 
                                               name="low_stock_threshold" value="<?php echo $item['low_stock_threshold']; ?>" 
                                               step="0.01" min="0" required>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group mb-3">
                                        <label for="unit_cost" class="form-label fz-14">Unit Cost (₦)</label>
                                        <input type="number" class="form-control fz-14" id="unit_cost" 
                                               name="unit_cost" value="<?php echo $item['unit_cost']; ?>" 
                                               step="0.01" min="0" required>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Current Item Info -->
                            <div class="row mb-4">
                                <div class="col-md-3">
                                    <div class="text-center p-3 bg-light rounded">
                                        <div class="h5 fz-15 text-primary mb-1" id="totalValue">₦<?php echo number_format($totalValue, 2); ?></div>
                                        <small class="fz-13 text-muted">Total Value</small>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="text-center p-3 bg-light rounded">
                                        <div class="h5 fz-15 text-<?php echo $isLowStock ? 'danger' : 'success'; ?> mb-1">
                                            <?php echo $isLowStock ? 'Low Stock' : 'In Stock'; ?>
                                        </div>
                                        <small class="fz-13 text-muted">Stock Status</small>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="text-center p-3 bg-light rounded">
                                        <div class="h5 fz-15 text-info mb-1"><?php echo date('M j, Y', strtotime($item['created_at'])); ?></div>
                                        <small class="fz-13 text-muted">Added to System</small>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="text-center p-3 bg-light rounded">
                                        <div class="h5 fz-15 text-warning mb-1"><?php echo date('M j, Y', strtotime($item['updated_at'] ?? $item['created_at'])); ?></div>
                                        <small class="fz-13 text-muted">Last Updated</small>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="d-flex gap-2">
                                <button type="submit" class="btn btn-primary fz-14">
                                    <i class="fas fa-save me-2"></i>Update Item
                                </button>
                                <a href="inventory.php" class="btn btn-secondary fz-14">
                                    <i class="fas fa-arrow-left me-2"></i>Back to Inventory
                                </a>
                            </div>
                        </form>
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

        // Calculate total value automatically
        function updateTotalValue() {
            const quantity = parseFloat(document.getElementById('current_stock_quantity').value) || 0;
            const unitCost = parseFloat(document.getElementById('unit_cost').value) || 0;
            const total = quantity * unitCost;
            
            document.getElementById('totalValue').textContent = '₦' + total.toLocaleString('en-US', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            });
        }

        // Add event listeners
        document.getElementById('current_stock_quantity').addEventListener('input', updateTotalValue);
        document.getElementById('unit_cost').addEventListener('input', updateTotalValue);
    </script>
</body>
</html>