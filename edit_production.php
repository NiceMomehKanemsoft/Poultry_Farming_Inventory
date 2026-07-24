<?php
/**
 * Edit Production Log - Edit existing production log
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

// Get production log ID from URL
$logId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$logId) {
    header('Location: production.php');
    exit;
}

// Get production log data
$log = $productionModel->findById($logId);

if (!$log) {
    $auth->setFlashMessage('Production log not found', 'danger');
    header('Location: production.php');
    exit;
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$auth->validateCSRFToken()) {
        $auth->setFlashMessage('Invalid security token', 'danger');
        header('Location: edit_production.php?id=' . $logId);
        exit;
    }

    $data = [
        'flock_id' => (int)$_POST['flock_id'],
        'log_date' => $_POST['log_date'],
        'eggs_collected' => (int)$_POST['eggs_collected'],
        'mortality_count' => (int)$_POST['mortality_count'],
        'notes' => trim($_POST['notes'])
    ];
    
    if ($productionModel->update($logId, $data)) {
        $auth->setFlashMessage('Production log updated successfully', 'success');
        header('Location: production.php');
        exit;
    } else {
        $auth->setFlashMessage('Error updating production log', 'danger');
    }
}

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
    <title>Edit Production Log - <?php echo APP_NAME; ?></title>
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
                    <h4 class="fz-16 mb-0 ms-3">Edit Production Log</h4>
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
                        <li class="breadcrumb-item"><a href="production.php" class="fz-14">Production</a></li>
                        <li class="breadcrumb-item active fz-14">Edit Log</li>
                    </ol>
                </nav>

                <!-- Edit Form -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="fz-15 mb-0">Edit Production Log - <?php echo date('M j, Y', strtotime($log['log_date'])); ?></h5>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <input type="hidden" name="<?php echo CSRF_TOKEN_NAME; ?>" value="<?php echo $csrfToken; ?>">
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group mb-3">
                                        <label for="flock_id" class="form-label fz-14">Flock</label>
                                        <select class="form-select fz-14" id="flock_id" name="flock_id" required>
                                            <option value="">Select a flock</option>
                                            <?php foreach ($activeFlocks as $flock): ?>
                                            <option value="<?php echo $flock['id']; ?>" <?php echo $log['flock_id'] == $flock['id'] ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($flock['flock_name']); ?>
                                            </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group mb-3">
                                        <label for="log_date" class="form-label fz-14">Date</label>
                                        <input type="date" class="form-control fz-14" id="log_date" name="log_date" 
                                               value="<?php echo $log['log_date']; ?>" required>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group mb-3">
                                        <label for="eggs_collected" class="form-label fz-14">Eggs Collected</label>
                                        <input type="number" class="form-control fz-14" id="eggs_collected" 
                                               name="eggs_collected" value="<?php echo $log['eggs_collected']; ?>" min="0" required>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group mb-3">
                                        <label for="mortality_count" class="form-label fz-14">Mortality Count</label>
                                        <input type="number" class="form-control fz-14" id="mortality_count" 
                                               name="mortality_count" value="<?php echo $log['mortality_count']; ?>" min="0" required>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="form-group mb-3">
                                <label for="notes" class="form-label fz-14">Notes</label>
                                <textarea class="form-control fz-14" id="notes" name="notes" rows="4" 
                                          placeholder="Any observations or notes about this production log..."><?php echo htmlspecialchars($log['notes'] ?? ''); ?></textarea>
                            </div>
                            
                            <!-- Current Log Info -->
                            <div class="row mb-4">
                                <div class="col-md-4">
                                    <div class="text-center p-3 bg-light rounded">
                                        <div class="h5 fz-15 text-success mb-1"><?php echo htmlspecialchars($log['flock_name']); ?></div>
                                        <small class="fz-13 text-muted">Current Flock</small>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="text-center p-3 bg-light rounded">
                                        <div class="h5 fz-15 text-primary mb-1"><?php echo date('M j, Y', strtotime($log['created_at'])); ?></div>
                                        <small class="fz-13 text-muted">Originally Logged</small>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="text-center p-3 bg-light rounded">
                                        <div class="h5 fz-15 text-info mb-1"><?php echo date('M j, Y', strtotime($log['updated_at'] ?? $log['created_at'])); ?></div>
                                        <small class="fz-13 text-muted">Last Updated</small>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="d-flex gap-2">
                                <button type="submit" class="btn btn-primary fz-14">
                                    <i class="fas fa-save me-2"></i>Update Log
                                </button>
                                <a href="production.php" class="btn btn-secondary fz-14">
                                    <i class="fas fa-arrow-left me-2"></i>Back to Production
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