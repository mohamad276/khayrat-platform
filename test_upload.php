<?php
// test_upload.php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require 'db.php';

echo "<!DOCTYPE html>
<html lang='ar' dir='rtl'>
<head>
    <meta charset='UTF-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
    <title>اختبار رفع الملفات - منصة خيرات</title>
    <style>
        body { font-family: Tajawal, sans-serif; background: #f8f9fa; padding: 2rem; }
        .container { max-width: 800px; margin: 0 auto; background: white; padding: 2rem; border-radius: 15px; box-shadow: 0 5px 15px rgba(0,0,0,0.1); }
        .success { color: #28a745; background: #d4edda; padding: 1rem; border-radius: 5px; margin: 1rem 0; }
        .error { color: #dc3545; background: #f8d7da; padding: 1rem; border-radius: 5px; margin: 1rem 0; }
        .info { color: #17a2b8; background: #d1ecf1; padding: 1rem; border-radius: 5px; margin: 1rem 0; }
        .test-form { background: #e7f3ff; padding: 1.5rem; border-radius: 10px; margin: 2rem 0; }
        button { background: #28a745; color: white; border: none; padding: 12px 30px; border-radius: 25px; cursor: pointer; font-size: 1.1rem; }
        input[type='file'] { padding: 1rem; border: 2px dashed #007bff; border-radius: 10px; margin: 1rem 0; }
    </style>
</head>
<body>
    <div class='container'>
        <h1 style='color: #28a745; text-align: center;'>🧪 اختبار نظام رفع الملفات</h1>";

try {
    // 1. اختبار اتصال قاعدة البيانات
    $pdo->query("SELECT 1");
    echo "<div class='success'>✅ اتصال قاعدة البيانات يعمل بشكل صحيح</div>";
} catch (Exception $e) {
    echo "<div class='error'>❌ خطأ في قاعدة البيانات: " . $e->getMessage() . "</div>";
}

// 2. اختبار المجلدات
$upload_dir = __DIR__ . '/../uploads/avatars/';
if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0755, true);
    echo "<div class='info'>✅ تم إنشاء مجلد avatars</div>";
}

if (is_writable($upload_dir)) {
    echo "<div class='success'>✅ المجلد قابل للكتابة: " . $upload_dir . "</div>";
} else {
    echo "<div class='error'>❌ المجلد غير قابل للكتابة - صلاحيات: " . substr(sprintf('%o', fileperms($upload_dir)), -4) . "</div>";
}

// 3. اختبار رفع ملف تجريبي
$test_file = $upload_dir . 'test.txt';
if (file_put_contents($test_file, 'test file content')) {
    echo "<div class='success'>✅ يمكن إنشاء الملفات في المجلد</div>";
    unlink($test_file);
} else {
    echo "<div class='error'>❌ لا يمكن إنشاء الملفات في المجلد</div>";
}

// 4. عرض إعدادات PHP
echo "<div class='info'>
    <h3>📋 إعدادات PHP الحالية:</h3>
    <p>upload_max_filesize: " . ini_get('upload_max_filesize') . "</p>
    <p>post_max_size: " . ini_get('post_max_size') . "</p>
    <p>max_file_uploads: " . ini_get('max_file_uploads') . "</p>
    <p>file_uploads: " . (ini_get('file_uploads') ? 'مفعل ✅' : 'معطل ❌') . "</p>
</div>";

// 5. نموذج اختبار رفع الملف
echo "<div class='test-form'>
    <h3>📤 اختبار رفع صورة:</h3>
    <form action='upload_avatar.php' method='POST' enctype='multipart/form-data'>
        <input type='file' name='avatar' accept='image/*' required>
        <br>
        <button type='submit'>رفع الصورة</button>
    </form>
</div>";

// 6. اختبار قاعدة البيانات - عرض حقل avatar
try {
    $stmt = $pdo->query("SHOW COLUMNS FROM users LIKE 'avatar'");
    $avatar_column = $stmt->fetch();
    if ($avatar_column) {
        echo "<div class='success'>✅ حقل avatar موجود في جدول المستخدمين</div>";
    } else {
        echo "<div class='error'>❌ حقل avatar غير موجود في جدول المستخدمين</div>";
    }
} catch (Exception $e) {
    echo "<div class='error'>❌ خطأ في التحقق من الحقول: " . $e->getMessage() . "</div>";
}

echo "</div></body></html>";
?>