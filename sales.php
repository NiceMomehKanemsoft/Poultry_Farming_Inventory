<?php
/**
 * Sales Management - Record and manage sales transactions
 * Author: Amazon Q Developer
 * Date: 2024
 */

require_once 'config/config.php';
require_once 'config/database.php';
require_once 'app/controllers/AuthController.php';
require_once 'app/models/Sales.php';
require_once 'app/models/Flock.php';

$auth = new AuthController();
$auth->requireAuth();

$db = new Database();
$salesModel = new Sales($db);
$flockModel = new Flock($db);

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$auth->validateCSRFToken()) {
        $auth->setFlashMessage('Invalid security token', 'danger');
        header('Location: sales.php');
        exit;
    }

    $action = $_POST['action'] ?? '';
    
    if ($action === 'create') {
        $data = [
            'product_type' => $_POST['product_type'],
            'flock_id' => !empty($_POST['flock_id']) ? (int)$_POST['flock_id'] : null,
            'quantity' => (float)$_POST['quantity'],
            'unit_price' => (float)$_POST['unit_price'],
            'sale_date' => $_POST['sale_date'],
            'customer_name' => trim($_POST['customer_name']),
            'notes' => trim($_POST['notes'])
        ];
        
        if ($salesModel->create($data)) {
            $auth->setFlashMessage('Sale recorded successfully', 'success');
        } else {
            $auth->setFlashMessage('Error recording sale', 'danger');
        }
    }
    
    header('Location: sales.php');
    exit;
}

// Handle delete action
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    if ($salesModel->delete($_GET['delete'])) {
        $auth->setFlashMessage('Sale deleted successfully', 'success');
    } else {
        $auth->setFlashMessage('Error deleting sale', 'danger');
    }
    header('Location: sales.php');
    exit;
}

// Pagination and search
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$limit = RECORDS_PER_PAGE;
$offset = ($page - 1) * $limit;

$sales = $salesModel->getAll($limit, $offset, $search);
$totalSales = $salesModel->getTotalCount($search);
$totalPages = ceil($totalSales / $limit);

// Get active flocks for dropdown
$activeFlocks = $flockModel->getActiveFlocks();

// Get sales statistics
$salesStats = $salesModel->getSalesStats(30);

