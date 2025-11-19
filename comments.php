<?php
// comments.php - نظام التعليقات على الحملات
session_start();
require 'db.php';
require 'functions.php';
require 'languages.php';

// التحقق من تسجيل الدخول
if (!isset($_SESSION['user'])) {
    header("Location: login1.php");
    exit;
}

$user_id = $_SESSION['user']['id'];
$success = '';
$error = '';
// Enable debug output when ?debug=1 is present (local dev only)
$debug = isset($_GET['debug']) && $_GET['debug'] == '1';

// الحصول على معرف الحملة والتحقق منه
$campaign_id = isset($_GET['campaign_id']) ? intval($_GET['campaign_id']) : 0;
if (!$campaign_id) {
    header("Location: index.php");
    exit;
}

// جلب بيانات الحملة
$stmt = $pdo->prepare("SELECT * FROM campaigns WHERE id = ?");
$stmt->execute([$campaign_id]);
$campaign = $stmt->fetch();

if (!$campaign) {
    header("Location: index.php");
    exit;
}

// معالجة إضافة تعليق جديد
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_comment'])) {
    $comment = trim($_POST['comment']);
    $parent_id = isset($_POST['parent_id']) ? intval($_POST['parent_id']) : null;
    
    if (empty($comment)) {
        $error = $tls['empty_comment'] ?? 'يرجى كتابة تعليق';
    } elseif (strlen($comment) < 2) {
        $error = $tls['short_comment'] ?? 'التعليق قصير جداً';
    } elseif (strlen($comment) > 1000) {
        $error = $tls['long_comment'] ?? 'التعليق طويل جداً';
    } else {
        if (addCampaignComment($campaign_id, $user_id, $comment, $parent_id)) {
            $success = $parent_id ? 
                ($tls['reply_added'] ?? 'تم إضافة الرد بنجاح') : 
                ($tls['comment_added'] ?? 'تم إضافة التعليق بنجاح');
            
            // إعادة توجيه لمنع إعادة الإرسال
            header("Location: comments.php?campaign_id=$campaign_id&success=1");
            exit;
        } else {
            $error = $tls['comment_error'] ?? 'حدث خطأ في إضافة التعليق';
            if ($debug && isset($last_db_error) && $last_db_error) {
                $error .= " - DEBUG: " . htmlspecialchars($last_db_error);
            }
        }
    }
}

// إعجاب أو إلغاء إعجاب تعليق
if (isset($_GET['like_comment'])) {
    $comment_id = intval($_GET['like_comment']);
    
    if (hasUserLikedComment($comment_id, $user_id)) {
        unlikeComment($comment_id, $user_id);
    } else {
        likeComment($comment_id, $user_id);
    }
    
    header("Location: comments.php?campaign_id=$campaign_id");
    exit;
}

// حذف تعليق
if (isset($_GET['delete_comment'])) {
    $comment_id = intval($_GET['delete_comment']);
    
    if (deleteComment($comment_id, $user_id)) {
        $success = $tls['comment_deleted'] ?? 'تم حذف التعليق بنجاح';
        header("Location: comments.php?campaign_id=$campaign_id&success=deleted");
        exit;
    } else {
        $error = $tls['cannot_delete'] ?? 'لا يمكن حذف هذا التعليق';
    }
}

// الحصول على التعليقات
$comments = getCampaignComments($campaign_id);
$comments_count = count($comments);
// If debug requested, collect DB debug info
if ($debug) {
    echo "<div style='background:#fff3cd;color:#856404;padding:10px;border-radius:6px;margin:10px;'>";
    echo "<strong>DEBUG</strong>: comments fetched: ";
    echo "<pre>" . htmlspecialchars(print_r($comments, true)) . "</pre>";
    global $last_db_error;
    if (!empty($last_db_error)) {
        echo "<div style='color:#721c24'><strong>DB ERROR:</strong> " . htmlspecialchars($last_db_error) . "</div>";
    }
    echo "</div>";
}

// إعداد اللغة والاتجاه
$current_language = $lang === 'en' ? 'en' : 'ar';
$dir = $current_language === 'ar' ? 'rtl' : 'ltr';
?>

