<?php
/**
 * Edit Sale - Edit existing sale record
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

// Get sale ID from URL
$saleId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$saleId) {
    header('Location: sales.php');
    exit;
}

// Get sale data
$sale = $salesModel->findById($saleId);

if (!$sale) {
    $auth->setFlashMessage('Sale record not found', 'danger');
    header('Location: sales.php');
    exit;
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$auth->validateCSRFToken()) {
        $auth->setFlashMessage('Invalid security token', 'danger');
        header('Location: edit_sale.php?id=' . $saleId);
        exit;
    }

    $data = [
        'product_type' => $_POST['product_type'],
        'flock_id' => !empty($_POST['flock_id']) ? (int)$_POST['flock_id'] : null,
        'quantity' => (float)$_POST['quantity'],
        'unit_price' => (float)$_POST['unit_price'],
        'sale_date' => $_POST['sale_date'],
        'customer_name' => trim($_POST['customer_name']),
        'notes' => trim($_POST['notes'])
    ];
    
    if ($salesModel->update($saleId, $data)) {
        $auth->setFlashMessage('Sale updated successfully', 'success');
        header('Location: sales.php');
        exit;
    } else {
        $auth->setFlashMessage('Error updating sale', 'danger');
    }
}

// Get active flocks for dropdown
$activeFlocks = $flockModel->getActiveFlocks();

$currentUser = $auth->getCurrentUser();
$flashMessage = $auth->getFlashMessage();
$csrfToken = $auth->generateCSRFToken();

// Calculate current total
$totalAmount = $sale['quantity'] * $sale['unit_price'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Sale - <?php echo APP_NAME; ?></title>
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
                    <h4 class="fz-16 mb-0 ms-3">Edit Sale</h4>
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

                <!-- Breadcrumb -->
                <nav aria-label="breadcrumb" class="mb-4">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="dashboard.php" class="fz-14">Dashboard</a></li>
                        <li class="breadcrumb-item"><a href="sales.php" class="fz-14">Sales</a></li>
                        <li class="breadcrumb-item active fz-14">Edit Sale</li>
                    </ol>
                </nav>

                <!-- Edit Form -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="fz-15 mb-0">Edit Sale - <?php echo date('M j, Y', strtotime($sale['sale_date'])); ?></h5>
                    </div>
                    <div class="card-body">
                        <form method="POST" id="saleForm">
                            <input type="hidden" name="<?php echo CSRF_TOKEN_NAME; ?>" value="<?php echo $csrfToken; ?>">
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group mb-3">
                                        <label for="product_type" class="form-label fz-14">Product Type</label>
                                        <select class="form-select fz-14" id="product_type" name="product_type" required>
                                            <option value="">Select product type</option>
                                            <option value="Eggs" <?php echo $sale['product_type'] === 'Eggs' ? 'selected' : ''; ?>>Eggs</option>
                                            <option value="Meat" <?php echo $sale['product_type'] === 'Meat' ? 'selected' : ''; ?>>Meat</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group mb-3">
                                        <label for="flock_id" class="form-label fz-14">Flock (Optional)</label>
                                        <select class="form-select fz-14" id="flock_id" name="flock_id">
                                            <option value="">Select a flock</option>
                                            <?php foreach ($activeFlocks as $flock): ?>
                                            <option value="<?php echo $flock['id']; ?>" <?php echo $sale['flock_id'] == $flock['id'] ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($flock['flock_name']); ?>
                                            </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-4">
                                    <div class="form-group mb-3">
                                        <label for="quantity" class="form-label fz-14">Quantity</label>
                                        <input type="number" class="form-control fz-14" id="quantity" 
                                               name="quantity" value="<?php echo $sale['quantity']; ?>" 
                                               step="0.01" min="0" required>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group mb-3">
                                        <label for="unit_price" class="form-label fz-14">Unit Price (₦)</label>
                                        <input type="number" class="form-control fz-14" id="unit_price" 
                                               name="unit_price" value="<?php echo $sale['unit_price']; ?>" 
                                               step="0.01" min="0" required>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group mb-3">
                                        <label for="sale_date" class="form-label fz-14">Sale Date</label>
                                        <input type="date" class="form-control fz-14" id="sale_date" name="sale_date" 
                                               value="<?php echo $sale['sale_date']; ?>" required>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group mb-3">
                                        <label for="customer_name" class="form-label fz-14">Customer Name</label>
                                        <input type="text" class="form-control fz-14" id="customer_name" name="customer_name" 
                                               value="<?php echo htmlspecialchars($sale['customer_name'] ?? ''); ?>">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group mb-3">
                                        <label class="form-label fz-14">Total Amount</label>
                                        <div class="form-control fz-14 bg-light" id="totalAmount">
                                            ₦<?php echo number_format($totalAmount, 2); ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="form-group mb-3">
                                <label for="notes" class="form-label fz-14">Notes</label>
                                <textarea class="form-control fz-14" id="notes" name="notes" rows="3"><?php echo htmlspecialchars($sale['notes'] ?? ''); ?></textarea>
                            </div>
                            
                            <!-- Current Sale Info -->
                            <div class="row mb-4">
                                <div class="col-md-3">
                                    <div class="text-center p-3 bg-light rounded">
                                        <div class="h5 fz-15 text-success mb-1">₦<?php echo number_format($totalAmount, 2); ?></div>
                                        <small class="fz-13 text-muted">Current Total</small>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="text-center p-3 bg-light rounded">
                                        <div class="h5 fz-15 text-primary mb-1"><?php echo htmlspecialchars($sale['flock_name'] ?? 'N/A'); ?></div>
                                        <small class="fz-13 text-muted">Current Flock</small>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="text-center p-3 bg-light rounded">
                                        <div class="h5 fz-15 text-info mb-1"><?php echo date('M j, Y', strtotime($sale['created_at'])); ?></div>
                                        <small class="fz-13 text-muted">Originally Recorded</small>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="text-center p-3 bg-light rounded">
                                        <div class="h5 fz-15 text-warning mb-1"><?php echo date('M j, Y', strtotime($sale['updated_at'] ?? $sale['created_at'])); ?></div>
                                        <small class="fz-13 text-muted">Last Updated</small>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="d-flex gap-2">
                                <button type="submit" class="btn btn-primary fz-14">
                                    <i class="fas fa-save me-2"></i>Update Sale
                                </button>
                                <a href="sales.php" class="btn btn-secondary fz-14">
                                    <i class="fas fa-arrow-left me-2"></i>Back to Sales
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

        // Calculate total amount automatically
        function updateTotalAmount() {
            const quantity = parseFloat(document.getElementById('quantity').value) || 0;
            const unitPrice = parseFloat(document.getElementById('unit_price').value) || 0;
            const total = quantity * unitPrice;
            
            document.getElementById('totalAmount').textContent = '₦' + total.toLocaleString('en-US', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            });
        }

        // Add event listeners
        document.getElementById('quantity').addEventListener('input', updateTotalAmount);
        document.getElementById('unit_price').addEventListener('input', updateTotalAmount);
    </script>
</body>
</html>