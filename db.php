<?php
$host = 'localhost';
$db   = 'khayrat';
$user = 'root';
$pass = '';
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (\PDOException $e) {
    die("فشل الاتصال بقاعدة البيانات: " . $e->getMessage());
}

createNewTables();

function createNewTables() {
    global $pdo;
    
    try {
        // جدول التعليقات على الحملات
        $pdo->exec("CREATE TABLE IF NOT EXISTS campaign_comments (
            id INT PRIMARY KEY AUTO_INCREMENT,
            campaign_id INT NOT NULL,
            user_id INT NOT NULL,
            comment TEXT NOT NULL,
            parent_id INT DEFAULT NULL,
            likes_count INT DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (campaign_id) REFERENCES campaigns(id) ON DELETE CASCADE,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            FOREIGN KEY (parent_id) REFERENCES campaign_comments(id) ON DELETE CASCADE
        )");

        // جدول إعجابات التعليقات
        $pdo->exec("CREATE TABLE IF NOT EXISTS comment_likes (
            id INT PRIMARY KEY AUTO_INCREMENT,
            comment_id INT NOT NULL,
            user_id INT NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY unique_like (comment_id, user_id),
            FOREIGN KEY (comment_id) REFERENCES campaign_comments(id) ON DELETE CASCADE,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        )");

        // جدول الإشعارات المتقدمة
        $pdo->exec("CREATE TABLE IF NOT EXISTS advanced_notifications (
            id INT PRIMARY KEY AUTO_INCREMENT,
            user_id INT NOT NULL,
            title VARCHAR(255) NOT NULL,
            message TEXT NOT NULL,
            type ENUM('info', 'success', 'warning', 'danger', 'donation', 'comment', 'achievement') DEFAULT 'info',
            is_read BOOLEAN DEFAULT FALSE,
            is_email_sent BOOLEAN DEFAULT FALSE,
            related_id INT NULL,
            related_type VARCHAR(50) NULL,
            action_url VARCHAR(500) NULL,
            expires_at TIMESTAMP NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            INDEX idx_user_read (user_id, is_read),
            INDEX idx_created (created_at)
        )");

        // جدول إنجازات المتبرعين
        $pdo->exec("CREATE TABLE IF NOT EXISTS user_achievements (
            id INT PRIMARY KEY AUTO_INCREMENT,
            user_id INT NOT NULL,
            achievement_type VARCHAR(100) NOT NULL,
            achievement_name VARCHAR(255) NOT NULL,
            achievement_description TEXT NOT NULL,
            achievement_icon VARCHAR(100) DEFAULT '🏆',
            points INT DEFAULT 0,
            unlocked_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            UNIQUE KEY unique_achievement (user_id, achievement_type)
        )");

        echo "<!-- ✅ تم تحديث الجداول بنجاح -->";
        
    } catch (PDOException $e) {
        error_log("Error creating tables: " . $e->getMessage());
    }
}

// دوال الإشعارات المتقدمة
function addAdvancedNotification($user_id, $title, $message, $type = 'info', $related_id = null, $related_type = null, $action_url = null, $expires_at = null) {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("INSERT INTO advanced_notifications (user_id, title, message, type, related_id, related_type, action_url, expires_at) 
                               VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        return $stmt->execute([$user_id, $title, $message, $type, $related_id, $related_type, $action_url, $expires_at]);
    } catch (PDOException $e) {
        error_log("Error adding advanced notification: " . $e->getMessage());
        return false;
    }
}

// دالة الحصول على صاحب الحملة
function getCampaignOwner($campaign_id) {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("SELECT user_id FROM campaigns WHERE id = ?");
        $stmt->execute([$campaign_id]);
        $result = $stmt->fetch();
        return $result ? $result['user_id'] : null;
    } catch (PDOException $e) {
        error_log("Error getting campaign owner: " . $e->getMessage());
        return null;
    }
}


// دالة الحصول على صاحب التعليق
function getCommentOwner($comment_id) {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("SELECT user_id FROM campaign_comments WHERE id = ?");
        $stmt->execute([$comment_id]);
        $result = $stmt->fetch();
        return $result ? $result['user_id'] : null;
    } catch (PDOException $e) {
        error_log("Error getting comment owner: " . $e->getMessage());
        return null;
    }
}

// دالة الحصول على المتبرعين المتميزين
function getTopDonors($limit = 10) {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("
            SELECT u.id, u.name, u.avatar, 
                   SUM(d.amount) as total_donated,
                   COUNT(d.id) as donations_count,
                   MAX(d.created_at) as last_donation
            FROM users u 
            JOIN donations d ON u.id = d.user_id 
            WHERE d.status = 'confirmed'
            GROUP BY u.id 
            ORDER BY total_donated DESC 
            LIMIT ?
        ");
        $stmt->execute([$limit]);
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("Error getting top donors: " . $e->getMessage());
        return [];
    }
}

// دالة فتح إنجاز جديد
function unlockAchievement($user_id, $achievement_type, $achievement_name, $achievement_description, $points = 0, $icon = '🏆') {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("INSERT INTO user_achievements (user_id, achievement_type, achievement_name, achievement_description, points, achievement_icon) 
                               VALUES (?, ?, ?, ?, ?, ?) 
                               ON DUPLICATE KEY UPDATE unlocked_at = CURRENT_TIMESTAMP");
        $result = $stmt->execute([$user_id, $achievement_type, $achievement_name, $achievement_description, $points, $icon]);
        
        if ($result) {
            // إرسال إشعار بالإنجاز
            addAdvancedNotification(
                $user_id,
                "🎉 إنجاز جديد!",
                "تهانينا! لقد فتحت إنجاز: " . $achievement_name,
                'achievement',
                null,
                'achievement'
            );
        }
        
        return $result;
    } catch (PDOException $e) {
        error_log("Error unlocking achievement: " . $e->getMessage());
        return false;
    }
}

// دوال الإشعارات القديمة (للتوافق)
function addNotification($user_id, $title, $message, $type = 'info', $related_id = null, $related_type = null) {
    return addAdvancedNotification($user_id, $title, $message, $type, $related_id, $related_type);
}

function sendRefundNotification($donation_id, $refund_reason) {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("SELECT d.*, u.name, c.title as campaign_title 
                              FROM donations d 
                              JOIN users u ON d.user_id = u.id 
                              JOIN campaigns c ON d.campaign_id = c.id 
                              WHERE d.id = ?");
        $stmt->execute([$donation_id]);
        $donation = $stmt->fetch();
        
        if ($donation) {
            $title = "تم رد تبرعك";
            $message = "تم رد تبرعك بمبلغ $" . number_format($donation['amount'], 2) . 
                      " للحملة '" . $donation['campaign_title'] . "'. السبب: " . $refund_reason;
            
            return addAdvancedNotification($donation['user_id'], $title, $message, 'warning', $donation_id, 'donation_refund');
        }
        
        return false;
    } catch (PDOException $e) {
        error_log("Error sending refund notification: " . $e->getMessage());
        return false;
    }
}

function checkRequiredTables() {
    global $pdo;
    
    $required_tables = ['notifications', 'users', 'donations', 'campaigns', 'advanced_notifications', 'campaign_comments', 'comment_likes', 'user_achievements'];
    $missing_tables = [];
    
    foreach ($required_tables as $table) {
        try {
            $result = $pdo->query("SELECT 1 FROM $table LIMIT 1");
        } catch (PDOException $e) {
            $missing_tables[] = $table;
        }
    }
    
    return $missing_tables;
}

?>