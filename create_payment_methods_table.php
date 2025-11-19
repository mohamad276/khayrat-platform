<?php
require 'db.php';

try {
    // إنشاء جدول طرق الدفع
    $sql = "CREATE TABLE IF NOT EXISTS payment_methods (
        id INT PRIMARY KEY AUTO_INCREMENT,
        user_id INT NOT NULL,
        method_type ENUM('card', 'paypal', 'bank_transfer') NOT NULL,
        provider_name VARCHAR(100) NOT NULL,
        account_number VARCHAR(255) NOT NULL,
        is_default BOOLEAN DEFAULT FALSE,
        is_verified BOOLEAN DEFAULT FALSE,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    )";
    
    $pdo->exec($sql);
    
    // تحديث جدول التبرعات
    $sql = "ALTER TABLE donations 
            ADD COLUMN payment_method_id INT NULL AFTER payment_method,
            ADD FOREIGN KEY (payment_method_id) REFERENCES payment_methods(id)";
    $pdo->exec($sql);
    
    echo "✅ تم إنشاء جداول الدفع بنجاح";
    
} catch (PDOException $e) {
    echo "❌ خطأ: " . $e->getMessage();
}
?>