<?php
// functions.php - cleaned and deduplicated
require_once 'db.php';

// last DB error message for local debugging
$last_db_error = null;

function cleanSensitiveData($data) {
    if (is_array($data)) {
        foreach ($data as $key => $value) {
            if (in_array($key, ['temp_password', 'card_cvv', 'card_number'])) {
                $data[$key] = '';
            }
        }
    }
    return $data;
}

function checkPaymentAttempts($user_id) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT payment_attempts, last_payment_attempt FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();
    if ($user && $user['payment_attempts'] >= 3) {
        $lock_time = strtotime($user['last_payment_attempt']);
        if (time() - $lock_time < 900) { // 15 minutes
            return false;
        } else {
            $stmt = $pdo->prepare("UPDATE users SET payment_attempts = 0 WHERE id = ?");
            $stmt->execute([$user_id]);
        }
    }
    return true;
}

function recordFailedPaymentAttempt($user_id) {
    global $pdo;
    $stmt = $pdo->prepare("UPDATE users SET payment_attempts = payment_attempts + 1, last_payment_attempt = NOW() WHERE id = ?");
    $stmt->execute([$user_id]);
}

function resetPaymentAttempts($user_id) {
    global $pdo;
    $stmt = $pdo->prepare("UPDATE users SET payment_attempts = 0 WHERE id = ?");
    $stmt->execute([$user_id]);
}

function getUnreadNotificationsCount($user_id) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM advanced_notifications WHERE user_id = ? AND is_read = FALSE");
        $stmt->execute([$user_id]);
        $result = $stmt->fetch();
        return $result ? $result['count'] : 0;
    } catch (PDOException $e) {
        error_log("Error getting unread notifications count: " . $e->getMessage());
        return 0;
    }
}

function getUserNotifications($user_id, $limit = 20, $offset = 0) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("SELECT * FROM advanced_notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT ? OFFSET ?");
        $stmt->execute([$user_id, $limit, $offset]);
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("Error getting user notifications: " . $e->getMessage());
        return [];
    }
}

function markNotificationAsRead($notification_id, $user_id) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("UPDATE advanced_notifications SET is_read = TRUE WHERE id = ? AND user_id = ?");
        return $stmt->execute([$notification_id, $user_id]);
    } catch (PDOException $e) {
        error_log("Error marking notification as read: " . $e->getMessage());
        return false;
    }
}

function markAllNotificationsAsRead($user_id) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("UPDATE advanced_notifications SET is_read = TRUE WHERE user_id = ?");
        return $stmt->execute([$user_id]);
    } catch (PDOException $e) {
        error_log("Error marking all notifications as read: " . $e->getMessage());
        return false;
    }
}

function getCampaignComments($campaign_id, $parent_id = null) {
    global $pdo;
    try {
        if ($parent_id === null) {
            $stmt = $pdo->prepare(
                "SELECT cc.*, u.name as user_name, u.avatar as user_avatar,
            (SELECT COUNT(*) FROM comment_likes WHERE comment_id = cc.id) as likes_count,
            (SELECT COUNT(*) FROM campaign_comments WHERE parent_id = cc.id) as replies_count
            FROM campaign_comments cc   LEFT JOIN users u ON cc.user_id = u.id WHERE cc.campaign_id = ? AND cc.parent_id =0
            ORDER BY cc.created_at DESC"
            );
            $stmt->execute([$campaign_id]);
        } else {
            $stmt = $pdo->prepare(
                "SELECT cc.*, u.name as user_name, u.avatar as user_avatar,
                (SELECT COUNT(*) FROM comment_likes WHERE comment_id = cc.id) as likes_count
                FROM campaign_comments cc
                LEFT JOIN users u ON cc.user_id = u.id
                WHERE cc.campaign_id = ? AND cc.parent_id = ?
                ORDER BY cc.created_at ASC"
            );
            $stmt->execute([$campaign_id, $parent_id]);
        }
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        global $last_db_error;
        $last_db_error = $e->getMessage();
        error_log("Error getting campaign comments: " . $e->getMessage());
        return [];
    }
}

function addCampaignComment($campaign_id, $user_id, $comment, $parent_id = null) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("INSERT INTO campaign_comments (campaign_id, user_id, comment, parent_id) VALUES (?, ?, ?, ?)");
        return $stmt->execute([$campaign_id, $user_id, $comment, $parent_id]);
    } catch (PDOException $e) {
        global $last_db_error;
        $last_db_error = $e->getMessage();
        error_log("Error adding campaign comment: " . $e->getMessage());
        return false;
    }
}

function hasUserLikedComment($comment_id, $user_id) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM comment_likes WHERE comment_id = ? AND user_id = ?");
    $stmt->execute([$comment_id, $user_id]);
    return $stmt->fetchColumn() > 0;
}

function likeComment($comment_id, $user_id) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("INSERT INTO comment_likes (comment_id, user_id) VALUES (?, ?)");
        return $stmt->execute([$comment_id, $user_id]);
    } catch (PDOException $e) {
        global $last_db_error;
        $last_db_error = $e->getMessage();
        error_log("Error liking comment: " . $e->getMessage());
        return false;
    }
}

