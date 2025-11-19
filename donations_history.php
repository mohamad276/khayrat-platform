<?php
session_start();
require 'db.php';
require 'languages.php';

if (!isset($_SESSION['user'])) {
    header("Location: login1.php");
    exit;
}

$user_id = $_SESSION['user']['id'];

// جلب جميع تبرعات المستخدم
$stmt = $pdo->prepare("
    SELECT d.*, c.title as campaign_title, c.image as campaign_image
    FROM donations d 
    LEFT JOIN campaigns c ON d.campaign_id = c.id 
    WHERE d.user_id = ? 
    ORDER BY d.created_at DESC
");
$stmt->execute([$user_id]);
$donations = $stmt->fetchAll();

// حساب الإحصائيات
$total_donated = 0;
$donations_count = count($donations);
$recent_donations = 0;

$last_month = date('Y-m-d', strtotime('-1 month'));
foreach($donations as $donation) {
    $total_donated += $donation['amount'];
    if ($donation['created_at'] >= $last_month) {
        $recent_donations++;
    }
}
?>
<!DOCTYPE html>
<html lang="<?= $lang === 'en' ? 'en' : 'ar' ?>" dir="<?= $lang === 'en' ? 'ltr' : 'rtl' ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= t('donation_stats','إحصائيات التبرع') ?> - <?= t('title','منصة خيرات') ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@300;400;500;700&display=swap" rel="stylesheet">
    <?php if ($lang === 'en'): ?>
    <link rel="stylesheet" href="css/en.css">
    <?php else: ?>
    <link rel="stylesheet" href="css/ar.css">
    <?php endif; ?>
    <style>
        :root {
            --primary-color: #28a745;
            --secondary-color: #20c997;
            --accent-color: #ffd700;
            --background-color: #f8f9fa;
            --surface-color: #ffffff;
            --text-primary: #212529;
            --text-secondary: #6c757d;
            --border-color: #dee2e6;
            --shadow-color: rgba(0, 0, 0, 0.1);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Tajawal', sans-serif;
        }

        body {
            background-color: var(--background-color);
            color: var(--text-primary);
            line-height: 1.6;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }

        /* Header Styles */
        header {
            background: var(--surface-color);
            color: var(--text-primary);
            padding: 1rem 0;
            box-shadow: 0 2px 10px var(--shadow-color);
        }

        .header-container {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .logo {
            display: flex;
            align-items: center;
            gap: 10px;
            text-decoration: none;
        }

        .logo i {
            font-size: 2rem;
            color: var(--primary-color);
        }

        .logo h1 {
            font-size: 1.8rem;
            font-weight: 700;
        }

        nav ul {
            display: flex;
            list-style: none;
            gap: 2rem;
            align-items: center;
        }

        nav a {
            color: var(--text-primary);
            text-decoration: none;
            font-weight: 500;
            transition: color 0.3s;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        nav a:hover {
            color: var(--primary-color);
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 1rem;
            background: rgba(40, 167, 69, 0.1);
            padding: 0.5rem 1rem;
            border-radius: 25px;
            color: var(--primary-color);
        }

        .auth-buttons {
            display: flex;
            gap: 1rem;
        }

        .btn {
            padding: 0.5rem 1.5rem;
            border-radius: 25px;
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            border: none;
            cursor: pointer;
        }

        .btn-outline {
            border: 2px solid var(--primary-color);
            color: var(--primary-color);
            background: transparent;
        }

        .btn-outline:hover {
            background: var(--primary-color);
            color: white;
        }

        .btn-solid {
            background: var(--primary-color);
            color: white;
            border: 2px solid var(--primary-color);
        }

        .btn-solid:hover {
            background: transparent;
            color: var(--primary-color);
        }

        .profile-btn {
            background: rgba(255, 193, 7, 0.1);
            color: #ffc107;
            border: 2px solid #ffc107;
            padding: 0.3rem 1rem;
            border-radius: 25px;
            text-decoration: none;
            font-size: 0.9rem;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .profile-btn:hover {
            background: #ffc107;
            color: #212529;
        }

        /* Main Content */
        .main-content {
            padding: 2rem 0;
        }

        .section {
            background: var(--surface-color);
            border-radius: 15px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: 0 5px 15px var(--shadow-color);
            border: 1px solid var(--border-color);
        }

        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid var(--border-color);
        }

        .section-header h3 {
            color: var(--primary-color);
            font-size: 1.5rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        /* Stats Cards */
        .stats-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: var(--surface-color);
            border-radius: 15px;
            padding: 1.5rem;
            text-align: center;
            border: 1px solid var(--border-color);
            transition: all 0.3s;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px var(--shadow-color);
        }

        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1rem;
            font-size: 1.5rem;
        }

        .stat-icon.primary {
            background-color: rgba(40, 167, 69, 0.15);
            color: var(--primary-color);
        }

        .stat-icon.secondary {
            background-color: rgba(32, 201, 151, 0.15);
            color: var(--secondary-color);
        }

        .stat-icon.accent {
            background-color: rgba(255, 215, 0, 0.15);
            color: #e76f51;
        }

        .stat-value {
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
            color: var(--text-primary);
        }

        .stat-label {
            color: var(--text-secondary);
            font-size: 0.9rem;
        }

        /* Table Styles */
        .table-container {
            overflow-x: auto;
            border-radius: 10px;
            border: 1px solid var(--border-color);
        }

        .donations-table {
            width: 100%;
            border-collapse: collapse;
        }

        .donations-table th {
            background-color: var(--primary-color);
            color: white;
            padding: 1rem;
            text-align: right;
            font-weight: 500;
        }

        .donations-table td {
            padding: 1rem;
            border-bottom: 1px solid var(--border-color);
        }

        .donations-table tr:hover {
            background-color: rgba(40, 167, 69, 0.05);
        }

        .campaign-info {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .campaign-image {
            width: 50px;
            height: 50px;
            border-radius: 8px;
            object-fit: cover;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.2rem;
        }

        .campaign-image img {
            width: 100%;
            height: 100%;
            border-radius: 8px;
            object-fit: cover;
        }

        .campaign-title {
            font-weight: 500;
        }

        .amount {
            font-weight: 700;
            color: var(--primary-color);
        }

        .status {
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 500;
        }

        .status-completed {
            background-color: rgba(40, 167, 69, 0.15);
            color: var(--primary-color);
        }

        .status-pending {
            background-color: rgba(255, 193, 7, 0.15);
            color: #ffc107;
        }

        .status-failed {
            background-color: rgba(220, 53, 69, 0.15);
            color: #dc3545;
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 3rem 2rem;
            color: var(--text-secondary);
        }

        .empty-state i {
            font-size: 4rem;
            margin-bottom: 1rem;
            color: var(--border-color);
        }

        .empty-state h4 {
            font-size: 1.5rem;
            margin-bottom: 1rem;
            color: var(--text-primary);
        }

        .empty-state p {
            margin-bottom: 2rem;
        }

        /* Footer */
        footer {
            background: var(--surface-color);
            color: var(--text-primary);
            padding: 3rem 0 1rem;
            margin-top: 3rem;
            border-top: 1px solid var(--border-color);
        }

        .footer-content {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 2rem;
        }

        .footer-section h3 {
            margin-bottom: 1rem;
            color: var(--primary-color);
        }

        .footer-section ul {
            list-style: none;
        }

        .footer-section ul li {
            margin-bottom: 0.5rem;
        }

        .footer-section a {
            color: var(--text-secondary);
            text-decoration: none;
            transition: color 0.3s;
        }

        .footer-section a:hover {
            color: var(--primary-color);
        }

        .social-links {
            display: flex;
            gap: 1rem;
            margin-top: 1rem;
        }

        .social-links a {
            color: var(--text-primary);
            font-size: 1.5rem;
            transition: color 0.3s;
        }

        .social-links a:hover {
            color: var(--primary-color);
        }

        .footer-bottom {
            text-align: center;
            margin-top: 2rem;
            padding-top: 1rem;
            border-top: 1px solid var(--border-color);
            color: var(--text-secondary);
        }

        /* Responsive */
        @media (max-width: 768px) {
            .header-container {
                flex-direction: column;
                gap: 1rem;
            }

            nav ul {
                gap: 1rem;
                flex-wrap: wrap;
                justify-content: center;
            }

            .section-header {
                flex-direction: column;
                gap: 1rem;
                text-align: center;
            }

            .stats-cards {
                grid-template-columns: 1fr;
            }

            .campaign-info {
                flex-direction: column;
                text-align: center;
                gap: 0.5rem;
            }

            .footer-content {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header>
        <div class="container">
            <div class="header-container">
                <div class="logo">
                    <i class="fas fa-hands-helping"></i>
                    <h1><?= t('title','منصة خيرات') ?></h1>
                </div>
                
                <nav>
                    <ul>
                        <li><a href="index.php"><i class="fas fa-home"></i> <?= t('home','الرئيسية') ?></a></li>
                        <li><a href="campaigns.php"><i class="fas fa-hand-holding-heart"></i> <?= t('campaigns','الحملات') ?></a></li>
                        <li><a href="donations_history.php" class="active"><i class="fas fa-history"></i> <?= t('my_donations','تبرعاتي') ?></a></li>
                        <li><a href="profile.php"><i class="fas fa-user"></i> <?= t('profile','بروفايلي') ?></a></li>
                        
                        <?php if (isset($_SESSION['user'])): ?>
                            <li class="user-info">
                                <i class="fas fa-user"></i>
                                <span><?= ($lang === 'en' ? 'Welcome, ' : 'مرحباً، ') . htmlspecialchars($_SESSION['user']['name']) ?></span>
                                <a href="profile.php" class="profile-btn">
                                    <i class="fas fa-user-circle"></i> <?= t('profile','بروفايلي') ?>
                                </a>
                                <?php if ($_SESSION['user']['role'] === 'admin'): ?>
                                    <a href="admin/dashboard.php" class="btn btn-outline" style="padding: 0.3rem 1rem; font-size: 0.9rem;">
                                        <i class="fas fa-cog"></i> <?= $lang === 'en' ? 'Admin' : 'التحكم' ?>
                                    </a>
                                <?php endif; ?>
                                <a href="logout.php" class="btn btn-outline" style="padding: 0.3rem 1rem; font-size: 0.9rem;">
                                    <i class="fas fa-sign-out-alt"></i> <?= $lang === 'en' ? 'Logout' : 'خروج' ?>
                                </a>
                            </li>
                        <?php else: ?>
                            <li class="auth-buttons">
                                <a href="register.php" class="btn btn-outline">
                                    <i class="fas fa-user-plus"></i> <?= t('register','تسجيل') ?>
                                </a>
                                <a href="login1.php" class="btn btn-solid">
                                    <i class="fas fa-sign-in-alt"></i> <?= t('login','دخول') ?>
                                </a>
                            </li>
                        <?php endif; ?>
                    </ul>
                </nav>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <main class="main-content">
        <div class="container">
            <!-- إحصائيات سريعة -->
            <div class="stats-cards">
                <div class="stat-card">
                    <div class="stat-icon primary">
                        <i class="fas fa-hand-holding-usd"></i>
                    </div>
                    <div class="stat-value"><?= number_format($total_donated, 2) ?> $</div>
                    <div class="stat-label">إجمالي التبرعات</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon secondary">
                        <i class="fas fa-list-alt"></i>
                    </div>
                    <div class="stat-value"><?= $donations_count ?></div>
                    <div class="stat-label">عدد التبرعات</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon accent">
                        <i class="fas fa-calendar-check"></i>
                    </div>
                    <div class="stat-value"><?= $recent_donations ?></div>
                    <div class="stat-label">تبرعات الشهر الماضي</div>
                </div>
            </div>

            <!-- قسم سجل التبرعات -->
            <div class="section">
                <div class="section-header">
                    <h3><i class="fas fa-history"></i> سجل التبرعات</h3>
                    <a href="profile.php" class="btn btn-solid">
                        <i class="fas fa-arrow-right"></i> العودة للبروفايل
                    </a>
                </div>

                <?php if ($donations_count > 0): ?>
                    <div class="table-container">
                        <table class="donations-table">
                            <thead>
                                <tr>
                                    <th>الحملة</th>
                                    <th>المبلغ</th>
                                    <th>التاريخ</th>
                                    <th>الحالة</th>
                                    <th>رقم المرجع</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($donations as $donation): ?>
                                <tr>
                                    <td>
                                        <div class="campaign-info">
                                            <div class="campaign-image">
                                                <?php if (!empty($donation['campaign_image'])): ?>
                                                    <img src="uploads/<?= htmlspecialchars($donation['campaign_image']) ?>" 
                                                         alt="<?= htmlspecialchars($donation['campaign_title']) ?>">
                                                <?php else: ?>
                                                    <i class="fas fa-hand-holding-heart"></i>
                                                <?php endif; ?>
                                            </div>
                                            <div class="campaign-title"><?= htmlspecialchars($donation['campaign_title']) ?></div>
                                        </div>
                                    </td>
                                    <td class="amount"><?= number_format($donation['amount'], 2) ?> $</td>
                                    <td><?= date('Y/m/d', strtotime($donation['created_at'])) ?></td>
                                    <td>
                                        <?php 
                                        $status_class = 'status-completed';
                                        $status_text = 'مكتمل';
                                        
                                        if ($donation['status'] == 'pending') {
                                            $status_class = 'status-pending';
                                            $status_text = 'قيد الانتظار';
                                        } elseif ($donation['status'] == 'failed') {
                                            $status_class = 'status-failed';
                                            $status_text = 'فاشل';
                                        }
                                        ?>
                                        <span class="status <?= $status_class ?>"><?= $status_text ?></span>
                                    </td>
                                    <td>#<?= $donation['id'] ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-inbox"></i>
                        <h4>لا توجد تبرعات سابقة</h4>
                        <p>لم تقم بأي تبرعات حتى الآن. يمكنك استعراض الحملات والبدء بالتبرع.</p>
                        <a href="campaigns.php" class="btn btn-solid">
                            <i class="fas fa-hand-holding-heart"></i> استعراض الحملات
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <!-- Footer -->
    <footer>
        <div class="container">
            <div class="footer-content">
                <div class="footer-section">
                    <h3>عن منصة خيرات</h3>
                    <p>منصة خيرية رائدة تهدف إلى تسهيل عملية التبرع ودعم الحملات الخيرية المختلفة في المجتمع العربي.</p>
                    <div class="social-links">
                        <a href="#"><i class="fab fa-facebook"></i></a>
                        <a href="#"><i class="fab fa-twitter"></i></a>
                        <a href="#"><i class="fab fa-instagram"></i></a>
                    </div>
                </div>
                
                <div class="footer-section">
                    <h3>روابط سريعة</h3>
                    <ul>
                        <li><a href="index.php">الرئيسية</a></li>
                        <li><a href="campaigns.php">الحملات</a></li>
                        <li><a href="donations_history.php">تبرعاتي</a></li>
                        <li><a href="profile.php">بروفايلي</a></li>
                    </ul>
                </div>
                
                <div class="footer-section">
                    <h3>الحسابات</h3>
                    <ul>
                        <?php if (isset($_SESSION['user'])): ?>
                            <li><a href="profile.php">بروفايلي</a></li>
                            <li><a href="logout.php">تسجيل الخروج</a></li>
                        <?php else: ?>
                            <li><a href="login1.php">تسجيل الدخول</a></li>
                            <li><a href="register.php">إنشاء حساب</a></li>
                        <?php endif; ?>
                    </ul>
                </div>
            </div>
            
            <div class="footer-bottom">
                <p>&copy; 2025 منصة خيرات. جميع الحقوق محفوظة.</p>
            </div>
        </div>
    </footer>
</body>
</html>