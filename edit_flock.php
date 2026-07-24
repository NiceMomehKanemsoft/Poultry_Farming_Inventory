<?php
/**
 * Edit Flock - Edit existing flock information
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

// Get flock ID from URL
$flockId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$flockId) {
    header('Location: flocks.php');
    exit;
}

// Get flock data
$flock = $flockModel->findById($flockId);

if (!$flock) {
    $auth->setFlashMessage('Flock not found', 'danger');
    header('Location: flocks.php');
    exit;
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$auth->validateCSRFToken()) {
        $auth->setFlashMessage('Invalid security token', 'danger');
        header('Location: edit_flock.php?id=' . $flockId);
        exit;
    }

    $data = [
        'flock_name' => trim($_POST['flock_name']),
        'breed' => trim($_POST['breed']),
        'start_date' => $_POST['start_date'],
        'current_size' => (int)$_POST['current_size'],
        'notes' => trim($_POST['notes'])
    ];
    
    if ($flockModel->update($flockId, $data)) {
        $auth->setFlashMessage('Flock updated successfully', 'success');
        header('Location: flocks.php');
        exit;
    } else {
        $auth->setFlashMessage('Error updating flock', 'danger');
    }
}

$currentUser = $auth->getCurrentUser();
$flashMessage = $auth->getFlashMessage();
$csrfToken = $auth->generateCSRFToken();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Flock - <?php echo APP_NAME; ?></title>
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
                    <h4 class="fz-16 mb-0 ms-3">Edit Flock</h4>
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
                        <li class="breadcrumb-item"><a href="flocks.php" class="fz-14">Flocks</a></li>
                        <li class="breadcrumb-item active fz-14">Edit Flock</li>
                    </ol>
                </nav>

                <!-- Edit Form -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="fz-15 mb-0">Edit Flock: <?php echo htmlspecialchars($flock['flock_name']); ?></h5>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <input type="hidden" name="<?php echo CSRF_TOKEN_NAME; ?>" value="<?php echo $csrfToken; ?>">
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group mb-3">
                                        <label for="flock_name" class="form-label fz-14">Flock Name</label>
                                        <input type="text" class="form-control fz-14" id="flock_name" name="flock_name" 
                                               value="<?php echo htmlspecialchars($flock['flock_name']); ?>" required>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group mb-3">
                                        <label for="breed" class="form-label fz-14">Breed</label>
                                        <input type="text" class="form-control fz-14" id="breed" name="breed" 
                                               value="<?php echo htmlspecialchars($flock['breed']); ?>" required>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group mb-3">
                                        <label for="start_date" class="form-label fz-14">Start Date</label>
                                        <input type="date" class="form-control fz-14" id="start_date" name="start_date" 
                                               value="<?php echo $flock['start_date']; ?>" required>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group mb-3">
                                        <label for="current_size" class="form-label fz-14">Current Size</label>
                                        <input type="number" class="form-control fz-14" id="current_size" name="current_size" 
                                               value="<?php echo $flock['current_size']; ?>" min="0" required>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="form-group mb-3">
                                <label for="notes" class="form-label fz-14">Notes</label>
                                <textarea class="form-control fz-14" id="notes" name="notes" rows="4"><?php echo htmlspecialchars($flock['notes'] ?? ''); ?></textarea>
                            </div>
                            
                            <!-- Flock Info -->
                            <div class="row mb-4">
                                <div class="col-md-4">
                                    <div class="text-center p-3 bg-light rounded">
                                        <div class="h5 fz-15 text-primary mb-1"><?php echo $flock['age_days']; ?> days</div>
                                        <small class="fz-13 text-muted">Current Age</small>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="text-center p-3 bg-light rounded">
                                        <div class="h5 fz-15 text-success mb-1"><?php echo date('M j, Y', strtotime($flock['created_at'])); ?></div>
                                        <small class="fz-13 text-muted">Added to System</small>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="text-center p-3 bg-light rounded">
                                        <div class="h5 fz-15 text-info mb-1"><?php echo date('M j, Y', strtotime($flock['updated_at'] ?? $flock['created_at'])); ?></div>
                                        <small class="fz-13 text-muted">Last Updated</small>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="d-flex gap-2">
                                <button type="submit" class="btn btn-primary fz-14">
                                    <i class="fas fa-save me-2"></i>Update Flock
                                </button>
                                <a href="flocks.php" class="btn btn-secondary fz-14">
                                    <i class="fas fa-arrow-left me-2"></i>Back to Flocks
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