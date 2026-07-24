<?php
/**
 * Flocks Management - Add, view, edit, delete flocks
 * Author: Amazon Q Developer
 * Date: 2024
 */

require_once 'config/config.php';
require_once 'config/database.php';
require_once 'app/controllers/AuthController.php';
require_once 'app/models/Flock.php';

$auth = new AuthController();
$auth->requireAuth();

$db = new Database();
$flockModel = new Flock($db);

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$auth->validateCSRFToken()) {
        $auth->setFlashMessage('Invalid security token', 'danger');
        header('Location: flocks.php');
        exit;
    }

    $action = $_POST['action'] ?? '';
    
    if ($action === 'create') {
        $data = [
            'flock_name' => trim($_POST['flock_name']),
            'breed' => trim($_POST['breed']),
            'start_date' => $_POST['start_date'],
            'current_size' => (int)$_POST['current_size'],
            'notes' => trim($_POST['notes']),
            'image_path' => null
        ];
        
        if ($flockModel->create($data)) {
            $auth->setFlashMessage('Flock created successfully', 'success');
        } else {
            $auth->setFlashMessage('Error creating flock', 'danger');
        }
    }
    
    header('Location: flocks.php');
    exit;
}

// Handle delete action
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    if ($flockModel->delete($_GET['delete'])) {
        $auth->setFlashMessage('Flock deleted successfully', 'success');
    } else {
        $auth->setFlashMessage('Error deleting flock', 'danger');
    }
    header('Location: flocks.php');
    exit;
}

// Pagination and search
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$limit = RECORDS_PER_PAGE;
$offset = ($page - 1) * $limit;

$flocks = $flockModel->getAll($limit, $offset, $search);
$totalFlocks = $flockModel->getTotalCount($search);
$totalPages = ceil($totalFlocks / $limit);

$currentUser = $auth->getCurrentUser();
$flashMessage = $auth->getFlashMessage();
$csrfToken = $auth->generateCSRFToken();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Flocks - <?php echo APP_NAME; ?></title>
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
                <li><a href="flocks.php" class="active fz-14"><i class="fas fa-dove"></i>Flocks</a></li>
                <li><a href="production.php" class="fz-14"><i class="fas fa-egg"></i>Production</a></li>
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
                    <h4 class="fz-16 mb-0 ms-3">Flock Management</h4>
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
                        <button class="btn btn-primary fz-14" data-bs-toggle="modal" data-bs-target="#addFlockModal">
                            <i class="fas fa-plus me-2"></i>Add New Flock
                        </button>
                    </div>
                    <div class="d-flex gap-2">
                        <form method="GET" class="d-flex">
                            <input type="text" class="form-control fz-14" name="search" placeholder="Search flocks..." 
                                   value="<?php echo htmlspecialchars($search); ?>">
                            <button type="submit" class="btn btn-outline-primary fz-14 ms-2">
                                <i class="fas fa-search"></i>
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Flocks Table -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="fz-15 mb-0">Flocks (<?php echo $totalFlocks; ?> total)</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped table-hover">
                                <thead>
                                    <tr>
                                        <th class="fz-14">Flock Name</th>
                                        <th class="fz-14">Breed</th>
                                        <th class="fz-14">Start Date</th>
                                        <th class="fz-14">Current Size</th>
                                        <th class="fz-14">Age (Days)</th>
                                        <th class="fz-14">Notes</th>
                                        <th class="fz-14">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($flocks as $flock): ?>
                                    <tr>
                                        <td class="fz-14"><strong><?php echo htmlspecialchars($flock['flock_name']); ?></strong></td>
                                        <td class="fz-14"><?php echo htmlspecialchars($flock['breed']); ?></td>
                                        <td class="fz-14"><?php echo date('M j, Y', strtotime($flock['start_date'])); ?></td>
                                        <td class="fz-14"><?php echo number_format($flock['current_size']); ?></td>
                                        <td class="fz-14"><?php echo $flock['age_days']; ?></td>
                                        <td class="fz-14"><?php echo htmlspecialchars(substr($flock['notes'] ?? '', 0, 30)); ?><?php echo strlen($flock['notes'] ?? '') > 30 ? '...' : ''; ?></td>
                                        <td class="fz-14">
                                            <div class="btn-group" role="group">
                                                <a href="flock_details.php?id=<?php echo $flock['id']; ?>" class="btn btn-sm btn-outline-primary fz-13">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                                <a href="edit_flock.php?id=<?php echo $flock['id']; ?>" class="btn btn-sm btn-outline-warning fz-13">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <a href="flocks.php?delete=<?php echo $flock['id']; ?>" 
                                                   class="btn btn-sm btn-outline-danger fz-13"
                                                   onclick="return confirm('Are you sure you want to delete this flock?')">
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
                        <nav aria-label="Flocks pagination">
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

    <!-- Add Flock Modal -->
    <div class="modal fade" id="addFlockModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fz-15">Add New Flock</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="create">
                        <input type="hidden" name="<?php echo CSRF_TOKEN_NAME; ?>" value="<?php echo $csrfToken; ?>">
                        
                        <div class="form-group mb-3">
                            <label for="flock_name" class="form-label fz-14">Flock Name</label>
                            <input type="text" class="form-control fz-14" id="flock_name" name="flock_name" required>
                        </div>
                        
                        <div class="form-group mb-3">
                            <label for="breed" class="form-label fz-14">Breed</label>
                            <input type="text" class="form-control fz-14" id="breed" name="breed" required>
                        </div>
                        
                        <div class="form-group mb-3">
                            <label for="start_date" class="form-label fz-14">Start Date</label>
                            <input type="date" class="form-control fz-14" id="start_date" name="start_date" required>
                        </div>
                        
                        <div class="form-group mb-3">
                            <label for="current_size" class="form-label fz-14">Current Size</label>
                            <input type="number" class="form-control fz-14" id="current_size" name="current_size" min="0" required>
                        </div>
                        
                        <div class="form-group mb-3">
                            <label for="notes" class="form-label fz-14">Notes</label>
                            <textarea class="form-control fz-14" id="notes" name="notes" rows="3"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary fz-14" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary fz-14">Create Flock</button>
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