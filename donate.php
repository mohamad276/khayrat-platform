<?php
session_start();
require 'db.php';
require 'functions.php';
require 'languages.php';

// تحقق من تسجيل الدخول
if (!isset($_SESSION['user'])) {
    header("Location: login1.php");
    exit;
}

// تحقق من وجود رقم الحملة
if (!isset($_GET['id'])) {
    header("Location: index.php");
    exit;
}

$campaign_id = $_GET['id'];
$user_id = $_SESSION['user']['id'];

// جلب بيانات الحملة
$stmt = $pdo->prepare("SELECT * FROM campaigns WHERE id = ? AND status = 'active'");
$stmt->execute([$campaign_id]);
$campaign = $stmt->fetch();

if (!$campaign) {
    echo t('donation_not_found', '❌ الحملة غير موجودة أو غير نشطة.');
    exit;
}

// جلب طرق الدفع للمستخدم
try {
    $stmt = $pdo->prepare("SELECT payment_methods FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();
    $payment_methods = $user && $user['payment_methods'] ? json_decode($user['payment_methods'], true) : [];
} catch (PDOException $e) {
    $payment_methods = [];
    $db_error = t('db_error_load', 'خطأ في تحميل طرق الدفع: ') . $e->getMessage();
}

// 🔒 جلسة مؤقتة للتحقق من الدفع
if (!isset($_SESSION['payment_verification'])) {
    $_SESSION['payment_verification'] = [
        'attempts' => 0,
        'last_attempt' => null,
        'locked_until' => null
    ];
}

// عند إرسال النموذج
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $amount = floatval($_POST['amount']);
    $payment_method_index = $_POST['payment_method'];
    $temp_password = $_POST['temp_password'] ?? ''; // 🔒 كلمة المرور المؤقتة
    
    // التحقق من القفل
    if ($_SESSION['payment_verification']['locked_until'] && 
        time() < $_SESSION['payment_verification']['locked_until']) {
        $error = t('payment_locked', 'تم تجاوز عدد المحاولات المسموح بها. الرجاء المحاولة بعد 15 دقيقة.');
    }
    // التحقق من وجود طرق دفع
    elseif (empty($payment_methods)) {
        $error = t('no_payment_methods', 'يجب إضافة طريقة دفع قبل التبرع. الرجاء إضافة طريقة دفع أولاً.');
    }
    elseif ($amount <= 0) {
        $error = t('invalid_amount', 'الرجاء إدخال مبلغ صالح.');
    }
    elseif (!isset($payment_methods[$payment_method_index])) {
        $error = t('invalid_payment_method', 'طريقة الدفع المحددة غير صالحة.');
    }
    // 🔒 التحقق من كلمة المرور للبطاقات
    elseif ($payment_methods[$payment_method_index]['type'] === 'visa' && empty($temp_password)) {
        $error = t('password_required', 'يجب إدخال كلمة المرور المؤقتة للتحقق من عملية الدفع.');
        $_SESSION['payment_verification']['attempts']++;
    }
    // 🔒 التحقق من كلمة المرور
    elseif ($payment_methods[$payment_method_index]['type'] === 'visa' && !verifyTempPassword($temp_password)) {
        $error = t('incorrect_password', 'كلمة المرور غير صحيحة. الرجاء المحاولة مرة أخرى.');
        $_SESSION['payment_verification']['attempts']++;
        
        // قفل النظام بعد 3 محاولات فاشلة
        if ($_SESSION['payment_verification']['attempts'] >= 3) {
            $_SESSION['payment_verification']['locked_until'] = time() + 900; // 15 دقيقة
            $error = t('payment_locked', 'تم تجاوز عدد المحاولات المسموح بها. الرجاء المحاولة بعد 15 دقيقة.');
        }
    }
    else {
        try {
            // 🔒 تنظيف كلمة المرور من الذاكرة
            unset($_POST['temp_password']);
            
            // بدء transaction
            $pdo->beginTransaction();

            // إدخال التبرع (مؤكد تلقائياً)
            $stmt = $pdo->prepare("INSERT INTO donations (user_id, campaign_id, amount, payment_method, status, created_at) 
                                   VALUES (?, ?, ?, ?, 'confirmed', NOW())");
            $payment_method_type = $payment_methods[$payment_method_index]['type'];
            $stmt->execute([$user_id, $campaign_id, $amount, $payment_method_type]);

            $donation_id = $pdo->lastInsertId();

            // تحديث المبلغ المجمع في الحملة
            $stmt = $pdo->prepare("UPDATE campaigns SET collected_amount = collected_amount + ? WHERE id = ?");
            $stmt->execute([$amount, $campaign_id]);

            // إنشاء سجل معاملة (confirmed)
            $stmt = $pdo->prepare("INSERT INTO transactions (donation_id, payment_method, payment_status, created_at) 
                                   VALUES (?, ?, 'confirmed', NOW())");
            $stmt->execute([$donation_id, $payment_method_type]);

            // 🔒 إعادة تعيين محاولات التحقق
            $_SESSION['payment_verification']['attempts'] = 0;
            $_SESSION['payment_verification']['locked_until'] = null;

            // تأكيد العملية
            $pdo->commit();

            // ✅ إرسال إشعارات متقدمة بعد التبرع
            addAdvancedNotification(
                $user_id,
                t('donation_success_title', 'تبرع ناجح! 🎉'),
                t('donation_success_message', 'تم تأكيد تبرعك بمبلغ $') . number_format($amount, 2) . t('for_campaign', ' للحملة ') . "'" . $campaign['title'] . "'. " . t('thank_you_support', 'شكراً لدعمك!'),
                'donation',
                $donation_id,
                'donation_success',
                "thank_you.php?donation_id=" . $donation_id
            );

            // ✅ فتح الإنجازات الجديدة
            $new_achievements = checkAndAwardAchievements($user_id);

            // ✅ إشعار إذا تم فتح إنجازات جديدة
            if (!empty($new_achievements)) {
                addAdvancedNotification(
                    $user_id,
                    t('new_achievements_title', 'إنجازات جديدة! 🏆'),
                    t('new_achievements_message', 'تهانينا! لقد فتحت ') . count($new_achievements) . t('new_achievements_count', ' إنجاز جديد بعد تبرعك.'),
                    'achievement',
                    null,
                    'achievement_unlock',
                    "profile.php#achievements"
                );
            }

            // ✅ إشعار لصاحب الحملة (إذا كان مختلف عن المتبرع)
            $campaign_owner = getCampaignOwner($campaign_id);
            if ($campaign_owner && $campaign_owner != $user_id) {
                addAdvancedNotification(
                    $campaign_owner,
                    t('new_donation_title', 'تبرع جديد! 💰'),
                    t('new_donation_message', 'تهانينا! تبرع جديد بمبلغ $') . number_format($amount, 2) . t('for_your_campaign', ' لحملتك ') . "'" . $campaign['title'] . "'.",
                    'donation',
                    $donation_id,
                    'campaign_donation',
                    "admin/donations.php"
                );
            }

            // إعادة التوجيه لصفحة الشكر مع الحفاظ على المعلمة
            header("Location: thank_you.php?donation_id=" . $donation_id . "&lang=" . $lang);
            exit;

        } catch (PDOException $e) {
            $pdo->rollBack();
            $error = t('donation_failed', '❌ فشل في التبرع: ') . $e->getMessage();
            
            // ✅ إشعار بالفشل
            addAdvancedNotification(
                $user_id,
                t('donation_failed_title', 'فشل في التبرع ❌'),
                t('donation_failed_message', 'عذراً، حدث خطأ أثناء معالجة تبرعك. الرجاء المحاولة مرة أخرى.'),
                'danger',
                null,
                'donation_failed'
            );
        }
    }
    
    // 🔒 تحديث وقت آخر محاولة
    $_SESSION['payment_verification']['last_attempt'] = time();
}

// 🔒 دالة التحقق من كلمة المرور المؤقتة
function verifyTempPassword($password) {
    // في بيئة حقيقية، هنا يتم التواصل مع بوابة الدفع للتحقق
    // للتوضيح، نتحقق من أن كلمة المرور غير فارغة وليست قصيرة جداً
    return !empty($password) && strlen($password) >= 3;
}
?>

<!DOCTYPE html>
<html lang="<?= $lang === 'en' ? 'en' : 'ar' ?>" dir="<?= $lang === 'en' ? 'ltr' : 'rtl' ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= t('donate_to', 'تبرع لحملة') ?> <?= htmlspecialchars($campaign['title']) ?> - <?= t('title','منصة خيرات') ?></title>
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

        .donation-card {
            background: var(--card-bg);
            backdrop-filter: blur(20px);
            border-radius: 20px;
            padding: 3rem;
            box-shadow: 0 15px 35px var(--shadow-color);
            width: 100%;
            max-width: 500px;
            border: 1px solid var(--border-color);
        }

        .donation-header {
            text-align: center;
            margin-bottom: 2rem;
        }

        .donation-icon {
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

        .donation-header h2 {
            color: var(--text-primary);
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
        }

        .donation-header p {
            color: var(--text-secondary);
            font-size: 1.1rem;
        }

        .campaign-info {
            background: var(--surface-color);
            padding: 1.5rem;
            border-radius: 15px;
            margin-bottom: 2rem;
            border: 1px solid var(--border-color);
        }

        .campaign-info h3 {
            color: var(--primary-color);
            margin-bottom: 1rem;
            font-size: 1.3rem;
        }

        .campaign-stats {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
            margin-bottom: 1rem;
        }

        .stat-item {
            text-align: center;
            padding: 1rem;
            background: var(--background-color);
            border-radius: 10px;
        }

        .stat-value {
            font-size: 1.2rem;
            font-weight: 700;
            color: var(--primary-color);
            margin-bottom: 0.5rem;
        }

        .stat-label {
            color: var(--text-secondary);
            font-size: 0.9rem;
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

        .input-with-icon {
            position: relative;
        }

        .currency-symbol {
            position: absolute;
            left: 1rem;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-muted);
            font-weight: 500;
        }

        .input-with-icon .form-input {
            padding-left: 2.5rem;
        }

        /* Messages */
        .error-message {
            background: #f8d7da;
            border: 1px solid #f5c6cb;
            color: #721c24;
            padding: 1rem;
            border-radius: 10px;
            margin-bottom: 1.5rem;
            font-size: 0.9rem;
            text-align: center;
        }

        .warning-message {
            background: #fff3cd;
            border: 1px solid #ffeaa7;
            color: #856404;
            padding: 1.5rem;
            border-radius: 10px;
            margin-bottom: 1.5rem;
            font-size: 0.9rem;
            text-align: center;
        }

        .success-message {
            background: #d4edda;
            border: 1px solid #c3e6cb;
            color: #155724;
            padding: 1rem;
            border-radius: 10px;
            margin-bottom: 1.5rem;
            font-size: 0.9rem;
            text-align: center;
        }

        .add-method-btn {
            background: #007bff;
            color: white;
            padding: 0.8rem 1.5rem;
            border-radius: 8px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            margin-top: 1rem;
            transition: all 0.3s;
            border: none;
            cursor: pointer;
            font-size: 0.9rem;
        }

        .add-method-btn:hover {
            background: #0056b3;
            transform: translateY(-2px);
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

        .btn-primary:hover:not(:disabled) {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(40, 167, 69, 0.4);
        }

        .btn-primary:disabled {
            background: #6c757d;
            cursor: not-allowed;
            transform: none;
        }

        .btn-secondary {
            background: #6c757d;
            color: white;
        }

        .btn-secondary:hover {
            background: #545b62;
            transform: translateY(-2px);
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
            .donation-card {
                padding: 2rem;
                margin: 1rem;
            }

            .donation-header h2 {
                font-size: 1.5rem;
            }

            .header-container {
                flex-direction: column;
                gap: 1rem;
            }

            .campaign-stats {
                grid-template-columns: 1fr;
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

        .payment-methods-list {
            background: var(--surface-color);
            border-radius: 10px;
            padding: 1rem;
            margin-bottom: 1rem;
            border: 1px solid var(--border-color);
        }

        .payment-method-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0.5rem;
            margin-bottom: 0.5rem;
            background: var(--background-color);
            border-radius: 8px;
        }

        .payment-method-info {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        /* Amount Warning */
        .amount-warning {
            background: #fff3cd;
            border: 1px solid #ffeaa7;
            color: #856404;
            padding: 0.75rem;
            border-radius: 8px;
            margin-top: 0.5rem;
            font-size: 0.9rem;
            display: none;
        }

        /* Security Styles */
        .security-notice {
            background: #fff3cd;
            border: 1px solid #ffeaa7;
            color: #856404;
            padding: 1rem;
            border-radius: 10px;
            margin-bottom: 1.5rem;
            font-size: 0.9rem;
        }
        
        .password-section {
            background: var(--surface-color);
            border: 1px solid var(--border-color);
            border-radius: 10px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
        }
        
        .attempts-warning {
            background: #f8d7da;
            border: 1px solid #f5c6cb;
            color: #721c24;
            padding: 1rem;
            border-radius: 10px;
            margin-bottom: 1.5rem;
            display: none;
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
            <div style="display: flex; align-items: center; gap: 1rem;">
                <button id="themeToggle" class="theme-toggle">
                    <i class="fas fa-moon"></i>
                </button>
                <a href="index.php?lang=<?= $lang ?>" class="back-home">
                    <i class="fas fa-arrow-<?= $lang === 'en' ? 'left' : 'right' ?>"></i>
                    <?= t('home','الرئيسية') ?>
                </a>
                <a class="theme-toggle" href="?id=<?= $campaign_id ?>&lang=<?= $lang === 'en' ? 'ar' : 'en' ?>">
                    <i class="fas fa-globe"></i>
                    <span class="theme-text"><?= $lang === 'en' ? t('lang_ar','العربية') : t('lang_en','English') ?></span>
                </a>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <div class="container">
        <div class="donation-card">
            <div class="donation-header">
                <div class="donation-icon">
                    <i class="fas fa-donate"></i>
                </div>
                <h2><?= t('donate_now', 'تبرع الآن') ?></h2>
                <p><?= t('donate_subtitle', 'ادعم الحملة وساهم في صنع التغيير') ?></p>
            </div>

            <!-- 🔒 إشعار أمني -->
            <div class="security-notice">
                <i class="fas fa-shield-alt"></i>
                <strong><?= t('secure_system', 'نظام دفع آمن:') ?></strong> <?= t('security_notice', 'نحن <strong>لا نحفظ</strong> أي بيانات حساسة. كلمات المرور تستخدم للتحقق مرة واحدة فقط ثم يتم مسحها.') ?>
            </div>

            <!-- Campaign Info -->
            <div class="campaign-info">
                <h3><?= htmlspecialchars($campaign['title']) ?></h3>
                <p style="color: var(--text-secondary); margin-bottom: 1rem;"><?= htmlspecialchars($campaign['description']) ?></p>
                <div class="campaign-stats">
                    <div class="stat-item">
                        <div class="stat-value">$<?= number_format($campaign['goal_amount'], 2) ?></div>
                        <div class="stat-label"><?= t('campaign_goal', 'الهدف') ?></div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-value">$<?= number_format($campaign['collected_amount'], 2) ?></div>
                        <div class="stat-label"><?= t('amount_raised', 'المجموع') ?></div>
                    </div>
                </div>
                <?php
                $progress = $campaign['goal_amount'] > 0 ? ($campaign['collected_amount'] / $campaign['goal_amount']) * 100 : 0;
                $progress = min($progress, 100);
                ?>
                <div style="background: var(--border-color); height: 8px; border-radius: 4px; overflow: hidden; margin-top: 1rem;">
                    <div style="background: linear-gradient(90deg, #28a745, #20c997); height: 100%; width: <?= $progress ?>%; border-radius: 4px; transition: width 0.3s;"></div>
                </div>
                <div style="display: flex; justify-content: space-between; margin-top: 0.5rem; font-size: 0.9rem; color: var(--text-secondary);">
                    <span><?= t('progress_rate', 'معدل الإنجاز') ?></span>
                    <span><?= number_format($progress, 1) ?>%</span>
                </div>
            </div>

            <?php if (isset($db_error)): ?>
                <div class="error-message">
                    <i class="fas fa-exclamation-circle"></i>
                    <?= htmlspecialchars($db_error) ?>
                </div>
            <?php endif; ?>

            <?php if (empty($payment_methods)): ?>
                <div class="warning-message">
                    <i class="fas fa-exclamation-triangle"></i>
                    <strong><?= t('add_payment_method', 'يجب إضافة طريقة دفع قبل التبرع') ?></strong>
                    <p style="margin: 0.5rem 0;"><?= t('no_payment_methods_message', 'لا توجد طرق دفع مضافة لحسابك. الرجاء إضافة طريقة دفع أولاً.') ?></p>
                    <a href="payment_methods.php?lang=<?= $lang ?>" class="add-method-btn">
                        <i class="fas fa-plus-circle"></i>
                        <?= t('add_new_payment_method', 'إضافة طريقة دفع جديدة') ?>
                    </a>
                </div>
            <?php endif; ?>

            <?php if (!empty($error)): ?>
                <div class="error-message">
                    <i class="fas fa-exclamation-circle"></i>
                    <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <!-- 🔒 تحذير المحاولات -->
            <div class="attempts-warning" id="attemptsWarning" style="display: <?= $_SESSION['payment_verification']['attempts'] > 0 ? 'block' : 'none' ?>;">
                <i class="fas fa-exclamation-triangle"></i>
                <strong><?= t('warning', 'تحذير:') ?></strong> <?= t('attempts_remaining', 'لديك') ?> <?= 3 - $_SESSION['payment_verification']['attempts'] ?> <?= t('attempts_left', 'محاولة متبقية قبل قفل النظام.') ?>
            </div>

            <?php if ($_SESSION['payment_verification']['locked_until'] && time() < $_SESSION['payment_verification']['locked_until']): ?>
                <div class="error-message">
                    <i class="fas fa-lock"></i>
                    <strong><?= t('system_locked', 'النظام مؤقتاً مغلق') ?></strong>
                    <p style="margin: 0.5rem 0;"><?= t('too_many_attempts', 'تم تجاوز عدد المحاولات المسموح بها. الرجاء المحاولة بعد') ?> <?= ceil(($_SESSION['payment_verification']['locked_until'] - time()) / 60) ?> <?= t('minutes', 'دقيقة.') ?></p>
                </div>
            <?php else: ?>
                <form method="POST" autocomplete="off" id="donationForm" <?= empty($payment_methods) ? 'onsubmit="event.preventDefault(); showPaymentMethodAlert();"' : '' ?>>
                    <div class="form-group">
                        <label class="form-label" for="amount">
                            <i class="fas fa-money-bill-wave"></i> <?= t('donation_amount', 'مبلغ التبرع ($)') ?>
                        </label>
                        <div class="input-with-icon">
                            <span class="currency-symbol">$</span>
                            <input type="number" 
                                   name="amount" 
                                   id="amount" 
                                   class="form-input" 
                                   required 
                                   min="1"
                                   step="0.01"
                                   placeholder="0.00"
                                   style="padding-left: 2.5rem;"
                                   <?= empty($payment_methods) ? 'disabled' : '' ?>>
                        </div>
                        <div id="amountWarning" class="amount-warning"></div>
                        <div style="font-size: 0.8rem; color: var(--text-muted); margin-top: 0.5rem;">
                            <?= t('enter_amount_usd', 'أدخل المبلغ بالدولار الأمريكي') ?>
                        </div>
                    </div>

                    <?php if (!empty($payment_methods)): ?>
                        <div class="form-group">
                            <label class="form-label" for="payment_method">
                                <i class="fas fa-credit-card"></i> <?= t('payment_method', 'طريقة الدفع') ?>
                            </label>
                            
                            <div class="payment-methods-list">
                                <?php foreach ($payment_methods as $index => $method): ?>
                                    <div class="payment-method-item">
                                        <div class="payment-method-info">
                                            <input type="radio" 
                                                   name="payment_method" 
                                                   id="payment_<?= $index ?>" 
                                                   value="<?= $index ?>" 
                                                   required
                                                   <?= $index === 0 ? 'checked' : '' ?>
                                                   onchange="togglePasswordSection(this)">
                                            <label for="payment_<?= $index ?>" style="margin: 0; cursor: pointer;">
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
                                                - ****<?= htmlspecialchars($method['info']) ?>
                                            </label>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            
                            <div style="text-align: center; margin-top: 1rem;">
                                <a href="payment_methods.php?lang=<?= $lang ?>" class="add-method-btn">
                                    <i class="fas fa-plus-circle"></i>
                                    <?= t('add_new_payment_method', 'إضافة طريقة دفع جديدة') ?>
                                </a>
                            </div>
                        </div>

                        <!-- 🔒 قسم كلمة المرور المؤقتة -->
                        <div class="password-section" id="passwordSection" style="display: none;">
                            <h4 style="color: var(--primary-color); margin-bottom: 1rem;">
                                <i class="fas fa-lock"></i> <?= t('security_verification', 'التحقق الأمني') ?>
                            </h4>
                            <div class="form-group">
                                <label class="form-label" for="temp_password">
                                    <i class="fas fa-key"></i> <?= t('payment_password', 'كلمة المرور المؤقتة') ?>
                                </label>
                                <input type="password" 
                                       name="temp_password" 
                                       id="temp_password" 
                                       class="form-input" 
                                       placeholder="<?= t('password_placeholder', 'أدخل كلمة المرور للتحقق من عملية الدفع') ?>"
                                       maxlength="20"
                                       autocomplete="new-password">
                                <small style="color: var(--text-muted); display: block; margin-top: 0.5rem;">
                                    🔐 <?= t('password_note', 'هذه الكلمة <strong>للاستخدام مرة واحدة فقط</strong> وسيتم مسحها فوراً بعد التحقق') ?>
                                </small>
                            </div>
                        </div>
                    <?php endif; ?>

                    <button type="submit" class="btn btn-primary" <?= empty($payment_methods) ? 'disabled' : '' ?> onclick="clearSensitiveData()">
                        <i class="fas fa-donate"></i>
                        <?= t('confirm_donation', 'تأكيد التبرع') ?>
                    </button>
                </form>
            <?php endif; ?>

            <div style="text-align: center; margin-top: 2rem; padding-top: 2rem; border-top: 1px solid var(--border-color);">
                <p style="color: var(--text-secondary); font-size: 0.9rem;">
                    <i class="fas fa-lock"></i> <?= t('secure_transactions', 'جميع المعاملات مؤمنة ومشفرة') ?>
                </p>
                <p style="color: var(--text-muted); font-size: 0.8rem; margin-top: 0.5rem;">
                    <i class="fas fa-bell"></i> <?= t('instant_notifications', 'ستتلقى إشعارات فورية بعد التبرع') ?>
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
        function showPaymentMethodAlert() {
            alert('<?= t('add_payment_first', 'يجب إضافة طريقة دفع قبل التبرع. الرجاء النقر على "إضافة طريقة دفع جديدة" أولاً.') ?>');
        }

        // 🔒 تبديل قسم كلمة المرور عند تحميل الصفحة وعند التغيير
        function togglePasswordSection(radio = null) {
            const passwordSection = document.getElementById('passwordSection');
            
            // إذا تم استدعاء الدالة من حدث تغيير
            if (radio) {
                const methodType = radio.parentElement.textContent.includes('<?= t('visa_mastercard', 'فيزا') ?>') ? 'visa' : 'other';
                
                if (methodType === 'visa') {
                    passwordSection.style.display = 'block';
                } else {
                    passwordSection.style.display = 'none';
                }
            } 
            // إذا تم استدعاء الدالة عند تحميل الصفحة
            else {
                const selectedMethod = document.querySelector('input[name="payment_method"]:checked');
                if (selectedMethod) {
                    const methodType = selectedMethod.parentElement.textContent.includes('<?= t('visa_mastercard', 'فيزا') ?>') ? 'visa' : 'other';
                    
                    if (methodType === 'visa') {
                        passwordSection.style.display = 'block';
                    } else {
                        passwordSection.style.display = 'none';
                    }
                }
            }
        }

        // 🔒 تنظيف البيانات الحساسة
        function clearSensitiveData() {
            const tempPassword = document.getElementById('temp_password');
            if (tempPassword) {
                // إضافة تأخير بسيط ثم مسح البيانات
                setTimeout(() => {
                    tempPassword.value = '';
                }, 100);
            }
        }

        // Form validation
        document.getElementById('donationForm').addEventListener('submit', function(e) {
            const amount = document.getElementById('amount').value;
            
            if (!amount || amount <= 0) {
                e.preventDefault();
                alert('<?= t('enter_valid_amount', 'الرجاء إدخال مبلغ تبرع صالح') ?>');
                return;
            }

            const paymentMethod = document.querySelector('input[name="payment_method"]:checked');
            if (!paymentMethod) {
                e.preventDefault();
                alert('<?= t('select_payment_method', 'الرجاء اختيار طريقة الدفع') ?>');
                return;
            }

            // 🔒 التحقق من كلمة المرور للبطاقات
            const methodType = paymentMethod.parentElement.textContent.includes('<?= t('visa_mastercard', 'فيزا') ?>') ? 'visa' : 'other';
            const tempPassword = document.getElementById('temp_password');
            
            if (methodType === 'visa' && (!tempPassword || !tempPassword.value)) {
                e.preventDefault();
                alert('<?= t('password_required', 'يجب إدخال كلمة المرور المؤقتة للتحقق من عملية الدفع') ?>');
                return;
            }

            // 🔒 تنظيف كلمة المرور قبل الإرسال
            if (tempPassword) {
                setTimeout(() => {
                    tempPassword.value = '';
                }, 50);
            }
        });

        // Auto-format amount input
        document.getElementById('amount').addEventListener('blur', function() {
            if (this.value) {
                this.value = parseFloat(this.value).toFixed(2);
            }
        });

        // Amount warning system
        document.getElementById('amount').addEventListener('input', function() {
            const amount = parseFloat(this.value) || 0;
            const warningDiv = document.getElementById('amountWarning');
            
            if (amount > 1000) {
                warningDiv.innerHTML = '<i class="fas fa-exclamation-triangle"></i> <?= t('large_amount_warning', 'هذا مبلغ كبير! تأكد من صحة المبلغ.') ?>';
                warningDiv.style.display = 'block';
                warningDiv.style.background = '#f8d7da';
                warningDiv.style.color = '#721c24';
                warningDiv.style.border = '1px solid #f5c6cb';
            } else if (amount > 100) {
                warningDiv.innerHTML = '<i class="fas fa-heart"></i> <?= t('generous_donation', 'شكراً لك على هذا التبرع الكريم! ستساهم في صنع فرق كبير.') ?>';
                warningDiv.style.display = 'block';
                warningDiv.style.background = '#d4edda';
                warningDiv.style.color = '#155724';
                warningDiv.style.border = '1px solid #c3e6cb';
            } else if (amount > 0) {
                warningDiv.innerHTML = '<i class="fas fa-smile"></i> <?= t('every_donation_matters', 'كل تبرع يهم! شكراً لدعمك.') ?>';
                warningDiv.style.display = 'block';
                warningDiv.style.background = '#d1ecf1';
                warningDiv.style.color = '#0c5460';
                warningDiv.style.border = '1px solid #bee5eb';
            } else {
                warningDiv.style.display = 'none';
            }
        });

        // Focus on amount input if enabled
        <?php if (!empty($payment_methods)): ?>
            document.addEventListener('DOMContentLoaded', function() {
                document.getElementById('amount').focus();
                
                // 🔒 التحقق من طريقة الدفع المختارة عند تحميل الصفحة
                togglePasswordSection();
                
                // إضافة مستمعات الأحداث لجميع أزرار الاختيار
                const paymentRadios = document.querySelectorAll('input[name="payment_method"]');
                paymentRadios.forEach(radio => {
                    radio.addEventListener('change', function() {
                        togglePasswordSection(this);
                    });
                });
            });
        <?php endif; ?>

        // منع حفظ النماذج في المتصفح
        document.getElementById('donationForm').setAttribute('autocomplete', 'off');
        const tempPassword = document.getElementById('temp_password');
        if (tempPassword) {
            tempPassword.setAttribute('autocomplete', 'new-password');
        }
    </script>
</body>
</html>