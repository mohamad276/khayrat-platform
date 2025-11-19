<?php
require 'db.php';

try {
    // إضافة حقل طرق الدفع للمستخدم
    $sql = "ALTER TABLE users ADD payment_methods TEXT NULL AFTER address";
    $pdo->exec($sql);
    
    echo "✅ تم تحديث جدول المستخدمين بنجاح";
} catch (PDOException $e) {
    echo "❌ خطأ: " . $e->getMessage();
}
?>