<!DOCTYPE html>
<html lang="<?= $current_language ?>" dir="<?= $dir ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $tls['title'] ?? 'التعليقات' ?> - <?= htmlspecialchars($campaign['title']) ?> - <?= $tls['platform_name'] ?? 'منصة التبرعات' ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@300;400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/theme.css">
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
            gap: 1rem;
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

        /* Language Switcher */
        .language-switcher {
            display: flex;
            align-items: center;
        }

        .lang-btn {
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
            text-decoration: none;
            min-width: 120px;
            justify-content: center;
        }

        .lang-btn:hover {
            background: var(--primary-color);
            color: white;
            transform: translateY(-2px);
        }

        /* Main Content */
        .container {
            max-width: 800px;
            margin: 2rem auto;
            padding: 0 20px;
        }

        .campaign-header {
            background: var(--card-bg);
            border-radius: 15px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: 0 10px 30px var(--shadow-color);
            border: 1px solid var(--border-color);
            text-align: center;
        }

        .campaign-header h2 {
            color: var(--primary-color);
            margin-bottom: 1rem;
            font-size: 1.8rem;
        }

        .campaign-header p {
            color: var(--text-secondary);
            line-height: 1.6;
        }

        /* Comments Section */
        .comments-section {
            background: var(--card-bg);
            border-radius: 15px;
            padding: 2rem;
            box-shadow: 0 10px 30px var(--shadow-color);
            border: 1px solid var(--border-color);
            margin-bottom: 2rem;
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

        .comments-count {
            background: var(--primary-color);
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-weight: 600;
        }

        /* Comment Form */
        .comment-form {
            background: var(--surface-color);
            border-radius: 10px;
            padding: 1.5rem;
            margin-bottom: 2rem;
            border: 1px solid var(--border-color);
        }

        .form-group {
            margin-bottom: 1rem;
        }

        .form-label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
            color: var(--text-primary);
        }

        .form-textarea {
            width: 100%;
            padding: 1rem;
            border: 2px solid var(--border-color);
            border-radius: 10px;
            font-size: 1rem;
            transition: all 0.3s;
            background: var(--input-bg);
            color: var(--input-text);
            resize: vertical;
            min-height: 100px;
            font-family: inherit;
        }

        .form-textarea:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(40, 167, 69, 0.1);
        }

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

        .btn-sm {
            padding: 0.4rem 0.8rem;
            font-size: 0.8rem;
        }

        /* Comments List */
        .comments-list {
            list-style: none;
        }

        .comment-item {
            background: var(--surface-color);
            border-radius: 10px;
            padding: 1.5rem;
            margin-bottom: 1rem;
            border: 1px solid var(--border-color);
            transition: all 0.3s;
        }

        .comment-item:hover {
            box-shadow: 0 5px 15px var(--shadow-color);
        }

        .comment-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 1rem;
        }

        .comment-user {
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            overflow: hidden;
        }

        .user-avatar img {
            width: 100%;
            height: 100%;
            border-radius: 50%;
            object-fit: cover;
        }

        .user-info h4 {
            color: var(--text-primary);
            margin-bottom: 0.25rem;
        }

        .comment-time {
            color: var(--text-muted);
            font-size: 0.8rem;
        }

        .comment-actions {
            display: flex;
            gap: 0.5rem;
        }

        .comment-content {
            color: var(--text-primary);
            line-height: 1.6;
            margin-bottom: 1rem;
            white-space: pre-wrap;
        }

        .comment-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-top: 1rem;
            border-top: 1px solid var(--border-color);
        }

        .comment-likes {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            color: var(--text-secondary);
        }

        .like-btn {
            background: none;
            border: none;
            color: var(--text-secondary);
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            gap: 0.25rem;
            padding: 0.25rem 0.5rem;
            border-radius: 5px;
        }

        .like-btn:hover {
            color: var(--primary-color);
            background: var(--surface-color);
        }

        .like-btn.liked {
            color: #dc3545;
        }

        .reply-btn {
            background: none;
            border: none;
            color: var(--text-secondary);
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            gap: 0.25rem;
            padding: 0.25rem 0.5rem;
            border-radius: 5px;
        }

        .reply-btn:hover {
            color: var(--primary-color);
            background: var(--surface-color);
        }

        /* Reply Form */
        .reply-form {
            background: var(--background-color);
            border-radius: 8px;
            padding: 1rem;
            margin-top: 1rem;
            border: 1px solid var(--border-color);
            display: none;
        }

        .reply-form.active {
            display: block;
        }

        /* Replies List */
        .replies-list {
            margin-top: 1rem;
            padding-right: 2rem;
            border-right: 2px solid var(--border-color);
        }

        .reply-item {
            background: var(--background-color);
            border-radius: 8px;
            padding: 1rem;
            margin-bottom: 0.75rem;
            border: 1px solid var(--border-color);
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

        /* Notification Badge */
        .notification-badge {
            background: #dc3545;
            color: white;
            border-radius: 50%;
            width: 20px;
            height: 20px;
            font-size: 0.7rem;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 5px;
        }

        @media (max-width: 768px) {
            .container {
                padding: 0 1rem;
            }

            .header-container {
                flex-direction: column;
                gap: 1rem;
            }

            .nav-links {
                gap: 0.5rem;
                flex-wrap: wrap;
                justify-content: center;
            }

            .comment-header {
                flex-direction: column;
                gap: 1rem;
                align-items: flex-start;
            }

            .comment-actions {
                align-self: flex-end;
            }

            .replies-list {
                padding-right: 1rem;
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
                <h1><?= $tls['platform_name'] ?? 'منصة التبرعات' ?></h1>
            </a>
            <div class="nav-links">
                <a href="index.php">
                    <i class="fas fa-home"></i> <?= $tls['home'] ?? 'الرئيسية' ?>
                </a>
                <a href="profile.php">
                    <i class="fas fa-user"></i> <?= $tls['profile'] ?? 'الملف الشخصي' ?>
                </a>
                <a href="notifications.php">
                    <i class="fas fa-bell"></i> <?= $tls['notifications'] ?? 'الإشعارات' ?>
                    <?php
                    $unread_count = getUnreadNotificationsCount($user_id);
                    if ($unread_count > 0): ?>
                        <span class="notification-badge"><?= $unread_count ?></span>
                    <?php endif; ?>
                </a>
                
                <!-- Language Switcher -->
                <div class="language-switcher">
                    <?php if ($current_language == 'ar'): ?>
                        <a href="comments.php?campaign_id=<?= $campaign_id ?>&lang=en" class="lang-btn">
                            <i class="fas fa-language"></i> <?= $tls['lang_en'] ?? 'English' ?>
                        </a>
                    <?php else: ?>
                        <a href="comments.php?campaign_id=<?= $campaign_id ?>&lang=ar" class="lang-btn">
                            <i class="fas fa-language"></i> <?= $tls['lang_ar'] ?? 'العربية' ?>
                        </a>
                    <?php endif; ?>
                </div>

                <button id="themeToggle" class="theme-toggle">
                    <i class="fas fa-moon"></i>
                </button>
                <a href="logout.php" class="btn" style="background: #dc3545; color: white;">
                    <i class="fas fa-sign-out-alt"></i> <?= $tls['logout'] ?? 'تسجيل الخروج' ?>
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

        <!-- Campaign Header -->
        <div class="campaign-header">
            <h2><?= htmlspecialchars($campaign['title']) ?></h2>
            <p><?= htmlspecialchars($campaign['description']) ?></p>
            <div style="margin-top: 1rem;">
                <a href="donate.php?id=<?= $campaign_id ?>" class="btn btn-primary">
                    <i class="fas fa-donate"></i> <?= $tls['donate_now'] ?? 'تبرع الآن' ?>
                </a>
            </div>
        </div>

        <!-- Comments Section -->
        <div class="comments-section">
            <div class="section-header">
                <h3><i class="fas fa-comments"></i> <?= $tls['comments_discussions'] ?? 'التعليقات والمناقشات' ?></h3>
                <span class="comments-count"><?= $comments_count ?> <?= $tls['comment'] ?? 'تعليق' ?></span>
            </div>

            <!-- Add Comment Form -->
            <div class="comment-form">
                <form method="POST" id="commentForm">
                    <div class="form-group">
                        <label class="form-label" for="comment">
                            <i class="fas fa-edit"></i> <?= $tls['write_comment'] ?? 'اكتب تعليقك' ?>
                        </label>
                        <textarea 
                            name="comment" 
                            id="comment" 
                            class="form-textarea" 
                            placeholder="<?= $tls['comment_placeholder'] ?? 'شارك برأيك أو اسأل سؤالاً...' ?>" 
                            required
                            maxlength="1000"
                        ></textarea>
                        <div style="display: flex; justify-content: space-between; margin-top: 0.5rem;">
                            <small style="color: var(--text-muted);">
                                <?= $tls['comment_rules'] ?? 'التعليق يجب أن يكون بين 2 و 1000 حرف' ?>
                            </small>
                            <small id="charCount" style="color: var(--text-muted);">0/1000</small>
                        </div>
                    </div>
                    <input type="hidden" name="parent_id" id="parent_id" value="">
                    <button type="submit" name="add_comment" class="btn btn-primary">
                        <i class="fas fa-paper-plane"></i> <?= $tls['post_comment'] ?? 'نشر التعليق' ?>
                    </button>
                    <button type="button" id="cancelReply" class="btn btn-outline" style="display: none;">
                        <i class="fas fa-times"></i> <?= $tls['cancel_reply'] ?? 'إلغاء الرد' ?>
                    </button>
                </form>
            </div>

            <!-- Comments List -->
            <?php if (empty($comments)): ?>
                <div class="empty-state">
                    <i class="fas fa-comments"></i>
                    <h3><?= $tls['no_comments'] ?? 'لا توجد تعليقات' ?></h3>
                    <p><?= $tls['be_first'] ?? 'كن أول من يعلق' ?></p>
                </div>
            <?php else: ?>
                <div class="comments-list">
                    <?php foreach ($comments as $comment): ?>
                        <div class="comment-item" id="comment-<?= $comment['id'] ?>">
                            <div class="comment-header">
                                <div class="comment-user">
                                    <div class="user-avatar">
                                        <?php if (!empty($comment['user_avatar'])): ?>
                                            <img src="<?= htmlspecialchars($comment['user_avatar']) ?>" alt="<?= htmlspecialchars($comment['user_name']) ?>">
                                        <?php else: ?>
                                            <i class="fas fa-user"></i>
                                        <?php endif; ?>
                                    </div>
                                    <div class="user-info">
                                        <h4><?= htmlspecialchars($comment['user_name']) ?></h4>
                                        <div class="comment-time">
                                            <?= formatTimeAgo($comment['created_at']) ?>
                                        </div>
                                    </div>
                                </div>
                                <div class="comment-actions">
                                    <?php if ($comment['user_id'] == $user_id): ?>
                                        <a href="comments.php?campaign_id=<?= $campaign_id ?>&delete_comment=<?= $comment['id'] ?>" 
                                           class="btn btn-outline btn-sm"
                                           onclick="return confirm('<?= $tls['confirm_delete'] ?? 'هل أنت متأكد من الحذف؟' ?>')">
                                            <i class="fas fa-trash"></i> <?= $tls['delete'] ?? 'حذف' ?>
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <div class="comment-content">
                                <?= htmlspecialchars($comment['comment']) ?>
                            </div>
                            
                            <div class="comment-footer">
                                <div class="comment-likes">
                                    <button class="like-btn <?= hasUserLikedComment($comment['id'], $user_id) ? 'liked' : '' ?>" 
                                            onclick="likeComment(<?= $comment['id'] ?>)">
                                        <i class="fas fa-heart"></i>
                                        <span><?= $comment['likes_count'] ?></span>
                                    </button>
                                    <button class="reply-btn" onclick="showReplyForm(<?= $comment['id'] ?>)">
                                        <i class="fas fa-reply"></i>
                                        <?= $tls['reply'] ?? 'رد' ?>
                                    </button>
                                </div>
                                <?php if ($comment['replies_count'] > 0): ?>
                                    <div style="color: var(--text-muted); font-size: 0.9rem;">
                                        <i class="fas fa-comments"></i>
                                        <?= $comment['replies_count'] ?> <?= $tls['replies'] ?? 'رد' ?>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <!-- Reply Form -->
                            <div class="reply-form" id="reply-form-<?= $comment['id'] ?>">
                                <form method="POST">
                                    <div class="form-group">
                                        <textarea 
                                            name="comment" 
                                            class="form-textarea" 
                                            placeholder="<?= $tls['reply_placeholder'] ?? 'اكتب ردك...' ?>" 
                                            required
                                            maxlength="500"
                                            style="min-height: 80px;"
                                        ></textarea>
                                        <small style="color: var(--text-muted); display: block; margin-top: 0.5rem;">
                                            <?= $tls['replying_to'] ?? 'الرد على' ?> <?= htmlspecialchars($comment['user_name']) ?>
                                        </small>
                                    </div>
                                    <input type="hidden" name="parent_id" value="<?= $comment['id'] ?>">
                                    <button type="submit" name="add_comment" class="btn btn-primary btn-sm">
                                        <i class="fas fa-paper-plane"></i> <?= $tls['post_reply'] ?? 'نشر الرد' ?>
                                    </button>
                                    <button type="button" class="btn btn-outline btn-sm" onclick="hideReplyForm(<?= $comment['id'] ?>)">
                                        <i class="fas fa-times"></i> <?= $tls['cancel'] ?? 'إلغاء' ?>
                                    </button>
                                </form>
                            </div>

                            <!-- Replies List -->
                            <?php if ($comment['replies_count'] > 0): ?>
                                <?php
                                // الحصول على الردود لهذا التعليق
                                $replies = getCampaignComments($campaign_id, $comment['id']);
                                if (!empty($replies)):
                                ?>
                                    <div class="replies-list">
                                        <?php foreach ($replies as $reply): ?>
                                            <div class="reply-item">
                                                <div class="comment-header">
                                                    <div class="comment-user">
                                                        <div class="user-avatar" style="width: 30px; height: 30px; font-size: 0.8rem;">
                                                            <?php if (!empty($reply['user_avatar'])): ?>
                                                                <img src="<?= htmlspecialchars($reply['user_avatar']) ?>" alt="<?= htmlspecialchars($reply['user_name']) ?>">
                                                            <?php else: ?>
                                                                <i class="fas fa-user"></i>
                                                            <?php endif; ?>
                                                        </div>
                                                        <div class="user-info">
                                                            <h4 style="font-size: 0.9rem;"><?= htmlspecialchars($reply['user_name']) ?></h4>
                                                            <div class="comment-time" style="font-size: 0.7rem;">
                                                                <?= formatTimeAgo($reply['created_at']) ?>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <?php if ($reply['user_id'] == $user_id): ?>
                                                        <a href="comments.php?campaign_id=<?= $campaign_id ?>&delete_comment=<?= $reply['id'] ?>" 
                                                           class="btn btn-outline btn-sm"
                                                           style="padding: 0.2rem 0.4rem; font-size: 0.7rem;"
                                                           onclick="return confirm('<?= $tls['confirm_delete_reply'] ?? 'هل أنت متأكد من حذف الرد؟' ?>')">
                                                            <i class="fas fa-trash"></i> <?= $tls['delete'] ?? 'حذف' ?>
                                                        </a>
                                                    <?php endif; ?>
                                                </div>
                                                <div class="comment-content" style="font-size: 0.9rem;">
                                                    <?= htmlspecialchars($reply['comment']) ?>
                                                </div>
                                                <div class="comment-footer" style="padding-top: 0.5rem;">
                                                    <div class="comment-likes">
                                                        <button class="like-btn <?= hasUserLikedComment($reply['id'], $user_id) ? 'liked' : '' ?>" 
                                                                onclick="likeComment(<?= $reply['id'] ?>)" 
                                                                style="font-size: 0.8rem; padding: 0.2rem 0.4rem;">
                                                            <i class="fas fa-heart"></i>
                                                            <span><?= $reply['likes_count'] ?></span>
                                                        </button>
                                                    </div>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script src="js/theme.js"></script>
    <script src="js/luxury-animations.js"></script>
    <script>
        // Character counter for comment textarea
        const commentTextarea = document.getElementById('comment');
        const charCount = document.getElementById('charCount');
        
        commentTextarea.addEventListener('input', function() {
            const length = this.value.length;
            charCount.textContent = `${length}/1000`;
            
            if (length > 1000) {
                charCount.style.color = '#dc3545';
            } else if (length > 800) {
                charCount.style.color = '#ffc107';
            } else {
                charCount.style.color = 'var(--text-muted)';
            }
        });

        // Like comment function
        function likeComment(commentId) {
            window.location.href = `comments.php?campaign_id=<?= $campaign_id ?>&like_comment=${commentId}`;
        }

        // Reply form functions
        function showReplyForm(commentId) {
            // Hide all reply forms first
            document.querySelectorAll('.reply-form').forEach(form => {
                form.classList.remove('active');
            });
            
            // Show the selected reply form
            const replyForm = document.getElementById(`reply-form-${commentId}`);
            replyForm.classList.add('active');
            
            // Scroll to the form
            replyForm.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }

        function hideReplyForm(commentId) {
            const replyForm = document.getElementById(`reply-form-${commentId}`);
            replyForm.classList.remove('active');
        }

        // Add animations
        document.addEventListener('DOMContentLoaded', function() {
            const commentItems = document.querySelectorAll('.comment-item');
            commentItems.forEach((item, index) => {
                item.style.opacity = '0';
                item.style.transform = 'translateY(20px)';
                item.style.transition = 'opacity 0.5s, transform 0.5s';
                
                setTimeout(() => {
                    item.style.opacity = '1';
                    item.style.transform = 'translateY(0)';
                }, index * 100);
            });
        });

        // Auto-focus on comment textarea
        if (commentTextarea) {
            commentTextarea.focus();
        }
    </script>
</body>
</html>