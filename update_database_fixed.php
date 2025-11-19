<?php
// update_database_fixed.php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require 'db.php';

try {
    echo "<div style='font-family: Tajawal, sans-serif; text-align: center; padding: 2rem; background: #f8f9fa; min-height: 100vh;'>";
    echo "<h1 style='color: #28a745; margin-bottom: 2rem;'>🔄 تحديث قاعدة البيانات - منصة خيرات</h1>";
    
    // 1. إنشاء جدول الإشعارات إذا لم يكن موجوداً
    $check_notifications = $pdo->query("SHOW TABLES LIKE 'notifications'")->fetch();
    if (!$check_notifications) {
        $sql = "CREATE TABLE notifications (
            id INT PRIMARY KEY AUTO_INCREMENT,
            user_id INT UNSIGNED NOT NULL,
            title VARCHAR(255) NOT NULL,
            message TEXT NOT NULL,
            type ENUM('info', 'success', 'warning', 'danger') DEFAULT 'info',
            is_read BOOLEAN DEFAULT FALSE,
            related_id INT UNSIGNED NULL,
            related_type VARCHAR(50) NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        )";
        $pdo->exec($sql);
        echo "<p style='color: #28a745; font-size: 1.2rem;'>✅ تم إنشاء جدول الإشعارات بنجاح</p>";
    } else {
        echo "<p style='color: #ffc107; font-size: 1.2rem;'>⏭️ جدول الإشعارات موجود مسبقاً</p>";
    }

    // 2. إضافة الحقول الجديدة للمستخدمين
    $columns_to_add = [
        'bio' => [
            'sql' => "ALTER TABLE users ADD COLUMN bio TEXT NULL AFTER phone",
            'check' => "SHOW COLUMNS FROM users LIKE 'bio'"
        ],
        'avatar' => [
            'sql' => "ALTER TABLE users ADD COLUMN avatar VARCHAR(500) NULL AFTER bio",
            'check' => "SHOW COLUMNS FROM users LIKE 'avatar'"
        ]
    ];

    foreach ($columns_to_add as $column => $config) {
        $check = $pdo->query($config['check'])->fetch();
        if (!$check) {
            $pdo->exec($config['sql']);
            echo "<p style='color: #28a745; font-size: 1.2rem;'>✅ تم إضافة حقل {$column} بنجاح</p>";
        } else {
            echo "<p style='color: #ffc107; font-size: 1.2rem;'>⏭️ حقل {$column} موجود مسبقاً</p>";
        }
    }

    // 3. التحقق من حقل refund_reason في التبرعات
    $check_refund_reason = $pdo->query("SHOW COLUMNS FROM donations LIKE 'refund_reason'")->fetch();
    if (!$check_refund_reason) {
        $sql = "ALTER TABLE donations ADD COLUMN refund_reason TEXT NULL AFTER status";
        $pdo->exec($sql);
        echo "<p style='color: #28a745; font-size: 1.2rem;'>✅ تم إضافة حقل refund_reason للتبرعات</p>";
    } else {
        echo "<p style='color: #ffc107; font-size: 1.2rem;'>⏭️ حقل refund_reason موجود مسبقاً</p>";
    }

    // 4. إنشاء مجلدات التحميل مع المسارات الصحيحة
    $upload_dirs = [
        __DIR__ . '/../uploads/avatars',
        __DIR__ . '/../uploads/campaigns',
        __DIR__ . '/../uploads/temp'
    ];

    foreach ($upload_dirs as $dir) {
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
            echo "<p style='color: #28a745; font-size: 1.2rem;'>✅ تم إنشاء مجلد: " . basename($dir) . "</p>";
        } else {
            echo "<p style='color: #ffc107; font-size: 1.2rem;'>⏭️ مجلد " . basename($dir) . " موجود مسبقاً</p>";
        }
        
        // التحقق من إمكانية الكتابة
        if (!is_writable($dir)) {
            chmod($dir, 0755);
            echo "<p style='color: #17a2b8; font-size: 1.2rem;'>🔧 تم تعديل صلاحيات مجلد " . basename($dir) . "</p>";
        }
    }

    echo "<div style='margin-top: 3rem; padding: 2rem; background: white; border-radius: 15px; box-shadow: 0 5px 15px rgba(0,0,0,0.1);'>";
    echo "<h2 style='color: #28a745; margin-bottom: 1rem;'>🎉 تم تحديث قاعدة البيانات بنجاح!</h2>";
    echo "<p style='color: #666; margin-bottom: 2rem;'>يمكنك الآن استخدام جميع الميزات الجديدة في المنصة</p>";
    
    echo "<div style='display: flex; gap: 1rem; justify-content: center; flex-wrap: wrap;'>";
    echo "<a href='profile.php' style='display: inline-block; padding: 12px 30px; background: #28a745; color: white; text-decoration: none; border-radius: 25px; font-weight: bold; transition: all 0.3s;'>";
    echo "🏠 الانتقال إلى البروفايل";
    echo "</a>";
    
    echo "<a href='test_upload.php' style='display: inline-block; padding: 12px 30px; background: #dc3545; color: white; text-decoration: none; border-radius: 25px; font-weight: bold; transition: all 0.3s;'>";
    echo "🧪 اختبار رفع الملفات";
    echo "</a>";
    echo "</div>";
    
    echo "</div>";
    echo "</div>";

} catch (PDOException $e) {
    echo "<div style='font-family: Tajawal, sans-serif; text-align: center; padding: 2rem; background: #f8f9fa; min-height: 100vh;'>";
    echo "<h1 style='color: #dc3545; margin-bottom: 2rem;'>❌ خطأ في تحديث قاعدة البيانات</h1>";
    echo "<div style='background: white; padding: 2rem; border-radius: 15px; box-shadow: 0 5px 15px rgba(0,0,0,0.1);'>";
    echo "<p style='color: #721c24; font-size: 1.2rem; margin-bottom: 1rem;'>" . $e->getMessage() . "</p>";
    echo "</div>";
    echo "</div>";
}
?>