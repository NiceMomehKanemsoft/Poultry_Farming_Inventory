<?php
/**
 * Consumption Tracking - Record feed and supply consumption per flock
 * Author: Amazon Q Developer
 * Date: 2024
 */

require_once 'config/config.php';
require_once 'config/database.php';
require_once 'app/controllers/AuthController.php';
require_once 'app/models/Consumption.php';
require_once 'app/models/Flock.php';
require_once 'app/models/Inventory.php';

$auth = new AuthController();
$auth->requireAuth();

$db = new Database();
$consumptionModel = new Consumption($db);
$flockModel = new Flock($db);
$inventoryModel = new Inventory($db);

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$auth->validateCSRFToken()) {
        $auth->setFlashMessage('Invalid security token', 'danger');
        header('Location: consumption.php');
        exit;
    }

    $action = $_POST['action'] ?? '';
    
    if ($action === 'create') {
        $data = [
            'flock_id' => (int)$_POST['flock_id'],
            'inventory_id' => (int)$_POST['inventory_id'],
            'quantity_consumed' => (float)$_POST['quantity_consumed'],
            'consumption_date' => $_POST['consumption_date'],
            'notes' => trim($_POST['notes'])
        ];
        
        if ($consumptionModel->create($data)) {
            $auth->setFlashMessage('Consumption recorded successfully', 'success');
        } else {
            $auth->setFlashMessage('Error recording consumption', 'danger');
        }
    }
    
    header('Location: consumption.php');
    exit;
}

// Handle delete action
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    if ($consumptionModel->delete($_GET['delete'])) {
        $auth->setFlashMessage('Consumption log deleted successfully', 'success');
    } else {
        $auth->setFlashMessage('Error deleting consumption log', 'danger');
    }
    header('Location: consumption.php');
    exit;
}

// Pagination and filtering
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$flockFilter = isset($_GET['flock']) ? (int)$_GET['flock'] : null;
$limit = RECORDS_PER_PAGE;
$offset = ($page - 1) * $limit;

$consumptionLogs = $consumptionModel->getAll($limit, $offset, $flockFilter);
$totalLogs = $consumptionModel->getTotalCount($flockFilter);
$totalPages = ceil($totalLogs / $limit);

// Get active flocks and inventory items for dropdowns
$activeFlocks = $flockModel->getActiveFlocks();
$inventoryItems = $inventoryModel->getAll(100, 0); // Get all items for dropdown