function unlikeComment($comment_id, $user_id) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("DELETE FROM comment_likes WHERE comment_id = ? AND user_id = ?");
        return $stmt->execute([$comment_id, $user_id]);
    } catch (PDOException $e) {
        global $last_db_error;
        $last_db_error = $e->getMessage();
        error_log("Error unliking comment: " . $e->getMessage());
        return false;
    }
}

function deleteComment($comment_id, $user_id) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("SELECT user_id FROM campaign_comments WHERE id = ?");
        $stmt->execute([$comment_id]);
        $comment = $stmt->fetch();
        if (!$comment || $comment['user_id'] != $user_id) {
            return false;
        }
        $stmt = $pdo->prepare("DELETE FROM campaign_comments WHERE id = ?");
        return $stmt->execute([$comment_id]);
    } catch (PDOException $e) {
        global $last_db_error;
        $last_db_error = $e->getMessage();
        error_log("Error deleting comment: " . $e->getMessage());
        return false;
    }
}

function formatTimeAgo($datetime) {
    $time = strtotime($datetime);
    $time_diff = time() - $time;
    if ($time_diff < 60) {
        return 'الآن';
    } elseif ($time_diff < 3600) {
        $minutes = floor($time_diff / 60);
        return "منذ $minutes دقيقة";
    } elseif ($time_diff < 86400) {
        $hours = floor($time_diff / 3600);
        return "منذ $hours ساعة";
    } elseif ($time_diff < 2592000) {
        $days = floor($time_diff / 86400);
        return "منذ $days يوم";
    } else {
        return date('Y-m-d', $time);
    }
}

function getUserRank($user_id) {
    global $pdo;
    try {
        $stmt = $pdo->prepare(
            "SELECT position FROM (\n                SELECT u.id, ROW_NUMBER() OVER (ORDER BY SUM(d.amount) DESC) as position\n                FROM users u \n                JOIN donations d ON u.id = d.user_id \n                WHERE d.status = 'confirmed'\n                GROUP BY u.id\n            ) as ranks WHERE id = ?"
        );
        $stmt->execute([$user_id]);
        $result = $stmt->fetch();
        return $result ? $result['position'] : null;
    } catch (PDOException $e) {
        error_log("Error getting user rank: " . $e->getMessage());
        return null;
    }
}

function getUserAchievements($user_id) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("SELECT * FROM user_achievements WHERE user_id = ? ORDER BY unlocked_at DESC");
        $stmt->execute([$user_id]);
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("Error getting user achievements: " . $e->getMessage());
        return [];
    }
}

function checkAndAwardAchievements($user_id) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("SELECT COUNT(*) as total_donations, SUM(amount) as total_amount, COUNT(DISTINCT campaign_id) as unique_campaigns, MAX(amount) as largest_donation FROM donations WHERE user_id = ? AND status = 'confirmed'");
        $stmt->execute([$user_id]);
        $stats = $stmt->fetch();
        $achievements_unlocked = [];
        if ($stats['total_donations'] >= 1) { $achievements_unlocked[] = 'first_donation'; }
        if ($stats['total_donations'] >= 5) { $achievements_unlocked[] = 'active_donor'; }
        if ($stats['total_donations'] >= 10) { $achievements_unlocked[] = 'super_donor'; }
        if ($stats['total_amount'] >= 100) { $achievements_unlocked[] = 'generous_donor'; }
        if ($stats['total_amount'] >= 500) { $achievements_unlocked[] = 'philanthropist'; }
        if ($stats['unique_campaigns'] >= 3) { $achievements_unlocked[] = 'diverse_supporter'; }
        if ($stats['largest_donation'] >= 50) { $achievements_unlocked[] = 'big_heart'; }
        return $achievements_unlocked;
    } catch (PDOException $e) {
        error_log("Error checking achievements: " . $e->getMessage());
        return [];
    }
}

function getNotificationIcon($type) {
    $icons = [
        'info' => 'ℹ️',
        'success' => '✅',
        'warning' => '⚠️',
        'danger' => '❌',
        'donation' => '💰',
        'comment' => '💬',
        'achievement' => '🎉'
    ];
    return $icons[$type] ?? '📢';
}

function getAchievementIcon($type) {
    $icons = [
        'first_donation' => '🎯',
        'active_donor' => '🔥',
        'super_donor' => '🏆',
        'generous_donor' => '💎',
        'philanthropist' => '👑',
        'diverse_supporter' => '🌈',
        'big_heart' => '❤️'
    ];
    return $icons[$type] ?? '🏆';
}

function sendEmailNotification($user_email, $subject, $message) {
    error_log("Email notification to $user_email: $subject");
    return true;
}

function cleanupOldNotifications() {
    global $pdo;
    try {
        $stmt = $pdo->prepare("DELETE FROM advanced_notifications WHERE expires_at < NOW()");
        return $stmt->execute();
    } catch (PDOException $e) {
        error_log("Error cleaning up old notifications: " . $e->getMessage());
        return false;
    }
}

?>