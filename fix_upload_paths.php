<?php
require 'db.php';

echo "<h2>إصلاح مسارات التحميل</h2>";

// إنشاء جميع المجلدات المطلوبة
$upload_dirs = [
    __DIR__ . '/../uploads/avatars',
    __DIR__ . '/../uploads/campaigns', 
    __DIR__ . '/../uploads/temp'
];

foreach ($upload_dirs as $dir) {
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
        echo "✅ تم إنشاء: $dir<br>";
    } else {
        echo "⏭️ موجود مسبقاً: $dir<br>";
    }
    
    // التحقق من الصلاحيات
    if (is_writable($dir)) {
        echo "✅ صلاحيات الكتابة صحيحة: $dir<br>";
    } else {
        chmod($dir, 0755);
        echo "🔧 تم تعديل الصلاحيات: $dir<br>";
    }
}

echo "<h3 style='color: green;'>🎉 تم إصلاح مسارات التحميل بنجاح!</h3>";
echo "<p>يمكنك الآن تجربة رفع الصور في البروفايل.</p>";
?>