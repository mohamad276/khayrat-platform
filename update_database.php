[file name]: update_database.php
[file content begin]
<?php
// update_database.php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
require 'db.php';

// التحقق من صلاحيات المستخدم
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    echo "<div style='font-family: Tajawal, sans-serif; text-align: center; padding: 2rem; background: #f8f9fa; min-height: 100vh;'>";
    echo "<h1 style='color: #dc3545; margin-bottom: 2rem;'>❌ صلاحية مرفوضة</h1>";
    echo "<p style='color: #666; font-size: 1.2rem;'>يجب أن تكون مسؤولاً للوصول إلى هذه الصفحة</p>";
    echo "<a href='index.php' style='display: inline-block; margin-top: 2rem; padding: 12px 30px; background: #28a745; color: white; text-decoration: none; border-radius: 25px; font-weight: bold;'>العودة للرئيسية</a>";
    echo "</div>";
    exit;
}

try {
    echo "<!DOCTYPE html>";
    echo "<html lang='ar' dir='rtl'>";
    echo "<head>";
    echo "<meta charset='UTF-8'>";
    echo "<meta name='viewport' content='width=device-width, initial-scale=1.0'>";
    echo "<title>تحديث قاعدة البيانات - منصة خيرات</title>";
    echo "<link href='https://fonts.googleapis.com/css2?family=Tajawal:wght@300;400;500;700&display=swap' rel='stylesheet'>";
    echo "<link rel='stylesheet' href='https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css'>";
    echo "<style>";
    echo "* { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Tajawal', sans-serif; }";
    echo "body { background: linear-gradient(135deg, #28a745 0%, #20c997 100%); min-height: 100vh; padding: 2rem; }";
    echo ".container { max-width: 800px; margin: 0 auto; background: white; border-radius: 20px; box-shadow: 0 15px 35px rgba(0,0,0,0.1); overflow: hidden; }";
    echo ".header { background: linear-gradient(135deg, #28a745, #20c997); color: white; padding: 2rem; text-align: center; }";
    echo ".header h1 { font-size: 2rem; margin-bottom: 0.5rem; }";
    echo ".header p { opacity: 0.9; }";
    echo ".content { padding: 2rem; }";
    echo ".progress-container { background: #f8f9fa; border-radius: 10px; padding: 1.5rem; margin-bottom: 2rem; border: 2px dashed #dee2e6; }";
    echo ".progress-step { display: flex; align-items: center; margin-bottom: 1rem; padding: 1rem; border-radius: 8px; background: white; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }";
    echo ".step-icon { width: 40px; height: 40px; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin-left: 1rem; font-weight: bold; }";
    echo ".step-pending { background: #6c757d; color: white; }";
    echo ".step-success { background: #28a745; color: white; }";
    echo ".step-error { background: #dc3545; color: white; }";
    echo ".step-info { flex: 1; }";
    echo ".step-title { font-weight: 600; margin-bottom: 0.25rem; }";
    echo ".step-desc { color: #666; font-size: 0.9rem; }";
    echo ".actions { display: flex; gap: 1rem; justify-content: center; margin-top: 2rem; }";
    echo ".btn { padding: 12px 30px; border: none; border-radius: 25px; font-weight: 600; text-decoration: none; display: inline-flex; align-items: center; gap: 0.5rem; cursor: pointer; transition: all 0.3s; }";
    echo ".btn-primary { background: #28a745; color: white; }";
    echo ".btn-primary:hover { background: #218838; transform: translateY(-2px); }";
    echo ".btn-secondary { background: #6c757d; color: white; }";
    echo ".btn-secondary:hover { background: #545b62; }";
    echo ".success-message { background: #d4edda; color: #155724; padding: 1rem; border-radius: 8px; margin: 1rem 0; border: 1px solid #c3e6cb; }";
    echo ".error-message { background: #f8d7da; color: #721c24; padding: 1rem; border-radius: 8px; margin: 1rem 0; border: 1px solid #f5c6cb; }";
    echo "</style>";
    echo "</head>";
    echo "<body>";

    echo "<div class='container'>";
    echo "<div class='header'>";
    echo "<h1><i class='fas fa-database'></i> تحديث قاعدة البيانات</h1>";
    echo "<p>تفعيل نظام الإشعارات والميزات الجديدة</p>";
    echo "</div>";
    
    echo "<div class='content'>";
    
    $steps = [];
    
    // الخطوة 1: التحقق من جدول الإشعارات
    $steps[] = [
        'title' => 'التحقق من جدول الإشعارات',
        'description' => 'إنشاء جدول الإشعارات إذا لم يكن موجوداً'
    ];
    
    try {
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
            $steps[0]['status'] = 'success';
            $steps[0]['message'] = 'تم إنشاء جدول الإشعارات بنجاح';
        } else {
            $steps[0]['status'] = 'success';
            $steps[0]['message'] = 'جدول الإشعارات موجود مسبقاً';
        }
    } catch (PDOException $e) {
        $steps[0]['status'] = 'error';
        $steps[0]['message'] = 'خطأ: ' . $e->getMessage();
    }
    
    // الخطوة 2: إضافة الحقول الجديدة للمستخدمين
    $steps[] = [
        'title' => 'تحديث جدول المستخدمين',
        'description' => 'إضافة الحقول الجديدة (bio, avatar)'
    ];
    
    try {
        $columns_to_add = [
            'bio' => "ALTER TABLE users ADD COLUMN bio TEXT NULL AFTER phone",
            'avatar' => "ALTER TABLE users ADD COLUMN avatar VARCHAR(500) NULL AFTER bio"
        ];
        
        $added_columns = [];
        foreach ($columns_to_add as $column => $sql) {
            $check = $pdo->query("SHOW COLUMNS FROM users LIKE '$column'")->fetch();
            if (!$check) {
                $pdo->exec($sql);
                $added_columns[] = $column;
            }
        }
        
        if (!empty($added_columns)) {
            $steps[1]['status'] = 'success';
            $steps[1]['message'] = 'تم إضافة الحقول: ' . implode(', ', $added_columns);
        } else {
            $steps[1]['status'] = 'success';
            $steps[1]['message'] = 'جميع الحقول موجودة مسبقاً';
        }
    } catch (PDOException $e) {
        $steps[1]['status'] = 'error';
        $steps[1]['message'] = 'خطأ: ' . $e->getMessage();
    }
    
    // الخطوة 3: تحديث جدول التبرعات
    $steps[] = [
        'title' => 'تحديث جدول التبرعات',
        'description' => 'إضافة حقل سبب الاسترداد'
    ];
    
    try {
        $check_refund_reason = $pdo->query("SHOW COLUMNS FROM donations LIKE 'refund_reason'")->fetch();
        if (!$check_refund_reason) {
            $sql = "ALTER TABLE donations ADD COLUMN refund_reason TEXT NULL AFTER status";
            $pdo->exec($sql);
            $steps[2]['status'] = 'success';
            $steps[2]['message'] = 'تم إضافة حقل سبب الاسترداد';
        } else {
            $steps[2]['status'] = 'success';
            $steps[2]['message'] = 'حقل سبب الاسترداد موجود مسبقاً';
        }
    } catch (PDOException $e) {
        $steps[2]['status'] = 'error';
        $steps[2]['message'] = 'خطأ: ' . $e->getMessage();
    }
    
    // الخطوة 4: إنشاء مجلدات التحميل
    $steps[] = [
        'title' => 'إنشاء مجلدات التحميل',
        'description' => 'إنشاء المجلدات اللازمة لرفع الملفات'
    ];
    
    try {
        $upload_dirs = [
            __DIR__ . '/uploads/avatars',
            __DIR__ . '/uploads/campaigns',
            __DIR__ . '/uploads/temp'
        ];
        
        $created_dirs = [];
        foreach ($upload_dirs as $dir) {
            if (!is_dir($dir)) {
                mkdir($dir, 0755, true);
                $created_dirs[] = basename($dir);
            }
        }
        
        if (!empty($created_dirs)) {
            $steps[3]['status'] = 'success';
            $steps[3]['message'] = 'تم إنشاء المجلدات: ' . implode(', ', $created_dirs);
        } else {
            $steps[3]['status'] = 'success';
            $steps[3]['message'] = 'جميع المجلدات موجودة مسبقاً';
        }
    } catch (Exception $e) {
        $steps[3]['status'] = 'error';
        $steps[3]['message'] = 'خطأ: ' . $e->getMessage();
    }
    
    // الخطوة 5: إضافة بيانات تجريبية للإشعارات
    $steps[] = [
        'title' => 'إضافة بيانات تجريبية',
        'description' => 'إضافة إشعارات تجريبية للمستخدم الحالي'
    ];
    
    try {
        // جلب أول مستخدم (المسؤول)
        $user_stmt = $pdo->query("SELECT id FROM users WHERE role = 'admin' LIMIT 1");
        $admin_user = $user_stmt->fetch();
        
        if ($admin_user) {
            // حذف أي إشعارات تجريبية سابقة
            $pdo->prepare("DELETE FROM notifications WHERE title LIKE '%تجريبي%'")->execute();
            
            // إضافة إشعارات تجريبية
            $sample_notifications = [
                [
                    'title' => 'مرحباً بك في نظام الإشعارات الجديد!',
                    'message' => 'تم تفعيل نظام الإشعارات بنجاح. الآن يمكنك متابعة جميع أنشطتك بسهولة.',
                    'type' => 'success'
                ],
                [
                    'title' => 'تبرعك تم تأكيده',
                    'message' => 'تم تأكيد تبرعك بمبلغ $50.00 لحملة "مساعدة الأسر المتضررة". شكراً لدعمك!',
                    'type' => 'info'
                ],
                [
                    'title' => 'إشعار تجريبي',
                    'message' => 'هذا إشعار تجريبي للتحقق من عمل نظام الإشعارات في البروفايل.',
                    'type' => 'warning'
                ]
            ];
            
            $stmt = $pdo->prepare("INSERT INTO notifications (user_id, title, message, type, created_at) VALUES (?, ?, ?, ?, NOW())");
            $added_count = 0;
            
            foreach ($sample_notifications as $notification) {
                $stmt->execute([$admin_user['id'], $notification['title'], $notification['message'], $notification['type']]);
                $added_count++;
            }
            
            $steps[4]['status'] = 'success';
            $steps[4]['message'] = "تم إضافة $added_count إشعار تجريبي";
        } else {
            $steps[4]['status'] = 'error';
            $steps[4]['message'] = 'لم يتم العثور على مستخدم مسؤول';
        }
    } catch (PDOException $e) {
        $steps[4]['status'] = 'error';
        $steps[4]['message'] = 'خطأ: ' . $e->getMessage();
    }
    
    // عرض نتائج الخطوات
    echo "<div class='progress-container'>";
    echo "<h3 style='margin-bottom: 1.5rem; color: #333; text-align: center;'><i class='fas fa-tasks'></i> سجل التحديثات</h3>";
    
    foreach ($steps as $index => $step) {
        $step_number = $index + 1;
        $icon_class = $step['status'] === 'success' ? 'step-success' : ($step['status'] === 'error' ? 'step-error' : 'step-pending');
        $icon = $step['status'] === 'success' ? 'fa-check' : ($step['status'] === 'error' ? 'fa-times' : 'fa-spinner');
        
        echo "<div class='progress-step'>";
        echo "<div class='step-icon $icon_class'>";
        echo "<i class='fas $icon'></i>";
        echo "</div>";
        echo "<div class='step-info'>";
        echo "<div class='step-title'>الخطوة $step_number: {$step['title']}</div>";
        echo "<div class='step-desc'>{$step['description']}</div>";
        if (isset($step['message'])) {
            echo "<div style='margin-top: 0.5rem; font-size: 0.85rem; color: " . ($step['status'] === 'success' ? '#28a745' : '#dc3545') . ";'>";
            echo "<i class='fas fa-info-circle'></i> {$step['message']}";
            echo "</div>";
        }
        echo "</div>";
        echo "</div>";
    }
    echo "</div>";
    
    // عرض رسالة النجاح النهائية
    $has_errors = false;
    foreach ($steps as $step) {
        if (isset($step['status']) && $step['status'] === 'error') {
            $has_errors = true;
            break;
        }
    }
    
    if (!$has_errors) {
        echo "<div class='success-message'>";
        echo "<i class='fas fa-check-circle'></i>";
        echo "<strong> تم تحديث قاعدة البيانات بنجاح!</strong>";
        echo "<p style='margin: 0.5rem 0 0 0;'>يمكنك الآن استخدام نظام الإشعارات والميزات الجديدة في البروفايل</p>";
        echo "</div>";
    } else {
        echo "<div class='error-message'>";
        echo "<i class='fas fa-exclamation-triangle'></i>";
        echo "<strong> حدثت بعض الأخطاء أثناء التحديث</strong>";
        echo "<p style='margin: 0.5rem 0 0 0;'>يرجى مراجعة السجلات أعلاه وإصلاح الأخطاء</p>";
        echo "</div>";
    }
    
    // أزرار الإجراءات
    echo "<div class='actions'>";
    echo "<a href='profile.php' class='btn btn-primary'>";
    echo "<i class='fas fa-user'></i> الانتقال إلى البروفايل";
    echo "</a>";
    echo "<a href='index.php' class='btn btn-secondary'>";
    echo "<i class='fas fa-home'></i> العودة للرئيسية";
    echo "</a>";
    echo "</div>";
    
    echo "</div>"; // .content
    echo "</div>"; // .container
    
    echo "</body>";
    echo "</html>";

} catch (PDOException $e) {
    echo "<div class='container'>";
    echo "<div class='header'>";
    echo "<h1><i class='fas fa-exclamation-triangle'></i> خطأ في التحديث</h1>";
    echo "</div>";
    echo "<div class='content'>";
    echo "<div class='error-message'>";
    echo "<p><strong>خطأ في الاتصال بقاعدة البيانات:</strong> " . $e->getMessage() . "</p>";
    echo "</div>";
    echo "<div class='actions'>";
    echo "<a href='index.php' class='btn btn-secondary'>العودة للرئيسية</a>";
    echo "</div>";
    echo "</div>";
    echo "</div>";
}
?>
[file content end]