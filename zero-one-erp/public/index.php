<?php
/**
 * Zero One ERP - Dashboard (Index Page)
 * لوحة التحكم الرئيسية
 * 
 * تعرض ملخصاً سريعاً للإيرادات، المصروفات، والتنبيهات
 */

// بدء الجلسة والتحقق من أن المستخدم مسجل دخول
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// تضمين ملف الاتصال بقاعدة البيانات
require_once '../config/database.php';

try {
    $db = Database::getInstance()->getConnection();
    
    // جلب إجمالي الإيرادات
    $stmt = $db->query("SELECT COALESCE(SUM(amount), 0) as total FROM revenues");
    $totalRevenue = $stmt->fetch()['total'];
    
    // جلب إجمالي المصروفات
    $stmt = $db->query("SELECT COALESCE(SUM(amount), 0) as total FROM expenses");
    $totalExpenses = $stmt->fetch()['total'];
    
    // حساب صافي التدفق النقدي
    $netCashFlow = $totalRevenue - $totalExpenses;
    
    // جلب عدد الموردين
    $stmt = $db->query("SELECT COUNT(*) as count FROM suppliers");
    $suppliersCount = $stmt->fetch()['count'];
    
    // جلب المشتريات المعلقة
    $stmt = $db->query("SELECT COUNT(*) as count FROM purchases WHERE status = 'pending'");
    $pendingPurchases = $stmt->fetch()['count'];
    
    // جلب آخر 5 إشعارات غير مقروءة
    $stmt = $db->prepare("
        SELECT title, message, type, created_at, link 
        FROM notifications 
        WHERE user_id = :user_id AND is_read = 0 
        ORDER BY created_at DESC 
        LIMIT 5
    ");
    $stmt->execute(['user_id' => $_SESSION['user_id']]);
    $notifications = $stmt->fetchAll();
    
    // جلب إيرادات آخر 6 أشهر للرسوم البيانية
    $stmt = $db->query("
        SELECT 
            DATE_FORMAT(transaction_date, '%Y-%m') as month,
            SUM(amount) as amount
        FROM revenues
        WHERE transaction_date >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
        GROUP BY month
        ORDER BY month
    ");
    $revenueChart = $stmt->fetchAll();
    
} catch (PDOException $e) {
    error_log("Dashboard Error: " . $e->getMessage());
    $error = "حدث خطأ في تحميل البيانات.";
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>لوحة التحكم - زيرو ون ERP</title>
    <!-- مكتبة Chart.js للرسوم البيانية -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f5f6fa;
        }
        
        /* الشريط الجانبي */
        .sidebar {
            position: fixed;
            right: 0;
            top: 0;
            width: 260px;
            height: 100vh;
            background: linear-gradient(180deg, #2c3e50 0%, #34495e 100%);
            color: white;
            padding: 20px 0;
            overflow-y: auto;
        }
        
        .sidebar-header {
            text-align: center;
            padding: 20px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }
        
        .sidebar-header h2 {
            font-size: 22px;
            margin-bottom: 5px;
        }
        
        .sidebar-header p {
            font-size: 12px;
            opacity: 0.7;
        }
        
        .user-info {
            padding: 20px;
            background: rgba(255,255,255,0.05);
            margin: 20px;
            border-radius: 8px;
            text-align: center;
        }
        
        .user-info h4 {
            margin-bottom: 5px;
        }
        
        .user-info span {
            font-size: 12px;
            opacity: 0.7;
            background: #667eea;
            padding: 3px 10px;
            border-radius: 12px;
        }
        
        .nav-menu {
            list-style: none;
            padding: 0 10px;
        }
        
        .nav-menu li {
            margin-bottom: 5px;
        }
        
        .nav-menu a {
            display: block;
            padding: 12px 15px;
            color: white;
            text-decoration: none;
            border-radius: 6px;
            transition: background 0.3s ease;
        }
        
        .nav-menu a:hover,
        .nav-menu a.active {
            background: rgba(255,255,255,0.1);
        }
        
        .nav-menu a i {
            margin-left: 10px;
        }
        
        /* المحتوى الرئيسي */
        .main-content {
            margin-right: 260px;
            padding: 30px;
        }
        
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            background: white;
            padding: 20px 30px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        
        .header h1 {
            color: #2c3e50;
            font-size: 26px;
        }
        
        .logout-btn {
            background: #e74c3c;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            text-decoration: none;
            font-size: 14px;
        }
        
        .logout-btn:hover {
            background: #c0392b;
        }
        
        /* البطاقات الإحصائية */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            border-right: 4px solid #667eea;
        }
        
        .stat-card.revenue { border-right-color: #27ae60; }
        .stat-card.expenses { border-right-color: #e74c3c; }
        .stat-card.cashflow { border-right-color: #3498db; }
        .stat-card.suppliers { border-right-color: #f39c12; }
        
        .stat-card h3 {
            color: #7f8c8d;
            font-size: 14px;
            margin-bottom: 10px;
        }
        
        .stat-card .value {
            font-size: 28px;
            font-weight: bold;
            color: #2c3e50;
        }
        
        .stat-card .icon {
            float: left;
            font-size: 40px;
            opacity: 0.2;
        }
        
        /* قسم الرسوم البيانية */
        .charts-section {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .chart-container,
        .notifications-container {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        
        .chart-container h3,
        .notifications-container h3 {
            margin-bottom: 20px;
            color: #2c3e50;
            font-size: 18px;
        }
        
        /* الإشعارات */
        .notification-item {
            padding: 15px;
            border-bottom: 1px solid #eee;
            border-right: 3px solid #ddd;
            margin-bottom: 10px;
            border-radius: 4px;
        }
        
        .notification-item.info { border-right-color: #3498db; background: #f8f9fa; }
        .notification-item.warning { border-right-color: #f39c12; background: #fff8e1; }
        .notification-item.danger { border-right-color: #e74c3c; background: #ffebee; }
        .notification-item.success { border-right-color: #27ae60; background: #e8f5e9; }
        
        .notification-item h4 {
            font-size: 14px;
            margin-bottom: 5px;
            color: #2c3e50;
        }
        
        .notification-item p {
            font-size: 13px;
            color: #7f8c8d;
        }
        
        .notification-item .time {
            font-size: 11px;
            color: #95a5a6;
            margin-top: 8px;
        }
        
        .no-notifications {
            text-align: center;
            color: #95a5a6;
            padding: 30px;
        }
        
        /* التجاوب مع الشاشات الصغيرة */
        @media (max-width: 768px) {
            .sidebar {
                width: 100%;
                height: auto;
                position: relative;
            }
            
            .main-content {
                margin-right: 0;
            }
            
            .charts-section {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <!-- الشريط الجانبي -->
    <aside class="sidebar">
        <div class="sidebar-header">
            <h2>🚀 زيرو ون</h2>
            <p>نظام إدارة الموارد</p>
        </div>
        
        <div class="user-info">
            <h4><?php echo htmlspecialchars($_SESSION['full_name']); ?></h4>
            <span><?php echo htmlspecialchars($_SESSION['role_description'] ?? $_SESSION['role']); ?></span>
        </div>
        
        <ul class="nav-menu">
            <li><a href="index.php" class="active">📊 لوحة التحكم</a></li>
            <li><a href="#">💰 الإيرادات</a></li>
            <li><a href="#">💸 المصروفات</a></li>
            <li><a href="#">🏢 الموردين</a></li>
            <li><a href="#">🛒 المشتريات</a></li>
            <li><a href="#">👥 الرواتب</a></li>
            <li><a href="#">📈 التقارير</a></li>
            <li><a href="login.php?logout=1" onclick="return confirm('هل تريد تسجيل الخروج؟')">🚪 خروج</a></li>
        </ul>
    </aside>
    
    <!-- المحتوى الرئيسي -->
    <main class="main-content">
        <header class="header">
            <h1>لوحة التحكم</h1>
            <a href="login.php?logout=1" class="logout-btn" onclick="return confirm('هل تريد تسجيل الخروج؟')">تسجيل خروج</a>
        </header>
        
        <!-- البطاقات الإحصائية -->
        <div class="stats-grid">
            <div class="stat-card revenue">
                <span class="icon">💰</span>
                <h3>إجمالي الإيرادات</h3>
                <div class="value"><?php echo number_format($totalRevenue, 2); ?> ر.س</div>
            </div>
            
            <div class="stat-card expenses">
                <span class="icon">💸</span>
                <h3>إجمالي المصروفات</h3>
                <div class="value"><?php echo number_format($totalExpenses, 2); ?> ر.س</div>
            </div>
            
            <div class="stat-card cashflow">
                <span class="icon">📈</span>
                <h3>صافي التدفق النقدي</h3>
                <div class="value" style="color: <?php echo $netCashFlow >= 0 ? '#27ae60' : '#e74c3c'; ?>">
                    <?php echo number_format($netCashFlow, 2); ?> ر.س
                </div>
            </div>
            
            <div class="stat-card suppliers">
                <span class="icon">🏢</span>
                <h3>عدد الموردين</h3>
                <div class="value"><?php echo $suppliersCount; ?></div>
            </div>
        </div>
        
        <!-- قسم الرسوم البيانية والإشعارات -->
        <div class="charts-section">
            <div class="chart-container">
                <h3>📊 التدفق النقدي الشهري (آخر 6 أشهر)</h3>
                <canvas id="revenueChart"></canvas>
            </div>
            
            <div class="notifications-container">
                <h3>🔔 التنبيهات</h3>
                
                <?php if (empty($notifications)): ?>
                    <div class="no-notifications">
                        <p>لا توجد تنبيهات جديدة</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($notifications as $notif): ?>
                        <div class="notification-item <?php echo htmlspecialchars($notif['type']); ?>">
                            <h4><?php echo htmlspecialchars($notif['title']); ?></h4>
                            <p><?php echo htmlspecialchars($notif['message']); ?></p>
                            <div class="time"><?php echo $notif['created_at']; ?></div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </main>
    
    <script>
        // إعداد الرسم البياني للإيرادات
        const ctx = document.getElementById('revenueChart').getContext('2d');
        
        const revenueData = {
            labels: [<?php echo implode(',', array_map(function($row) { return '"' . $row['month'] . '"'; }, $revenueChart)); ?>],
            datasets: [{
                label: 'الإيرادات',
                data: [<?php echo implode(',', array_map(function($row) { return $row['amount']; }, $revenueChart)); ?>],
                borderColor: '#667eea',
                backgroundColor: 'rgba(102, 126, 234, 0.1)',
                tension: 0.4,
                fill: true
            }]
        };
        
        new Chart(ctx, {
            type: 'line',
            data: revenueData,
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        display: true,
                        position: 'top'
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true
                    }
                }
            }
        });
        
        // معالجة تسجيل الخروج
        <?php if (isset($_GET['logout'])): ?>
        <?php
        session_destroy();
        header("Location: login.php");
        exit;
        ?>
        <?php endif; ?>
    </script>
</body>
</html>
