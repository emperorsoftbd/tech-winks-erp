<?php
/**
 * TECH WINKS ERP - Dashboard
 * সিস্টেম অ্যাডমিনিস্ট্রেশন এবং রিপোর্টিং
 */

session_start();
require_once '../config/database.php';
require_once '../classes/Database.php';
require_once '../classes/Auth.php';

// অথেন্টিকেশন চেক করুন
$auth = new Auth();
if (!$auth->isSessionValid()) {
    header('Location: login.php');
    exit;
}

$user = $auth->getCurrentUser();
$db = new Database();

// ড্যাশবোর্ড ডেটা ফেচ করুন
try {
    // আজকের বিক্রয়
    $today_sales = $db->execute(
        "SELECT COUNT(*) as count, SUM(grand_total) as total FROM sales 
         WHERE DATE(sale_date) = CURDATE()",
        []
    )->fetch();

    // মাসের বিক্রয়
    $month_sales = $db->execute(
        "SELECT COUNT(*) as count, SUM(grand_total) as total FROM sales 
         WHERE YEAR(sale_date) = YEAR(CURDATE()) AND MONTH(sale_date) = MONTH(CURDATE())",
        []
    )->fetch();

    // মোট গ্রাহক
    $total_customers = $db->execute(
        "SELECT COUNT(*) as count FROM customers",
        []
    )->fetch();

    // মোট পণ্য
    $total_products = $db->execute(
        "SELECT COUNT(*) as count FROM products",
        []
    )->fetch();

    // কম স্টক পণ্য
    $low_stock = $db->execute(
        "SELECT COUNT(*) as count FROM products 
         WHERE quantity_in_stock <= reorder_level",
        []
    )->fetch();

    // আজকের খরচ
    $today_expenses = $db->execute(
        "SELECT SUM(amount) as total FROM expenses 
         WHERE DATE(expense_date) = CURDATE()",
        []
    )->fetch();

} catch (Exception $e) {
    error_log('Dashboard Error: ' . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ড্যাশবোর্ড - TECH WINKS ERP</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/3.9.1/chart.min.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            background-color: #f5f7fa;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        /* Header */
        .navbar {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            padding: 15px 0;
        }

        .navbar-brand {
            font-weight: bold;
            font-size: 24px;
        }

        .user-info {
            color: white;
            font-size: 14px;
        }

        /* Sidebar */
        .sidebar {
            background: white;
            box-shadow: 2px 0 10px rgba(0, 0, 0, 0.1);
            min-height: calc(100vh - 70px);
            padding: 20px 0;
        }

        .sidebar .nav-link {
            color: #555;
            padding: 12px 20px;
            border-left: 3px solid transparent;
            transition: all 0.3s ease;
        }

        .sidebar .nav-link:hover,
        .sidebar .nav-link.active {
            background-color: #f0f0f0;
            border-left-color: #667eea;
            color: #667eea;
        }

        .sidebar .nav-link i {
            margin-right: 10px;
            width: 20px;
        }

        /* Main Content */
        .main-content {
            padding: 30px;
        }

        .page-header {
            margin-bottom: 30px;
        }

        .page-header h1 {
            color: #333;
            font-weight: bold;
            margin-bottom: 10px;
        }

        /* Cards */
        .stat-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
            margin-bottom: 20px;
            transition: all 0.3s ease;
        }

        .stat-card:hover {
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.12);
            transform: translateY(-5px);
        }

        .stat-card-icon {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 30px;
            color: white;
            margin-bottom: 15px;
        }

        .stat-card-icon.primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }

        .stat-card-icon.success {
            background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
        }

        .stat-card-icon.warning {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
        }

        .stat-card-icon.danger {
            background: linear-gradient(135deg, #fa709a 0%, #fee140 100%);
        }

        .stat-card-icon.info {
            background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
        }

        .stat-card h4 {
            color: #888;
            font-size: 14px;
            text-transform: uppercase;
            font-weight: 600;
            margin-bottom: 10px;
        }

        .stat-card .value {
            font-size: 28px;
            font-weight: bold;
            color: #333;
        }

        .stat-card .value small {
            font-size: 12px;
            color: #999;
        }

        /* Chart */
        .chart-container {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
            margin-bottom: 20px;
        }

        .chart-container h5 {
            margin-bottom: 20px;
            color: #333;
            font-weight: bold;
        }

        /* Table */
        .table-container {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
        }

        .table-container h5 {
            margin-bottom: 20px;
            color: #333;
            font-weight: bold;
        }

        .table {
            margin-bottom: 0;
        }

        .table thead th {
            background-color: #f8f9fa;
            border-top: none;
            border-bottom: 2px solid #dee2e6;
            color: #555;
            font-weight: 600;
        }

        .table tbody tr:hover {
            background-color: #f8f9fa;
        }

        /* Footer */
        .footer {
            text-align: center;
            padding: 20px;
            color: #999;
            font-size: 12px;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .sidebar {
                display: none;
            }

            .main-content {
                padding: 15px;
            }

            .stat-card-icon {
                width: 50px;
                height: 50px;
                font-size: 24px;
            }

            .stat-card .value {
                font-size: 22px;
            }
        }
    </style>
</head>
<body>
    <!-- Navigation Bar -->
    <nav class="navbar navbar-expand-lg navbar-dark sticky-top">
        <div class="container-fluid">
            <a class="navbar-brand" href="#">
                <i class="fas fa-desktop"></i> TECH WINKS
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="userDropdown" role="button" data-bs-toggle="dropdown">
                            <i class="fas fa-user-circle"></i>
                            <?php echo htmlspecialchars($user['full_name']); ?>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="userDropdown">
                            <li><a class="dropdown-item" href="profile.php"><i class="fas fa-cog"></i> প্রোফাইল সেটিংস</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="#" onclick="logout()"><i class="fas fa-sign-out-alt"></i> লজআউট</a></li>
                        </ul>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-2">
                <div class="sidebar">
                    <nav class="nav flex-column">
                        <a href="dashboard.php" class="nav-link active">
                            <i class="fas fa-chart-line"></i> ড্যাশবোর্ড
                        </a>
                        <a href="customers.php" class="nav-link">
                            <i class="fas fa-users"></i> গ্রাহক
                        </a>
                        <a href="products.php" class="nav-link">
                            <i class="fas fa-boxes"></i> পণ্য
                        </a>
                        <a href="purchase.php" class="nav-link">
                            <i class="fas fa-shopping-cart"></i> ক্রয়
                        </a>
                        <a href="sales.php" class="nav-link">
                            <i class="fas fa-cash-register"></i> বিক্রয়
                        </a>
                        <a href="expenses.php" class="nav-link">
                            <i class="fas fa-money-bill"></i> খরচ
                        </a>
                        <a href="reports.php" class="nav-link">
                            <i class="fas fa-chart-bar"></i> রিপোর্ট
                        </a>
                        <?php if ($user['role'] === 'admin'): ?>
                            <a href="users.php" class="nav-link">
                                <i class="fas fa-user-tie"></i> ব্যবহারকারী
                            </a>
                            <a href="settings.php" class="nav-link">
                                <i class="fas fa-sliders-h"></i> সেটিংস
                            </a>
                        <?php endif; ?>
                    </nav>
                </div>
            </div>

            <!-- Main Content -->
            <div class="col-md-10">
                <div class="main-content">
                    <!-- Page Header -->
                    <div class="page-header">
                        <h1><i class="fas fa-chart-line"></i> ড্যাশবোর্ড</h1>
                        <p class="text-muted">স্বাগতম <?php echo htmlspecialchars($user['full_name']); ?> (<?php echo ucfirst($user['role']); ?>)</p>
                    </div>

                    <!-- Statistics -->
                    <div class="row">
                        <!-- আজকের বিক্রয় -->
                        <div class="col-md-6 col-lg-3">
                            <div class="stat-card">
                                <div class="stat-card-icon primary">
                                    <i class="fas fa-cash-register"></i>
                                </div>
                                <h4>আজকের বিক্রয়</h4>
                                <div class="value">
                                    ৳ <?php echo number_format($today_sales['total'] ?? 0, 0); ?>
                                    <small>(<?php echo $today_sales['count'] ?? 0; ?> টি অর্ডার)</small>
                                </div>
                            </div>
                        </div>

                        <!-- মাসের বিক্রয় -->
                        <div class="col-md-6 col-lg-3">
                            <div class="stat-card">
                                <div class="stat-card-icon success">
                                    <i class="fas fa-chart-line"></i>
                                </div>
                                <h4>মাসের বিক্রয়</h4>
                                <div class="value">
                                    ৳ <?php echo number_format($month_sales['total'] ?? 0, 0); ?>
                                    <small>(<?php echo $month_sales['count'] ?? 0; ?> টি অর্ডার)</small>
                                </div>
                            </div>
                        </div>

                        <!-- মোট গ্রাহক -->
                        <div class="col-md-6 col-lg-3">
                            <div class="stat-card">
                                <div class="stat-card-icon info">
                                    <i class="fas fa-users"></i>
                                </div>
                                <h4>মোট গ্রাহক</h4>
                                <div class="value">
                                    <?php echo $total_customers['count'] ?? 0; ?>
                                </div>
                            </div>
                        </div>

                        <!-- মোট পণ্য -->
                        <div class="col-md-6 col-lg-3">
                            <div class="stat-card">
                                <div class="stat-card-icon warning">
                                    <i class="fas fa-boxes"></i>
                                </div>
                                <h4>মোট পণ্য</h4>
                                <div class="value">
                                    <?php echo $total_products['count'] ?? 0; ?>
                                </div>
                            </div>
                        </div>

                        <!-- কম স্টক -->
                        <div class="col-md-6 col-lg-3">
                            <div class="stat-card">
                                <div class="stat-card-icon danger">
                                    <i class="fas fa-exclamation-triangle"></i>
                                </div>
                                <h4>কম স্টক</h4>
                                <div class="value">
                                    <?php echo $low_stock['count'] ?? 0; ?>
                                </div>
                            </div>
                        </div>

                        <!-- আজকের খরচ -->
                        <div class="col-md-6 col-lg-3">
                            <div class="stat-card">
                                <div class="stat-card-icon danger">
                                    <i class="fas fa-money-bill-wave"></i>
                                </div>
                                <h4>আজকের খরচ</h4>
                                <div class="value">
                                    ৳ <?php echo number_format($today_expenses['total'] ?? 0, 0); ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Charts Section -->
                    <div class="row mt-4">
                        <div class="col-md-6">
                            <div class="chart-container">
                                <h5>মাসের বিক্রয় ট্রেন্ড</h5>
                                <canvas id="salesChart"></canvas>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="chart-container">
                                <h5>ক্যাটাগরি অনুযায়ী বিক্রয়</h5>
                                <canvas id="categoryChart"></canvas>
                            </div>
                        </div>
                    </div>

                    <!-- Recent Transactions -->
                    <div class="table-container mt-4">
                        <h5>সর্বশেষ বিক্রয়</h5>
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>ইনভয়েস নম্বর</th>
                                    <th>গ্রাহক</th>
                                    <th>পরিমাণ</th>
                                    <th>তারিখ</th>
                                    <th>অ্যাকশন</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td>#INV001</td>
                                    <td>রহিম সাহেব</td>
                                    <td>৳ 25,000</td>
                                    <td>২০-০৫-২০২৬</td>
                                    <td>
                                        <a href="#" class="btn btn-sm btn-primary">দেখুন</a>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <div class="footer">
        <p>&copy; 2026 TECH WINKS ERP System. সব অধিকার সংরক্ষিত।</p>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/3.9.1/chart.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

    <script>
        // Logout Function
        function logout() {
            if (confirm('আপনি লজআউট করতে চান?')) {
                window.location.href = '../api/auth/logout.php';
            }
        }

        // Sales Chart
        const salesCtx = document.getElementById('salesChart');
        if (salesCtx) {
            new Chart(salesCtx, {
                type: 'line',
                data: {
                    labels: ['সপ্তাহ ১', 'সপ্তাহ ২', 'সপ্তাহ ৩', 'সপ্তাহ ৪', 'সপ্তাহ ৫'],
                    datasets: [{
                        label: 'বিক্রয়',
                        data: [12000, 19000, 15000, 25000, 22000],
                        borderColor: '#667eea',
                        backgroundColor: 'rgba(102, 126, 234, 0.1)',
                        borderWidth: 2,
                        tension: 0.4,
                        fill: true
                    }]
                },
                options: {
                    responsive: true,
                    plugins: {
                        legend: { display: false }
                    },
                    scales: {
                        y: { beginAtZero: true }
                    }
                }
            });
        }

        // Category Chart
        const categoryCtx = document.getElementById('categoryChart');
        if (categoryCtx) {
            new Chart(categoryCtx, {
                type: 'doughnut',
                data: {
                    labels: ['CPU', 'RAM', 'Monitor', 'Motherboard', 'Keyboard', 'Mouse'],
                    datasets: [{
                        data: [30, 25, 20, 15, 5, 5],
                        backgroundColor: [
                            '#667eea',
                            '#764ba2',
                            '#f093fb',
                            '#f5576c',
                            '#11998e',
                            '#38ef7d'
                        ]
                    }]
                },
                options: {
                    responsive: true,
                    plugins: {
                        legend: { position: 'bottom' }
                    }
                }
            });
        }
    </script>
</body>
</html>
