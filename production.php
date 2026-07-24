<?php
/**
 * Production Tracking - Daily egg collection and mortality logs
 * Author: Amazon Q Developer
 * Date: 2024
 */

require_once 'config/config.php';
require_once 'config/database.php';
require_once 'app/controllers/AuthController.php';
require_once 'app/models/Production.php';
require_once 'app/models/Flock.php';

$auth = new AuthController();
$auth->requireAuth();

$db = new Database();
$productionModel = new Production($db);
$flockModel = new Flock($db);

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$auth->validateCSRFToken()) {
        $auth->setFlashMessage('Invalid security token', 'danger');
        header('Location: production.php');
        exit;
    }

    $action = $_POST['action'] ?? '';
    
    if ($action === 'create') {
        $data = [
            'flock_id' => (int)$_POST['flock_id'],
            'log_date' => $_POST['log_date'],
            'eggs_collected' => (int)$_POST['eggs_collected'],
            'mortality_count' => (int)$_POST['mortality_count'],
            'notes' => trim($_POST['notes'])
        ];
        
        if ($productionModel->create($data)) {
            $auth->setFlashMessage('Production log created successfully', 'success');
        } else {
            $auth->setFlashMessage('Error creating production log', 'danger');
        }
    }
    
    header('Location: production.php');
    exit;
}

// Handle delete action
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    if ($productionModel->delete($_GET['delete'])) {
        $auth->setFlashMessage('Production log deleted successfully', 'success');
    } else {
        $auth->setFlashMessage('Error deleting production log', 'danger');
    }
    header('Location: production.php');
    exit;
}

// Pagination and filtering
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$flockFilter = isset($_GET['flock']) ? (int)$_GET['flock'] : null;
$limit = RECORDS_PER_PAGE;
$offset = ($page - 1) * $limit;

$productionLogs = $productionModel->getAll($limit, $offset, $flockFilter);
$totalLogs = $productionModel->getTotalCount($flockFilter);
$totalPages = ceil($totalLogs / $limit);

// Get active flocks for dropdown
$activeFlocks = $flockModel->getActiveFlocks();

$currentUser = $auth->getCurrentUser();
$flashMessage = $auth->getFlashMessage();
$csrfToken = $auth->generateCSRFToken();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Production - <?php echo APP_NAME; ?></title>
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
                <li><a href="production.php" class="active fz-14"><i class="fas fa-egg"></i>Production</a></li>
                <li><a href="inventory.php" class="fz-14"><i class="fas fa-boxes"></i>Inventory</a></li>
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
                    <h4 class="fz-16 mb-0 ms-3">Production Tracking</h4>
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
                        <button class="btn btn-primary fz-14" data-bs-toggle="modal" data-bs-target="#addProductionModal">
                            <i class="fas fa-plus me-2"></i>Add Production Log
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

                <!-- Production Logs Table -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="fz-15 mb-0">Production Logs (<?php echo $totalLogs; ?> total)</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped table-hover">
                                <thead>
                                    <tr>
                                        <th class="fz-14">Date</th>
                                        <th class="fz-14">Flock</th>
                                        <th class="fz-14">Eggs Collected</th>
                                        <th class="fz-14">Mortality Count</th>
                                        <th class="fz-14">Notes</th>
                                        <th class="fz-14">Logged At</th>
                                        <th class="fz-14">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($productionLogs as $log): ?>
                                    <tr>
                                        <td class="fz-14">
                                            <strong><?php echo date('M j, Y', strtotime($log['log_date'])); ?></strong>
                                        </td>
                                        <td class="fz-14"><?php echo htmlspecialchars($log['flock_name']); ?></td>
                                        <td class="fz-14">
                                            <span class="badge badge-success fz-13">
                                                <?php echo number_format($log['eggs_collected']); ?>
                                            </span>
                                        </td>
                                        <td class="fz-14">
                                            <?php if ($log['mortality_count'] > 0): ?>
                                                <span class="badge badge-danger fz-13">
                                                    <?php echo number_format($log['mortality_count']); ?>
                                                </span>
                                            <?php else: ?>
                                                <span class="text-muted fz-13">0</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="fz-14">
                                            <?php echo htmlspecialchars(substr($log['notes'] ?? '', 0, 40)); ?>
                                            <?php echo strlen($log['notes'] ?? '') > 40 ? '...' : ''; ?>
                                        </td>
                                        <td class="fz-14">
                                            <?php echo date('M j, g:i A', strtotime($log['created_at'])); ?>
                                        </td>
                                        <td class="fz-14">
                                            <div class="btn-group" role="group">
                                                <a href="edit_production.php?id=<?php echo $log['id']; ?>" class="btn btn-sm btn-outline-warning fz-13">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <a href="production.php?delete=<?php echo $log['id']; ?>" 
                                                   class="btn btn-sm btn-outline-danger fz-13"
                                                   onclick="return confirm('Are you sure you want to delete this production log?')">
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
                        <nav aria-label="Production logs pagination">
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

    <!-- Add Production Log Modal -->
    <div class="modal fade" id="addProductionModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fz-15">Add Production Log</h5>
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
                            <label for="log_date" class="form-label fz-14">Date</label>
                            <input type="date" class="form-control fz-14" id="log_date" name="log_date" 
                                   value="<?php echo date('Y-m-d'); ?>" required>
                        </div>
                        
                        <div class="form-group mb-3">
                            <label for="eggs_collected" class="form-label fz-14">Eggs Collected</label>
                            <input type="number" class="form-control fz-14" id="eggs_collected" 
                                   name="eggs_collected" min="0" required>
                        </div>
                        
                        <div class="form-group mb-3">
                            <label for="mortality_count" class="form-label fz-14">Mortality Count</label>
                            <input type="number" class="form-control fz-14" id="mortality_count" 
                                   name="mortality_count" min="0" value="0" required>
                        </div>
                        
                        <div class="form-group mb-3">
                            <label for="notes" class="form-label fz-14">Notes</label>
                            <textarea class="form-control fz-14" id="notes" name="notes" rows="3" 
                                      placeholder="Any observations or notes about today's production..."></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary fz-14" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary fz-14">Add Log</button>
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