$currentUser = $auth->getCurrentUser();
$flashMessage = $auth->getFlashMessage();
$csrfToken = $auth->generateCSRFToken();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sales - <?php echo APP_NAME; ?></title>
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
                <li><a href="sales.php" class="active fz-14"><i class="fas fa-cash-register"></i>Sales</a></li>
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
                    <h4 class="fz-16 mb-0 ms-3">Sales Management</h4>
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

                <!-- Sales Statistics -->
                <div class="row mb-4">
                    <div class="col-lg-3 col-md-6 mb-3">
                        <div class="metric-card">
                            <div class="metric-value">₦<?php echo number_format($salesStats['total_revenue'] ?? 0, 2); ?></div>
                            <div class="metric-label">Revenue (30 days)</div>
                        </div>
                    </div>
                    <div class="col-lg-3 col-md-6 mb-3">
                        <div class="metric-card">
                            <div class="metric-value"><?php echo number_format($salesStats['total_sales'] ?? 0); ?></div>
                            <div class="metric-label">Total Sales</div>
                        </div>
                    </div>
                    <div class="col-lg-3 col-md-6 mb-3">
                        <div class="metric-card">
                            <div class="metric-value"><?php echo number_format($salesStats['total_eggs_sold'] ?? 0); ?></div>
                            <div class="metric-label">Eggs Sold</div>
                        </div>
                    </div>
                    <div class="col-lg-3 col-md-6 mb-3">
                        <div class="metric-card">
                            <div class="metric-value"><?php echo number_format($salesStats['total_meat_sold'] ?? 0, 1); ?></div>
                            <div class="metric-label">Meat Sold (kg)</div>
                        </div>
                    </div>
                </div>

                <!-- Action Bar -->
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <button class="btn btn-primary fz-14" data-bs-toggle="modal" data-bs-target="#addSaleModal">
                            <i class="fas fa-plus me-2"></i>Record Sale
                        </button>
                    </div>
                    <div class="d-flex gap-2">
                        <form method="GET" class="d-flex">
                            <input type="text" class="form-control fz-14" name="search" placeholder="Search sales..." 
                                   value="<?php echo htmlspecialchars($search); ?>">
                            <button type="submit" class="btn btn-outline-primary fz-14 ms-2">
                                <i class="fas fa-search"></i>
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Sales Table -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="fz-15 mb-0">Sales Records (<?php echo $totalSales; ?> total)</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped table-hover">
                                <thead>
                                    <tr>
                                        <th class="fz-14">Date</th>
                                        <th class="fz-14">Product</th>
                                        <th class="fz-14">Flock</th>
                                        <th class="fz-14">Quantity</th>
                                        <th class="fz-14">Unit Price</th>
                                        <th class="fz-14">Total</th>
                                        <th class="fz-14">Customer</th>
                                        <th class="fz-14">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($sales as $sale): ?>
                                    <tr>
                                        <td class="fz-14"><?php echo date('M j, Y', strtotime($sale['sale_date'])); ?></td>
                                        <td class="fz-14">
                                            <span class="badge badge-<?php echo $sale['product_type'] === 'Eggs' ? 'warning' : 'danger'; ?> fz-13">
                                                <?php echo htmlspecialchars($sale['product_type']); ?>
                                            </span>
                                        </td>
                                        <td class="fz-14"><?php echo htmlspecialchars($sale['flock_name'] ?? 'N/A'); ?></td>
                                        <td class="fz-14"><?php echo number_format($sale['quantity'], 2); ?></td>
                                        <td class="fz-14">₦<?php echo number_format($sale['unit_price'], 2); ?></td>
                                        <td class="fz-14"><strong>₦<?php echo number_format($sale['total_amount'], 2); ?></strong></td>
                                        <td class="fz-14"><?php echo htmlspecialchars($sale['customer_name'] ?? 'N/A'); ?></td>
                                        <td class="fz-14">
                                            <div class="btn-group" role="group">
                                                <a href="edit_sale.php?id=<?php echo $sale['id']; ?>" class="btn btn-sm btn-outline-warning fz-13">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <a href="sales.php?delete=<?php echo $sale['id']; ?>" 
                                                   class="btn btn-sm btn-outline-danger fz-13"
                                                   onclick="return confirm('Are you sure you want to delete this sale?')">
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
                        <nav aria-label="Sales pagination">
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

    <!-- Add Sale Modal -->
    <div class="modal fade" id="addSaleModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fz-15">Record New Sale</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="create">
                        <input type="hidden" name="<?php echo CSRF_TOKEN_NAME; ?>" value="<?php echo $csrfToken; ?>">
                        
                        <div class="form-group mb-3">
                            <label for="product_type" class="form-label fz-14">Product Type</label>
                            <select class="form-select fz-14" id="product_type" name="product_type" required>
                                <option value="">Select product type</option>
                                <option value="Eggs">Eggs</option>
                                <option value="Meat">Meat</option>
                            </select>
                        </div>
                        
                        <div class="form-group mb-3">
                            <label for="flock_id" class="form-label fz-14">Flock (Optional)</label>
                            <select class="form-select fz-14" id="flock_id" name="flock_id">
                                <option value="">Select a flock</option>
                                <?php foreach ($activeFlocks as $flock): ?>
                                <option value="<?php echo $flock['id']; ?>">
                                    <?php echo htmlspecialchars($flock['flock_name']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group mb-3">
                                    <label for="quantity" class="form-label fz-14">Quantity</label>
                                    <input type="number" class="form-control fz-14" id="quantity" 
                                           name="quantity" step="0.01" min="0" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group mb-3">
                                    <label for="unit_price" class="form-label fz-14">Unit Price (₦)</label>
                                    <input type="number" class="form-control fz-14" id="unit_price" 
                                           name="unit_price" step="0.01" min="0" required>
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-group mb-3">
                            <label for="sale_date" class="form-label fz-14">Sale Date</label>
                            <input type="date" class="form-control fz-14" id="sale_date" name="sale_date" 
                                   value="<?php echo date('Y-m-d'); ?>" required>
                        </div>
                        
                        <div class="form-group mb-3">
                            <label for="customer_name" class="form-label fz-14">Customer Name</label>
                            <input type="text" class="form-control fz-14" id="customer_name" name="customer_name">
                        </div>
                        
                        <div class="form-group mb-3">
                            <label for="notes" class="form-label fz-14">Notes</label>
                            <textarea class="form-control fz-14" id="notes" name="notes" rows="2"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary fz-14" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary fz-14">Record Sale</button>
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

        // Calculate total amount automatically
        document.getElementById('quantity').addEventListener('input', calculateTotal);
        document.getElementById('unit_price').addEventListener('input', calculateTotal);

        function calculateTotal() {
            const quantity = parseFloat(document.getElementById('quantity').value) || 0;
            const unitPrice = parseFloat(document.getElementById('unit_price').value) || 0;
            const total = quantity * unitPrice;
            
            // You can add a total display field if needed
            console.log('Total: $' + total.toFixed(2));
        }
    </script>
</body>
</html>