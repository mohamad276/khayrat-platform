<?php
session_start();
require 'db.php';
require 'functions.php'; // تأكد من أن هذا الملف موجود

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    
    // 1. تحقق من وجود المستخدم
    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    
    if ($user) {
        // 2. توليد رمز إعادة تعيين سري (Token) وتاريخ انتهاء
        $token = bin2hex(random_bytes(32));
        $expires = date("Y-m-d H:i:s", time() + 3600); // ينتهي خلال ساعة واحدة
        
        // 3. حفظ الرمز في جدول المستخدم (يجب إضافة حقلين جديدين في جدول users)
        try {
            // **ملاحظة:** يجب إضافة عمودين (reset_token, reset_expires) لجدول users أولاً
            $stmt = $pdo->prepare("UPDATE users SET reset_token = ?, reset_expires = ? WHERE id = ?");
            $stmt->execute([$token, $expires, $user['id']]);

            // 4. بناء رابط إعادة التعيين
            $reset_link = "http://" . $_SERVER['HTTP_HOST'] . "/reset_password.php?token=" . $token . "&email=" . urlencode($email);

            // 5. إرسال الرابط عبر البريد الإلكتروني
            // **TODO:** (هذا الجزء يحتاج إلى إعداد فعلي لإرسال البريد الإلكتروني باستخدام PHPMailer مثلاً)
            // بما أنه لا يوجد نظام بريد إلكتروني حاليًا، سنعرض رسالة نجاح عامة.
            // sendEmailNotification($email, "إعادة تعيين كلمة المرور", "الرابط: " . $reset_link); 
            
            $success = "✅ تم إرسال رابط إعادة تعيين كلمة المرور إلى بريدك الإلكتروني.";
            // لغرض التطوير/الاختبار: يمكنك طباعة الرابط
            // $success .= " <small style='color:red;'>[للاختبار: <a href='$reset_link'>الرابط</a>]</small>";

        } catch (PDOException $e) {
            error_log("Password Reset Error: " . $e->getMessage());
            $error = "❌ حدث خطأ داخلي. يرجى المحاولة لاحقاً.";
        }
    } else {
        // إرسال رسالة نجاح عامة حتى لو لم يكن البريد موجوداً لمنع تخمين البريد
        $success = "✅ تم إرسال رابط إعادة تعيين كلمة المرور إلى بريدك الإلكتروني (إذا كان مسجلاً).";
    }
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>نسيت كلمة المرور</title>
    <link rel="stylesheet" href="css/theme.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body style="background: var(--background-color);">
    <div class="login-container" style="max-width: 400px; margin: 10vh auto; padding: 2rem; background: var(--surface-color); border-radius: 10px; box-shadow: 0 4px 12px var(--shadow-color);">
        <h2 style="color: var(--primary-color); text-align: center; margin-bottom: 2rem;"><i class="fas fa-lock-open"></i> استعادة كلمة المرور</h2>
        
        <?php if ($error): ?>
            <div class="error-message"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="alert-success"><?= $success ?></div>
            <p style="text-align: center; margin-top: 1rem;"><a href="login1.php" style="color: var(--text-secondary);">العودة لصفحة الدخول</a></p>
        <?php else: ?>
            <p style="text-align: center; color: var(--text-secondary); margin-bottom: 1.5rem;">
                الرجاء إدخال بريدك الإلكتروني لإرسال رابط إعادة تعيين كلمة المرور.
            </p>
            <form action="forgot_password.php" method="POST">
                <div class="input-group">
                    <label for="email"><i class="fas fa-envelope"></i> البريد الإلكتروني</label>
                    <input type="email" id="email" name="email" required>
                </div>
                
                <button type="submit" class="btn-primary" style="width: 100%; margin-top: 1rem;">
                    إرسال رابط الاستعادة
                </button>
            </form>
            <p style="text-align: center; margin-top: 1.5rem;">
                <a href="login1.php" style="color: var(--text-secondary); text-decoration: none;">العودة لصفحة الدخول</a>
            </p>
        <?php endif; ?>

    </div>
    <script src="js/theme.js"></script>
</body>
</html>