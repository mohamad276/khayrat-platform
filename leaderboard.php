<?php
// leaderboard.php - لوحة المتبرعين المتميزين
session_start();
require 'db.php';
require 'functions.php';
require 'languages.php';

// جلب المتبرعين المتميزين
$top_donors = getTopDonors(20);
$current_user_rank = isset($_SESSION['user']) ? getUserRank($_SESSION['user']['id']) : null;
?>
<!DOCTYPE html>
<html lang="<?= $lang === 'en' ? 'en' : 'ar' ?>" dir="<?= $lang === 'en' ? 'ltr' : 'rtl' ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= t('top_donors','المتبرعين المتميزين') ?> - <?= t('title','منصة خيرات') ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@300;400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/theme.css">
    <?php if ($lang === 'en'): ?>
    <link rel="stylesheet" href="css/en.css">
    <?php else: ?>
    <link rel="stylesheet" href="css/ar.css">
    <?php endif; ?>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Tajawal', sans-serif;
        }

        body {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            min-height: 100vh;
            color: var(--text-primary);
        }

        /* Header Styles */
        header {
            background: var(--header-bg);
            backdrop-filter: blur(10px);
            padding: 1rem 0;
            box-shadow: 0 2px 20px var(--shadow-color);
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
            color: var(--primary-color);
        }

        .logo i {
            font-size: 2rem;
        }

        .logo h1 {
            font-size: 1.8rem;
            font-weight: 700;
        }

        .nav-links {
            display: flex;
            gap: 2rem;
            align-items: center;
        }

        .nav-links a {
            color: var(--text-primary);
            text-decoration: none;
            font-weight: 500;
            transition: color 0.3s;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .nav-links a:hover {
            color: var(--primary-color);
        }

        /* Main Content */
        .container {
            max-width: 1000px;
            margin: 2rem auto;
            padding: 0 20px;
        }

        .leaderboard-header {
            background: var(--card-bg);
            border-radius: 20px;
            padding: 3rem 2rem;
            margin-bottom: 2rem;
            box-shadow: 0 15px 35px var(--shadow-color);
            text-align: center;
            border: 1px solid var(--border-color);
            position: relative;
            overflow: hidden;
        }

        .leaderboard-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 5px;
            background: linear-gradient(90deg, #ffd700, #ffed4e, #ffd700);
        }

        .trophy-icon {
            font-size: 4rem;
            margin-bottom: 1rem;
            background: linear-gradient(135deg, #ffd700, #ffed4e);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            filter: drop-shadow(0 5px 15px rgba(255, 215, 0, 0.3));
        }

        .leaderboard-header h2 {
            color: var(--primary-color);
            margin-bottom: 1rem;
            font-size: 2.5rem;
        }

        .leaderboard-header p {
            color: var(--text-secondary);
            font-size: 1.2rem;
            max-width: 600px;
            margin: 0 auto;
            line-height: 1.6;
        }

        /* User Rank Info */
        .user-rank-info {
            background: var(--card-bg);
            border-radius: 15px;
            padding: 1.5rem;
            margin-bottom: 2rem;
            box-shadow: 0 10px 30px var(--shadow-color);
            border: 1px solid var(--border-color);
            text-align: center;
        }

        .user-rank-info h3 {
            color: var(--primary-color);
            margin-bottom: 1rem;
        }

        .rank-badge {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            padding: 0.75rem 1.5rem;
            border-radius: 25px;
            font-weight: 600;
            font-size: 1.1rem;
            display: inline-block;
        }

        /* Leaderboard */
        .leaderboard {
            background: var(--card-bg);
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 15px 35px var(--shadow-color);
            border: 1px solid var(--border-color);
        }

        .leaderboard-header-bar {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            padding: 1.5rem 2rem;
            display: grid;
            grid-template-columns: 80px 1fr 150px 150px;
            gap: 1rem;
            align-items: center;
            font-weight: 600;
        }

        .leaderboard-list {
            max-height: 600px;
            overflow-y: auto;
        }

        .donor-item {
            display: grid;
            grid-template-columns: 80px 1fr 150px 150px;
            gap: 1rem;
            align-items: center;
            padding: 1.5rem 2rem;
            border-bottom: 1px solid var(--border-color);
            transition: all 0.3s;
        }

        .donor-item:hover {
            background: var(--surface-color);
        }

        .donor-item:last-child {
            border-bottom: none;
        }

        .donor-item.current-user {
            background: linear-gradient(135deg, rgba(40, 167, 69, 0.1), rgba(32, 201, 151, 0.1));
            border-right: 4px solid var(--primary-color);
        }

        .rank {
            text-align: center;
            font-weight: 700;
            font-size: 1.2rem;
        }

        .rank-1 .rank {
            color: #ffd700;
            font-size: 1.4rem;
        }

        .rank-2 .rank {
            color: #c0c0c0;
            font-size: 1.3rem;
        }

        .rank-3 .rank {
            color: #cd7f32;
            font-size: 1.3rem;
        }

        .donor-info {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .donor-avatar {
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

        .donor-avatar img {
            width: 100%;
            height: 100%;
            border-radius: 50%;
            object-fit: cover;
        }

        .donor-details h4 {
            color: var(--text-primary);
            margin-bottom: 0.25rem;
        }

        .donor-details p {
            color: var(--text-secondary);
            font-size: 0.9rem;
        }

        .donation-amount {
            text-align: center;
            font-weight: 700;
            color: var(--primary-color);
            font-size: 1.1rem;
        }

        .donations-count {
            text-align: center;
            color: var(--text-secondary);
        }

        /* Achievements Section */
        .achievements-section {
            background: var(--card-bg);
            border-radius: 20px;
            padding: 2rem;
            margin-top: 2rem;
            box-shadow: 0 10px 30px var(--shadow-color);
            border: 1px solid var(--border-color);
        }

        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid var(--border-color);
        }

        .section-header h3 {
            color: var(--primary-color);
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .achievements-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
        }

        .achievement-card {
            background: var(--surface-color);
            border-radius: 15px;
            padding: 1.5rem;
            text-align: center;
            border: 1px solid var(--border-color);
            transition: all 0.3s;
        }

        .achievement-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px var(--shadow-color);
        }

        .achievement-icon {
            font-size: 3rem;
            margin-bottom: 1rem;
        }

        .achievement-name {
            font-weight: 600;
            margin-bottom: 0.5rem;
            color: var(--text-primary);
        }

        .achievement-desc {
            color: var(--text-secondary);
            font-size: 0.9rem;
            line-height: 1.4;
        }

        .achievement-points {
            background: var(--primary-color);
            color: white;
            padding: 0.25rem 0.75rem;
            border-radius: 15px;
            font-size: 0.8rem;
            font-weight: 600;
            margin-top: 0.5rem;
            display: inline-block;
        }

        /* Buttons */
        .btn {
            padding: 0.8rem 1.5rem;
            border: none;
            border-radius: 10px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            text-decoration: none;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(40, 167, 69, 0.4);
        }

        .btn-outline {
            background: transparent;
            border: 1px solid var(--border-color);
            color: var(--text-primary);
        }

        .btn-outline:hover {
            background: var(--surface-color);
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 3rem;
            color: var(--text-secondary);
        }

        .empty-state i {
            font-size: 4rem;
            margin-bottom: 1rem;
            color: var(--text-muted);
        }

        /* Theme Toggle */
        .theme-toggle {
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
        }

        .theme-toggle:hover {
            background: var(--primary-color);
            color: white;
            transform: translateY(-2px);
        }

        /* Responsive */
        @media (max-width: 768px) {
            .container {
                padding: 0 1rem;
            }

            .header-container {
                flex-direction: column;
                gap: 1rem;
            }

            .nav-links {
                gap: 1rem;
            }

            .leaderboard-header-bar,
            .donor-item {
                grid-template-columns: 60px 1fr 100px 80px;
                padding: 1rem;
                gap: 0.5rem;
            }

            .donor-info {
                gap: 0.5rem;
            }

            .donor-avatar {
                width: 40px;
                height: 40px;
            }

            .achievements-grid {
                grid-template-columns: 1fr;
            }

            .leaderboard-header h2 {
                font-size: 2rem;
            }

            .trophy-icon {
                font-size: 3rem;
            }
        }

        /* Scrollbar Styling */
        .leaderboard-list::-webkit-scrollbar {
            width: 6px;
        }

        .leaderboard-list::-webkit-scrollbar-track {
            background: var(--surface-color);
        }

        .leaderboard-list::-webkit-scrollbar-thumb {
            background: var(--primary-color);
            border-radius: 3px;
        }

        .leaderboard-list::-webkit-scrollbar-thumb:hover {
            background: var(--secondary-color);
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header>
        <div class="header-container">
            <a href="index.php" class="logo">
                <i class="fas fa-hands-helping"></i>
                <h1><?= t('title','منصة خيرات') ?></h1>
            </a>
            <div class="nav-links">
                <a href="index.php">
                    <i class="fas fa-home"></i> <?= t('home','الرئيسية') ?>
                </a>
                <a href="profile.php">
                    <i class="fas fa-user"></i> <?= t('profile','بروفايلي') ?>
                </a>
                <a href="notifications.php">
                    <i class="fas fa-bell"></i> <?= t('notifications','الإشعارات') ?>
                </a>
                <a href="leaderboard.php" style="color: var(--primary-color);">
                    <i class="fas fa-trophy"></i> <?= t('top_donors','المتبرعين المتميزين') ?>
                </a>
                <button id="themeToggle" class="theme-toggle">
                    <i class="fas fa-moon"></i>
                    <span class="theme-text"><?= t('toggle_theme','تبديل الوضع') ?></span>
                </button>
                <a class="theme-toggle" href="?lang=<?= $lang === 'en' ? 'ar' : 'en' ?>">
                    <i class="fas fa-globe"></i>
                    <span class="theme-text"><?= $lang === 'en' ? t('lang_ar','العربية') : t('lang_en','English') ?></span>
                </a>
                <?php if (isset($_SESSION['user'])): ?>
                    <a href="logout.php" class="btn" style="background: #dc3545; color: white;">
                        <i class="fas fa-sign-out-alt"></i> خروج
                    </a>
                <?php else: ?>
                    <a href="login1.php" class="btn btn-primary">
                        <i class="fas fa-sign-in-alt"></i> دخول
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <div class="container">
        <!-- Leaderboard Header -->
        <div class="leaderboard-header">
            <div class="trophy-icon">
                <i class="fas fa-trophy"></i>
            </div>
            <h2>لوحة المتبرعين المتميزين</h2>
            <p>نكرم المتبرعين الأكثر عطاءً الذين ساهموا في صنع فرق حقيقي في المجتمع. شكراً لكل من ساهم في نشر الخير</p>
        </div>

        <!-- User Rank Info -->
        <?php if (isset($_SESSION['user']) && $current_user_rank): ?>
            <div class="user-rank-info">
                <h3><i class="fas fa-medal"></i> مركزك في اللوحة</h3>
                <div class="rank-badge">
                    <i class="fas fa-crown"></i> أنت في المركز <?= $current_user_rank ?> 
                </div>
                <p style="margin-top: 1rem; color: var(--text-secondary);">
                    استمر في العطاء لترتقي في المراكز وتحصل على إنجازات جديدة!
                </p>
            </div>
        <?php elseif (isset($_SESSION['user'])): ?>
            <div class="user-rank-info">
                <h3><i class="fas fa-info-circle"></i> ابدأ رحلة العطاء</h3>
                <p style="color: var(--text-secondary);">
                    قم بأول تبرع لك لتدخل لوحة المتبرعين المتميزين وتحصل على إنجازات خاصة!
                </p>
                <a href="index.php#campaigns" class="btn btn-primary" style="margin-top: 1rem;">
                    <i class="fas fa-donate"></i> تبرع الآن
                </a>
            </div>
        <?php else: ?>
            <div class="user-rank-info">
                <h3><i class="fas fa-user-plus"></i> انضم إلى مجتمع الخير</h3>
                <p style="color: var(--text-secondary);">
                    سجل الدخول لترى مركزك بين المتبرعين المتميزين وتنافس على المراكز الأولى!
                </p>
                <div style="display: flex; gap: 1rem; justify-content: center; margin-top: 1rem;">
                    <a href="login1.php" class="btn btn-primary">
                        <i class="fas fa-sign-in-alt"></i> تسجيل الدخول
                    </a>
                    <a href="register.php" class="btn btn-outline">
                        <i class="fas fa-user-plus"></i> إنشاء حساب
                    </a>
                </div>
            </div>
        <?php endif; ?>

        <!-- Leaderboard -->
        <div class="leaderboard">
            <div class="leaderboard-header-bar">
                <div>المركز</div>
                <div>المتبرع</div>
                <div>إجمالي التبرعات</div>
                <div>عدد التبرعات</div>
            </div>
            
            <div class="leaderboard-list">
                <?php if (empty($top_donors)): ?>
                    <div class="empty-state">
                        <i class="fas fa-users"></i>
                        <h3>لا توجد بيانات بعد</h3>
                        <p>كن أول المتبرعين وسجل اسمك في لوحة الشرف!</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($top_donors as $index => $donor): ?>
                        <?php
                        $rank = $index + 1;
                        $is_current_user = isset($_SESSION['user']) && $_SESSION['user']['id'] == $donor['id'];
                        $rank_class = '';
                        if ($rank === 1) $rank_class = 'rank-1';
                        elseif ($rank === 2) $rank_class = 'rank-2';
                        elseif ($rank === 3) $rank_class = 'rank-3';
                        ?>
                        <div class="donor-item <?= $rank_class ?> <?= $is_current_user ? 'current-user' : '' ?>" 
                             id="donor-<?= $donor['id'] ?>">
                            <div class="rank">
                                <?php if ($rank === 1): ?>
                                    <i class="fas fa-crown"></i>
                                <?php elseif ($rank === 2): ?>
                                    <i class="fas fa-medal"></i>
                                <?php elseif ($rank === 3): ?>
                                    <i class="fas fa-medal"></i>
                                <?php else: ?>
                                    <?= $rank ?>
                                <?php endif; ?>
                            </div>
                            <div class="donor-info">
                                <div class="donor-avatar">
                                    <?php if (!empty($donor['avatar'])): ?>
                                        <img src="<?= htmlspecialchars($donor['avatar']) ?>" alt="<?= htmlspecialchars($donor['name']) ?>">
                                    <?php else: ?>
                                        <i class="fas fa-user"></i>
                                    <?php endif; ?>
                                </div>
                                <div class="donor-details">
                                    <h4><?= htmlspecialchars($donor['name']) ?></h4>
                                    <p>آخر تبرع: <?= formatTimeAgo($donor['last_donation']) ?></p>
                                </div>
                            </div>
                            <div class="donation-amount">
                                $<?= number_format($donor['total_donated'], 2) ?>
                            </div>
                            <div class="donations-count">
                                <?= $donor['donations_count'] ?> تبرع
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- Achievements Section -->
        <div class="achievements-section">
            <div class="section-header">
                <h3><i class="fas fa-trophy"></i> الإنجازات والأوسمة</h3>
                <span style="color: var(--text-secondary);">احصل على إنجازات خاصة بتبرعاتك</span>
            </div>
            
            <div class="achievements-grid">
                <div class="achievement-card">
                    <div class="achievement-icon">🎯</div>
                    <div class="achievement-name">المتبرع الأول</div>
                    <div class="achievement-desc">أول تبرع في المنصة</div>
                    <div class="achievement-points">10 نقاط</div>
                </div>
                
                <div class="achievement-card">
                    <div class="achievement-icon">🔥</div>
                    <div class="achievement-name">المتبرع النشط</div>
                    <div class="achievement-desc">5 تبرعات أو أكثر</div>
                    <div class="achievement-points">50 نقطة</div>
                </div>
                
                <div class="achievement-card">
                    <div class="achievement-icon">🏆</div>
                    <div class="achievement-name">بطل التبرعات</div>
                    <div class="achievement-desc">10 تبرعات أو أكثر</div>
                    <div class="achievement-points">100 نقطة</div>
                </div>
                
                <div class="achievement-card">
                    <div class="achievement-icon">💎</div>
                    <div class="achievement-name">المتبرع الكريم</div>
                    <div class="achievement-desc">تبرع بمبلغ 100$ أو أكثر</div>
                    <div class="achievement-points">150 نقطة</div>
                </div>
                
                <div class="achievement-card">
                    <div class="achievement-icon">👑</div>
                    <div class="achievement-name">المحسن الكبير</div>
                    <div class="achievement-desc">تبرع بمبلغ 500$ أو أكثر</div>
                    <div class="achievement-points">500 نقطة</div>
                </div>
                
                <div class="achievement-card">
                    <div class="achievement-icon">🌈</div>
                    <div class="achievement-name">الداعم المتنوع</div>
                    <div class="achievement-desc">دعم 3 حملات مختلفة أو أكثر</div>
                    <div class="achievement-points">75 نقطة</div>
                </div>
            </div>
        </div>

        <!-- Call to Action -->
        <div style="text-align: center; margin-top: 3rem;">
            <h3 style="color: var(--primary-color); margin-bottom: 1rem;">انضم إلى مجتمع الخير</h3>
            <p style="color: var(--text-secondary); margin-bottom: 2rem; max-width: 600px; margin-left: auto; margin-right: auto;">
                سواء كنت متبرعاً مبتدئاً أو محسناً كبيراً، كل تبرع يهم. ساهم في صنع التغيير واكتب اسمك في سجل المتبرعين المتميزين
            </p>
            <div style="display: flex; gap: 1rem; justify-content: center; flex-wrap: wrap;">
                <a href="index.php#campaigns" class="btn btn-primary">
                    <i class="fas fa-donate"></i> استكشف الحملات
                </a>
                <?php if (!isset($_SESSION['user'])): ?>
                    <a href="register.php" class="btn btn-outline">
                        <i class="fas fa-user-plus"></i> انضم إلينا
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="js/theme.js"></script>
    <script src="js/luxury-animations.js"></script>
    <script>
        // Add animations
        document.addEventListener('DOMContentLoaded', function() {
            // Animate leaderboard items
            const donorItems = document.querySelectorAll('.donor-item');
            donorItems.forEach((item, index) => {
                item.style.opacity = '0';
                item.style.transform = 'translateX(30px)';
                item.style.transition = 'opacity 0.6s, transform 0.6s';
                
                setTimeout(() => {
                    item.style.opacity = '1';
                    item.style.transform = 'translateX(0)';
                }, index * 100);
            });

            // Animate achievement cards
            const achievementCards = document.querySelectorAll('.achievement-card');
            achievementCards.forEach((card, index) => {
                card.style.opacity = '0';
                card.style.transform = 'translateY(20px)';
                card.style.transition = 'opacity 0.5s, transform 0.5s';
                
                setTimeout(() => {
                    card.style.opacity = '1';
                    card.style.transform = 'translateY(0)';
                }, 600 + (index * 100));
            });

            // Highlight current user
            const currentUserItem = document.querySelector('.donor-item.current-user');
            if (currentUserItem) {
                setTimeout(() => {
                    currentUserItem.scrollIntoView({ 
                        behavior: 'smooth', 
                        block: 'center' 
                    });
                }, 1000);
            }

            // Add confetti for top 3
            const top3Items = document.querySelectorAll('.rank-1, .rank-2, .rank-3');
            top3Items.forEach(item => {
                item.style.animation = 'pulse 2s infinite';
            });
        });

        // Add CSS animation
        const style = document.createElement('style');
        style.textContent = `
            @keyframes pulse {
                0% { transform: scale(1); }
                50% { transform: scale(1.02); }
                100% { transform: scale(1); }
            }
            
            .rank-1, .rank-2, .rank-3 {
                animation: pulse 3s ease-in-out infinite;
            }
            
            .current-user {
                position: relative;
            }
            
            .current-user::before {
                content: 'أنت';
                position: absolute;
                top: -10px;
                right: -10px;
                background: var(--primary-color);
                color: white;
                padding: 0.25rem 0.75rem;
                border-radius: 15px;
                font-size: 0.8rem;
                font-weight: 600;
                z-index: 1;
            }
        `;
        document.head.appendChild(style);
    </script>
</body>
</html>