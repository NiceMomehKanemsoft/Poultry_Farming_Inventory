<?php
/**
 * Reports & Analytics - Comprehensive farm reporting dashboard
 * Author: Amazon Q Developer
 * Date: 2024
 */

require_once 'config/config.php';
require_once 'config/database.php';
require_once 'app/controllers/AuthController.php';
require_once 'app/models/Flock.php';
require_once 'app/models/Production.php';
require_once 'app/models/Sales.php';
require_once 'app/models/Expense.php';
require_once 'app/models/Inventory.php';
require_once 'app/models/Consumption.php';

$auth = new AuthController();
$auth->requireAuth();

$db = new Database();
$flockModel = new Flock($db);
$productionModel = new Production($db);
$salesModel = new Sales($db);
$expenseModel = new Expense($db);
$inventoryModel = new Inventory($db);
$consumptionModel = new Consumption($db);

// Get report parameters
$reportPeriod = $_GET['period'] ?? '30';
$selectedFlock = $_GET['flock'] ?? '';

// Get data for reports
$flockStats = $flockModel->getFlockStats();
$productionStats = $productionModel->getProductionStats($reportPeriod);
$salesStats = $salesModel->getSalesStats($reportPeriod);
$expenseStats = $expenseModel->getExpenseStats($reportPeriod);
$inventoryValue = $inventoryModel->getInventoryValue();
$lowStockCount = $inventoryModel->getLowStockCount();

// Get trend data
$eggTrend = $productionModel->getEggProductionTrend($reportPeriod);
$salesTrend = $salesModel->getSalesTrend($reportPeriod);
$expensesByCategory = $expenseModel->getExpensesByCategory($reportPeriod);

// Calculate profitability
$totalRevenue = $salesStats['total_revenue'] ?? 0;
$totalExpenses = $expenseStats['total_amount'] ?? 0;
$netProfit = $totalRevenue - $totalExpenses;
$profitMargin = $totalRevenue > 0 ? ($netProfit / $totalRevenue) * 100 : 0;

// Get active flocks for filter
$activeFlocks = $flockModel->getActiveFlocks();

