<?php
session_start();
require 'db.php';
require 'functions.php';
require 'languages.php';

// Check if user is logged in
if (!isset($_SESSION['user'])) {
    header("Location: login1.php");
    exit;
}

$user_id = $_SESSION['user']['id'];

// Get user data
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

// Get donation statistics
$stmt = $pdo->prepare("
    SELECT 
        COUNT(*) as total_donations,
        SUM(amount) as total_amount,
        COUNT(CASE WHEN status = 'confirmed' THEN 1 END) as confirmed_donations,
        COUNT(CASE WHEN status = 'refunded' THEN 1 END) as refunded_donations
    FROM donations 
    WHERE user_id = ?
");
$stmt->execute([$user_id]);
$stats = $stmt->fetch();

// Get recent donations
$stmt = $pdo->prepare("
    SELECT d.*, c.title as campaign_title, c.image as campaign_image
    FROM donations d 
    LEFT JOIN campaigns c ON d.campaign_id = c.id 
    WHERE d.user_id = ? 
    ORDER BY d.created_at DESC 
    LIMIT 5
");
$stmt->execute([$user_id]);
$recent_donations = $stmt->fetchAll();

// Get advanced notifications
$notifications = getUserNotifications($user_id, 10);
$unread_notifications_count = getUnreadNotificationsCount($user_id);

// Get achievements
$achievements = getUserAchievements($user_id);

// Get user rank
$user_rank = getUserRank($user_id);

// Update profile
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $name = $_POST['name'];
    $phone = $_POST['phone'];
    $bio = $_POST['bio'];
    
    $stmt = $pdo->prepare("UPDATE users SET name = ?, phone = ?, bio = ? WHERE id = ?");
    if ($stmt->execute([$name, $phone, $bio, $user_id])) {
        $_SESSION['user']['name'] = $name;
        $success = t('success_profile_update', 'Profile updated successfully');
        
        $_SESSION['user']['name'] = $name;
        if (isset($phone)) $_SESSION['user']['phone'] = $phone;
        if (isset($bio)) $_SESSION['user']['bio'] = $bio;
        
        // Profile update notification
        addAdvancedNotification(
            $user_id,
            t('notif_profile_update_title', 'Profile Updated'),
            t('notif_profile_update_body', 'Your profile information has been successfully updated'),
            'success',
            $user_id,
            'profile_update'
        );
    } else {
        $error = t('error_profile_update', 'Error updating profile');
    }
}

// Update avatar (legacy method - for compatibility)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_avatar'])) {
    $avatar_url = $_POST['avatar_url'];
    if (!empty($avatar_url)) {
        $stmt = $pdo->prepare("UPDATE users SET avatar = ? WHERE id = ?");
        if ($stmt->execute([$avatar_url, $user_id])) {
            $success = t('success_avatar_update', 'Avatar updated successfully');
            $_SESSION['user']['avatar'] = $avatar_url;
        } else {
            $error = t('error_avatar_update', 'Error updating avatar');
        }
    }
}

// Mark notification as read
if (isset($_GET['read_notification'])) {
    $notification_id = $_GET['read_notification'];
    if (markNotificationAsRead($notification_id, $user_id)) {
        header("Location: profile.php");
        exit;
    }
}

// Mark all notifications as read
if (isset($_GET['mark_all_read'])) {
    if (markAllNotificationsAsRead($user_id)) {
        header("Location: profile.php");
        exit;
    }
}

// Check and award new achievements
checkAndAwardAchievements($user_id);
?>

