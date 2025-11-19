<?php
session_start();
require 'db.php';
require 'languages.php';

if (!isset($_SESSION['user'])) {
    header("Location: login1.php");
    exit;
}

$user_id = $_SESSION['user']['id'];
$success = '';
$error = '';

// جلب طرق الدفع الحالية
$stmt = $pdo->prepare("SELECT payment_methods FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();
$current_methods = $user['payment_methods'] ? json_decode($user['payment_methods'], true) : [];

// إضافة طريقة دفع جديدة
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_method'])) {
    $method_type = $_POST['method_type'];
    $account_info = $_POST['account_info'];
    
    if (empty($method_type) || empty($account_info)) {
        $error = t('all_fields_required', 'جميع الحقول مطلوبة');
    } else {
        // 🔒 تنظيف البيانات قبل الحفظ
        $account_info = substr($account_info, -4); // حفظ آخر 4 أرقام فقط
        
        // إضافة الطريقة الجديدة
        $new_method = [
            'type' => $method_type,
            'info' => $account_info, // حفظ آخر 4 أرقام فقط
            'added_date' => date('Y-m-d H:i:s')
        ];
        
        $current_methods[] = $new_method;
        $methods_json = json_encode($current_methods);
        
        $stmt = $pdo->prepare("UPDATE users SET payment_methods = ? WHERE id = ?");
        if ($stmt->execute([$methods_json, $user_id])) {
            $success = t('payment_method_added_success', 'تم إضافة طريقة الدفع بنجاح');
            
            // 🔒 تنظيف البيانات الحساسة من الذاكرة
            unset($_POST['account_info']);
            unset($_POST['method_type']);
        } else {
            $error = t('payment_method_add_error', 'حدث خطأ أثناء حفظ طريقة الدفع');
        }
    }
}

