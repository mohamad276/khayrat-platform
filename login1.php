<?php
session_start();
require 'db.php';
require 'languages.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email']);
    $password = $_POST['password'];

    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user'] = [
            'id'    => $user['id'],
            'name'  => $user['name'],
            'email' => $user['email'],
            'role'  => $user['role']
        ];

        header("Location: " . ($user['role'] === 'admin' ? "admin/dashboard.php" : "index.php"));
        exit;
    } else {
        $error = t('login_error', 'البريد الإلكتروني أو كلمة المرور غير صحيحة');
    }
}
?>

<!DOCTYPE html>
<html lang="<?= $lang === 'en' ? 'en' : 'ar' ?>" dir="<?= $lang === 'en' ? 'ltr' : 'rtl' ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= t('login', 'تسجيل الدخول') ?> - <?= t('title', 'منصة خيرات') ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@300;400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/theme.css">
    <?php if ($lang === 'en'): ?>
    <link rel="stylesheet" href="css/en.css">
    <?php else: ?>
    <link rel="stylesheet" href="css/ar.css">
    <?php endif; ?>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Tajawal', sans-serif;
        }

        body {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            color: var(--text-primary);
        }

        /* Header Styles */
        header {
            background: var(--header-bg);
            backdrop-filter: blur(10px);
            padding: 1rem 0;
            box-shadow: 0 2px 20px var(--shadow-color);
        }

        .header-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .logo {
            display: flex;
            align-items: center;
            gap: 10px;
            text-decoration: none;
            color: var(--primary-color);
        }

        .logo i {
            font-size: 2rem;
        }

        .logo h1 {
            font-size: 1.8rem;
            font-weight: 700;
        }

        .back-home {
            color: var(--primary-color);
            text-decoration: none;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 5px;
            transition: color 0.3s;
        }

        .back-home:hover {
            color: var(--secondary-color);
        }

        /* Main Content */
        .container {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem 20px;
        }

        .login-card {
            background: var(--card-bg);
            backdrop-filter: blur(20px);
            border-radius: 20px;
            padding: 3rem;
            box-shadow: 0 15px 35px var(--shadow-color);
            width: 100%;
            max-width: 450px;
            border: 1px solid var(--border-color);
        }

        .login-header {
            text-align: center;
            margin-bottom: 2rem;
        }

        .login-icon {
            background: linear-gradient(135deg, #28a745, #20c997);
            width: 80px;
            height: 80px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1rem;
            font-size: 2rem;
            color: white;
        }

        .login-header h2 {
            color: var(--text-primary);
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
        }

        .login-header p {
            color: var(--text-secondary);
            font-size: 1.1rem;
        }

        /* Form Styles */
        .form-group {
            margin-bottom: 1.5rem;
            position: relative;
        }

        .form-label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
            color: var(--text-primary);
            font-size: 1rem;
        }

        .form-input {
            width: 100%;
            padding: 1rem;
            border: 2px solid var(--border-color);
            border-radius: 10px;
            font-size: 1rem;
            transition: all 0.3s;
            background: var(--input-bg);
            color: var(--input-text);
        }

        .form-input:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(40, 167, 69, 0.1);
        }

        .input-with-icon {
            position: relative;
        }

        .input-icon {
            position: absolute;
            left: 1rem;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-muted);
            font-size: 1.1rem;
        }

        .input-with-icon .form-input {
            padding-left: 3rem;
        }

        .password-toggle {
            position: absolute;
            left: 1rem;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: var(--text-muted);
            cursor: pointer;
            font-size: 1.1rem;
        }

        /* Error Styles */
        .error-message {
            background: var(--error-color);
            border: 1px solid #f5c6cb;
            color: white;
            padding: 1rem;
            border-radius: 10px;
            margin-bottom: 1.5rem;
            font-size: 0.9rem;
            text-align: center;
        }

        /* Button Styles */
        .btn {
            width: 100%;
            padding: 1rem;
            border: none;
            border-radius: 10px;
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
        }

        .btn-primary {
            background: linear-gradient(135deg, #28a745, #20c997);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(40, 167, 69, 0.4);
        }

        .btn-primary:active {
            transform: translateY(0);
        }

        /* Additional Options */
        .login-options {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 1rem;
            font-size: 0.9rem;
        }

        .remember-me {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            color: var(--text-secondary);
        }

        .remember-me input {
            width: auto;
        }

        .forgot-password {
            color: var(--primary-color);
            text-decoration: none;
            transition: color 0.3s;
        }

        .forgot-password:hover {
            color: var(--secondary-color);
            text-decoration: underline;
        }

        /* Register Link */
        .register-link {
            text-align: center;
            margin-top: 2rem;
            padding-top: 2rem;
            border-top: 1px solid var(--border-color);
        }

        .register-link a {
            color: var(--primary-color);
            text-decoration: none;
            font-weight: 500;
            transition: color 0.3s;
        }

        .register-link a:hover {
            color: var(--secondary-color);
            text-decoration: underline;
        }

        /* Footer */
        footer {
            background: var(--surface-color);
            color: var(--text-primary);
            text-align: center;
            padding: 1.5rem;
            margin-top: auto;
            border-top: 1px solid var(--border-color);
        }

        /* Responsive */
        @media (max-width: 768px) {
            .login-card {
                padding: 2rem;
                margin: 1rem;
            }

            .login-header h2 {
                font-size: 1.5rem;
            }

            .header-container {
                flex-direction: column;
                gap: 1rem;
            }

            .login-options {
                flex-direction: column;
                gap: 1rem;
                align-items: flex-start;
            }
        }

        /* Theme Toggle */
        .theme-toggle {
            background: rgba(40, 167, 69, 0.1);
            color: var(--primary-color);
            border: 2px solid var(--primary-color);
            padding: 0.5rem 1rem;
            border-radius: 25px;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-weight: 500;
            font-family: 'Tajawal', sans-serif;
        }

        .theme-toggle:hover {
            background: var(--primary-color);
            color: white;
            transform: translateY(-2px);
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header>
        <div class="header-container">
            <a href="index.php" class="logo">
                <i class="fas fa-hands-helping"></i>
                <h1><?= t('title', 'منصة خيرات') ?></h1>
            </a>
            <div style="display: flex; align-items: center; gap: 1rem;">
                <button id="themeToggle" class="theme-toggle">
                    <i class="fas fa-moon"></i>
                    <span class="theme-text"><?= t('toggle_theme', 'تبديل الوضع') ?></span>
                </button>
                <a href="index.php" class="back-home">
                    <i class="fas fa-arrow-<?= $lang === 'en' ? 'left' : 'right' ?>"></i>
                    <?= t('home', 'الرئيسية') ?>
                </a>
                <a class="theme-toggle" href="?lang=<?= $lang === 'en' ? 'ar' : 'en' ?>">
                    <i class="fas fa-globe"></i>
                    <span class="theme-text"><?= $lang === 'en' ? t('lang_ar','العربية') : t('lang_en','English') ?></span>
                </a>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <div class="container">
        <div class="login-card">
            <div class="login-header">
                <div class="login-icon">
                    <i class="fas fa-sign-in-alt"></i>
                </div>
                <h2><?= t('login', 'تسجيل الدخول') ?></h2>
                <p><?= t('welcome', 'مرحباً بعودتك') ?> <?= t('title', 'منصة خيرات') ?></p>
            </div>

            <?php if (!empty($error)): ?>
                <div class="error-message">
                    <i class="fas fa-exclamation-circle"></i>
                    <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <form method="POST" autocomplete="off" id="loginForm">
                <div class="form-group">
                    <label class="form-label" for="email"><i class="fas fa-envelope"></i> <?= t('email', 'البريد الإلكتروني') ?></label>
                    <div class="input-with-icon">
                        <i class="fas fa-envelope input-icon"></i>
                        <input type="email" 
                               name="email" 
                               id="email" 
                               class="form-input" 
                               required 
                               value="<?= isset($_POST['email']) ? htmlspecialchars($_POST['email']) : '' ?>"
                               placeholder="<?= $lang === 'en' ? 'example@domain.com' : 'example@domain.com' ?>"
                               pattern="^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.com$">
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label" for="password"><i class="fas fa-lock"></i> <?= t('password', 'كلمة المرور') ?></label>
                    <div class="input-with-icon">
                        <i class="fas fa-lock input-icon"></i>
                        <input type="password" 
                               name="password" 
                               id="password" 
                               class="form-input" 
                               required 
                               placeholder="<?= $lang === 'en' ? 'Enter password' : 'أدخل كلمة المرور' ?>">
                        <button type="button" class="password-toggle" onclick="togglePassword('password')">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>

                <div class="login-options">
                    <label class="remember-me">
                        <input type="checkbox" name="remember" id="remember">
                        <?= $lang === 'en' ? 'Remember me' : 'تذكرني' ?>
                    </label>
                  <a href="forgot_password.php" class="forgot-pass-link">
                        <i class="fas fa-key"></i> <?= t('forgot_password', 'نسيت كلمة المرور؟') ?>
                    </a>
                </div>

                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-sign-in-alt"></i>
                    <?= t('login_btn', 'تسجيل الدخول') ?>
                </button>
            </form>

            <div class="register-link">
                <p>
                    <?= $lang === 'en' ? t('no_account',"Don't have an account?") : 'ليس لديك حساب؟' ?>
                    <a href="register.php"><?= t('register_btn', 'أنشئ حساب جديد') ?></a>
                </p>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer>
        <p>&copy; 2025 <?= t('title','منصة خيرات') ?>. <?= $lang === 'en' ? 'All Rights Reserved.' : 'جميع الحقوق محفوظة.' ?></p>
    </footer>

    <script src="js/theme.js"></script>
    <script src="js/luxury-animations.js"></script>
    <script>
        // Password toggle function
        function togglePassword(fieldId) {
            const input = document.getElementById(fieldId);
            const icon = input.parentNode.querySelector('.password-toggle i');
            
            if (input.type === 'password') {
                input.type = 'text';
                icon.className = 'fas fa-eye-slash';
            } else {
                input.type = 'password';
                icon.className = 'fas fa-eye';
            }
        }

        // Form validation
        document.getElementById('loginForm').addEventListener('submit', function(e) {
            const email = document.getElementById('email').value;
            const password = document.getElementById('password').value;

            if (!email.match(/^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.com$/)) {
                e.preventDefault();
                alert('<?= t('enter_valid_email_com','الرجاء إدخال بريد إلكتروني صالح ينتهي بـ .com') ?>');
                return;
            }

            if (password.length < 1) {
                e.preventDefault();
                alert('<?= t('enter_password','الرجاء إدخال كلمة المرور') ?>');
                return;
            }
        });

        // Clear inputs on page load to prevent autofill
        window.addEventListener('DOMContentLoaded', function() {
            document.getElementById('password').value = '';
        });

        // Auto-focus on email field
        document.getElementById('email').focus();
    </script>
</body>
</html>