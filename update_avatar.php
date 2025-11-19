<?php
// update_avatar.php - الإصدار النهائي المصحح
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
require 'db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user'])) {
    echo json_encode(['success' => false, 'message' => 'يجب تسجيل الدخول']);
    exit;
}

$user_id = $_SESSION['user']['id'];
$response = ['success' => false, 'message' => ''];

try {
    // المسار المطلق للمجلد
    $base_dir = __DIR__ . '/';
    $avatar_dir = $base_dir . 'uploads/avatars/';
    
    // إنشاء المجلدات إذا لم تكن موجودة
    if (!is_dir($avatar_dir)) {
        mkdir($avatar_dir, 0755, true);
    }

    // التحقق من إمكانية الكتابة
    if (!is_writable($avatar_dir)) {
        chmod($avatar_dir, 0755);
    }

    // إذا كان طلب حذف الصورة
    if (isset($_POST['delete_avatar']) && $_POST['delete_avatar'] == '1') {
        // جلب الصورة الحالية
        $stmt = $pdo->prepare("SELECT avatar FROM users WHERE id = ?");
        $stmt->execute([$user_id]);
        $user = $stmt->fetch();
        
        // حذف الملف القديم إذا كان موجوداً
        if (!empty($user['avatar']) && file_exists($base_dir . $user['avatar'])) {
            unlink($base_dir . $user['avatar']);
        }
        
        // تحديث قاعدة البيانات
        $stmt = $pdo->prepare("UPDATE users SET avatar = NULL WHERE id = ?");
        if ($stmt->execute([$user_id])) {
            // تحديث الجلسة
            $_SESSION['user']['avatar'] = null;
            
            $response = [
                'success' => true, 
                'message' => 'تم حذف الصورة بنجاح',
                'avatar_url' => null
            ];
        } else {
            throw new Exception('فشل في تحديث قاعدة البيانات');
        }
        
    } 
    // إذا كان طلب رفع صورة جديدة
    else if (isset($_FILES['avatar_file']) && $_FILES['avatar_file']['error'] === UPLOAD_ERR_OK) {
        
        $file = $_FILES['avatar_file'];

        // التحقق من نوع الملف
        $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
        $file_type = mime_content_type($file['tmp_name']);
        
        if (!in_array($file_type, $allowed_types)) {
            throw new Exception('نوع الملف غير مسموح. المسموح: JPG, PNG, GIF, WebP');
        }

        // التحقق من الحجم
        if ($file['size'] > 5 * 1024 * 1024) {
            throw new Exception('حجم الملف كبير جداً. الحد الأقصى 5MB');
        }

        // حذف الصورة القديمة أولاً
        $stmt = $pdo->prepare("SELECT avatar FROM users WHERE id = ?");
        $stmt->execute([$user_id]);
        $user = $stmt->fetch();
        
        if (!empty($user['avatar']) && file_exists($base_dir . $user['avatar'])) {
            unlink($base_dir . $user['avatar']);
        }

        // إنشاء اسم فريد للملف
        $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
        $filename = 'avatar_' . $user_id . '_' . time() . '.' . $extension;
        $filepath = $avatar_dir . $filename;
        
        // المسار للعرض في قاعدة البيانات
        $db_path = 'uploads/avatars/' . $filename;

        // رفع الملف
        if (move_uploaded_file($file['tmp_name'], $filepath)) {
            // التحقق من أن المرفوع فعلاً
            if (!file_exists($filepath)) {
                throw new Exception('تم الرفع ولكن الملف غير موجود في الخادم');
            }
            
            // حفظ في قاعدة البيانات
            $stmt = $pdo->prepare("UPDATE users SET avatar = ? WHERE id = ?");
            if ($stmt->execute([$db_path, $user_id])) {
                // تحديث الجلسة
                $_SESSION['user']['avatar'] = $db_path;
                
                $response = [
                    'success' => true, 
                    'message' => 'تم تحديث الصورة بنجاح',
                    'avatar_url' => $db_path,
                    'debug_info' => [
                        'file_saved' => file_exists($filepath),
                        'file_size' => filesize($filepath),
                        'db_path' => $db_path
                    ]
                ];
            } else {
                // إذا فشل تحديث قاعدة البيانات، احذف الملف المرفوع
                unlink($filepath);
                throw new Exception('فشل في حفظ الصورة في قاعدة البيانات');
            }
            
        } else {
            throw new Exception('فشل في نقل الملف إلى المجلد المطلوب');
        }
    } else {
        $error_code = $_FILES['avatar_file']['error'] ?? 'unknown';
        throw new Exception('لم يتم رفع ملف أو حدث خطأ في الرفع. كود الخطأ: ' . $error_code);
    }
    
} catch (Exception $e) {
    $response = [
        'success' => false, 
        'message' => $e->getMessage(),
        'debug' => [
            'avatar_dir' => $avatar_dir ?? 'not set',
            'base_dir' => $base_dir ?? 'not set'
        ]
    ];
}

echo json_encode($response);
?>