<!DOCTYPE html>
<html lang="<?= $lang === 'en' ? 'en' : 'ar' ?>" dir="<?= $lang === 'en' ? 'ltr' : 'rtl' ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= t('my_profile', 'My Profile') ?> - <?= t('title', 'Khayrat Platform') ?></title>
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

        .profile-header {
            background: var(--card-bg);
            border-radius: 20px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: 0 10px 30px var(--shadow-color);
            display: flex;
            align-items: center;
            gap: 2rem;
            border: 1px solid var(--border-color);
            position: relative;
        }

        .avatar-section {
            text-align: center;
            position: relative;
        }

        .avatar {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 3rem;
            margin-bottom: 1rem;
            border: 4px solid var(--primary-color);
            cursor: pointer;
            transition: all 0.3s ease;
            overflow: hidden;
        }

        .avatar:hover {
            transform: scale(1.05);
            border-color: var(--secondary-color);
        }

        .avatar img {
            width: 100%;
            height: 100%;
            border-radius: 50%;
            object-fit: cover;
        }

        .user-info {
            flex: 1;
        }

        .user-info h2 {
            color: var(--primary-color);
            margin-bottom: 0.5rem;
            font-size: 2rem;
        }

        .user-info p {
            color: var(--text-secondary);
            margin-bottom: 1rem;
            line-height: 1.6;
        }

        .user-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 1rem;
            margin-top: 1rem;
        }

        .stat-card {
            background: var(--surface-color);
            padding: 1rem;
            border-radius: 10px;
            text-align: center;
            border: 1px solid var(--border-color);
            transition: all 0.3s;
        }

        .stat-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px var(--shadow-color);
        }

        .stat-number {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--primary-color);
            margin-bottom: 0.5rem;
        }

        .stat-label {
            color: var(--text-secondary);
            font-size: 0.9rem;
        }

        .rank-badge {
            position: absolute;
            top: 1rem;
            left: 1rem;
            background: linear-gradient(135deg, #ffd700, #ffed4e);
            color: #333;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-weight: 600;
            font-size: 0.9rem;
        }

        /* Content Grid */
        .content-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 2rem;
        }

        .section {
            background: var(--card-bg);
            border-radius: 15px;
            padding: 1.5rem;
            box-shadow: 0 5px 15px var(--shadow-color);
            border: 1px solid var(--border-color);
        }

        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid var(--border-color);
        }

        .section-header h3 {
            color: var(--primary-color);
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        /* Forms */
        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
            color: var(--text-primary);
        }

        .form-input, .form-textarea {
            width: 100%;
            padding: 1rem;
            border: 2px solid var(--border-color);
            border-radius: 10px;
            font-size: 1rem;
            transition: all 0.3s;
            background: var(--input-bg);
            color: var(--input-text);
        }

        .form-input:focus, .form-textarea:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(40, 167, 69, 0.1);
        }

        .form-textarea {
            resize: vertical;
            min-height: 100px;
            font-family: inherit;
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

        .btn-danger {
            background: linear-gradient(135deg, #dc3545, #e74c3c);
            color: white;
        }

        .btn-danger:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(220, 53, 69, 0.4);
        }

        .btn-secondary {
            background: var(--surface-color);
            color: var(--text-primary);
            border: 1px solid var(--border-color);
        }

        .btn-secondary:hover {
            background: var(--background-color);
        }

        .btn-sm {
            padding: 0.5rem 1rem;
            font-size: 0.9rem;
        }

        /* Donations List */
        .donations-list {
            list-style: none;
        }

        .donation-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1rem;
            border-bottom: 1px solid var(--border-color);
            transition: background 0.3s;
        }

        .donation-item:hover {
            background: var(--background-color);
            border-radius: 8px;
        }

        .donation-item:last-child {
            border-bottom: none;
        }

        .donation-info h4 {
            color: var(--text-primary);
            margin-bottom: 0.25rem;
        }

        .margintop10{
            margin-top: 10px;
        }
        .donation-info p {
            color: var(--text-secondary);
            font-size: 0.9rem;
        }

        .donation-amount {
            font-weight: 700;
            color: var(--primary-color);
        }

        .donation-status {
            padding: 0.3rem 0.8rem;
            border-radius: 15px;
            font-size: 0.8rem;
            font-weight: 500;
        }

        .status-confirmed { background: #d4edda; color: #155724; }
        .status-refunded { background: #f8d7da; color: #721c24; }

        /* Notifications */
        .notifications-list {
            list-style: none;
        }

        .notification-item {
            padding: 1rem;
            border-bottom: 1px solid var(--border-color);
            transition: background 0.3s;
            border-right: 4px solid;
        }

        .notification-item:hover {
            background: var(--background-color);
            border-radius: 8px;
        }

        .notification-item:last-child {
            border-bottom: none;
        }

        .notification-item.unread {
            background: var(--surface-color);
            border-right-color: var(--primary-color);
        }

        .notification-item.read {
            border-right-color: transparent;
        }

        .notification-type-info { border-right-color: #17a2b8; }
        .notification-type-success { border-right-color: #28a745; }
        .notification-type-warning { border-right-color: #ffc107; }
        .notification-type-danger { border-right-color: #dc3545; }

        .notification-content h4 {
            color: var(--text-primary);
            margin-bottom: 0.25rem;
        }

        .notification-content p {
            color: var(--text-secondary);
            font-size: 0.9rem;
            margin-bottom: 0.5rem;
        }

        .notification-time {
            font-size: 0.8rem;
            color: var(--text-muted);
        }

        .mark-read {
            color: var(--primary-color);
            text-decoration: none;
            font-size: 0.8rem;
        }

        /* Badges & Achievements */
        .achievements-section {
            margin-top: 2rem;
        }

        .achievements-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(120px, 1fr));
            gap: 1rem;
            margin-top: 1rem;
        }

        .achievement {
            text-align: center;
            padding: 1rem;
            background: var(--surface-color);
            border-radius: 10px;
            border: 1px solid var(--border-color);
            transition: all 0.3s;
            position: relative;
        }

        .achievement:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px var(--shadow-color);
        }

        .achievement-icon {
            font-size: 2rem;
            margin-bottom: 0.5rem;
        }

        .achievement-name {
            font-size: 0.8rem;
            color: var(--text-secondary);
            margin-bottom: 0.25rem;
        }

        .achievement-points {
            background: var(--primary-color);
            color: white;
            padding: 0.2rem 0.5rem;
            border-radius: 10px;
            font-size: 0.7rem;
            font-weight: 600;
        }

        .achievement.unlocked {
            border-color: var(--primary-color);
        }

        .achievement.unlocked .achievement-icon {
            filter: none;
        }

        .achievement.locked {
            opacity: 0.5;
        }

        .achievement.locked .achievement-icon {
            filter: grayscale(100%);
        }

        /* Quick Actions */
        .quick-actions {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }

        .action-btn {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 1rem;
            background: var(--surface-color);
            border: 0.5px solid var(--border-color);
            border-radius: 10px;
            text-decoration: none;
            color: var(--text-primary);
            transition: all 0.3s;
        }

        .action-btn:hover {
            background: var(--background-color);
            transform: translateX(-5px);
        }

        .action-btn i {
            font-size: 1.2rem;
            color: var(--primary-color);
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

        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            backdrop-filter: blur(5px);
            align-items: center;
            justify-content: center;
        }

        .modal-content {
            background: var(--card-bg);
            border-radius: 15px;
            box-shadow: 0 20px 40px var(--shadow-color);
            border: 1px solid var(--border-color);
            animation: modalFadeIn 0.3s ease-out;
            max-width: 500px;
            width: 90%;
        }

        @keyframes modalFadeIn {
            from { opacity: 0; transform: scale(0.9); }
            to { opacity: 1; transform: scale(1); }
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1.5rem;
            border-bottom: 1px solid var(--border-color);
        }

        .modal-header h3 {
            color: var(--primary-color);
            margin: 0;
        }

        .close {
            font-size: 1.5rem;
            cursor: pointer;
            color: var(--text-secondary);
            transition: color 0.3s;
        }

        .close:hover {
            color: var(--text-primary);
        }

        .modal-body {
            padding: 1.5rem;
        }

        /* Upload Area */
        .upload-area {
            border: 2px dashed var(--border-color);
            border-radius: 10px;
            padding: 2rem;
            text-align: center;
            transition: all 0.3s;
            background: var(--surface-color);
            cursor: pointer;
        }

        .upload-area:hover {
            border-color: var(--primary-color);
            background: rgba(40, 167, 69, 0.05);
        }

        .upload-area p {
            margin: 1rem 0;
            color: var(--text-secondary);
        }

        /* Progress Bar */
        .progress-bar {
            width: 100%;
            height: 8px;
            background: var(--border-color);
            border-radius: 4px;
            overflow: hidden;
            margin: 1rem 0;
        }

        .progress {
            height: 100%;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            width: 0%;
            transition: width 0.3s;
            border-radius: 4px;
        }

        .modal-actions {
            display: flex;
            gap: 1rem;
            margin-top: 1rem;
            flex-wrap: wrap;
        }

        .modal-actions .btn {
            flex: 1;
            min-width: 120px;
            justify-content: center;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .profile-header {
                flex-direction: column;
                text-align: center;
            }

            .content-grid {
                grid-template-columns: 1fr;
            }

            .header-container {
                flex-direction: column;
                gap: 1rem;
            }

            .nav-links {
                gap: 1rem;
            }

            .user-stats {
                grid-template-columns: repeat(2, 1fr);
            }

            .achievements-grid {
                grid-template-columns: repeat(3, 1fr);
            }

            .modal-content {
                margin: 1rem;
                max-width: calc(100% - 2rem);
            }

            .modal-actions {
                flex-direction: column;
            }

            .modal-actions .btn {
                width: 100%;
            }
        }

        /* Animations */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .section, .profile-header {
            animation: fadeIn 0.6s ease-out;
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header>
        <div class="header-container">
            <a href="index.php" class="logo">
                <i class="fas fa-hands-helping"></i>
                <h1><?= t('title', 'Khayrat Platform') ?></h1>
            </a>
            <div class="nav-links">
                <a href="index.php">
                    <i class="fas fa-home"></i> <?= t('home', 'Home') ?>
                </a>
                <a href="profile.php" style="color: var(--primary-color);">
                    <i class="fas fa-user"></i> <?= t('profile', 'Profile') ?>
                </a>
                <a href="notifications.php">
                    <i class="fas fa-bell"></i> <?= t('notifications', 'Notifications') ?>
                    <?php if ($unread_notifications_count > 0): ?>
                        <span style="background: var(--primary-color); color: white; padding: 0.2rem 0.5rem; border-radius: 10px; font-size: 0.8rem;">
                            <?= $unread_notifications_count ?>
                        </span>
                    <?php endif; ?>
                </a>
                <a href="leaderboard.php">
                    <i class="fas fa-trophy"></i> <?= t('top_donors', 'Top Donors') ?>
                </a>
                <button id="themeToggle" class="theme-toggle">
                    <i class="fas fa-moon"></i>
                 
                </button>
                <a class="theme-toggle" href="?lang=<?= $lang === 'en' ? 'ar' : 'en' ?>">
                    <i class="fas fa-globe"></i>
                    <span class="theme-text"><?= $lang === 'en' ? t('lang_ar', 'العربية') : t('lang_en', 'English') ?></span>
                </a>
                <a href="logout.php" class="btn" style="background: #dc3545; color: white;">
                    <i class="fas fa-sign-out-alt"></i> <?= t('logout', 'Logout') ?>
                </a>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <div class="container">
        <!-- Profile Header -->
        <div class="profile-header">
            <?php if ($user_rank): ?>
                <div class="rank-badge">
                    <i class="fas fa-crown"></i> <?= t('my_rank', 'My Rank') ?> <?= $user_rank ?>
                </div>
            <?php endif; ?>

            <div class="avatar-section">
                <div class="avatar" id="profileAvatar" onclick="openAvatarModal()">
                    <?php 
                    $avatarPath = $user['avatar'] ?? '';
                    if (!empty($avatarPath)): 
                    ?>
                        <img src="<?= htmlspecialchars($avatarPath) ?>?t=<?= time() ?>" 
                             alt="<?= t('profile', 'Profile') ?> <?= htmlspecialchars($user['name']) ?>" 
                             id="avatarImage"
                             style="width: 100%; height: 100%; border-radius: 50%; object-fit: cover;"
                             onerror="this.style.display='none'; document.getElementById('avatarIcon').style.display='flex';">
                        <i class="fas fa-user" id="avatarIcon" style="display: none;"></i>
                    <?php else: ?>
                        <i class="fas fa-user" id="avatarIcon"></i>
                    <?php endif; ?>
                </div>
                <button type="button" class="btn btn-primary btn-sm" onclick="openAvatarModal()">
                    <i class="fas fa-camera"></i> <?= t('update_avatar_btn', 'Update Profile Picture') ?>
                </button>
            </div>

            <div class="user-info">
                <h2><?= htmlspecialchars($user['name']) ?></h2>
                <p><?= htmlspecialchars($user['bio'] ?? t('default_bio', 'Welcome to Khayrat Platform! Make a difference through your donations.')) ?></p>
                
                <div class="user-stats">
                    <div class="stat-card">
                        <div class="stat-number"><?= $stats['total_donations'] ?? 0 ?></div>
                        <div class="stat-label"><?= t('total_donations_count', 'Total Donations') ?></div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number">$<?= number_format($stats['total_amount'] ?? 0, 2) ?></div>
                        <div class="stat-label"><?= t('total_amount_donated', 'Total Amount Donated') ?></div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number"><?= $stats['confirmed_donations'] ?? 0 ?></div>
                        <div class="stat-label"><?= t('confirmed_donations', 'Confirmed Donations') ?></div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number"><?= count($achievements) ?></div>
                        <div class="stat-label"><?= t('achievements', 'Achievements') ?></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Messages -->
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

        <div class="content-grid">
            <!-- Left Column -->
            <div class="left-column">
                <!-- Edit Profile Form -->
                <div class="section">
                    <div class="section-header">
                        <h3><i class="fas fa-edit"></i> <?= t('edit_profile', 'Edit Profile') ?></h3>
                    </div>
                    <form method="POST">
                        <input type="hidden" name="update_profile" value="1">
                        
                        <div class="form-group">
                            <label class="form-label"><?= t('name_label', 'Full Name') ?></label>
                            <input type="text" name="name" class="form-input" value="<?= htmlspecialchars($user['name']) ?>" required>
                        </div>

                        <div class="form-group">
                            <label class="form-label"><?= t('email', 'Email') ?></label>
                            <input type="email" class="form-input" value="<?= htmlspecialchars($user['email']) ?>" disabled>
                            <small style="color: var(--text-muted);"><?= t('email_cannot_change', 'Email cannot be changed') ?></small>
                        </div>

                        <div class="form-group">
                            <label class="form-label"><?= t('phone_label', 'Phone Number') ?></label>
                            <input type="tel" name="phone" class="form-input" value="<?= htmlspecialchars($user['phone'] ?? '') ?>">
                        </div>

                        <div class="form-group">
                            <label class="form-label"><?= t('bio_label', 'Bio / About Me') ?></label>
                            <textarea name="bio" class="form-textarea" placeholder="<?= t('bio_placeholder', 'Write about yourself and your giving goals...') ?>"><?= htmlspecialchars($user['bio'] ?? '') ?></textarea>
                            <small style="color: var(--text-muted);"><?= t('share_story', 'Share your story with others') ?></small>
                        </div>

                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> <?= t('update_profile_btn', 'Update Profile') ?>
                        </button>
                    </form>
                </div>

                <!-- Recent Donations -->
                <div class="section">
                    <div class="section-header">
                        <h3><i class="fas fa-history"></i> <?= t('last_5_donations', 'Last 5 Donations') ?></h3>
                        <a href="donations_history.php" class="btn btn-secondary btn-sm"><?= t('view_all', 'View All') ?></a>
                    </div>
                    
                    <?php if (empty($recent_donations)): ?>
                        <div style="text-align: center; padding: 2rem; color: var(--text-secondary);">
                            <i class="fas fa-inbox" style="font-size: 3rem; margin-bottom: 1rem; color: var(--text-muted);"></i>
                            <p><?= t('no_donations_found', 'No donations found yet') ?></p>
                            <a href="index.php#campaigns" class="btn btn-primary" style="margin-top: 1rem;">
                                <i class="fas fa-donate"></i> <?= t('donate_now', 'Donate Now') ?>
                            </a>
                        </div>
                    <?php else: ?>
                        <ul class="donations-list">
                            <?php foreach ($recent_donations as $donation): ?>
                                <li class="donation-item">
                                    <div class="donation-info">
                                        <h4><?= htmlspecialchars($donation['campaign_title'] ?? t('deleted_campaign', 'Deleted Campaign')) ?></h4>
                                        <p><?= date('Y-m-d', strtotime($donation['created_at'])) ?></p>
                                    </div>
                                    <div style="text-align: left;">
                                        <div class="donation-amount">$<?= number_format($donation['amount'], 2) ?></div>
                                        <span class="donation-status status-<?= $donation['status'] ?>">
                                            <?= $donation['status'] === 'confirmed' ? t('status_confirmed', 'Confirmed') : t('status_refunded', 'Refunded') ?>
                                        </span>
                                    </div>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Right Column -->
            <div class="right-column">
                <!-- Notifications -->
                <div class="section">
                    <div class="section-header">
                        <h3><i class="fas fa-bell"></i> <?= t('notifications', 'Notifications') ?></h3>
                        <?php if ($unread_notifications_count > 0): ?>
                            <a href="profile.php?mark_all_read=1" class="btn btn-primary btn-sm">
                                <i class="fas fa-check-double"></i> <?= t('mark_all_read_btn', 'Mark All as Read') ?>
                            </a>
                        <?php endif; ?>
                    </div>
                    
                    <?php if (empty($notifications)): ?>
                        <div style="text-align: center; padding: 1rem; color: var(--text-secondary);">
                            <i class="fas fa-bell-slash" style="font-size: 2rem; margin-bottom: 0.5rem; color: var(--text-muted);"></i>
                            <p><?= t('no_notifications', 'No notifications') ?></p>
                        </div>
                    <?php else: ?>
                        <ul class="notifications-list">
                            <?php foreach ($notifications as $notification): ?>
                                <li class="notification-item <?= $notification['is_read'] ? 'read' : 'unread' ?> notification-type-<?= $notification['type'] ?>">
                                    <div class="notification-content">
                                        <h4><?= htmlspecialchars($notification['title']) ?></h4>
                                        <p><?= htmlspecialchars($notification['message']) ?></p>
                                        <div class="notification-time">
                                            <?= formatTimeAgo($notification['created_at']) ?>
                                            <?php if (!$notification['is_read']): ?>
                                                | <a href="profile.php?read_notification=<?= $notification['id'] ?>" class="mark-read"><?= t('mark_read_btn', 'Mark as Read') ?></a>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                        <div style="text-align: center; margin-top: 1rem;">
                            <a href="notifications.php" class="btn btn-secondary btn-sm">
                                <i class="fas fa-list"></i> <?= t('view_all_notifications', 'View All Notifications') ?>
                            </a>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Achievements -->
                <div class="section achievements-section">
                    <div class="section-header">
                        <h3><i class="fas fa-trophy"></i> <?= t('achievements', 'Achievements') ?></h3>
                        <span style="color: var(--text-secondary); font-size: 0.9rem;">
                            <?= count($achievements) ?> <?= t('achievements', 'Achievements') ?>
                        </span>
                    </div>
                    
                    <div class="achievements-grid">
                        <?php
                        $all_achievements = [
                            'first_donation' => ['icon' => '🎯', 'name' => t('achievement_first_donation', 'First Donor'), 'points' => 10],
                            'active_donor' => ['icon' => '🔥', 'name' => t('achievement_active_donor', 'Active Donor'), 'points' => 50],
                            'super_donor' => ['icon' => '🏆', 'name' => t('achievement_super_donor', 'Donation Champion'), 'points' => 100],
                            'generous_donor' => ['icon' => '💎', 'name' => t('achievement_generous_donor', 'Generous Donor'), 'points' => 150],
                            'philanthropist' => ['icon' => '👑', 'name' => t('achievement_philanthropist', 'Great Philanthropist'), 'points' => 500],
                            'diverse_supporter' => ['icon' => '🌈', 'name' => t('achievement_diverse_supporter', 'Diverse Supporter'), 'points' => 75],
                            'big_heart' => ['icon' => '❤️', 'name' => t('achievement_big_heart', 'Big Heart'), 'points' => 200]
                        ];

                        $user_achievement_types = array_column($achievements, 'achievement_type');
                        
                        foreach ($all_achievements as $type => $achievement): 
                            $is_unlocked = in_array($type, $user_achievement_types);
                        ?>
                            <div class="achievement <?= $is_unlocked ? 'unlocked' : 'locked' ?>">
                                <div class="achievement-icon"><?= $achievement['icon'] ?></div>
                                <div class="achievement-name"><?= $achievement['name'] ?></div>
                                <?php if ($is_unlocked): ?>
                                    <div class="achievement-points">+<?= $achievement['points'] ?></div>
                                <?php else: ?>
                                    <div style="height: 20px;"></div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Quick Actions -->
                <div class="section margintop10">
                    <div class="section-header">
                        <h3><i class="fas fa-bolt"></i> <?= t('quick_actions', 'Quick Actions') ?></h3>
                    </div>
                    
                    <div class="quick-actions">
                        <a href="index.php#campaigns" class="action-btn">
                            <i class="fas fa-donate"></i>
                            <span><?= t('donate', 'Donate') ?></span>
                        </a>
                        <a href="payment_methods.php" class="action-btn">
                            <i class="fas fa-credit-card"></i>
                            <span><?= t('manage_payment_methods', 'Manage Payment Methods') ?></span>
                        </a>
                        <a href="leaderboard.php" class="action-btn">
                            <i class="fas fa-trophy"></i>
                            <span><?= t('leaderboard', 'Donors Leaderboard') ?></span>
                        </a>
                        <a href="notifications.php" class="action-btn">
                            <i class="fas fa-bell"></i>
                            <span><?= t('notifications', 'Notifications') ?></span>
                            <?php if ($unread_notifications_count > 0): ?>
                                <span style="margin-right: auto; background: var(--primary-color); color: white; padding: 0.2rem 0.5rem; border-radius: 10px; font-size: 0.8rem;">
                                    <?= $unread_notifications_count ?>
                                </span>
                            <?php endif; ?>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="js/theme.js"></script>
    <script src="js/luxury-animations.js"></script>
    <script>
        // Image upload system
        function openAvatarModal() {
            // Create modal dynamically
            const modalHTML = `
                <div id="avatarModal" class="modal" style="display: flex;">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h3><?= t('upload_avatar', 'Upload Profile Picture') ?></h3>
                            <span class="close" onclick="closeAvatarModal()">&times;</span>
                        </div>
                        <div class="modal-body">
                            <div id="uploadArea" class="upload-area">
                                <i class="fas fa-cloud-upload-alt" style="font-size: 3rem; color: var(--primary-color); margin-bottom: 1rem;"></i>
                                <p><?= t('drag_drop_text', 'Drag and drop an image here or') ?></p>
                                <input type="file" id="avatarInput" accept="image/*" style="display: none;">
                                <button type="button" class="btn btn-primary" onclick="document.getElementById('avatarInput').click()">
                                    <i class="fas fa-folder-open"></i> <?= t('browse', 'Browse') ?>
                                </button>
                            </div>
                            <div id="previewArea" style="display: none; text-align: center; margin: 1rem 0;">
                                <img id="imagePreview" style="max-width: 200px; max-height: 200px; border-radius: 10px; border: 2px solid var(--border-color);">
                            </div>
                            <div id="uploadProgress" style="display: none;">
                                <div class="progress-bar">
                                    <div class="progress"></div>
                                </div>
                                <p style="text-align: center; color: var(--text-secondary);"><?= t('uploading', 'Uploading...') ?></p>
                            </div>
                            <div class="modal-actions">
                                <button type="button" class="btn btn-primary" onclick="uploadAvatar()" id="uploadBtn" style="display: none;">
                                    <i class="fas fa-upload"></i> <?= t('upload_avatar', 'Upload Image') ?>
                                </button>
                                <?php if (!empty($user['avatar'])): ?>
                                <button type="button" class="btn btn-danger" onclick="deleteAvatar()" id="deleteBtn">
                                    <i class="fas fa-trash"></i> <?= t('delete_avatar', 'Delete Image') ?>
                                </button>
                                <?php endif; ?>
                                <button type="button" class="btn btn-secondary" onclick="closeAvatarModal()">
                                    <i class="fas fa-times"></i> <?= t('cancel', 'Cancel') ?>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            `;
            
            document.body.insertAdjacentHTML('beforeend', modalHTML);
            
            // Set up event listeners
            setupUploadEvents();
        }

        function setupUploadEvents() {
            const uploadArea = document.getElementById('uploadArea');
            const avatarInput = document.getElementById('avatarInput');
            
            // When file is selected
            avatarInput.addEventListener('change', function(e) {
                if (this.files && this.files[0]) {
                    previewImage(this.files[0]);
                }
            });
            
            // Drag and drop
            uploadArea.addEventListener('dragover', function(e) {
                e.preventDefault();
                this.style.borderColor = 'var(--primary-color)';
                this.style.backgroundColor = 'rgba(40, 167, 69, 0.1)';
            });
            
            uploadArea.addEventListener('dragleave', function(e) {
                e.preventDefault();
                this.style.borderColor = 'var(--border-color)';
                this.style.backgroundColor = 'var(--surface-color)';
            });
            
            uploadArea.addEventListener('drop', function(e) {
                e.preventDefault();
                this.style.borderColor = 'var(--border-color)';
                this.style.backgroundColor = 'var(--surface-color)';
                
                if (e.dataTransfer.files && e.dataTransfer.files[0]) {
                    avatarInput.files = e.dataTransfer.files;
                    previewImage(e.dataTransfer.files[0]);
                }
            });
        }

        function previewImage(file) {
            // Check file type
            if (!file.type.match('image.*')) {
                alert('<?= t('image_only', 'Please select an image file only') ?>');
                return;
            }
            
            // Check file size
            if (file.size > 5 * 1024 * 1024) {
                alert('<?= t('file_too_large', 'File size is too large. Maximum 5MB') ?>');
                return;
            }
            
            const reader = new FileReader();
            reader.onload = function(e) {
                document.getElementById('previewArea').style.display = 'block';
                document.getElementById('imagePreview').src = e.target.result;
                document.getElementById('uploadBtn').style.display = 'block';
                document.getElementById('uploadArea').style.display = 'none';
            };
            reader.readAsDataURL(file);
        }

        function uploadAvatar() {
            const fileInput = document.getElementById('avatarInput');
            if (!fileInput.files[0]) {
                alert('<?= t('select_image_first', 'Please select an image first') ?>');
                return;
            }
            
            const formData = new FormData();
            formData.append('avatar_file', fileInput.files[0]);
            
            // Show progress bar
            document.getElementById('uploadProgress').style.display = 'block';
            document.getElementById('uploadBtn').style.display = 'none';
            document.getElementById('deleteBtn').style.display = 'none';
            
            // Upload image
            fetch('update_avatar.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Update image in UI
                    const avatarElement = document.getElementById('avatarImage');
                    const avatarIcon = document.getElementById('avatarIcon');
                    
                    if (avatarElement) {
                        avatarElement.src = data.avatar_url + '?t=' + new Date().getTime();
                        avatarElement.style.display = 'block';
                        if (avatarIcon) avatarIcon.style.display = 'none';
                    } else {
                        // If no previous image existed
                        const avatarDiv = document.getElementById('profileAvatar');
                        avatarDiv.innerHTML = `<img src="${data.avatar_url}?t=${new Date().getTime()}" alt="<?= t('profile_picture', 'Profile Picture') ?>" id="avatarImage" style="width: 100%; height: 100%; border-radius: 50%; object-fit: cover;"><i class="fas fa-user" id="avatarIcon" style="display: none;"></i>`;
                    }
                    
                    // Show success message
                    showMessage('<?= t('avatar_updated', 'Image updated successfully') ?>', 'success');
                    closeAvatarModal();
                } else {
                    throw new Error(data.message);
                }
            })
            .catch(error => {
                showMessage('<?= t('error', 'Error') ?>: ' + error.message, 'error');
                document.getElementById('uploadProgress').style.display = 'none';
                document.getElementById('uploadBtn').style.display = 'block';
                document.getElementById('deleteBtn').style.display = 'block';
            });
        }

        function deleteAvatar() {
            if (!confirm('<?= t('confirm_delete_avatar', 'Are you sure you want to delete your profile picture?') ?>')) {
                return;
            }
            
            const formData = new FormData();
            formData.append('delete_avatar', '1');
            
            fetch('update_avatar.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Reset image in UI
                    const avatarDiv = document.getElementById('profileAvatar');
                    avatarDiv.innerHTML = '<i class="fas fa-user" id="avatarIcon"></i>';
                    
                    // Hide delete button
                    document.getElementById('deleteBtn').style.display = 'none';
                    
                    // Show success message
                    showMessage('<?= t('avatar_deleted', 'Image deleted successfully') ?>', 'success');
                    closeAvatarModal();
                } else {
                    throw new Error(data.message);
                }
            })
            .catch(error => {
                showMessage('<?= t('error', 'Error') ?>: ' + error.message, 'error');
            });
        }

        function closeAvatarModal() {
            const modal = document.getElementById('avatarModal');
            if (modal) {
                modal.remove();
            }
        }

        function showMessage(message, type) {
            // Create temporary message
            const messageDiv = document.createElement('div');
            messageDiv.className = `alert alert-${type}`;
            messageDiv.style.cssText = `
                position: fixed;
                top: 20px;
                right: 20px;
                z-index: 10000;
                min-width: 300px;
                animation: fadeIn 0.3s ease-out;
            `;
            messageDiv.innerHTML = `
                <i class="fas fa-${type === 'success' ? 'check-circle' : 'exclamation-circle'}"></i>
                ${message}
            `;
            
            document.body.appendChild(messageDiv);
            
            // Remove message after 5 seconds
            setTimeout(() => {
                if (messageDiv.parentNode) {
                    messageDiv.parentNode.removeChild(messageDiv);
                }
            }, 5000);
        }

        // Auto-resize textarea
        const textarea = document.querySelector('textarea');
        if (textarea) {
            textarea.addEventListener('input', function() {
                this.style.height = 'auto';
                this.style.height = (this.scrollHeight) + 'px';
            });
            
            // Initialize height
            textarea.style.height = 'auto';
            textarea.style.height = (textarea.scrollHeight) + 'px';
        }

        // Add animations
        document.addEventListener('DOMContentLoaded', function() {
            const elements = document.querySelectorAll('.section, .profile-header');
            elements.forEach((element, index) => {
                element.style.opacity = '0';
                element.style.transform = 'translateY(20px)';
                element.style.transition = 'opacity 0.6s, transform 0.6s';
                
                setTimeout(() => {
                    element.style.opacity = '1';
                    element.style.transform = 'translateY(0)';
                }, index * 100);
            });

            // Animate achievements
            const achievements = document.querySelectorAll('.achievement');
            achievements.forEach((achievement, index) => {
                achievement.style.opacity = '0';
                achievement.style.transform = 'scale(0.8)';
                achievement.style.transition = 'opacity 0.5s, transform 0.5s';
                
                setTimeout(() => {
                    achievement.style.opacity = '1';
                    achievement.style.transform = 'scale(1)';
                }, 800 + (index * 100));
            });
        });
    </script>
</body>
</html>