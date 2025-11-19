<?php
session_start();
require 'db.php';
require 'languages.php';

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name     = isset($_POST['name']) ? trim($_POST['name']) : '';
    $email    = isset($_POST['email']) ? trim($_POST['email']) : '';
    $password = isset($_POST['password']) ? $_POST['password'] : '';
    $confirm  = isset($_POST['confirm']) ? $_POST['confirm'] : '';
    $phone    = isset($_POST['full_phone']) ? trim($_POST['full_phone']) : '';
    $address  = isset($_POST['address']) ? trim($_POST['address']) : '';

    // Validate fields
    if (empty($name) || empty($email) || empty($password) || empty($confirm) || empty($phone) || empty($address)) {
        $errors[] = "جميع الحقول مطلوبة.";
    }

    // Email must be valid AND end in .com
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || !preg_match('/\.com$/', $email)) {
        $errors[] = "يجب أن يكون البريد الإلكتروني صالحًا وينتهي بـ .com";
    }

    if ($password !== $confirm) {
        $errors[] = "كلمة المرور وتأكيدها غير متطابقين.";
    }

    if (strlen($password) < 6) {
        $errors[] = "كلمة المرور يجب أن تكون 6 أحرف على الأقل.";
    }

    // Check if email already exists
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        $errors[] = "البريد الإلكتروني مستخدم بالفعل.";
    }

    // If no errors, register the user
    if (empty($errors)) {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);

        $stmt = $pdo->prepare("INSERT INTO users (name, email, password, phone, address, role) VALUES (?, ?, ?, ?, ?, 'member')");
        $stmt->execute([$name, $email, $hashed_password, $phone, $address]);

        $_SESSION['user'] = [
            'id'    => $pdo->lastInsertId(),
            'name'  => $name,
            'email' => $email,
            'role'  => 'member'
        ];

        header("Location: index.php");
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="<?= $lang === 'en' ? 'en' : 'ar' ?>" dir="<?= $lang === 'en' ? 'ltr' : 'rtl' ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= t('register_btn', 'إنشاء حساب جديد') ?> - <?= t('title', 'منصة خيرات') ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@300;400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/intl-tel-input@18.2.1/build/css/intlTelInput.css">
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

        .register-card {
            background: var(--card-bg);
            backdrop-filter: blur(20px);
            border-radius: 20px;
            padding: 3rem;
            box-shadow: 0 15px 35px var(--shadow-color);
            width: 100%;
            max-width: 500px;
            border: 1px solid var(--border-color);
        }

        .register-header {
            text-align: center;
            margin-bottom: 2rem;
        }

        .register-icon {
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

        .register-header h2 {
            color: var(--text-primary);
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
        }

        .register-header p {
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

        .phone-input {
            direction: ltr;
            text-align: left;
        }

        .iti {
            width: 100%;
        }

        .iti__selected-flag {
            padding: 0 1rem;
        }

        .form-input.phone {
            padding-right: 60px;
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
        }

        .error-list {
            list-style: none;
        }

        .error-list li {
            margin-bottom: 0.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .error-list li:before {
            content: "⚠️";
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

        /* Login Link */
        .login-link {
            text-align: center;
            margin-top: 2rem;
            padding-top: 2rem;
            border-top: 1px solid var(--border-color);
        }

        .login-link a {
            color: var(--primary-color);
            text-decoration: none;
            font-weight: 500;
            transition: color 0.3s;
        }

        .login-link a:hover {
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
            .register-card {
                padding: 2rem;
                margin: 1rem;
            }

            .register-header h2 {
                font-size: 1.5rem;
            }

            .header-container {
                flex-direction: column;
                gap: 1rem;
            }
        }

        /* Animation */
        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .register-card {
            animation: fadeIn 0.6s ease-out;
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
                    <?= t('home','الرئيسية') ?>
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
        <div class="register-card">
            <div class="register-header">
                <div class="register-icon">
                    <i class="fas fa-user-plus"></i>
                </div>
                <h2><?= t('register_btn','إنشاء حساب جديد') ?></h2>
                <p><?= $lang === 'en' ? 'Join Khayrat and be part of the change' : 'انضم إلى منصة خيرات وكن جزءًا من التغيير' ?></p>
            </div>

            <?php if (!empty($errors)): ?>
                <div class="error-message">
                    <ul class="error-list">
                        <?php foreach ($errors as $error): ?>
                            <li><?= htmlspecialchars($error) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form method="POST" autocomplete="off" id="registerForm">
                <div class="form-group">
                    <label class="form-label" for="name"><i class="fas fa-user"></i> <?= t('name','الاسم الكامل') ?></label>
                    <div class="input-with-icon">
                        <i class="fas fa-user input-icon"></i>
                        <input type="text" 
                               name="name" 
                               id="name" 
                               class="form-input" 
                               required 
                               value="<?= isset($name) ? htmlspecialchars($name) : '' ?>"
                               placeholder="<?= $lang === 'en' ? 'Enter your full name' : 'أدخل اسمك الكامل' ?>">
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label" for="email"><i class="fas fa-envelope"></i> <?= t('email','البريد الإلكتروني') ?></label>
                    <div class="input-with-icon">
                        <i class="fas fa-envelope input-icon"></i>
                        <input type="email" 
                               name="email" 
                               id="email" 
                               class="form-input" 
                               required 
                               value="<?= isset($email) ? htmlspecialchars($email) : '' ?>"
                               placeholder="<?= $lang === 'en' ? 'example@domain.com' : 'example@domain.com' ?>"
                               pattern="^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.com$">
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label" for="password"><i class="fas fa-lock"></i> <?= t('password','كلمة المرور') ?></label>
                    <div class="input-with-icon">
                        <i class="fas fa-lock input-icon"></i>
                        <input type="password" 
                               name="password" 
                               id="password" 
                               class="form-input" 
                               required 
                               minlength="6"
                               placeholder="<?= $lang === 'en' ? 'At least 6 characters' : '6 أحرف على الأقل' ?>">
                        <button type="button" class="password-toggle" onclick="togglePassword('password')">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label" for="confirm"><i class="fas fa-lock"></i> <?= t('confirm_password','تأكيد كلمة المرور') ?></label>
                    <div class="input-with-icon">
                        <i class="fas fa-lock input-icon"></i>
                        <input type="password" 
                               name="confirm" 
                               id="confirm" 
                               class="form-input" 
                               required 
                               placeholder="<?= $lang === 'en' ? 'Re-enter the password' : 'أعد إدخال كلمة المرور' ?>">
                        <button type="button" class="password-toggle" onclick="togglePassword('confirm')">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label" for="phone"><i class="fas fa-phone"></i> <?= t('phone','رقم الهاتف') ?></label>
                    <input type="tel" 
                           id="phone" 
                           class="form-input phone" 
                           required
                           style="direction: ltr; text-align: left;">
                    <input type="hidden" name="full_phone" id="full_phone">
                </div>

                <div class="form-group">
                    <label class="form-label" for="address"><i class="fas fa-map-marker-alt"></i> <?= t('address','العنوان') ?></label>
                    <input type="text" 
                           name="address" 
                           id="address" 
                           class="form-input" 
                           required 
                           value="<?= isset($address) ? htmlspecialchars($address) : '' ?>"
                           placeholder="<?= $lang === 'en' ? 'Enter your address' : 'أدخل عنوانك' ?>">
                </div>

                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-user-plus"></i>
                    <?= t('register_btn','إنشاء الحساب') ?>
                </button>
            </form>

            <div class="login-link">
                <p>
                    <?= $lang === 'en' ? t('has_account','Already have an account?') : 'هل لديك حساب بالفعل؟' ?>
                    <a href="login1.php"><?= $lang === 'en' ? 'Login here' : 'سجل الدخول هنا' ?></a>
                </p>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer>
        <p>&copy; 2025 <?= t('title','منصة خيرات') ?>. <?= $lang === 'en' ? 'All Rights Reserved.' : 'جميع الحقوق محفوظة.' ?></p>
    </footer>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/intl-tel-input@18.2.1/build/js/intlTelInput.min.js"></script>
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

        // Phone number input
        const phoneInput = document.querySelector("#phone");
        const fullPhoneInput = document.querySelector("#full_phone");
        
        const iti = window.intlTelInput(phoneInput, {
            initialCountry: "us",
            preferredCountries: ["us", "gb", "ca", "au", "sa"],
            utilsScript: "https://cdn.jsdelivr.net/npm/intl-tel-input@18.2.1/build/js/utils.js",
            separateDialCode: true
        });

        // Update hidden input with full number
        phoneInput.addEventListener('input', function() {
            fullPhoneInput.value = iti.getNumber();
        });

        // Form validation
        document.getElementById('registerForm').addEventListener('submit', function(e) {
            const password = document.getElementById('password').value;
            const confirm = document.getElementById('confirm').value;
            const phone = document.getElementById('phone').value;
            const address = document.getElementById('address').value;

            if (password !== confirm) {
                e.preventDefault();
                alert('<?= t('pass_mismatch','كلمة المرور وتأكيدها غير متطابقين') ?>');
                return;
            }

            if (password.length < 6) {
                e.preventDefault();
                alert('<?= t('pass_min_length','كلمة المرور يجب أن تكون 6 أحرف على الأقل') ?>');
                return;
            }

            if (!iti.isValidNumber()) {
                e.preventDefault();
                alert('<?= t('invalid_phone','الرجاء إدخال رقم هاتف صحيح') ?>');
                return;
            }

            if (address.trim() === '') {
                e.preventDefault();
                alert('<?= t('address_required','الرجاء إدخال العنوان') ?>');
                return;
            }

            // Update full phone number before submission
            fullPhoneInput.value = iti.getNumber();
        });

        // Clear inputs on page load to prevent autofill
        window.addEventListener('DOMContentLoaded', function() {
            document.getElementById('password').value = '';
            document.getElementById('confirm').value = '';
        });
    </script>
</body>
</html>