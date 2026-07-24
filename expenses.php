<?php
/**
 * Expense Management - Record and manage farm expenses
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

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$auth->validateCSRFToken()) {
        $auth->setFlashMessage('Invalid security token', 'danger');
        header('Location: expenses.php');
        exit;
    }

    $action = $_POST['action'] ?? '';
    
    if ($action === 'create') {
        $data = [
            'expense_type' => trim($_POST['expense_type']),
            'amount' => (float)$_POST['amount'],
            'expense_date' => $_POST['expense_date'],
            'description' => trim($_POST['description']),
            'receipt_path' => null // File upload handling would go here
        ];
        
        if ($expenseModel->create($data)) {
            $auth->setFlashMessage('Expense recorded successfully', 'success');
        } else {
            $auth->setFlashMessage('Error recording expense', 'danger');
        }
    }
    
    header('Location: expenses.php');
    exit;
}

// Handle delete action
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    if ($expenseModel->delete($_GET['delete'])) {
        $auth->setFlashMessage('Expense deleted successfully', 'success');
    } else {
        $auth->setFlashMessage('Error deleting expense', 'danger');
    }
    header('Location: expenses.php');
    exit;
}

// Pagination and search
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$limit = RECORDS_PER_PAGE;
$offset = ($page - 1) * $limit;

$expenses = $expenseModel->getAll($limit, $offset, $search);
$totalExpenses = $expenseModel->getTotalCount($search);
$totalPages = ceil($totalExpenses / $limit);

// Get expense statistics
$expenseStats = $expenseModel->getExpenseStats(30);
$expensesByCategory = $expenseModel->getExpensesByCategory(30);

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
    <title>Expenses - <?php echo APP_NAME; ?></title>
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
                    <h4 class="fz-16 mb-0 ms-3">Expense Management</h4>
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

                <!-- Expense Statistics -->
                <div class="row mb-4">
                    <div class="col-lg-4 col-md-6 mb-3">
                        <div class="metric-card">
                            <div class="metric-value text-danger">₦<?php echo number_format($expenseStats['total_amount'] ?? 0, 2); ?></div>
                            <div class="metric-label">Total Expenses (30 days)</div>
                        </div>
                    </div>
                    <div class="col-lg-4 col-md-6 mb-3">
                        <div class="metric-card">
                            <div class="metric-value"><?php echo number_format($expenseStats['total_expenses'] ?? 0); ?></div>
                            <div class="metric-label">Total Transactions</div>
                        </div>
                    </div>
                    <div class="col-lg-4 col-md-6 mb-3">
                        <div class="metric-card">
                            <div class="metric-value">₦<?php echo number_format($expenseStats['avg_expense_amount'] ?? 0, 2); ?></div>
                            <div class="metric-label">Average Expense</div>
                        </div>
                    </div>
                </div>

                <!-- Expense Categories Overview -->
                <?php if (!empty($expensesByCategory)): ?>
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="fz-15 mb-0">Expense Categories (Last 30 Days)</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <?php foreach ($expensesByCategory as $category): ?>
                            <div class="col-md-3 col-sm-6 mb-3">
                                <div class="text-center">
                                    <div class="h6 fz-15 text-primary mb-1">
                                        ₦<?php echo number_format($category['total_amount'], 2); ?>
                                    </div>
                                    <small class="fz-13 text-muted">
                                        <?php echo htmlspecialchars($category['expense_type']); ?>
                                        (<?php echo $category['count']; ?> transactions)
                                    </small>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Action Bar -->
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <button class="btn btn-primary fz-14" data-bs-toggle="modal" data-bs-target="#addExpenseModal">
                            <i class="fas fa-plus me-2"></i>Record Expense
                        </button>
                    </div>
                    <div class="d-flex gap-2">
                        <form method="GET" class="d-flex">
                            <input type="text" class="form-control fz-14" name="search" placeholder="Search expenses..." 
                                   value="<?php echo htmlspecialchars($search); ?>">
                            <button type="submit" class="btn btn-outline-primary fz-14 ms-2">
                                <i class="fas fa-search"></i>
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Expenses Table -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="fz-15 mb-0">Expense Records (<?php echo $totalExpenses; ?> total)</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped table-hover">
                                <thead>
                                    <tr>
                                        <th class="fz-14">Date</th>
                                        <th class="fz-14">Type</th>
                                        <th class="fz-14">Amount</th>
                                        <th class="fz-14">Description</th>
                                        <!-- <th class="fz-14">Receipt</th> -->
                                        <th class="fz-14">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($expenses as $expense): ?>
                                    <tr>
                                        <td class="fz-14"><?php echo date('M j, Y', strtotime($expense['expense_date'])); ?></td>
                                        <td class="fz-14">
                                            <span class="p-1 px-2 rounded-5 bg-primary text-light fz-13">
                                                <?php echo htmlspecialchars($expense['expense_type']); ?>
                                            </span>
                                        </td>
                                        <td class="fz-14">
                                            <strong class="text-danger">₦<?php echo number_format($expense['amount'], 2); ?></strong>
                                        </td>
                                        <td class="fz-14">
                                            <?php echo htmlspecialchars(substr($expense['description'] ?? '', 0, 50)); ?>
                                            <?php echo strlen($expense['description'] ?? '') > 50 ? '...' : ''; ?>
                                        </td>
                                       
                                        <td class="fz-14">
                                            <div class="btn-group" role="group">
                                                <a href="edit_expense.php?id=<?php echo $expense['id']; ?>" class="btn btn-sm btn-outline-warning fz-13">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <a href="expenses.php?delete=<?php echo $expense['id']; ?>" 
                                                   class="btn btn-sm btn-outline-danger fz-13"
                                                   onclick="return confirm('Are you sure you want to delete this expense?')">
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
                        <nav aria-label="Expenses pagination">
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

    <!-- Add Expense Modal -->
    <div class="modal fade" id="addExpenseModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fz-15">Record New Expense</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="create">
                        <input type="hidden" name="<?php echo CSRF_TOKEN_NAME; ?>" value="<?php echo $csrfToken; ?>">
                        
                        <div class="form-group mb-3">
                            <label for="expense_type" class="form-label fz-14">Expense Type</label>
                            <select class="form-select fz-14" id="expense_type" name="expense_type" required>
                                <option value="">Select expense type</option>
                                <?php foreach ($expenseTypes as $type): ?>
                                <option value="<?php echo htmlspecialchars($type); ?>">
                                    <?php echo htmlspecialchars($type); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group mb-3">
                                    <label for="amount" class="form-label fz-14">Amount (₦)</label>
                                    <input type="number" class="form-control fz-14" id="amount" 
                                           name="amount" step="0.01" min="0" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group mb-3">
                                    <label for="expense_date" class="form-label fz-14">Expense Date</label>
                                    <input type="date" class="form-control fz-14" id="expense_date" name="expense_date" 
                                           value="<?php echo date('Y-m-d'); ?>" required>
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-group mb-3">
                            <label for="description" class="form-label fz-14">Description</label>
                            <textarea class="form-control fz-14" id="description" name="description" rows="3" 
                                      placeholder="Describe the expense..." required></textarea>
                        </div>
                        
                        <div class="form-group mb-3">
                            <label for="receipt" class="form-label fz-14">Receipt (Optional)</label>
                            <input type="file" class="form-control fz-14" id="receipt" name="receipt" 
                                   accept=".jpg,.jpeg,.png,.pdf">
                            <div class="form-text fz-13">
                                Supported formats: JPG, PNG, PDF (Max 5MB)
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary fz-14" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary fz-14">Record Expense</button>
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

        // Allow custom expense type
        document.getElementById('expense_type').addEventListener('change', function() {
            if (this.value === 'Other') {
                const customInput = document.createElement('input');
                customInput.type = 'text';
                customInput.className = 'form-control fz-14 mt-2';
                customInput.name = 'custom_expense_type';
                customInput.placeholder = 'Enter custom expense type';
                customInput.required = true;
                
                this.parentNode.appendChild(customInput);
            } else {
                const customInput = this.parentNode.querySelector('input[name="custom_expense_type"]');
                if (customInput) {
                    customInput.remove();
                }
            }
        });
    </script>
</body>
</html>