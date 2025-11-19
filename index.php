<?php
session_start();
require 'db.php';
require 'functions.php';
require 'languages.php';

// جلب الحملات النشطة
$stmt = $pdo->prepare("SELECT * FROM campaigns WHERE status = 'active' ORDER BY start_date DESC");
$stmt->execute();
$campaigns = $stmt->fetchAll();

// جلب المتبرعين المتميزين (أعلى 5)
$top_donors = getTopDonors(5);

// جلب آخر التعليقات
$recent_comments = [];
try {
    $stmt = $pdo->prepare("
        SELECT cc.*, u.name as user_name, u.avatar as user_avatar, c.title as campaign_title
        FROM campaign_comments cc
        JOIN users u ON cc.user_id = u.id
        JOIN campaigns c ON cc.campaign_id = c.id
        WHERE cc.parent_id IS NULL
        ORDER BY cc.created_at DESC
        LIMIT 6
    ");
    $stmt->execute();
    $recent_comments = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Error getting recent comments: " . $e->getMessage());
}

// التحقق من حالة المستخدم
$isLoggedIn = isset($_SESSION['user']);
$userRole = $isLoggedIn ? $_SESSION['user']['role'] : 'guest';
$userName = $isLoggedIn ? $_SESSION['user']['name'] : '';
?>
<!DOCTYPE html>
<html lang="<?= $lang === 'en' ? 'en' : 'ar' ?>" dir="<?= $lang === 'en' ? 'ltr' : 'rtl' ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= t('maintitle', 'منصة خيرات - التبرع الخيري') ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@300;400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet"  href="css/theme.css?v=2">
    <?php  if($lang=="en"){ ?>
        <link rel="stylesheet"  href="css/en.css?v=2">
    <?php }else{ ?>
        <link rel="stylesheet"  href="css/ar.css?v=2">
    <?php } ?>
    <meta name="theme-color" content="#28a745">
    <style>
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

        /* Header Styles */
        header {
            background: var(--header-bg);
            backdrop-filter: blur(10px);
            color: var(--text-primary);
            padding: 1rem 0;
            box-shadow: 0 2px 10px var(--shadow-color);
        }

        .header-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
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

        /* Hero Section */
        .hero {
            background: linear-gradient(rgba(40, 167, 69, 0.9), rgba(32, 201, 151, 0.9)), url('https://images.unsplash.com/photo-1551650975-87deedd944c3?ixlib=rb-4.0.3&auto=format&fit=crop&w=1200&q=80');
            background-size: cover;
            background-position: center;
            color: white;
            text-align: center;
            padding: 4rem 1rem;
            margin-bottom: 2rem;
            position: relative;
            z-index: 1;
        }

        .hero h2 {
            font-size: 2.5rem;
            margin-bottom: 1rem;
            font-weight: 700;
        }

        .hero p {
            font-size: 1.2rem;
            max-width: 600px;
            margin: 0 auto 2rem;
        }

        /* Main Content */
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
            position: relative;
            z-index: 2;
        }

        .section-title {
            text-align: center;
            margin: 2rem 0;
            color: var(--primary-color);
            font-size: 2rem;
            font-weight: 700;
        }

        /* Campaigns Grid */
        .campaigns-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 2rem;
            margin-bottom: 3rem;
        }

        .campaign-card {
            background: var(--surface-color);
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 5px 15px var(--shadow-color);
            transition: transform 0.3s, box-shadow 0.3s;
            border: 1px solid var(--border-color);
        }

        .campaign-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px var(--shadow-color);
        }

        .campaign-image {
            width: 100%;
            height: 200px;
            object-fit: cover;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 3rem;
        }

        .campaign-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .campaign-content {
            padding: 1.5rem;
        }

        .campaign-title {
            font-size: 1.3rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
            color: var(--text-primary);
        }

        .campaign-description {
            color: var(--text-secondary);
            margin-bottom: 1rem;
            display: -webkit-box;
            -webkit-line-clamp: 3;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .campaign-stats {
            display: flex;
            justify-content: space-between;
            margin-bottom: 1rem;
            font-weight: 500;
            color: var(--text-secondary);
        }

        .progress-bar {
            background: var(--border-color);
            border-radius: 10px;
            height: 8px;
            margin-bottom: 1rem;
            overflow: hidden;
        }

        .progress {
            background: linear-gradient(90deg, var(--primary-color), var(--secondary-color));
            height: 100%;
            border-radius: 10px;
            transition: width 0.3s;
        }

        .btn-donate {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            border: none;
            padding: 0.8rem 1.5rem;
            border-radius: 25px;
            width: 100%;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
            display: block;
            text-align: center;
        }

        .btn-donate:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(40, 167, 69, 0.4);
        }

        /* Top Donors Section */
        .top-donors {
            background: var(--card-bg);
            border-radius: 20px;
            padding: 2rem;
            margin: 3rem 0;
            box-shadow: 0 10px 30px var(--shadow-color);
            border: 1px solid var(--border-color);
        }

        .donors-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-top: 1.5rem;
        }

        .donor-card {
            background: var(--surface-color);
            border-radius: 15px;
            padding: 1.5rem;
            text-align: center;
            border: 1px solid var(--border-color);
            transition: all 0.3s;
        }

        .donor-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px var(--shadow-color);
        }

        .donor-avatar {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 2rem;
            margin: 0 auto 1rem;
            overflow: hidden;
        }

        .donor-avatar img {
            width: 100%;
            height: 100%;
            border-radius: 50%;
            object-fit: cover;
        }

        .donor-name {
            font-weight: 600;
            margin-bottom: 0.5rem;
            color: var(--text-primary);
        }

        .donor-amount {
            color: var(--primary-color);
            font-weight: 700;
            font-size: 1.1rem;
            margin-bottom: 0.5rem;
        }

        .donor-donations {
            color: var(--text-secondary);
            font-size: 0.9rem;
        }

        /* Recent Comments Section */
        .recent-comments {
            background: var(--card-bg);
            border-radius: 20px;
            padding: 2rem;
            margin: 3rem 0;
            box-shadow: 0 10px 30px var(--shadow-color);
            border: 1px solid var(--border-color);
        }

        .comments-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 1.5rem;
            margin-top: 1.5rem;
        }

        .comment-card {
            background: var(--surface-color);
            border-radius: 15px;
            padding: 1.5rem;
            border: 1px solid var(--border-color);
            transition: all 0.3s;
        }

        .comment-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 15px var(--shadow-color);
        }

        .comment-header {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-bottom: 1rem;
        }

        .comment-user-avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            overflow: hidden;
            flex-shrink: 0;
        }

        .comment-user-avatar img {
            width: 100%;
            height: 100%;
            border-radius: 50%;
            object-fit: cover;
        }

        .comment-user-info h4 {
            color: var(--text-primary);
            margin-bottom: 0.25rem;
        }

        .comment-user-info p {
            color: var(--text-secondary);
            font-size: 0.9rem;
        }

        .comment-content {
            color: var(--text-primary);
            line-height: 1.6;
            margin-bottom: 1rem;
        }

        .comment-campaign {
            background: var(--background-color);
            padding: 0.75rem;
            border-radius: 10px;
            border-right: 3px solid var(--primary-color);
        }

        .comment-campaign a {
            color: var(--primary-color);
            text-decoration: none;
            font-weight: 500;
        }

        .comment-campaign a:hover {
            text-decoration: underline;
        }

        /* About Section */
        .about-section {
            margin: 4rem 0;
            padding: 2rem;
            background: var(--surface-color);
            border-radius: 15px;
            border: 1px solid var(--border-color);
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 2rem;
            margin-top: 2rem;
        }

        .stat-item {
            text-align: center;
        }

        .stat-item i {
            font-size: 2.5rem;
            color: var(--primary-color);
            margin-bottom: 1rem;
        }

        .stat-item h3 {
            color: var(--primary-color);
            margin-bottom: 0.5rem;
        }

        .stat-item p {
            color: var(--text-secondary);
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
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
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
            color: var(--text-muted);
        }

        /* Responsive */
        @media (max-width: 768px) {
            .header-container {
                flex-direction: column;
                gap: 1rem;
            }

            nav ul {
                gap: 1rem;
            }

            .hero h2 {
                font-size: 2rem;
            }

            .campaigns-grid {
                grid-template-columns: 1fr;
            }

            .donors-grid,
            .comments-grid {
                grid-template-columns: 1fr;
            }

            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        /* Theme Toggle Styles */
        .theme-toggle, .language-toggle {
            background: rgba(40, 167, 69, 0.1);
            color: var(--primary-color);
            border: 2px solid var(--primary-color);
            padding: 0.5rem 1rem;
            border-radius: 25px;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-weight: 500;
            font-family: 'Tajawal', sans-serif;
        }

        .theme-toggle:hover, .language-toggle:hover {
            background: var(--primary-color);
            color: white;
            transform: translateY(-2px);
        }

        /* Profile Button Styles */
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
            transform: translateY(-2px);
        }

        /* WhatsApp Chat Link */
        .whatsapp-chat {
            background: transparent;
            color: #25D366;
            border: 2px solid rgba(37, 211, 102, 0.3);
            padding: 0.4rem 1rem;
            border-radius: 20px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            transition: all 0.3s;
            margin-top: 0.5rem;
            font-size: 0.9rem;
            font-weight: 500;
        }

        .whatsapp-chat:hover {
            background: #25D366;
            color: white;
            border-color: #25D366;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(37, 211, 102, 0.3);
        }

        .whatsapp-chat i {
            font-size: 1.1rem;
        }
        /* شريط المتبرعين المتحرك */
