<?php
session_start();
require 'db.php';
require 'functions.php';

$success = '';
$error = '';

$token = $_GET['token'] ?? '';
$email = $_GET['email'] ?? '';

// 1. تحقق من صحة الرمز (Token)
$stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? AND reset_token = ? AND reset_expires > NOW()");
$stmt->execute([$email, $token]);
$user = $stmt->fetch();

if (!$user) {
    $error = "❌ الرابط غير صالح أو انتهت صلاحيته.";
}

// 2. معالجة تحديث كلمة المرور
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $user) {
    $new_password = $_POST['password'];
    $confirm_password = $_POST['confirm'];
    
    if (empty($new_password) || empty($confirm_password)) {
        $error = "جميع الحقول مطلوبة.";
    } elseif ($new_password !== $confirm_password) {
        $error = "كلمة المرور وتأكيدها غير متطابقين.";
    } elseif (strlen($new_password) < 6) {
        $error = "كلمة المرور يجب أن تكون 6 أحرف على الأقل.";
    } else {
        // تحديث كلمة المرور وحذف الرمز السري
        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("UPDATE users SET password = ?, reset_token = NULL, reset_expires = NULL WHERE id = ?");
        $stmt->execute([$hashed_password, $user['id']]);
        
        $success = "✅ تم تغيير كلمة المرور بنجاح! يمكنك الآن تسجيل الدخول.";
        $user = false; // لمنع ظهور نموذج التغيير مرة أخرى
    }
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إعادة تعيين كلمة المرور</title>
    <link rel="stylesheet" href="css/theme.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body style="background: var(--background-color);">
    <div class="login-container" style="max-width: 400px; margin: 10vh auto; padding: 2rem; background: var(--surface-color); border-radius: 10px; box-shadow: 0 4px 12px var(--shadow-color);">
        <h2 style="color: var(--primary-color); text-align: center; margin-bottom: 2rem;"><i class="fas fa-key"></i> تعيين كلمة مرور جديدة</h2>
        
        <?php if ($error): ?>
            <div class="error-message"><?= htmlspecialchars($error) ?></div>
            <p style="text-align: center; margin-top: 1rem;"><a href="forgot_password.php" style="color: var(--text-secondary);">أعد المحاولة</a></p>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="alert-success"><?= htmlspecialchars($success) ?></div>
            <p style="text-align: center; margin-top: 1rem;"><a href="login1.php" style="color: var(--primary-color);">انتقل لتسجيل الدخول</a></p>
        <?php endif; ?>

        <?php if ($user && !$success): ?>
            <form action="reset_password.php?token=<?= htmlspecialchars($token) ?>&email=<?= urlencode(htmlspecialchars($email)) ?>" method="POST" onsubmit="return validateResetForm()">
                
                <p style="text-align: center; color: var(--text-secondary); margin-bottom: 1.5rem;">
                    أدخل كلمة المرور الجديدة لبريدك: <strong><?= htmlspecialchars($email) ?></strong>
                </p>

                <div class="input-group">
                    <label for="password"><i class="fas fa-lock"></i> كلمة المرور الجديدة</label>
                    <input type="password" id="password" name="password" required>
                </div>
                
                <div class="input-group">
                    <label for="confirm"><i class="fas fa-lock"></i> تأكيد كلمة المرور</label>
                    <input type="password" id="confirm" name="confirm" required>
                </div>
                
                <button type="submit" class="btn-primary" style="width: 100%; margin-top: 1rem;">
                    تغيير كلمة المرور
                </button>
            </form>
        <?php endif; ?>

    </div>
    <script>
        function validateResetForm() {
            const password = document.getElementById('password').value;
            const confirm = document.getElementById('confirm').value;

            if (password.length < 6) {
                alert('كلمة المرور يجب أن تكون 6 أحرف على الأقل');
                return false;
            }
            if (password !== confirm) {
                alert('كلمة المرور وتأكيدها غير متطابقين');
                return false;
            }
            return true;
        }
    </script>
    <script src="js/theme.js"></script>
</body>
</html>