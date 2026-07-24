<?php
/**
 * Edit Expense - Edit existing expense record
 * Author: Amazon Q Developer
 * Date: 2024
 */

require_once 'config/config.php';
require_once 'config/database.php';
require_once 'app/controllers/AuthController.php';
require_once 'app/models/Expense.php';

$auth = new AuthController();
$auth->requireAuth();

$db = new Database();
$expenseModel = new Expense($db);

// Get expense ID from URL
$expenseId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$expenseId) {
    header('Location: expenses.php');
    exit;
}

// Get expense data
$expense = $expenseModel->findById($expenseId);

if (!$expense) {
    $auth->setFlashMessage('Expense record not found', 'danger');
    header('Location: expenses.php');
    exit;
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$auth->validateCSRFToken()) {
        $auth->setFlashMessage('Invalid security token', 'danger');
        header('Location: edit_expense.php?id=' . $expenseId);
        exit;
    }

    $data = [
        'expense_type' => trim($_POST['expense_type']),
        'amount' => (float)$_POST['amount'],
        'expense_date' => $_POST['expense_date'],
        'description' => trim($_POST['description'])
    ];
    
    if ($expenseModel->update($expenseId, $data)) {
        $auth->setFlashMessage('Expense updated successfully', 'success');
        header('Location: expenses.php');
        exit;
    } else {
        $auth->setFlashMessage('Error updating expense', 'danger');
    }
}

$currentUser = $auth->getCurrentUser();
$flashMessage = $auth->getFlashMessage();
$csrfToken = $auth->generateCSRFToken();

// Common expense types for dropdown
$expenseTypes = [
    'Feed Purchase',
    'Veterinary',
    'Utilities',
    'Equipment',
    'Maintenance',
    'Labor',
    'Transportation',
    'Insurance',
    'Supplies',
    'Other'
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Expense - <?php echo APP_NAME; ?></title>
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
                <li><a href="expenses.php" class="active fz-14"><i class="fas fa-receipt"></i>Expenses</a></li>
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
                    <h4 class="fz-16 mb-0 ms-3">Edit Expense</h4>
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
                        <li class="breadcrumb-item"><a href="expenses.php" class="fz-14">Expenses</a></li>
                        <li class="breadcrumb-item active fz-14">Edit Expense</li>
                    </ol>
                </nav>

                <!-- Edit Form -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="fz-15 mb-0">Edit Expense - <?php echo date('M j, Y', strtotime($expense['expense_date'])); ?></h5>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <input type="hidden" name="<?php echo CSRF_TOKEN_NAME; ?>" value="<?php echo $csrfToken; ?>">
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group mb-3">
                                        <label for="expense_type" class="form-label fz-14">Expense Type</label>
                                        <select class="form-select fz-14" id="expense_type" name="expense_type" required>
                                            <option value="">Select expense type</option>
                                            <?php foreach ($expenseTypes as $type): ?>
                                            <option value="<?php echo htmlspecialchars($type); ?>" <?php echo $expense['expense_type'] === $type ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($type); ?>
                                            </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group mb-3">
                                        <label for="expense_date" class="form-label fz-14">Expense Date</label>
                                        <input type="date" class="form-control fz-14" id="expense_date" name="expense_date" 
                                               value="<?php echo $expense['expense_date']; ?>" required>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="form-group mb-3">
                                <label for="amount" class="form-label fz-14">Amount (₦)</label>
                                <input type="number" class="form-control fz-14" id="amount" 
                                       name="amount" value="<?php echo $expense['amount']; ?>" 
                                       step="0.01" min="0" required>
                            </div>
                            
                            <div class="form-group mb-3">
                                <label for="description" class="form-label fz-14">Description</label>
                                <textarea class="form-control fz-14" id="description" name="description" rows="4" 
                                          placeholder="Describe the expense..." required><?php echo htmlspecialchars($expense['description'] ?? ''); ?></textarea>
                            </div>
                            
                            <!-- Current Expense Info -->
                            <div class="row mb-4">
                                <div class="col-md-3">
                                    <div class="text-center p-3 bg-light rounded">
                                        <div class="h5 fz-15 text-danger mb-1">₦<?php echo number_format($expense['amount'], 2); ?></div>
                                        <small class="fz-13 text-muted">Current Amount</small>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="text-center p-3 bg-light rounded">
                                        <div class="h5 fz-15 text-primary mb-1"><?php echo htmlspecialchars($expense['expense_type']); ?></div>
                                        <small class="fz-13 text-muted">Current Type</small>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="text-center p-3 bg-light rounded">
                                        <div class="h5 fz-15 text-info mb-1"><?php echo date('M j, Y', strtotime($expense['created_at'])); ?></div>
                                        <small class="fz-13 text-muted">Originally Recorded</small>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="text-center p-3 bg-light rounded">
                                        <div class="h5 fz-15 text-warning mb-1">
                                            <?php if ($expense['receipt_path']): ?>
                                                <i class="fas fa-paperclip text-success"></i> Yes
                                            <?php else: ?>
                                                <i class="fas fa-minus text-muted"></i> No
                                            <?php endif; ?>
                                        </div>
                                        <small class="fz-13 text-muted">Receipt Attached</small>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="d-flex gap-2">
                                <button type="submit" class="btn btn-primary fz-14">
                                    <i class="fas fa-save me-2"></i>Update Expense
                                </button>
                                <a href="expenses.php" class="btn btn-secondary fz-14">
                                    <i class="fas fa-arrow-left me-2"></i>Back to Expenses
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
    </script>
</body>
</html>