.donors-ticker {
    background: linear-gradient(90deg, var(--primary-color), var(--secondary-color));
    color: white;
    padding: 0.75rem 0;
    overflow: hidden;
    border-bottom: 2px solid rgba(255, 255, 255, 0.2);
    direction: ltr;
}

.ticker-container {
    display: flex;
    align-items: center;
    max-width: 1200px;
    margin: 0 auto;
    padding: 0 20px;
}

.ticker-label {
    background: rgba(0, 0, 0, 0.2);
    padding: 0.5rem 1rem;
    border-radius: 20px;
    font-weight: 600;
    margin-left: 1rem;
    white-space: nowrap;
    display: flex;
    align-items: center;
    gap: 0.5rem;
    direction: rtl;
}

.ticker-content {
    display: flex;
    animation: ticker-scroll 60s linear infinite;
    gap: 3rem;
    flex: 1;
}

.ticker-item {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    white-space: nowrap;
    padding: 0.25rem 0;
}

.ticker-badge {
    font-size: 1.1rem;
}

.ticker-text {
    font-weight: 500;
    font-size: 0.95rem;
}

@keyframes ticker-scroll {
    0% {
        transform: translateX(100%);
    }
    100% {
        transform: translateX(-100%);
    }
}

/* إيقاف الحركة عند التمرير فوق الشريط */
.donors-ticker:hover .ticker-content {
    animation-play-state: paused;
}

