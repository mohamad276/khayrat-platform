<?php
session_start();
require 'db.php';

// جلب معلومات التبرع إذا كان موجود
$donation = null;
if (isset($_GET['donation_id'])) {
    $stmt = $pdo->prepare("
        SELECT d.*, c.title as campaign_title, u.name as user_name 
        FROM donations d 
        LEFT JOIN campaigns c ON d.campaign_id = c.id 
        LEFT JOIN users u ON d.user_id = u.id 
        WHERE d.id = ?
    ");
    $stmt->execute([$_GET['donation_id']]);
    $donation = $stmt->fetch();
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>شكرًا لتبرعك - منصة خيرات</title>
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@300;400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/theme.css">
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
            align-items: center;
            justify-content: center;
            color: var(--text-primary);
            padding: 2rem;
        }

        .thank-you-card {
            background: var(--card-bg);
            border-radius: 20px;
            padding: 3rem;
            box-shadow: 0 15px 35px var(--shadow-color);
            text-align: center;
            max-width: 600px;
            width: 100%;
            border: 1px solid var(--border-color);
        }

        .success-icon {
            background: linear-gradient(135deg, #28a745, #20c997);
            width: 100px;
            height: 100px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 2rem;
            font-size: 3rem;
            color: white;
        }

        h2 {
            color: var(--primary-color);
            margin-bottom: 1rem;
            font-size: 2rem;
        }

        p {
            color: var(--text-secondary);
            margin-bottom: 2rem;
            font-size: 1.1rem;
            line-height: 1.6;
        }

        .donation-details {
            background: var(--surface-color);
            border-radius: 10px;
            padding: 1.5rem;
            margin: 2rem 0;
            text-align: right;
            border: 1px solid var(--border-color);
        }

        .detail-item {
            display: flex;
            justify-content: space-between;
            margin-bottom: 0.5rem;
            padding: 0.5rem 0;
            border-bottom: 1px solid var(--border-color);
        }

        .detail-item:last-child {
            border-bottom: none;
            margin-bottom: 0;
        }

        .detail-label {
            color: var(--text-secondary);
            font-weight: 500;
        }

        .detail-value {
            color: var(--text-primary);
            font-weight: 600;
        }

        .btn-group {
            display: flex;
            gap: 1rem;
            justify-content: center;
            margin-top: 2rem;
            flex-wrap: wrap;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 1rem 2rem;
            border-radius: 10px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
        }

        .btn-secondary {
            background: #6c757d;
            color: white;
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(40, 167, 69, 0.4);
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
            margin-bottom: 2rem;
        }

        .theme-toggle:hover {
            background: var(--primary-color);
            color: white;
            transform: translateY(-2px);
        }

        @media (max-width: 768px) {
            body {
                padding: 1rem;
            }
            
            .thank-you-card {
                padding: 2rem;
            }
            
            .success-icon {
                width: 80px;
                height: 80px;
                font-size: 2.5rem;
            }
            
            h2 {
                font-size: 1.5rem;
            }
            
            .btn-group {
                flex-direction: column;
            }
            
            .btn {
                width: 100%;
                justify-content: center;
            }
        }
    </style>
</head>
<body>
    <button id="themeToggle" class="theme-toggle">
        <i class="fas fa-moon"></i>
    </button>

    <div class="thank-you-card">
        <div class="success-icon">
            <i class="fas fa-check"></i>
        </div>
        <h2>🙏 شكرًا لك!</h2>
        <p>تم استلام تبرعك بنجاح وسيتم استخدامه لدعم الحملة الخيرية. نقدر لك مساهمتك في صنع التغيير.</p>

        <?php if ($donation): ?>
            <div class="donation-details">
                <h3 style="color: var(--primary-color); margin-bottom: 1rem;">تفاصيل التبرع</h3>
                <div class="detail-item">
                    <span class="detail-label">المتبرع:</span>
                    <span class="detail-value"><?= htmlspecialchars($donation['user_name']) ?></span>
                </div>
                <div class="detail-item">
                    <span class="detail-label">الحملة:</span>
                    <span class="detail-value"><?= htmlspecialchars($donation['campaign_title']) ?></span>
                </div>
                <div class="detail-item">
                    <span class="detail-label">المبلغ:</span>
                    <span class="detail-value" style="color: var(--primary-color);">$<?= number_format($donation['amount'], 2) ?></span>
                </div>
                <div class="detail-item">
                    <span class="detail-label">الحالة:</span>
                    <span class="detail-value" style="color: #28a745;">✅ مؤكد</span>
                </div>
                <div class="detail-item">
                    <span class="detail-label">رقم التبرع:</span>
                    <span class="detail-value">#<?= $donation['id'] ?></span>
                </div>
                <div class="detail-item">
                    <span class="detail-label">التاريخ والوقت:</span>
                    <span class="detail-value"><?= date('Y-m-d H:i', strtotime($donation['created_at'])) ?></span>
                </div>
            </div>
        <?php endif; ?>

        <div class="btn-group">
            <a href="index.php" class="btn btn-primary">
                <i class="fas fa-home"></i>
                العودة للصفحة الرئيسية
            </a>
            <a href="donations_history.php" class="btn btn-secondary">
                <i class="fas fa-history"></i>
                عرض سجل التبرعات
            </a>
        </div>

        <div style="margin-top: 2rem; padding-top: 2rem; border-top: 1px solid var(--border-color);">
            <p style="color: var(--text-secondary); font-size: 0.9rem;">
                <i class="fas fa-shield-alt"></i> تمت العملية بنجاح وتم تأكيد التبرع تلقائياً
            </p>
        </div>
    </div>

    <script src="js/theme.js"></script>
    <script src="js/luxury-animations.js"></script>
    <script>
        // Add some celebration effects
        document.addEventListener('DOMContentLoaded', function() {
            const card = document.querySelector('.thank-you-card');
            card.style.opacity = '0';
            card.style.transform = 'translateY(30px)';
            card.style.transition = 'opacity 0.8s, transform 0.8s';
            
            setTimeout(() => {
                card.style.opacity = '1';
                card.style.transform = 'translateY(0)';
            }, 200);

            // Add confetti effect
            setTimeout(() => {
                createConfetti();
            }, 500);
        });

        function createConfetti() {
            const colors = ['#28a745', '#20c997', '#17a2b8', '#6f42c1', '#e83e8c'];
            
            for (let i = 0; i < 50; i++) {
                const confetti = document.createElement('div');
                confetti.style.position = 'fixed';
                confetti.style.width = '10px';
                confetti.style.height = '10px';
                confetti.style.background = colors[Math.floor(Math.random() * colors.length)];
                confetti.style.borderRadius = '50%';
                confetti.style.left = Math.random() * 100 + 'vw';
                confetti.style.top = '-20px';
                confetti.style.opacity = '0.8';
                confetti.style.zIndex = '9999';
                confetti.style.pointerEvents = 'none';
                document.body.appendChild(confetti);
                
                const animation = confetti.animate([
                    { transform: 'translateY(0) rotate(0deg)', opacity: 1 },
                    { transform: `translateY(${window.innerHeight + 20}px) rotate(${Math.random() * 360}deg)`, opacity: 0 }
                ], {
                    duration: 2000 + Math.random() * 3000,
                    easing: 'cubic-bezier(0.1, 0.8, 0.2, 1)'
                });
                
                animation.onfinish = () => confetti.remove();
            }
        }
    </script>
</body>
</html>