$currentUser = $auth->getCurrentUser();
$flashMessage = $auth->getFlashMessage();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports - <?php echo APP_NAME; ?></title>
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
                <li><a href="expenses.php" class="fz-14"><i class="fas fa-receipt"></i>Expenses</a></li>
                <li><a href="reports.php" class="active fz-14"><i class="fas fa-chart-bar"></i>Reports</a></li>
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
                    <h4 class="fz-16 mb-0 ms-3">Reports & Analytics</h4>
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

                <!-- Report Filters -->
                <div class="card mb-4">
                    <div class="card-body">
                        <form method="GET" class="row g-3">
                            <div class="col-md-4">
                                <label for="period" class="form-label fz-14">Report Period</label>
                                <select class="form-select fz-14" id="period" name="period" onchange="this.form.submit()">
                                    <option value="7" <?php echo $reportPeriod == '7' ? 'selected' : ''; ?>>Last 7 days</option>
                                    <option value="30" <?php echo $reportPeriod == '30' ? 'selected' : ''; ?>>Last 30 days</option>
                                    <option value="90" <?php echo $reportPeriod == '90' ? 'selected' : ''; ?>>Last 90 days</option>
                                    <option value="365" <?php echo $reportPeriod == '365' ? 'selected' : ''; ?>>Last year</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label for="flock" class="form-label fz-14">Flock Filter</label>
                                <select class="form-select fz-14" id="flock" name="flock" onchange="this.form.submit()">
                                    <option value="">All Flocks</option>
                                    <?php foreach ($activeFlocks as $flock): ?>
                                    <option value="<?php echo $flock['id']; ?>" <?php echo $selectedFlock == $flock['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($flock['flock_name']); ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-4 d-flex align-items-end">
                                <button type="button" class="btn btn-outline-primary fz-14" onclick="window.print()">
                                    <i class="fas fa-print me-2"></i>Print Report
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Financial Overview -->
                <div class="row mb-4">
                    <div class="col-lg-3 col-md-6 mb-3">
                        <div class="metric-card">
                            <div class="metric-value text-success">₦<?php echo number_format($totalRevenue, 2); ?></div>
                            <div class="metric-label">Total Revenue</div>
                        </div>
                    </div>
                    <div class="col-lg-3 col-md-6 mb-3">
                        <div class="metric-card">
                            <div class="metric-value text-danger">₦<?php echo number_format($totalExpenses, 2); ?></div>
                            <div class="metric-label">Total Expenses</div>
                        </div>
                    </div>
                    <div class="col-lg-3 col-md-6 mb-3">
                        <div class="metric-card">
                            <div class="metric-value text-<?php echo $netProfit >= 0 ? 'success' : 'danger'; ?>">
                                ₦<?php echo number_format($netProfit, 2); ?>
                            </div>
                            <div class="metric-label">Net Profit</div>
                        </div>
                    </div>
                    <div class="col-lg-3 col-md-6 mb-3">
                        <div class="metric-card">
                            <div class="metric-value text-<?php echo $profitMargin >= 0 ? 'success' : 'danger'; ?>">
                                <?php echo number_format($profitMargin, 1); ?>%
                            </div>
                            <div class="metric-label">Profit Margin</div>
                        </div>
                    </div>
                </div>

                <!-- Production & Sales Charts -->
                <div class="row mb-4">
                    <div class="col-lg-6">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="fz-15 mb-0">Egg Production Trend</h5>
                            </div>
                            <div class="card-body">
                                <div class="chart-container">
                                    <canvas id="productionChart"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-6">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="fz-15 mb-0">Sales Revenue Trend</h5>
                            </div>
                            <div class="card-body">
                                <div class="chart-container">
                                    <canvas id="salesChart"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Expense Breakdown & Key Metrics -->
                <div class="row mb-4">
                    <div class="col-lg-6">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="fz-15 mb-0">Expense Breakdown</h5>
                            </div>
                            <div class="card-body">
                                <div class="chart-container">
                                    <canvas id="expenseChart"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-6">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="fz-15 mb-0">Key Performance Indicators</h5>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-6 mb-3">
                                        <div class="text-center">
                                            <div class="h4 fz-16 text-primary mb-1">
                                                <?php echo number_format($productionStats['avg_daily_eggs'] ?? 0, 1); ?>
                                            </div>
                                            <small class="fz-13 text-muted">Avg Daily Eggs</small>
                                        </div>
                                    </div>
                                    <div class="col-6 mb-3">
                                        <div class="text-center">
                                            <div class="h4 fz-16 text-warning mb-1">
                                                <?php echo number_format($salesStats['avg_sale_amount'] ?? 0, 2); ?>
                                            </div>
                                            <small class="fz-13 text-muted">Avg Sale Amount</small>
                                        </div>
                                    </div>
                                    <div class="col-6 mb-3">
                                        <div class="text-center">
                                            <div class="h4 fz-16 text-info mb-1">
                                                ₦<?php echo number_format($inventoryValue, 2); ?>
                                            </div>
                                            <small class="fz-13 text-muted">Inventory Value</small>
                                        </div>
                                    </div>
                                    <div class="col-6 mb-3">
                                        <div class="text-center">
                                            <div class="h4 fz-16 text-<?php echo $lowStockCount > 0 ? 'danger' : 'success'; ?> mb-1">
                                                <?php echo $lowStockCount; ?>
                                            </div>
                                            <small class="fz-13 text-muted">Low Stock Items</small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Detailed Statistics Tables -->
                <div class="row">
                    <div class="col-lg-6">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="fz-15 mb-0">Production Summary</h5>
                            </div>
                            <div class="card-body">
                                <table class="table table-sm">
                                    <tbody>
                                        <tr>
                                            <td class="fz-14">Total Eggs Collected</td>
                                            <td class="fz-14 text-end"><strong><?php echo number_format($productionStats['total_eggs'] ?? 0); ?></strong></td>
                                        </tr>
                                        <tr>
                                            <td class="fz-14">Average Daily Production</td>
                                            <td class="fz-14 text-end"><strong><?php echo number_format($productionStats['avg_daily_eggs'] ?? 0, 1); ?></strong></td>
                                        </tr>
                                        <tr>
                                            <td class="fz-14">Total Mortality</td>
                                            <td class="fz-14 text-end"><strong><?php echo number_format($productionStats['total_mortality'] ?? 0); ?></strong></td>
                                        </tr>
                                        <tr>
                                            <td class="fz-14">Days Logged</td>
                                            <td class="fz-14 text-end"><strong><?php echo number_format($productionStats['days_logged'] ?? 0); ?></strong></td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-6">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="fz-15 mb-0">Sales Summary</h5>
                            </div>
                            <div class="card-body">
                                <table class="table table-sm">
                                    <tbody>
                                        <tr>
                                            <td class="fz-14">Total Sales Transactions</td>
                                            <td class="fz-14 text-end"><strong><?php echo number_format($salesStats['total_sales'] ?? 0); ?></strong></td>
                                        </tr>
                                        <tr>
                                            <td class="fz-14">Total Revenue</td>
                                            <td class="fz-14 text-end"><strong>₦<?php echo number_format($salesStats['total_revenue'] ?? 0, 2); ?></strong></td>
                                        </tr>
                                        <tr>
                                            <td class="fz-14">Eggs Sold</td>
                                            <td class="fz-14 text-end"><strong><?php echo number_format($salesStats['total_eggs_sold'] ?? 0); ?></strong></td>
                                        </tr>
                                        <tr>
                                            <td class="fz-14">Meat Sold (kg)</td>
                                            <td class="fz-14 text-end"><strong><?php echo number_format($salesStats['total_meat_sold'] ?? 0, 1); ?></strong></td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        // Sidebar toggle
        document.getElementById('sidebarToggle').addEventListener('click', function() {
            document.getElementById('sidebar').classList.toggle('collapsed');
            document.getElementById('main-content').classList.toggle('expanded');
        });

        // Production Chart
        const productionCtx = document.getElementById('productionChart').getContext('2d');
        const productionData = <?php echo json_encode($eggTrend); ?>;
        
        const productionLabels = productionData.map(item => {
            const date = new Date(item.log_date);
            return date.toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
        });
        
        const productionValues = productionData.map(item => item.daily_eggs);

        new Chart(productionCtx, {
            type: 'line',
            data: {
                labels: productionLabels,
                datasets: [{
                    label: 'Daily Eggs',
                    data: productionValues,
                    borderColor: '#f39c12',
                    backgroundColor: 'rgba(243, 156, 18, 0.1)',
                    borderWidth: 2,
                    fill: true,
                    tension: 0.4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        labels: {
                            font: { size: 14, family: 'Montserrat' }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: { font: { size: 13, family: 'Montserrat' } }
                    },
                    x: {
                        ticks: { font: { size: 13, family: 'Montserrat' } }
                    }
                }
            }
        });

        // Sales Chart
        const salesCtx = document.getElementById('salesChart').getContext('2d');
        const salesData = <?php echo json_encode($salesTrend); ?>;
        
        const salesLabels = salesData.map(item => {
            const date = new Date(item.sale_date);
            return date.toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
        });
        
        const salesValues = salesData.map(item => item.daily_revenue);

        new Chart(salesCtx, {
            type: 'bar',
            data: {
                labels: salesLabels,
                datasets: [{
                    label: 'Daily Revenue (₦)',
                    data: salesValues,
                    backgroundColor: '#27ae60',
                    borderColor: '#2ecc71',
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        labels: {
                            font: { size: 14, family: 'Montserrat' }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: { font: { size: 13, family: 'Montserrat' } }
                    },
                    x: {
                        ticks: { font: { size: 13, family: 'Montserrat' } }
                    }
                }
            }
        });

        // Expense Chart
        const expenseCtx = document.getElementById('expenseChart').getContext('2d');
        const expenseData = <?php echo json_encode($expensesByCategory); ?>;
        
        const expenseLabels = expenseData.map(item => item.expense_type);
        const expenseValues = expenseData.map(item => item.total_amount);
        
        const colors = ['#e74c3c', '#3498db', '#f39c12', '#9b59b6', '#1abc9c', '#34495e'];

        new Chart(expenseCtx, {
            type: 'doughnut',
            data: {
                labels: expenseLabels,
                datasets: [{
                    data: expenseValues,
                    backgroundColor: colors.slice(0, expenseLabels.length),
                    borderWidth: 2,
                    borderColor: '#fff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            font: { size: 13, family: 'Montserrat' },
                            padding: 15
                        }
                    }
                }
            }
        });
    </script>
</body>
</html>