/* تصميم متجاوب */
@media (max-width: 768px) {
    .ticker-container {
        flex-direction: column;
        gap: 0.5rem;
    }
    
    .ticker-label {
        margin-left: 0;
        margin-bottom: 0.5rem;
    }
    
    .ticker-content {
        animation-duration: 40s;
    }
    
    .ticker-text {
        font-size: 0.85rem;
    }
}
    </style>
</head>
<body>
    <!-- Header -->
    <header>
        <div class="header-container">
            <div class="logo">
                <i class="fas fa-hands-helping"></i>
                <h1><?= t('title', 'منصة خيرات') ?></h1>
            </div>
            
            <nav>
                <ul>
                    <li><a href="index.php"><i class="fas fa-home"></i> <?= t('home', 'الرئيسية') ?></a></li>
                    <li><a href="#campaigns"><i class="fas fa-hand-holding-heart"></i> <?= t('campaigns', 'الحملات') ?></a></li>
                    <li><a href="#about"><i class="fas fa-info-circle"></i> <?= t('about', 'من نحن') ?></a></li>
                    <li><a href="#contact"><i class="fas fa-envelope"></i> <?= t('contact_us', 'اتصل بنا') ?></a></li>
                    
                    <?php if ($isLoggedIn): ?>
                        <li class="user-info">
                            <i class="fas fa-user"></i>
                            <span><?= t('welcome', 'مرحباً،') ?> <?= htmlspecialchars($userName) ?></span>
                            <a href="profile.php?lang=<?= $lang ?>" class="profile-btn">
                                <i class="fas fa-user-circle"></i> <?= t('profile', 'بروفايلي') ?>
                            </a>
                            <?php if ($userRole === 'admin'): ?>
                                <a href="admin/dashboard.php?lang=<?= $lang ?>" class="btn btn-outline" style="padding: 0.3rem 1rem; font-size: 0.9rem;">
                                    <i class="fas fa-cog"></i> <?= t('dashboard_nav', 'لوحة التحكم') ?>
                                </a>
                            <?php endif; ?>
                            <a href="logout.php?lang=<?= $lang ?>" class="btn btn-outline" style="padding: 0.3rem 1rem; font-size: 0.9rem;">
                                <i class="fas fa-sign-out-alt"></i> <?= t('logout', 'خروج') ?>
                            </a>
                        </li>
                    <?php else: ?>
                        <li class="auth-buttons">
                            <a href="register.php?lang=<?= $lang ?>" class="btn btn-outline">
                                <i class="fas fa-user-plus"></i> <?= t('register', 'تسجيل') ?>
                            </a>
                            <a href="login1.php?lang=<?= $lang ?>" class="btn btn-solid">
                                <i class="fas fa-sign-in-alt"></i> <?= t('login', 'دخول') ?>
                            </a>
                        </li>
                    <?php endif; ?>
                    <li>
                        <button id="themeToggle" class="theme-toggle">
                            <i class="fas fa-moon"></i>
                        </button>
                    </li>
                    <li>
                        <a class="language-toggle" href="index.php?lang=<?= $lang === 'en' ? 'ar' : 'en' ?>">
                            <i class="fas fa-globe"></i>
                            <span class="theme-text"><?= $lang === 'en' ? t('lang_ar', 'العربية') : t('lang_en', 'English') ?></span>
                        </a>
                    </li>
                </ul>
            </nav>
        </div>
    </header>
    
    <!-- شريط المتبرعين المتحرك -->
    <div class="donors-ticker">
        <div class="ticker-container">
            <div class="ticker-content">
                <?php
                // جلب أحدث المتبرعين
                $recent_donors_stmt = $pdo->prepare("
                    SELECT d.*, u.name, u.avatar 
                    FROM donations d 
                    JOIN users u ON d.user_id = u.id 
                    ORDER BY d.created_at DESC 
                    LIMIT 10
                ");
                $recent_donors_stmt->execute();
                $recent_donors = $recent_donors_stmt->fetchAll();
                
                // جلب أكبر المتبرعين
                $top_donors_stmt = $pdo->prepare("
                    SELECT u.name, u.avatar, SUM(d.amount) as total_donated
                    FROM donations d 
                    JOIN users u ON d.user_id = u.id 
                    GROUP BY d.user_id 
                    ORDER BY total_donated DESC 
                    LIMIT 10
                ");
                $top_donors_stmt->execute();
                $top_donors_amount = $top_donors_stmt->fetchAll();
                
                $ticker_items = [];
                
                // إضافة أحدث المتبرعين
                foreach($recent_donors as $donor) {
                    $ticker_items[] = [
                        'name' => $donor['name'],
                        'type' => 'recent',
                        'amount' => $donor['amount'],
                        'time' => $donor['created_at']
                    ];
                }
                
                // إضافة أكبر المتبرعين
                foreach($top_donors_amount as $donor) {
                    $ticker_items[] = [
                        'name' => $donor['name'],
                        'type' => 'top',
                        'amount' => $donor['total_donated'],
                        'time' => null
                    ];
                }
                
                // خلط العناصر لعرضها بشكل عشوائي
                shuffle($ticker_items);
                
                foreach($ticker_items as $item):
                 $badge = $item['type'] === 'top' ? '🏆' : '🆕';
                    $text = $item['type'] === 'top' ? 
       "<?= t('anonymous_donated_amount', 'مجهول تبرع بمبلغ $') ?> {$item['amount']}" : 
                        "<?= t('anonymous_recent_donation', 'مجهول تبرع حديثاً بمبلغ') ?> {$item['amount']}$";
                ?>
                <div class="ticker-item">
                    <span class="ticker-badge"><?= $badge ?></span>
                    <span class="ticker-text"><?= $text ?></span>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- Hero Section -->
    <section class="hero">
        <h2><?= t('hero_title', 'تبرع الآن لأجل مستقبل أفضل') ?></h2>
        <p><?= t('hero_subtitle', 'هدفنا هو مساعدة المحتاجين وتحقيق التنمية المستدامة من خلال تبرعاتكم السخية.') ?></p>
        <p><strong><?= t('leading_platform', 'واحدة من أقوى المنصات الخيرية المتخصصة في العالم العربي') ?></strong></p>
        <a href="#campaigns" class="btn btn-solid" style="background: #ffd700; color: #333; border-color: #ffd700;">
            <i class="fas fa-hand-holding-heart"></i> <?= t('explore_campaigns', 'استكشف الحملات') ?>
        </a>
    </section>

    <!-- Main Content -->
    <main class="container">
        <h2 class="section-title" id="campaigns" style="color: white;">🎯 <?= t('active_campaigns', 'الحملات النشطة') ?></h2>
        
        <?php if (empty($campaigns)): ?>
            <div style="text-align: center; padding: 3rem; background: var(--surface-color); border-radius: 15px; margin: 2rem 0; border: 1px solid var(--border-color);">
                <i class="fas fa-inbox" style="font-size: 4rem; margin-bottom: 1rem; color: var(--text-muted);"></i>
                <h3 style="color: var(--text-secondary); margin-bottom: 1rem;"><?= t('no_active_campaigns', 'لا توجد حملات نشطة حالياً') ?></h3>
                <p style="color: var(--text-muted);"><?= t('new_campaigns_soon', 'سيتم إضافة حملات جديدة قريباً') ?></p>
            </div>
        <?php else: ?>
            <div class="campaigns-grid">
                <?php foreach ($campaigns as $campaign): 
                    $progress = $campaign['goal_amount'] > 0 ? ($campaign['collected_amount'] / $campaign['goal_amount']) * 100 : 0;
                    $progress = min($progress, 100);
                ?>
                    <div class="campaign-card">
                        <div class="campaign-image">
                            <?php if (!empty($campaign['image'])): ?>
                                <img src="<?= htmlspecialchars($campaign['image']) ?>" alt="<?= htmlspecialchars($campaign['title']) ?>" 
                                     onerror="this.style.display='none'; this.parentNode.innerHTML='<i class=\\'fas fa-hand-holding-heart\\'></i>';">
                            <?php else: ?>
                                <i class="fas fa-hand-holding-heart"></i>
                            <?php endif; ?>
                        </div>
                        
                        <div class="campaign-content">
                            <h3 class="campaign-title"><?= htmlspecialchars($campaign['title']) ?></h3>
                            <p class="campaign-description"><?= htmlspecialchars($campaign['description']) ?></p>
                            
                            <div class="campaign-stats">
                                <span><?= t('campaign_goal', 'الهدف') ?>: $<?= number_format($campaign['goal_amount'], 2) ?></span>
                                <span><?= t('amount_raised', 'المجموع') ?>: $<?= number_format($campaign['collected_amount'], 2) ?></span>
                            </div>
                            
                            <div class="progress-bar">
                                <div class="progress" style="width: <?= $progress ?>%"></div>
                            </div>
                            
                            <div style="display: flex; gap: 0.5rem;">
                                <?php if ($isLoggedIn): ?>
                                    <a href="donate.php?id=<?= $campaign['id'] ?>&lang=<?= $lang ?>" class="btn-donate" style="flex: 1;">
                                        <i class="fas fa-donate"></i> <?= t('donate_now', 'تبرع الآن') ?>
                                    </a>
                                    <a href="comments.php?campaign_id=<?= $campaign['id'] ?>&lang=<?= $lang ?>" class="btn btn-outline" style="padding: 0.8rem;">
                                        <i class="fas fa-comments"></i>
                                    </a>
                                <?php else: ?>
                                    <a href="login1.php?lang=<?= $lang ?>" class="btn-donate">
                                        <i class="fas fa-sign-in-alt"></i> <?= t('login_to_donate', 'سجل دخول للتبرع') ?>
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <!-- Top Donors Section -->
        <?php if (!empty($top_donors)): ?>
            <div class="top-donors" id="top-donors">
                <h2 class="section-title">🏆 <?= t('section_top_donors', 'المتبرعين المتميزين') ?></h2>
                <p style="text-align: center; color: var(--text-secondary); margin-bottom: 2rem;">
                    <?= t('top_donors_description', 'نكرم أعلى المتبرعين عطاءً الذين ساهموا في صنع فرق حقيقي في المجتمع') ?>
                </p>
                
                <div class="donors-grid">
                    <?php foreach ($top_donors as $index => $donor): ?>
                        <div class="donor-card">
                            <div class="donor-avatar">
                                <?php if (!empty($donor['avatar'])): ?>
                                    <img src="<?= htmlspecialchars($donor['avatar']) ?>" alt="<?= htmlspecialchars($donor['name']) ?>">
                                <?php else: ?>
                                    <i class="fas fa-user"></i>
                                <?php endif; ?>
                            </div>
                            <div class="donor-name"><?= t('anonymous', 'مجهول') ?></div>
                            <div class="donor-amount">$<?= number_format($donor['total_donated'], 2) ?></div>
                            <div class="donor-donations"><?= $donor['donations_count'] ?> <?= t('donations', 'تبرع') ?></div>
                            <div style="margin-top: 0.5rem;">
                                <?php if ($index === 0): ?>
                                    <span style="color: #ffd700;">🥇 <?= t('first_place', 'المركز الأول') ?></span>
                                <?php elseif ($index === 1): ?>
                                    <span style="color: #c0c0c0;">🥈 <?= t('second_place', 'المركز الثاني') ?></span>
                                <?php elseif ($index === 2): ?>
                                    <span style="color: #cd7f32;">🥉 <?= t('third_place', 'المركز الثالث') ?></span>
                                <?php else: ?>
                                    <span style="color: var(--text-muted);"><?= t('rank', 'المركز') ?> <?= $index + 1 ?></span>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                
                <div style="text-align: center; margin-top: 2rem;">
                    <a href="leaderboard.php?lang=<?= $lang ?>" class="btn btn-primary">
                        <i class="fas fa-trophy"></i> <?= t('view_full_leaderboard', 'عرض لوحة المتبرعين الكاملة') ?>
                    </a>
                </div>
            </div>
        <?php endif; ?>

        <!-- Recent Comments Section -->
        <?php if (!empty($recent_comments)): ?>
            <div class="recent-comments" id="recent-comments">
                <h2 class="section-title">💬 <?= t('section_recent_comments', 'آخر التعليقات') ?></h2>
                <p style="text-align: center; color: var(--text-secondary); margin-bottom: 2rem;">
                    <?= t('comments_description', 'آراء وتفاعلات مجتمع المتبرعين حول الحملات المختلفة') ?>
                </p>
                
                <div class="comments-grid">
                    <?php foreach ($recent_comments as $comment): ?>
                        <div class="comment-card">
                            <div class="comment-header">
                                <div class="comment-user-avatar">
                                    <?php if (!empty($comment['user_avatar'])): ?>
                                        <img src="<?= htmlspecialchars($comment['user_avatar']) ?>" alt="<?= htmlspecialchars($comment['user_name']) ?>">
                                    <?php else: ?>
                                        <i class="fas fa-user"></i>
                                    <?php endif; ?>
                                </div>
                                <div class="comment-user-info">
                                    <h4><?= htmlspecialchars($comment['user_name']) ?></h4>
                                    <p><?= formatTimeAgo($comment['created_at']) ?></p>
                                </div>
                            </div>
                            
                            <div class="comment-content">
                                <?= htmlspecialchars($comment['comment']) ?>
                            </div>
                            
                            <div class="comment-campaign">
                                <i class="fas fa-hand-holding-heart"></i>
                                <?= t('commented_on', 'على حملة:') ?> 
                                <a href="comments.php?campaign_id=<?= $comment['campaign_id'] ?>&lang=<?= $lang ?>">
                                    <?= htmlspecialchars($comment['campaign_title']) ?>
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <!-- About Section -->
        <section id="about" class="about-section">
            <h2 class="section-title">🏆 <?= t('section_about', 'عن منصة خيرات') ?></h2>
            <div style="text-align: center; max-width: 800px; margin: 0 auto;">
                <p style="font-size: 1.1rem; line-height: 1.8; color: var(--text-secondary); margin-bottom: 2rem;">
                    <strong><?= t('title', 'منصة خيرات') ?></strong> <?= t('about_description', 'هي منصة خيرية رائدة تأسست عام 2003، وتعد واحدة من أقوى المنصات المتخصصة في العمل الخيري في العالم العربي. نعمل على تسهيل عملية التبرع ودعم الحملات الخيرية المختلفة لتحقيق تأثير إيجابي في المجتمع.') ?>
                </p>
                
                <div class="stats-grid">
                    <div class="stat-item">
                        <i class="fas fa-calendar-alt"></i>
                        <h3><?= t('founded_2003', 'تأسست عام 2003') ?></h3>
                        <p><?= t('over_20_years', 'أكثر من 20 عاماً من العطاء') ?></p>
                    </div>
                    <div class="stat-item">
                        <i class="fas fa-hand-holding-heart"></i>
                        <h3><?= t('millions_donations', 'ملايين التبرعات') ?></h3>
                        <p><?= t('changed_lives', 'ساهمت في تغيير حياة الآلاف') ?></p>
                    </div>
                    <div class="stat-item">
                        <i class="fas fa-globe-asia"></i>
                        <h3><?= t('arab_leadership', 'الريادة العربية') ?></h3>
                        <p><?= t('top_platforms', 'من بين أفضل المنصات في العالم العربي') ?></p>
                    </div>
                    <div class="stat-item">
                        <i class="fas fa-users"></i>
                        <h3><?= t('integrated_community', 'مجتمع متكامل') ?></h3>
                        <p><?= t('interactive_system', 'نظام تفاعلي مع التعليقات والتقييمات') ?></p>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <!-- Footer -->
    <footer>
        <div class="footer-content">
            <div class="footer-section">
               <h3 class="section-title">🏆 <?= t('section_about', 'عن منصة خيرات') ?></h3>
                <p><?= t('platform_description', 'منصة خيرية رائدة تأسست عام 2003، تهدف إلى تسهيل عملية التبرع ودعم الحملات الخيرية المختلفة في المجتمع العربي. وتعد من أقوى المنصات المتخصصة في هذا المجال.') ?></p>
                <div class="social-links">
                    <a href="https://www.facebook.com/share/175rzz7EC5/?mibextid=wwXIfr" target="_blank"><i class="fab fa-facebook"></i></a>
                    <a href="https://x.com/tahari110?s=21" target="_blank"><i class="fab fa-twitter"></i></a>
                    <a href="https://www.instagram.com/taharifai03?igsh=MXVndjUzNDdkemN0dA%3D%3D&utm_source=qr" target="_blank"><i class="fab fa-instagram"></i></a>
                    <a href="https://www.tiktok.com/@taharifai03?_t=ZS-908Eos45MFl&_r=1" target="_blank"><i class="fab fa-tiktok"></i></a>
                </div>
            </div>
            
            <div class="footer-section">
                <h3><?= t('footer_links', 'روابط سريعة') ?></h3>
                <ul>
                    <li><a href="index.php?lang=<?= $lang ?>"><?= t('home', 'الرئيسية') ?></a></li>
                    <li><a href="#campaigns"><?= t('campaigns', 'الحملات') ?></a></li>
                    <li><a href="#top-donors"><?= t('top_donors', 'المتبرعين المتميزين') ?></a></li>
                    <li><a href="#recent-comments"><?= t('community_opinions', 'آراء المجتمع') ?></a></li>
                    <li><a href="#about"><?= t('about_platform', 'عن المنصة') ?></a></li>
                    <li><a href="#contact"><?= t('contact_us', 'اتصل بنا') ?></a></li>
                    <?php if ($isLoggedIn): ?>
                        <li><a href="profile.php?lang=<?= $lang ?>"><?= t('profile', 'بروفايلي') ?></a></li>
                    <?php endif; ?>
                </ul>
            </div>
            
            <div class="footer-section">
                <h3><?= t('footer_accounts', 'الحسابات') ?></h3>
                <ul>
                    <?php if ($isLoggedIn): ?>
                        <li><a href="profile.php?lang=<?= $lang ?>"><?= t('profile', 'بروفايلي') ?></a></li>
                        <li><a href="notifications.php?lang=<?= $lang ?>"><?= t('notifications', 'الإشعارات') ?></a></li>
                        <li><a href="leaderboard.php?lang=<?= $lang ?>"><?= t('leaderboard', 'لوحة المتبرعين') ?></a></li>
                        <li><a href="logout.php?lang=<?= $lang ?>"><?= t('logout', 'تسجيل الخروج') ?></a></li>
                        <?php if ($userRole === 'admin'): ?>
                            <li><a href="admin/dashboard.php?lang=<?= $lang ?>"><?= t('dashboard_nav', 'لوحة التحكم') ?></a></li>
                        <?php endif; ?>
                    <?php else: ?>
                        <li><a href="login1.php?lang=<?= $lang ?>"><?= t('login', 'تسجيل الدخول') ?></a></li>
                        <li><a href="register.php?lang=<?= $lang ?>"><?= t('register', 'إنشاء حساب') ?></a></li>
                    <?php endif; ?>
                </ul>
            </div>
            
            <div class="footer-section">
                <h3 id="contact"><?= t('contact_info', 'معلومات الاتصال') ?></h3>
                <ul>
                    <li>
                        <i class="fas fa-phone"></i> +961 81250865
                        <a href="https://wa.me/96181250865" class="whatsapp-chat" target="_blank">
                            <i class="fab fa-whatsapp"></i> <?= t('whatsapp_chat', 'محادثة واتساب') ?>
                        </a>
                    </li>
                    <li><i class="fas fa-envelope"></i> info@khayrat.com</li>
                    <li><i class="fas fa-map-marker-alt"></i> <?= t('location', 'لبنان، طرابلس') ?></li>
                </ul>
            </div>
        </div>
        
        <div class="footer-bottom">
            <p>&copy; 2025 <?= t('title', 'منصة خيرات') ?>. <?= t('all_rights_reserved', 'جميع الحقوق محفوظة.') ?></p>
        </div>
    </footer>

    <script src="js/theme.js"></script>
    <script src="js/luxury-animations.js"></script>
    <script>
        // Smooth scrolling for anchor links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            });
        });

        // Add animation to elements on scroll
        const observerOptions = {
            threshold: 0.1,
            rootMargin: '0px 0px -50px 0px'
        };

        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.style.opacity = '1';
                }
            });
        }, observerOptions);

        // Observe elements - using opacity only to prevent layout shifts
        document.querySelectorAll('.campaign-card, .donor-card, .comment-card, .stat-item').forEach(element => {
            element.style.opacity = '0';
            element.style.transition = 'opacity 0.6s ease-out';
            observer.observe(element);
        });

        // Add welcome message for logged in users
        document.addEventListener('DOMContentLoaded', function() {
            <?php if ($isLoggedIn): ?>
                // Show welcome notification
                const welcomeMsg = document.createElement('div');
                welcomeMsg.style.cssText = `
                    position: fixed;
                    top: 100px;
                    right: 20px;
                    background: var(--primary-color);
                    color: white;
                    padding: 1rem 1.5rem;
                    border-radius: 10px;
                    box-shadow: 0 5px 15px rgba(0,0,0,0.2);
                    z-index: 1000;
                    animation: slideIn 0.5s ease-out;
                    display: flex;
                    align-items: center;
                    gap: 0.5rem;
                `;
                welcomeMsg.innerHTML = `
                    <i class="fas fa-check-circle"></i>
                    <span><?= t('welcome_back', 'مرحباً بعودتك،') ?> ${'<?= htmlspecialchars($userName) ?>'}! 👋</span>
                `;
                document.body.appendChild(welcomeMsg);

                // Remove after 5 seconds
                setTimeout(() => {
                    welcomeMsg.style.animation = 'slideOut 0.5s ease-in';
                    setTimeout(() => welcomeMsg.remove(), 500);
                }, 2000);

                // Add CSS animations
                const style = document.createElement('style');
                style.textContent = `
                    @keyframes slideIn {
                        from { transform: translateX(100%); opacity: 0; }
                        to { transform: translateX(0); opacity: 1; }
                    }
                    @keyframes slideOut {
                        from { transform: translateX(0); opacity: 1; }
                        to { transform: translateX(100%); opacity: 0; }
                    }
                `;
                document.head.appendChild(style);
            <?php endif; ?>
        });
        
        // تحسينات شريط المتبرعين
        document.addEventListener('DOMContentLoaded', function() {
            const ticker = document.querySelector('.ticker-content');
            
            if (ticker) {
                // إضافة تأثير عند النقر على عنصر في الشريط
                ticker.addEventListener('click', function(e) {
                    if (e.target.closest('.ticker-item')) {
                        // يمكنك هنا إضافة سلوك إضافي مثل الانتقال إلى صفحة المتبرعين
                        window.location.href = 'leaderboard.php?lang=<?= $lang ?>';
                    }
                });
                
                // إضافة تأثيرات بصرية
                const items = ticker.querySelectorAll('.ticker-item');
                items.forEach(item => {
                    item.addEventListener('mouseenter', function() {
                        this.style.transform = 'scale(1.05)';
                        this.style.transition = 'transform 0.2s';
                    });
                    
                    item.addEventListener('mouseleave', function() {
                        this.style.transform = 'scale(1)';
                    });
                });
            }
        });
    </script>
</body>
</html>