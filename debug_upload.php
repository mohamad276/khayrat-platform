<?php
// debug_upload.php
session_start();
require 'db.php';

echo "<h2>🔧 فحص نظام رفع الملفات</h2>";

// 1. فحص الجلسة
echo "<h3>1. حالة الجلسة:</h3>";
if (isset($_SESSION['user'])) {
    echo "✅ مستخدم مسجل: " . $_SESSION['user']['name'] . " (ID: " . $_SESSION['user']['id'] . ")<br>";
} else {
    echo "❌ لا يوجد مستخدم مسجل<br>";
}

// 2. فحص إعدادات PHP
echo "<h3>2. إعدادات PHP:</h3>";
echo "upload_max_filesize: " . ini_get('upload_max_filesize') . "<br>";
echo "post_max_size: " . ini_get('post_max_size') . "<br>";
echo "max_file_uploads: " . ini_get('max_file_uploads') . "<br>";
echo "file_uploads: " . (ini_get('file_uploads') ? 'مفعل ✅' : 'معطل ❌') . "<br>";

// 3. فحص المجلدات
echo "<h3>3. حالة المجلدات:</h3>";
$dirs = [
    __DIR__ . '/../uploads' => 'المجلد الرئيسي',
    __DIR__ . '/../uploads/avatars' => 'مجلد الصور الشخصية'
];

foreach ($dirs as $dir => $desc) {
    if (!is_dir($dir)) {
        echo "❌ $desc غير موجود: $dir<br>";
        // محاولة إنشائه
        if (mkdir($dir, 0755, true)) {
            echo "✅ تم إنشاء $desc بنجاح<br>";
        } else {
            echo "❌ فشل في إنشاء $desc<br>";
        }
    } else {
        echo "✅ $desc موجود<br>";
    }
    
    if (is_writable($dir)) {
        echo "✅ $desc قابل للكتابة<br>";
    } else {
        echo "❌ $desc غير قابل للكتابة<br>";
        if (chmod($dir, 0755)) {
            echo "✅ تم تعديل صلاحيات $desc<br>";
        } else {
            echo "❌ فشل في تعديل صلاحيات $desc<br>";
        }
    }
    echo "<br>";
}

// 4. فحص قاعدة البيانات
echo "<h3>4. حالة قاعدة البيانات:</h3>";
try {
    $user_id = $_SESSION['user']['id'] ?? 0;
    if ($user_id) {
        $stmt = $pdo->prepare("SELECT avatar FROM users WHERE id = ?");
        $stmt->execute([$user_id]);
        $user = $stmt->fetch();
        echo "الصورة الحالية: " . ($user['avatar'] ?? 'لا يوجد') . "<br>";
    }
    
    // فحص إذا كان حقل avatar موجود
    $stmt = $pdo->query("SHOW COLUMNS FROM users LIKE 'avatar'");
    $column = $stmt->fetch();
    if ($column) {
        echo "✅ حقل avatar موجود في الجدول<br>";
    } else {
        echo "❌ حقل avatar غير موجود<br>";
    }
} catch (Exception $e) {
    echo "❌ خطأ في قاعدة البيانات: " . $e->getMessage() . "<br>";
}

// 5. نموذج اختبار الرفع
echo "<h3>5. اختبار رفع ملف:</h3>";
?>
<form action="update_avatar.php" method="POST" enctype="multipart/form-data" onsubmit="return testUpload(this)">
    <input type="file" name="avatar_file" accept="image/*" required>
    <button type="submit">اختبار الرفع</button>
</form>

<script>
function testUpload(form) {
    const formData = new FormData(form);
    
    fetch('update_avatar.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        alert(data.success ? '✅ ' + data.message : '❌ ' + data.message);
        if (data.debug_info) {
            console.log('Debug Info:', data.debug_info);
        }
    })
    .catch(error => {
        alert('❌ خطأ في الاتصال: ' + error.message);
    });
    
    return false;
}
</script>

<?php
// 6. عرض الملفات الموجودة
echo "<h3>6. الملفات الموجودة في مجلد avatars:</h3>";
$avatar_dir = __DIR__ . '/../uploads/avatars/';
if (is_dir($avatar_dir)) {
    $files = scandir($avatar_dir);
    $has_files = false;
    
    foreach ($files as $file) {
        if ($file !== '.' && $file !== '..') {
            $filepath = $avatar_dir . $file;
            echo "📁 $file - " . filesize($filepath) . " bytes<br>";
            echo "<img src='../uploads/avatars/$file' style='max-width: 100px; margin: 5px; border: 1px solid #ccc;'><br>";
            $has_files = true;
        }
    }
    
    if (!$has_files) {
        echo "❌ لا توجد ملفات في المجلد<br>";
    }
} else {
    echo "❌ مجلد avatars غير موجود<br>";
}
?>