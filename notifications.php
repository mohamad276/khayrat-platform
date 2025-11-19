<?php
// notifications.php - صفحة الإشعارات الكاملة
session_start();
require 'db.php';
require 'functions.php';
require 'languages.php';

if (!isset($_SESSION['user'])) {
    header("Location: login1.php");
    exit;
}

$user_id = $_SESSION['user']['id'];
$success = '';
$error = '';

//标记所有通知为已读
if (isset($_POST['mark_all_read'])) {
    if (markAllNotificationsAsRead($user_id)) {
        $success = "تم تحديد جميع الإشعارات كمقروءة";
    } else {
        $error = "حدث خطأ أثناء تحديث الإشعارات";
    }
}

//标记单个通知为已读
if (isset($_GET['mark_read'])) {
    $notification_id = $_GET['mark_read'];
    if (markNotificationAsRead($notification_id, $user_id)) {
        $success = "تم تحديد الإشعار كمقروء";
    }
}

// الحصول على الإشعارات
$notifications = getUserNotifications($user_id, 50);
$unread_count = getUnreadNotificationsCount($user_id);
?>
<!DOCTYPE html>
<html lang="<?= $lang === 'en' ? 'en' : 'ar' ?>" dir="<?= $lang === 'en' ? 'ltr' : 'rtl' ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= t('notifications','الإشعارات') ?> - <?= t('title','منصة خيرات') ?></title>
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
            max-width: 1200px;
            margin: 2rem auto;
            padding: 0 20px;
        }

        .notifications-header {
            background: var(--card-bg);
            border-radius: 15px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: 0 10px 30px var(--shadow-color);
            display: flex;
            justify-content: space-between;
            align-items: center;
            border: 1px solid var(--border-color);
        }

        .header-info h2 {
            color: var(--primary-color);
            margin-bottom: 0.5rem;
            font-size: 1.8rem;
        }

        .header-info p {
            color: var(--text-secondary);
        }

        .unread-badge {
            background: var(--primary-color);
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-weight: 600;
        }

        /* Notifications List */
        .notifications-list {
            background: var(--card-bg);
            border-radius: 15px;
            padding: 0;
            box-shadow: 0 10px 30px var(--shadow-color);
            border: 1px solid var(--border-color);
            overflow: hidden;
        }

        .notification-item {
            padding: 1.5rem;
            border-bottom: 1px solid var(--border-color);
            transition: all 0.3s;
            display: flex;
            gap: 1rem;
            align-items: flex-start;
        }

        .notification-item:hover {
            background: var(--surface-color);
        }

        .notification-item:last-child {
            border-bottom: none;
        }

        .notification-item.unread {
            background: var(--surface-color);
            border-right: 4px solid var(--primary-color);
        }

        .notification-icon {
            font-size: 1.5rem;
            margin-top: 0.25rem;
            flex-shrink: 0;
        }

        .notification-content {
            flex: 1;
        }

        .notification-title {
            font-weight: 600;
            margin-bottom: 0.5rem;
            color: var(--text-primary);
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
        }

        .notification-message {
            color: var(--text-secondary);
            line-height: 1.6;
            margin-bottom: 0.5rem;
        }

        .notification-time {
            color: var(--text-muted);
            font-size: 0.9rem;
        }

        .notification-actions {
            display: flex;
            gap: 0.5rem;
            margin-top: 0.5rem;
        }

        .btn {
            padding: 0.5rem 1rem;
            border: none;
            border-radius: 8px;
            font-size: 0.9rem;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }

        .btn-primary {
            background: var(--primary-color);
            color: white;
        }

        .btn-primary:hover {
            background: var(--secondary-color);
            transform: translateY(-2px);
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

        /* Messages */
        .alert {
            padding: 1rem;
            border-radius: 10px;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .alert-danger {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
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

        @media (max-width: 768px) {
            .notifications-header {
                flex-direction: column;
                gap: 1rem;
                text-align: center;
            }

            .header-container {
                flex-direction: column;
                gap: 1rem;
            }

            .nav-links {
                gap: 1rem;
            }

            .notification-item {
                flex-direction: column;
                gap: 0.5rem;
            }

            .notification-title {
                flex-direction: column;
                align-items: flex-start;
                gap: 0.5rem;
            }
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
                <a href="notifications.php" style="color: var(--primary-color);">
                    <i class="fas fa-bell"></i> <?= t('notifications','الإشعارات') ?>
                    <?php if ($unread_count > 0): ?>
                        <span class="unread-badge"><?= $unread_count ?></span>
                    <?php endif; ?>
                </a>
                <button id="themeToggle" class="theme-toggle">
                    <i class="fas fa-moon"></i>
  
                </button>
                <a class="theme-toggle" href="?lang=<?= $lang === 'en' ? 'ar' : 'en' ?>">
                    <i class="fas fa-globe"></i>
                    <span class="theme-text"><?= $lang === 'en' ? t('lang_ar','العربية') : t('lang_en','English') ?></span>
                </a>
                <a href="logout.php" class="btn" style="background: #dc3545; color: white;">
                    <i class="fas fa-sign-out-alt"></i> خروج
                </a>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <div class="container">
        <?php if (!empty($success)): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                <?= $success ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-circle"></i>
                <?= $error ?>
            </div>
        <?php endif; ?>

        <div class="notifications-header">
            <div class="header-info">
                <h2><i class="fas fa-bell"></i> الإشعارات</h2>
                <p>ابق على اطلاع بآخر الأنشطة والتحديثات</p>
            </div>
            <div class="header-actions">
                <?php if ($unread_count > 0): ?>
                    <form method="POST" style="display: inline;">
                        <button type="submit" name="mark_all_read" class="btn btn-primary">
                            <i class="fas fa-check-double"></i> تحديد الكل كمقروء
                        </button>
                    </form>
                <?php endif; ?>
                <span class="unread-badge">
                    <i class="fas fa-envelope"></i> <?= $unread_count ?> إشعار غير مقروء
                </span>
            </div>
        </div>

        <div class="notifications-list">
            <?php if (empty($notifications)): ?>
                <div class="empty-state">
                    <i class="fas fa-bell-slash"></i>
                    <h3>لا توجد إشعارات</h3>
                    <p>عندما تتلقى إشعارات جديدة، ستظهر هنا</p>
                </div>
            <?php else: ?>
                <?php foreach ($notifications as $notification): ?>
                    <div class="notification-item <?= $notification['is_read'] ? '' : 'unread' ?>">
                        <div class="notification-icon">
                            <?= getNotificationIcon($notification['type']) ?>
                        </div>
                        <div class="notification-content">
                            <div class="notification-title">
                                <span><?= htmlspecialchars($notification['title']) ?></span>
                                <small class="notification-time">
                                    <?= formatTimeAgo($notification['created_at']) ?>
                                    <?php if (!$notification['is_read']): ?>
                                        | <a href="notifications.php?mark_read=<?= $notification['id'] ?>" style="color: var(--primary-color);">تحديد كمقروء</a>
                                    <?php endif; ?>
                                </small>
                            </div>
                            <div class="notification-message">
                                <?= htmlspecialchars($notification['message']) ?>
                            </div>
                            <?php if (!empty($notification['action_url'])): ?>
                                <div class="notification-actions">
                                    <a href="<?= $notification['action_url'] ?>" class="btn btn-primary">
                                        <i class="fas fa-external-link-alt"></i> عرض
                                    </a>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <script src="js/theme.js"></script>
    <script src="js/luxury-animations.js"></script>
    <script>
        // Auto-mark as read when notification is clicked
        document.addEventListener('DOMContentLoaded', function() {
            const notificationItems = document.querySelectorAll('.notification-item.unread');
            
            notificationItems.forEach(item => {
                item.addEventListener('click', function(e) {
                    if (!e.target.closest('a')) {
                        const markReadLink = this.querySelector('a[href*="mark_read"]');
                        if (markReadLink) {
                            window.location.href = markReadLink.href;
                        }
                    }
                });
            });

            // Add animations
            const notifications = document.querySelectorAll('.notification-item');
            notifications.forEach((notification, index) => {
                notification.style.opacity = '0';
                notification.style.transform = 'translateX(20px)';
                notification.style.transition = 'opacity 0.5s, transform 0.5s';
                
                setTimeout(() => {
                    notification.style.opacity = '1';
                    notification.style.transform = 'translateX(0)';
                }, index * 100);
            });
        });
    </script>
</body>
</html>