$currentUser = $auth->getCurrentUser();
$flashMessage = $auth->getFlashMessage();
$csrfToken = $auth->generateCSRFToken();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Consumption - <?php echo APP_NAME; ?></title>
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
                <li><a href="consumption.php" class="active fz-14"><i class="fas fa-utensils"></i>Consumption</a></li>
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
                    <h4 class="fz-16 mb-0 ms-3">Consumption Tracking</h4>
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

                <!-- Action Bar -->
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <button class="btn btn-primary fz-14" data-bs-toggle="modal" data-bs-target="#addConsumptionModal">
                            <i class="fas fa-plus me-2"></i>Record Consumption
                        </button>
                    </div>
                    <div class="d-flex gap-2">
                        <form method="GET" class="d-flex">
                            <select name="flock" class="form-select fz-14" onchange="this.form.submit()">
                                <option value="">All Flocks</option>
                                <?php foreach ($activeFlocks as $flock): ?>
                                <option value="<?php echo $flock['id']; ?>" <?php echo $flockFilter == $flock['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($flock['flock_name']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </form>
                    </div>
                </div>

                <!-- Consumption Logs Table -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="fz-15 mb-0">Consumption Logs (<?php echo $totalLogs; ?> total)</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped table-hover">
                                <thead>
                                    <tr>
                                        <th class="fz-14">Date</th>
                                        <th class="fz-14">Flock</th>
                                        <th class="fz-14">Item</th>
                                        <th class="fz-14">Quantity</th>
                                        <th class="fz-14">Unit</th>
                                        <th class="fz-14">Notes</th>
                                        <th class="fz-14">Recorded At</th>
                                        <th class="fz-14">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($consumptionLogs as $log): ?>
                                    <tr>
                                        <td class="fz-14">
                                            <strong><?php echo date('M j, Y', strtotime($log['consumption_date'])); ?></strong>
                                        </td>
                                        <td class="fz-14"><?php echo htmlspecialchars($log['flock_name']); ?></td>
                                        <td class="fz-14"><?php echo htmlspecialchars($log['item_name']); ?></td>
                                        <td class="fz-14">
                                            <span class="badge badge-info fz-13">
                                                <?php echo number_format($log['quantity_consumed'], 2); ?>
                                            </span>
                                        </td>
                                        <td class="fz-14"><?php echo htmlspecialchars($log['unit_of_measure']); ?></td>
                                        <td class="fz-14">
                                            <?php echo htmlspecialchars(substr($log['notes'] ?? '', 0, 30)); ?>
                                            <?php echo strlen($log['notes'] ?? '') > 30 ? '...' : ''; ?>
                                        </td>
                                        <td class="fz-14">
                                            <?php echo date('M j, g:i A', strtotime($log['created_at'])); ?>
                                        </td>
                                        <td class="fz-14">
                                            <div class="btn-group" role="group">
                                                <a href="consumption.php?delete=<?php echo $log['id']; ?>" 
                                                   class="btn btn-sm btn-outline-danger fz-13"
                                                   onclick="return confirm('Are you sure? This will restore the consumed quantity to inventory.')">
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
                        <nav aria-label="Consumption logs pagination">
                            <ul class="pagination">
                                <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                                <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                                    <a class="page-link fz-14" href="?page=<?php echo $i; ?><?php echo $flockFilter ? '&flock=' . $flockFilter : ''; ?>">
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

    <!-- Add Consumption Modal -->
    <div class="modal fade" id="addConsumptionModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fz-15">Record Consumption</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="create">
                        <input type="hidden" name="<?php echo CSRF_TOKEN_NAME; ?>" value="<?php echo $csrfToken; ?>">
                        
                        <div class="form-group mb-3">
                            <label for="flock_id" class="form-label fz-14">Flock</label>
                            <select class="form-select fz-14" id="flock_id" name="flock_id" required>
                                <option value="">Select a flock</option>
                                <?php foreach ($activeFlocks as $flock): ?>
                                <option value="<?php echo $flock['id']; ?>">
                                    <?php echo htmlspecialchars($flock['flock_name']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="form-group mb-3">
                            <label for="inventory_id" class="form-label fz-14">Inventory Item</label>
                            <select class="form-select fz-14" id="inventory_id" name="inventory_id" required>
                                <option value="">Select an item</option>
                                <?php foreach ($inventoryItems as $item): ?>
                                <option value="<?php echo $item['id']; ?>" data-unit="<?php echo htmlspecialchars($item['unit_of_measure']); ?>" data-stock="<?php echo $item['current_stock_quantity']; ?>">
                                    <?php echo htmlspecialchars($item['item_name']); ?> 
                                    (Stock: <?php echo number_format($item['current_stock_quantity'], 2); ?> <?php echo htmlspecialchars($item['unit_of_measure']); ?>)
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="form-group mb-3">
                            <label for="quantity_consumed" class="form-label fz-14">Quantity Consumed</label>
                            <div class="input-group">
                                <input type="number" class="form-control fz-14" id="quantity_consumed" 
                                       name="quantity_consumed" step="0.01" min="0" required>
                                <span class="input-group-text fz-14" id="unit-display">Unit</span>
                            </div>
                            <div class="form-text fz-13" id="stock-warning" style="display: none;">
                                <i class="fas fa-exclamation-triangle text-warning"></i>
                                Insufficient stock available
                            </div>
                        </div>
                        
                        <div class="form-group mb-3">
                            <label for="consumption_date" class="form-label fz-14">Consumption Date</label>
                            <input type="date" class="form-control fz-14" id="consumption_date" name="consumption_date" 
                                   value="<?php echo date('Y-m-d'); ?>" required>
                        </div>
                        
                        <div class="form-group mb-3">
                            <label for="notes" class="form-label fz-14">Notes</label>
                            <textarea class="form-control fz-14" id="notes" name="notes" rows="3" 
                                      placeholder="Any notes about this consumption..."></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary fz-14" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary fz-14" id="submit-btn">Record Consumption</button>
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

        // Update unit display and validate stock
        document.getElementById('inventory_id').addEventListener('change', function() {
            const selectedOption = this.options[this.selectedIndex];
            const unit = selectedOption.getAttribute('data-unit') || 'Unit';
            const stock = parseFloat(selectedOption.getAttribute('data-stock')) || 0;
            
            document.getElementById('unit-display').textContent = unit;
            
            // Store stock value for validation
            document.getElementById('quantity_consumed').setAttribute('data-max-stock', stock);
            validateQuantity();
        });

        // Validate quantity against available stock
        document.getElementById('quantity_consumed').addEventListener('input', validateQuantity);

        function validateQuantity() {
            const quantityInput = document.getElementById('quantity_consumed');
            const maxStock = parseFloat(quantityInput.getAttribute('data-max-stock')) || 0;
            const quantity = parseFloat(quantityInput.value) || 0;
            const warning = document.getElementById('stock-warning');
            const submitBtn = document.getElementById('submit-btn');
            
            if (quantity > maxStock && maxStock > 0) {
                warning.style.display = 'block';
                warning.innerHTML = '<i class="fas fa-exclamation-triangle text-warning"></i> Quantity exceeds available stock (' + maxStock.toFixed(2) + ')';
                submitBtn.disabled = true;
            } else {
                warning.style.display = 'none';
                submitBtn.disabled = false;
            }
        }
    </script>
</body>
</html>