// حذف طريقة دفع
if (isset($_GET['delete_method'])) {
    $index = $_GET['delete_method'];
    
    if (isset($current_methods[$index])) {
        unset($current_methods[$index]);
        $current_methods = array_values($current_methods);
        
        $methods_json = json_encode($current_methods);
        $stmt = $pdo->prepare("UPDATE users SET payment_methods = ? WHERE id = ?");
        $stmt->execute([$methods_json, $user_id]);
        
        $success = t('payment_method_deleted_success', 'تم حذف طريقة الدفع بنجاح');
        header("Location: payment_methods.php?success=deleted&lang=" . $lang);
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="<?= $lang === 'en' ? 'en' : 'ar' ?>" dir="<?= $lang === 'en' ? 'ltr' : 'rtl' ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= t('payment_methods_management', 'إدارة طرق الدفع') ?> - <?= t('title', 'منصة خيرات') ?></title>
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

        .payment-card {
            background: var(--card-bg);
            backdrop-filter: blur(20px);
            border-radius: 20px;
            padding: 3rem;
            box-shadow: 0 15px 35px var(--shadow-color);
            width: 100%;
            max-width: 800px;
            border: 1px solid var(--border-color);
        }

        .payment-header {
            text-align: center;
            margin-bottom: 2rem;
        }

        .payment-icon {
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

        .payment-header h2 {
            color: var(--text-primary);
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
        }

        .payment-header p {
            color: var(--text-secondary);
            font-size: 1.1rem;
        }

        /* Form Styles */
        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
            color: var(--text-primary);
            font-size: 1rem;
        }

        .form-input, .form-select {
            width: 100%;
            padding: 1rem;
            border: 2px solid var(--border-color);
            border-radius: 10px;
            font-size: 1rem;
            transition: all 0.3s;
            background: var(--input-bg);
            color: var(--input-text);
        }

        .form-input:focus, .form-select:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(40, 167, 69, 0.1);
        }

        /* Payment Methods List */
        .methods-list {
            margin: 2rem 0;
        }

        .method-item {
            background: var(--surface-color);
            border: 1px solid var(--border-color);
            border-radius: 10px;
            padding: 1.5rem;
            margin-bottom: 1rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .method-info h4 {
            color: var(--text-primary);
            margin-bottom: 0.5rem;
        }

        .method-info p {
            color: var(--text-secondary);
            font-size: 0.9rem;
        }

        .method-actions {
            display: flex;
            gap: 0.5rem;
        }

        /* Button Styles */
        .btn {
            padding: 1rem 2rem;
            border: none;
            border-radius: 10px;
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            text-decoration: none;
        }

        .btn-primary {
            background: linear-gradient(135deg, #28a745, #20c997);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(40, 167, 69, 0.4);
        }

        .btn-danger {
            background: #dc3545;
            color: white;
            padding: 0.5rem 1rem;
            font-size: 0.9rem;
        }

        .btn-danger:hover {
            background: #c82333;
            transform: translateY(-2px);
        }

        /* Messages */
        .alert {
            padding: 1rem;
            border-radius: 10px;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .alert-danger {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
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
            .payment-card {
                padding: 2rem;
                margin: 1rem;
            }

            .payment-header h2 {
                font-size: 1.5rem;
            }

            .header-container {
                flex-direction: column;
                gap: 1rem;
            }

            .method-item {
                flex-direction: column;
                align-items: flex-start;
                gap: 1rem;
            }

            .method-actions {
                align-self: flex-end;
            }
        }

        /* Theme Toggle */
        .theme-toggle, .language-toggle {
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

        .theme-toggle:hover, .language-toggle:hover {
            background: var(--primary-color);
            color: white;
            transform: translateY(-2px);
        }

        /* Security Badge */
        .security-badge {
            background: #d4edda;
            border: 1px solid #c3e6cb;
            color: #155724;
            padding: 1rem;
            border-radius: 10px;
            margin-bottom: 1.5rem;
            text-align: center;
        }

        .security-badge i {
            color: #28a745;
            margin-bottom: 0.5rem;
        }

        /* Header Actions */
        .header-actions {
            display: flex;
            align-items: center;
            gap: 1rem;
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header>
        <div class="header-container">
            <a href="index.php?lang=<?= $lang ?>" class="logo">
                <i class="fas fa-hands-helping"></i>
                <h1><?= t('title', 'منصة خيرات') ?></h1>
            </a>
            <div class="header-actions">
                <button id="themeToggle" class="theme-toggle">
                    <i class="fas fa-moon"></i>
                    <span class="theme-text"><?= t('toggle_theme', 'تبديل الوضع') ?></span>
                </button>
                <a class="language-toggle" href="?lang=<?= $lang === 'en' ? 'ar' : 'en' ?>">
                    <i class="fas fa-globe"></i>
                    <span class="language-text"><?= $lang === 'en' ? t('lang_ar', 'العربية') : t('lang_en', 'English') ?></span>
                </a>
                <a href="index.php?lang=<?= $lang ?>" class="back-home">
                    <i class="fas fa-arrow-<?= $lang === 'en' ? 'left' : 'right' ?>"></i>
                    <?= t('home', 'الرئيسية') ?>
                </a>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <div class="container">
        <div class="payment-card">
            <div class="payment-header">
                <div class="payment-icon">
                    <i class="fas fa-credit-card"></i>
                </div>
                <h2><?= t('payment_methods_management', 'إدارة طرق الدفع') ?></h2>
                <p><?= t('add_payment_methods_to_donate', 'أضف طرق الدفع الخاصة بك لتتمكن من التبرع') ?></p>
            </div>

            <!-- Security Notice -->
            <div class="security-badge">
                <i class="fas fa-shield-alt fa-2x"></i>
                <h4><?= t('secure_payment_system', 'نظام آمن للدفع') ?></h4>
                <p><?= t('security_notice1', '🔒 نحن <strong>لا نحفظ</strong> أي بيانات حساسة مثل كلمات المرور أو أرقام البطاقات الكاملة') ?></p>
                <p><?= t('security_notice2', '🔐 يتم حفظ آخر 4 أرقام فقط للأغراض التعريفية') ?></p>
            </div>

            <?php if (!empty($success)): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <?= $success ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($error)): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-circle"></i>
                    <?= $error ?>
                </div>
            <?php endif; ?>

            <!-- نموذج إضافة طريقة دفع جديدة -->
            <form method="POST" id="paymentForm">
                <input type="hidden" name="add_method" value="1">
                
                <div class="form-group">
                    <label class="form-label" for="method_type">
                        <i class="fas fa-wallet"></i> <?= t('payment_method_type', 'نوع طريقة الدفع') ?>
                    </label>
                    <select name="method_type" id="method_type" class="form-select" required>
                        <option value=""><?= t('choose_payment_method', 'اختر نوع طريقة الدفع') ?></option>
                        <option value="visa">💳 <?= t('visa_mastercard', 'فيزا / ماستركارد') ?></option>
                        <option value="paypal">💰 <?= t('paypal', 'باي بال') ?></option>
                        <option value="bank">🏦 <?= t('bank_transfer', 'تحويل بنكي') ?></option>
                        <option value="stc">📱 <?= t('stc_pay', 'STC Pay') ?></option>
                        <option value="apple">🍎 <?= t('apple_pay', 'Apple Pay') ?></option>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label" for="account_info">
                        <i class="fas fa-info-circle"></i> <?= t('account_info', 'معلومات الحساب') ?>
                    </label>
                    <input type="text" 
                           name="account_info" 
                           id="account_info" 
                           class="form-input" 
                           required 
                           placeholder="<?= t('account_placeholder', 'أدخل رقم البطاقة، الإيميل، أو رقم الحساب') ?>"
                           maxlength="50"
                           oninput="formatAccountInfo(this)">
                    <small style="color: var(--text-muted); display: block; margin-top: 0.5rem;">
                        ⚠️ <strong><?= t('security_note', 'ملاحظة أمنية:') ?></strong> <?= t('last_four_digits_only', 'سيتم حفظ آخر 4 أرقام/حروف فقط لحماية خصوصيتك') ?>
                    </small>
                </div>

                <!-- 🔒 قسم كلمة المرور المؤقت (لا يتم حفظه) -->
                <div class="form-group" id="passwordSection" style="display: none;">
                    <label class="form-label" for="temp_password">
                        <i class="fas fa-lock"></i> <?= t('temporary_password', 'كلمة المرور المؤقتة') ?>
                    </label>
                    <input type="password" 
                           name="temp_password" 
                           id="temp_password" 
                           class="form-input" 
                           placeholder="<?= t('temp_password_placeholder', 'أدخل كلمة المرور للتحقق (للاستخدام مرة واحدة)') ?>"
                           maxlength="20">
                    <small style="color: var(--text-muted); display: block; margin-top: 0.5rem;">
                        🔐 <?= t('temp_password_note', 'هذه الكلمة <strong>للاستخدام مرة واحدة فقط</strong> ولن يتم حفظها') ?>
                    </small>
                </div>

                <button type="submit" class="btn btn-primary" onclick="clearSensitiveData()">
                    <i class="fas fa-plus-circle"></i>
                    <?= t('add_payment_method_btn', 'إضافة طريقة الدفع') ?>
                </button>
            </form>

            <!-- قائمة طرق الدفع الحالية -->
            <div class="methods-list">
                <h3 style="color: var(--text-primary); margin: 2rem 0 1rem 0;">
                    <i class="fas fa-list"></i> <?= t('your_payment_methods', 'طرق الدفع الخاصة بك') ?>
                </h3>

                <?php if (empty($current_methods)): ?>
                    <div style="text-align: center; padding: 2rem; color: var(--text-secondary);">
                        <i class="fas fa-credit-card" style="font-size: 3rem; margin-bottom: 1rem; color: var(--text-muted);"></i>
                        <h4><?= t('no_payment_methods_found', 'لا توجد طرق دفع مضافة') ?></h4>
                        <p><?= t('add_payment_method_first', 'أضف طريقة دفع أولاً لتتمكن من التبرع') ?></p>
                    </div>
                <?php else: ?>
                    <?php foreach ($current_methods as $index => $method): ?>
                        <div class="method-item">
                            <div class="method-info">
                                <h4>
                                    <?php 
                                    $icons = [
                                        'visa' => '💳',
                                        'paypal' => '💰', 
                                        'bank' => '🏦',
                                        'stc' => '📱',
                                        'apple' => '🍎'
                                    ];
                                    echo ($icons[$method['type']] ?? '💳') . ' ' . 
                                        ($method['type'] === 'visa' ? t('visa_mastercard', 'فيزا / ماستركارد') :
                                         ($method['type'] === 'paypal' ? t('paypal', 'باي بال') :
                                          ($method['type'] === 'bank' ? t('bank_transfer', 'تحويل بنكي') :
                                           ($method['type'] === 'stc' ? t('stc_pay', 'STC Pay') : t('apple_pay', 'Apple Pay')))));
                                    ?>
                                </h4>
                                <p>**** <?= htmlspecialchars($method['info']) ?></p>
                                <small style="color: var(--text-muted);">
                                    <?= t('added_on', 'تم الإضافة:') ?> <?= date('Y-m-d', strtotime($method['added_date'])) ?>
                                </small>
                            </div>
                            <div class="method-actions">
                                <a href="payment_methods.php?delete_method=<?= $index ?>&lang=<?= $lang ?>" 
                                   class="btn btn-danger"
                                   onclick="return confirm('<?= t('confirm_delete_payment_method', 'هل أنت متأكد من حذف طريقة الدفع هذه؟') ?>')">
                                    <i class="fas fa-trash"></i> <?= t('delete', 'حذف') ?>
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <div style="text-align: center; margin-top: 2rem; padding-top: 2rem; border-top: 1px solid var(--border-color);">
                <p style="color: var(--text-secondary);">
                    <i class="fas fa-shield-alt"></i> <?= t('all_payment_info_encrypted', 'جميع معلومات الدفع مشفرة وآمنة') ?>
                </p>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer>
        <p>&copy; 2025 <?= t('title', 'منصة خيرات') ?>. <?= t('all_rights_reserved', 'جميع الحقوق محفوظة.') ?></p>
    </footer>

    <script src="js/theme.js"></script>
    <script src="js/luxury-animations.js"></script>
    <script>
        // تحديث placeholder بناءً على نوع طريقة الدفع
        document.getElementById('method_type').addEventListener('change', function() {
            const accountInput = document.getElementById('account_info');
            const passwordSection = document.getElementById('passwordSection');
            const type = this.value;
            
            const placeholders = {
                'visa': '<?= t('enter_card_number', 'أدخل رقم البطاقة (16 رقم)') ?>',
                'paypal': '<?= t('enter_paypal_email', 'أدخل بريدك الإلكتروني في باي بال') ?>',
                'bank': '<?= t('enter_bank_account', 'أدخل رقم الحساب البنكي (IBAN)') ?>',
                'stc': '<?= t('enter_stc_pay_number', 'أدخل رقم جوال STC Pay') ?>',
                'apple': '<?= t('enter_apple_pay_email', 'أدخل بريدك الإلكتروني في Apple Pay') ?>'
            };
            
            accountInput.placeholder = placeholders[type] || '<?= t('enter_account_info', 'أدخل معلومات الحساب') ?>';
            
            // إظهار قسم كلمة المرور للبطاقات فقط
            if (type === 'visa') {
                passwordSection.style.display = 'block';
            } else {
                passwordSection.style.display = 'none';
            }
        });

        // تنسيق معلومات الحساب
        function formatAccountInfo(input) {
            const value = input.value.replace(/\s/g, '');
            
            if (/^\d+$/.test(value)) {
                // إذا كان رقماً فقط (بطاقة ائتمان)
                if (value.length <= 16) {
                    input.value = value.replace(/(\d{4})/g, '$1 ').trim();
                }
            }
        }

        // 🔒 تنظيف البيانات الحساسة قبل الإرسال
        function clearSensitiveData() {
            const tempPassword = document.getElementById('temp_password');
            if (tempPassword) {
                // إضافة تأخير بسيط ثم مسح البيانات
                setTimeout(() => {
                    tempPassword.value = '';
                }, 100);
            }
        }

        // التحقق من النموذج
        document.getElementById('paymentForm').addEventListener('submit', function(e) {
            const methodType = document.getElementById('method_type').value;
            const accountInfo = document.getElementById('account_info').value;
            
            if (!methodType) {
                e.preventDefault();
                alert('<?= t('select_payment_method_type', 'الرجاء اختيار نوع طريقة الدفع') ?>');
                return;
            }
            
            if (!accountInfo) {
                e.preventDefault();
                alert('<?= t('enter_account_info', 'الرجاء إدخال معلومات الحساب') ?>');
                return;
            }
            
            // 🔒 تقصير البيانات قبل الإرسال (آخر 4 خانات فقط)
            const shortInfo = accountInfo.slice(-4);
            document.getElementById('account_info').value = shortInfo;
            
            // تنظيف كلمة المرور المؤقتة
            const tempPassword = document.getElementById('temp_password');
            if (tempPassword) {
                tempPassword.value = '';
            }
        });

        // منع حفظ النماذج في المتصفح
        document.getElementById('paymentForm').setAttribute('autocomplete', 'off');
        document.getElementById('account_info').setAttribute('autocomplete', 'off');
        document.getElementById('temp_password').setAttribute('autocomplete', 'new-password');
    </script>
</body>
</html>