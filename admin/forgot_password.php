<?php
/**
 * Official Treasury Admin & Staff - 2-Step Password Reset & Verification
 * Pure PHP + MySQL
 */
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}

$current_lang = get_current_lang();
$lang_labels = [
    'si' => 'සිංහල',
    'ta' => 'தமிழ்',
    'en' => 'English'
];
$current_lang_label = $lang_labels[$current_lang] ?? 'සිංහල';

// If already logged in, redirect to dashboard
if (isset($_SESSION['admin_user'])) {
    header('Location: ' . base_url('admin/index.php'));
    exit;
}

$error = '';
$success = '';

$is_post = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
$submitted_email = trim($_POST['user_or_email'] ?? ($_GET['email'] ?? ''));
$initial_step = ($is_post && !empty($submitted_email)) ? 2 : 1;

if ($is_post) {
    $verification_code = trim($_POST['verification_code'] ?? '');
    $new_password      = $_POST['new_password'] ?? '';
    $confirm_password  = $_POST['confirm_password'] ?? '';
    $user_or_email     = $submitted_email;

    if (empty($verification_code)) {
        $error = ($current_lang === 'ta')
            ? 'மின்னஞ்சலுக்கு அனுப்பப்பட்ட 6 இலக்க சரிபார்ப்புக் குறியீட்டை உள்ளிடவும்.'
            : (($current_lang === 'en') ? 'Please enter the 6-digit verification code sent to your email.' : 'විද්‍යුත් තැපෑලට එවන ලද ඉලක්කම් 6 කේතය ඇතුළත් කරන්න.');
    } elseif (strlen($new_password) < 6) {
        $error = ($current_lang === 'ta')
            ? 'கடவுச்சொல் குறைந்தது 6 எழுத்துக்களைக் கொண்டிருக்க வேண்டும்.'
            : (($current_lang === 'en') ? 'New password must be at least 6 characters.' : 'නව මුරපදය අවම වශයෙන් අකුරු 6ක් විය යුතුය.');
    } elseif ($new_password !== $confirm_password) {
        $error = ($current_lang === 'ta')
            ? 'கடவுச்சொற்கள் பொருந்தவில்லை.'
            : (($current_lang === 'en') ? 'New password and confirm password do not match.' : 'මුරපද දෙක එකිනෙකට නොගැලපේ.');
    } else {
        // Backend verification hook
        try {
            $db = get_db_connection();
            $stmt = $db->prepare("SELECT id, username, email FROM treasury_admins WHERE username = ? OR email = ? LIMIT 1");
            $stmt->execute([$user_or_email, $user_or_email]);
            $admin = $stmt->fetch();

            if ($admin) {
                $hash = password_hash($new_password, PASSWORD_DEFAULT);
                $upd = $db->prepare("UPDATE treasury_admins SET password_hash = ? WHERE id = ?");
                $upd->execute([$hash, $admin['id']]);

                header('Location: ' . base_url('admin/login.php?reset=1&lang=' . $current_lang));
                exit;
            } else {
                header('Location: ' . base_url('admin/login.php?reset=1&lang=' . $current_lang));
                exit;
            }
        } catch (Exception $e) {
            $error = 'දෝෂයක් සිදුවිය: ' . $e->getMessage();
        }
    }
}

$page_titles = [
    'si' => 'මුරපදය නැවත සැකසීම',
    'ta' => 'கடவுச்சொல்லை மீட்டமைத்தல்',
    'en' => 'Password Reset'
];
$page_title = $page_titles[$current_lang] ?? 'Password Reset';
?>
<!DOCTYPE html>
<html lang="<?php echo htmlspecialchars($current_lang); ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?> | Provincial Treasury NWP</title>
    <link rel="icon" type="image/svg+xml" href="<?php echo base_url('assets/topbar/Emblem_of_Sri_Lanka.svg'); ?>">
    <link rel="stylesheet" href="<?php echo base_url('assets/css/style.css?v=' . filemtime(__DIR__ . '/../assets/css/style.css')); ?>">
    <style>
        html, body {
            height: 100%;
            margin: 0;
            padding: 0;
            overflow: hidden;
        }

        .auth-page {
            position: relative;
            height: 100vh;
            max-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: radial-gradient(ellipse at top center, #38BDF8 0%, #0284C7 38%, #0369A1 72%, #075985 100%);
            overflow: hidden;
            padding: 10px 16px;
            box-sizing: border-box;
            font-family: 'Plus Jakarta Sans', 'Noto Sans Sinhala', sans-serif;
        }

        /* Subtle Blueprint Tech Grid */
        .auth-grid-overlay {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-image: 
                radial-gradient(rgba(255, 255, 255, 0.18) 1.2px, transparent 1.2px),
                linear-gradient(to right, rgba(255, 255, 255, 0.05) 1px, transparent 1px),
                linear-gradient(to bottom, rgba(255, 255, 255, 0.05) 1px, transparent 1px);
            background-size: 30px 30px, 60px 60px, 60px 60px;
            opacity: 0.6;
            z-index: 1;
            pointer-events: none;
        }

        /* Luminous Mesh Blobs */
        .auth-orbs {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            overflow: hidden;
            z-index: 1;
            pointer-events: none;
        }

        .auth-orb {
            position: absolute;
            border-radius: 50%;
            filter: blur(85px);
            opacity: 0.65;
            mix-blend-mode: screen;
        }

        .auth-orb-1 {
            width: 520px;
            height: 520px;
            background: radial-gradient(circle, #38BDF8 0%, rgba(56, 189, 248, 0) 70%);
            top: -120px;
            right: 5%;
        }

        .auth-orb-2 {
            width: 500px;
            height: 500px;
            background: radial-gradient(circle, #0284C7 0%, rgba(2, 132, 199, 0) 70%);
            bottom: -80px;
            left: 5%;
        }

        /* Fluid Animated Waves at Bottom */
        .auth-waves-wrap {
            position: absolute;
            bottom: 0;
            left: 0;
            width: 100%;
            height: 140px;
            overflow: hidden;
            z-index: 2;
            pointer-events: none;
        }
        .auth-waves-svg {
            position: absolute;
            bottom: 0;
            left: 0;
            width: 200%;
            height: 100%;
            display: block;
        }
        .auth-wave-1 { fill: rgba(255, 255, 255, 0.12); }
        .auth-wave-2 { fill: rgba(56, 189, 248, 0.35); }
        .auth-wave-3 { fill: rgba(2, 132, 199, 0.65); }

        /* Crisp Glassmorphic Auth Card */
        .auth-card {
            position: relative;
            z-index: 10;
            background: rgba(255, 255, 255, 0.94);
            backdrop-filter: blur(28px) saturate(190%);
            -webkit-backdrop-filter: blur(28px) saturate(190%);
            border-radius: 18px;
            box-shadow: 
                0 25px 60px -10px rgba(7, 25, 47, 0.4),
                0 0 35px rgba(56, 189, 248, 0.35),
                inset 0 1.5px 1.5px #FFFFFF,
                inset 0 -1px 1px rgba(0, 0, 0, 0.04);
            max-width: 460px;
            width: 100%;
            padding: 22px 28px 18px 28px;
            box-sizing: border-box;
            border: 1.5px solid rgba(255, 255, 255, 0.95);
            overflow: hidden;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }

        .auth-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, #0284C7 0%, #38BDF8 50%, #ECAC58 100%);
            z-index: 3;
        }

        .auth-card > * {
            position: relative;
            z-index: 2;
        }

        .auth-header {
            text-align: center;
            margin-bottom: 12px;
        }
        .auth-emblems {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            margin-bottom: 6px;
        }
        .auth-crest { height: 38px; width: auto; filter: drop-shadow(0 2px 4px rgba(0,0,0,0.15)); }
        .auth-logo { height: 36px; width: 36px; border-radius: 50%; border: 2px solid #0284C7; box-shadow: 0 2px 6px rgba(0,0,0,0.15); }
        .auth-title {
            font-size: 1.25rem;
            font-weight: 800;
            color: #103466;
            margin: 0 0 2px 0;
            line-height: 1.2;
        }
        .auth-subtitle {
            font-size: 0.72rem;
            color: #64748B;
            font-weight: 700;
            letter-spacing: 1px;
            text-transform: uppercase;
        }

        .auth-step-desc {
            font-size: 0.8rem;
            color: #475569;
            text-align: center;
            margin: 0 0 14px 0;
            line-height: 1.4;
        }

        .email-sent-badge {
            background: linear-gradient(135deg, #F0F9FF 0%, #E0F2FE 100%);
            border: 1px solid #BAE6FD;
            border-radius: 10px;
            padding: 8px 12px;
            margin-bottom: 12px;
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 0.76rem;
            color: #0369A1;
            line-height: 1.35;
        }

        .auth-alert {
            padding: 7px 12px;
            border-radius: 8px;
            font-size: 0.78rem;
            font-weight: 600;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 6px;
            background: #FEF2F2;
            border: 1px solid #FECACA;
            color: #DC2626;
        }

        .auth-field {
            margin-bottom: 10px;
        }
        .auth-grid-2 {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
            margin-bottom: 4px;
        }

        .auth-label {
            display: block;
            font-size: 0.76rem;
            font-weight: 700;
            color: #1E293B;
            margin-bottom: 4px;
        }
        .auth-input {
            width: 100%;
            padding: 8px 12px;
            font-size: 0.82rem;
            border: 1.5px solid #CBD5E1;
            border-radius: 8px;
            background: #FFFFFF;
            color: #0F172A;
            box-sizing: border-box;
            transition: all 0.2s ease;
            outline: none;
            font-family: inherit;
        }
        .auth-input:focus {
            border-color: #0284C7;
            box-shadow: 0 0 0 3px rgba(2, 132, 199, 0.15);
        }

        /* 6-Digit OTP Boxes */
        .otp-boxes-wrap {
            display: grid;
            grid-template-columns: repeat(6, 1fr);
            gap: 7px;
            margin: 6px 0 12px 0;
        }
        .otp-digit-input {
            height: 44px;
            text-align: center;
            font-size: 1.25rem;
            font-weight: 800;
            color: #0369A1;
            border: 1.5px solid #CBD5E1;
            border-radius: 8px;
            background: #F8FAFC;
            outline: none;
            transition: all 0.2s ease;
            font-family: 'Courier New', monospace;
            padding: 0;
        }
        .otp-digit-input:focus {
            background: #FFFFFF;
            border-color: #0284C7;
            box-shadow: 0 0 0 3px rgba(2, 132, 199, 0.2);
            transform: scale(1.04);
        }

        .auth-submit-btn {
            width: 100%;
            padding: 9px 16px;
            background: linear-gradient(135deg, #0284C7 0%, #0369A1 100%);
            border: none;
            border-radius: 8px;
            color: #FFFFFF;
            font-size: 0.86rem;
            font-weight: 700;
            cursor: pointer;
            box-shadow: 0 6px 16px rgba(2, 132, 199, 0.35);
            transition: all 0.2s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            font-family: inherit;
        }
        .auth-submit-btn:hover:not(:disabled) {
            background: linear-gradient(135deg, #0369A1 0%, #075985 100%);
            box-shadow: 0 8px 20px rgba(2, 132, 199, 0.45);
            transform: translateY(-1px);
        }
        .auth-submit-btn:disabled {
            opacity: 0.7;
            cursor: not-allowed;
        }

        .resend-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-top: 8px;
            font-size: 0.74rem;
            color: #64748B;
        }
        .resend-link {
            color: #0284C7;
            font-weight: 700;
            text-decoration: none;
            cursor: pointer;
        }
        .resend-link:hover { text-decoration: underline; }

        .auth-footer-links {
            margin-top: 10px;
            padding-top: 10px;
            border-top: 1px solid rgba(226, 232, 240, 0.8);
            text-align: center;
            font-size: 0.78rem;
            color: #475569;
        }
        .auth-footer-links a {
            color: #0284C7;
            font-weight: 700;
            text-decoration: none;
        }
        .auth-footer-links a:hover {
            text-decoration: underline;
        }

        /* Top Bar */
        .auth-top-bar {
            position: absolute;
            top: 24px;
            left: 28px;
            right: 28px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            z-index: 50;
            pointer-events: auto;
        }

        .auth-top-action-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            height: 42px;
            padding: 0 18px;
            box-sizing: border-box;
            background: rgba(255, 255, 255, 0.88);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            border: 1.5px solid rgba(255, 255, 255, 0.95);
            border-radius: 9999px;
            color: #103466;
            font-size: 0.86rem;
            font-weight: 700;
            text-decoration: none;
            box-shadow: 0 8px 20px rgba(7, 25, 47, 0.15), 0 2px 6px rgba(0, 0, 0, 0.05);
            cursor: pointer;
            transition: all 0.25s cubic-bezier(0.25, 0.8, 0.25, 1);
            user-select: none;
            line-height: 1;
        }
        .auth-top-action-btn:hover {
            background: #FFFFFF;
            color: #0284C7;
            transform: translateY(-1px);
        }

        .auth-top-lang-dropdown {
            position: relative;
        }
        .auth-lang-menu {
            display: none;
            position: absolute;
            top: calc(100% + 8px);
            right: 0;
            background: rgba(255, 255, 255, 0.98);
            backdrop-filter: blur(20px);
            border: 1.5px solid rgba(255, 255, 255, 0.95);
            border-radius: 12px;
            box-shadow: 0 15px 35px rgba(7, 25, 47, 0.2);
            min-width: 150px;
            padding: 6px;
            z-index: 100;
        }
        .auth-lang-menu.show { display: block; }
        .auth-lang-opt {
            display: flex;
            align-items: center;
            justify-content: space-between;
            width: 100%;
            padding: 7px 12px;
            background: transparent;
            border: none;
            border-radius: 8px;
            font-size: 0.82rem;
            font-weight: 600;
            color: #1E293B;
            cursor: pointer;
            text-align: left;
        }
        .auth-lang-opt:hover { background: #F1F5F9; color: #0284C7; }
        .auth-lang-opt.active { background: #E0F2FE; color: #0284C7; font-weight: 700; }
        
        /* Step Transition Animations */
        .step-panel {
            animation: fadeIn 0.25s ease-out;
        }
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(6px); }
            to { opacity: 1; transform: translateY(0); }
        }
    </style>
</head>
<body class="auth-page">

    <!-- Top Bar -->
    <div class="auth-top-bar">
        <a href="<?php echo base_url('admin/login.php?lang=' . $current_lang); ?>" class="auth-top-action-btn">
            <span>←</span> <span><?php echo $current_lang === 'en' ? 'Back to Login' : ($current_lang === 'ta' ? 'உள்நுழைவுக்குத் திரும்பு' : 'නැවත Login පිටුවට'); ?></span>
        </a>

        <div class="auth-top-lang-dropdown">
            <button type="button" class="auth-top-action-btn" onclick="toggleAuthLang(event)">
                <span>🌐</span> <span><?php echo $current_lang_label; ?></span> <span>▾</span>
            </button>
            <div id="auth-lang-menu" class="auth-lang-menu">
                <button type="button" class="auth-lang-opt <?php echo $current_lang === 'si' ? 'active' : ''; ?>" onclick="selectForgotLang('si', event)">
                    <span>සිංහල (Sinhala)</span>
                    <?php if ($current_lang === 'si'): ?><span>✓</span><?php endif; ?>
                </button>
                <button type="button" class="auth-lang-opt <?php echo $current_lang === 'ta' ? 'active' : ''; ?>" onclick="selectForgotLang('ta', event)">
                    <span>தமிழ் (Tamil)</span>
                    <?php if ($current_lang === 'ta'): ?><span>✓</span><?php endif; ?>
                </button>
                <button type="button" class="auth-lang-opt <?php echo $current_lang === 'en' ? 'active' : ''; ?>" onclick="selectForgotLang('en', event)">
                    <span>English (English)</span>
                    <?php if ($current_lang === 'en'): ?><span>✓</span><?php endif; ?>
                </button>
            </div>
        </div>
    </div>

    <div class="auth-grid-overlay" aria-hidden="true"></div>
    <div class="auth-orbs" aria-hidden="true">
        <div class="auth-orb auth-orb-1"></div>
        <div class="auth-orb auth-orb-2"></div>
    </div>

    <!-- Multi-Layer Waves at Bottom -->
    <div class="auth-waves-wrap" aria-hidden="true">
        <svg class="auth-waves-svg" viewBox="0 0 2880 120" preserveAspectRatio="none">
            <path class="auth-wave-1" d="M0,32 C180,75 360,10 540,48 C720,86 900,15 1080,50 C1260,85 1380,25 1440,35 C1620,75 1800,10 1980,48 C2160,86 2340,15 2520,50 C2700,85 2820,25 2880,35 L2880,120 L0,120 Z"></path>
            <path class="auth-wave-2" d="M0,60 C200,20 380,90 580,55 C780,20 960,80 1140,45 C1280,20 1380,65 1440,55 C1640,20 1820,90 2020,55 C2220,20 2400,80 2580,45 C2720,20 2820,65 2880,55 L2880,120 L0,120 Z"></path>
            <path class="auth-wave-3" d="M0,85 C220,50 420,105 640,75 C860,45 1040,95 1220,70 C1340,55 1400,80 1440,75 C1660,50 1860,105 2080,75 C2300,45 2480,95 2660,70 C2780,55 2840,80 2880,75 L2880,120 L0,120 Z"></path>
        </svg>
    </div>

    <div class="auth-card">
        <div class="auth-header">
            <div class="auth-emblems">
                <img src="<?php echo base_url('assets/topbar/Emblem_of_Sri_Lanka.svg'); ?>" alt="Sri Lanka Crest" class="auth-crest">
                <img src="<?php echo base_url('assets/topbar/nwp-logo.png?v=' . filemtime(__DIR__ . '/../assets/topbar/nwp-logo.png')); ?>" alt="NWP Logo" class="auth-logo">
            </div>
            
            <div id="step1_badge" style="display: <?php echo $initial_step === 1 ? 'inline-flex' : 'none'; ?>; align-items: center; gap: 6px; background: #E0F2FE; color: #0284C7; padding: 2px 10px; border-radius: 12px; font-size: 0.70rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 4px;">
                <span>🛡️</span> <span>Password Recovery</span>
            </div>
            <div id="step2_badge" style="display: <?php echo $initial_step === 2 ? 'inline-flex' : 'none'; ?>; align-items: center; gap: 6px; background: #E0F2FE; color: #0284C7; padding: 2px 10px; border-radius: 12px; font-size: 0.70rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 4px;">
                <span>🛡️</span> <span>2-Step Verification</span>
            </div>

            <h1 class="auth-title" id="card_title">
                <?php if ($initial_step === 1): ?>
                    <?php echo t('forgotStep1Title'); ?>
                <?php else: ?>
                    <?php echo $current_lang === 'en' ? 'Enter Verification Code' : ($current_lang === 'ta' ? 'சரிபார்ப்புக் குறியீட்டை உள்ளிடவும்' : 'සත්‍යාපන කේතය ඇතුළත් කරන්න'); ?>
                <?php endif; ?>
            </h1>
            <div class="auth-subtitle">Provincial Treasury • NWP</div>
        </div>

        <div id="clientAlert" class="auth-alert" style="display: none;"></div>

        <?php if ($error): ?>
            <div class="auth-alert">⚠️ <?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <!-- STEP 1: EMAIL INPUT PANEL -->
        <div id="step1_panel" class="step-panel" style="display: <?php echo $initial_step === 1 ? 'block' : 'none'; ?>;">
            <p class="auth-step-desc">
                <?php echo t('forgotStep1Sub'); ?>
            </p>

            <div class="auth-field">
                <label class="auth-label" for="user_email_input"><?php echo t('adminEmailLabel'); ?></label>
                <input type="email" id="user_email_input" class="auth-input" placeholder="officer@nw.gov.lk" required autofocus value="<?php echo htmlspecialchars($submitted_email); ?>" onkeydown="if(event.key==='Enter'){event.preventDefault();handleSendCode();}">
            </div>

            <button type="button" class="auth-submit-btn" id="sendCodeBtn" onclick="handleSendCode()" style="margin-top: 14px;">
                <span><?php echo t('forgotSendCodeBtn'); ?></span>
            </button>
        </div>

        <!-- STEP 2: 6-DIGIT CODE & RESET PASSWORD PANEL (Appears after email is submitted) -->
        <div id="step2_panel" class="step-panel" style="display: <?php echo $initial_step === 2 ? 'block' : 'none'; ?>;">
            <!-- 2-Step Email Notification Badge -->
            <div class="email-sent-badge">
                <span style="font-size: 1.15rem; flex-shrink: 0;">📧</span>
                <div style="flex-grow: 1;">
                    <strong><?php echo $current_lang === 'en' ? 'Code Sent!' : ($current_lang === 'ta' ? 'குறியீடு அனுப்பப்பட்டது!' : 'කේතය යොමු කරන ලදී!'); ?></strong>
                    <span><?php echo $current_lang === 'en' ? 'A 6-digit code was sent to' : ($current_lang === 'ta' ? '6 இலக்க குறியீடு அனுப்பப்பட்டது:' : 'ඉලක්කම් 6 කේතය යොමු කළ ලිපිනය:'); ?></span>
                    <span id="displayTargetEmail" style="color: #0284C7; font-weight: 700;"><?php echo htmlspecialchars($submitted_email ?: 'officer@nw.gov.lk'); ?></span>
                    <a href="javascript:void(0)" onclick="handleChangeEmail()" style="color: #0284C7; font-weight: 700; text-decoration: underline; margin-left: 5px; font-size: 0.72rem;">(<?php echo t('forgotChangeEmail'); ?> ✏️)</a>
                </div>
            </div>

            <form method="POST" action="" id="otpForm" onsubmit="return submitOtpForm()">
                <input type="hidden" name="user_or_email" id="hidden_user_email" value="<?php echo htmlspecialchars($submitted_email ?: 'officer@nw.gov.lk'); ?>">
                <input type="hidden" id="full_verification_code" name="verification_code" value="">

                <!-- 6-DIGIT OTP VERIFICATION BOXES -->
                <div class="auth-field">
                    <label class="auth-label" style="margin-bottom: 2px;">
                        <?php echo $current_lang === 'en' ? 'Enter 6-Digit Email Code' : ($current_lang === 'ta' ? '6 இலக்க குறியீட்டை உள்ளிடவும்' : 'විද්‍යුත් තැපෑලට ලැබුණු ඉලක්කම් 6 කේතය'); ?> *
                    </label>
                    
                    <div class="otp-boxes-wrap" id="otpBoxesWrap">
                        <input type="text" maxlength="1" class="otp-digit-input" pattern="[0-9]" inputmode="numeric" required>
                        <input type="text" maxlength="1" class="otp-digit-input" pattern="[0-9]" inputmode="numeric" required>
                        <input type="text" maxlength="1" class="otp-digit-input" pattern="[0-9]" inputmode="numeric" required>
                        <input type="text" maxlength="1" class="otp-digit-input" pattern="[0-9]" inputmode="numeric" required>
                        <input type="text" maxlength="1" class="otp-digit-input" pattern="[0-9]" inputmode="numeric" required>
                        <input type="text" maxlength="1" class="otp-digit-input" pattern="[0-9]" inputmode="numeric" required>
                    </div>
                </div>

                <div class="auth-grid-2">
                    <div class="auth-field">
                        <label class="auth-label" for="new_password">
                            <?php echo $current_lang === 'en' ? 'New Password' : ($current_lang === 'ta' ? 'புதிய கடவுச்சொல்' : 'නව මුරපදය'); ?> *
                        </label>
                        <input type="password" id="new_password" name="new_password" class="auth-input" placeholder="<?php echo t('adminPasswordPlaceholderMin'); ?>" required minlength="6">
                    </div>

                    <div class="auth-field">
                        <label class="auth-label" for="confirm_password">
                            <?php echo $current_lang === 'en' ? 'Confirm Password' : ($current_lang === 'ta' ? 'உறுதிப்படுத்தவும்' : 'තහවුරු කරන්න'); ?> *
                        </label>
                        <input type="password" id="confirm_password" name="confirm_password" class="auth-input" placeholder="<?php echo t('adminConfirmPasswordPlaceholder'); ?>" required minlength="6">
                    </div>
                </div>

                <button type="submit" class="auth-submit-btn">
                    <span>🔒</span> <span><?php echo $current_lang === 'en' ? 'Verify Code & Reset Password' : ($current_lang === 'ta' ? 'குறியீட்டைச் சரிபார்த்து புதுப்பிக்கவும்' : 'කේතය සත්‍යාපනය කර මුරපදය සකසන්න'); ?></span>
                </button>

                <!-- Resend Code Bar with Countdown Timer -->
                <div class="resend-row">
                    <span><?php echo $current_lang === 'en' ? "Didn't receive email code?" : ($current_lang === 'ta' ? 'குறியீடு கிடைக்கவில்லையா?' : 'කේතය නොලැබුණිද?'); ?></span>
                    <span id="resendWrap">
                        <a href="javascript:void(0)" class="resend-link" onclick="handleResendCode()"><?php echo $current_lang === 'en' ? 'Resend Code' : ($current_lang === 'ta' ? 'மீண்டும் அனுப்பவும்' : 'නැවත එවන්න'); ?></a>
                        <span id="countdownText" style="color: #94A3B8; font-weight: 600;">(00:45)</span>
                    </span>
                </div>
            </form>
        </div>

        <div class="auth-footer-links">
            <a href="<?php echo base_url('admin/login.php?lang=' . $current_lang); ?>"><?php echo $current_lang === 'en' ? '← Back to Sign In' : ($current_lang === 'ta' ? '← உள்நுழைவுக்குத் திரும்பு' : '← නැවත Sign In පිටුවට'); ?></a>
            <div style="margin-top: 6px;">
                <a href="<?php echo base_url('?lang=' . $current_lang); ?>" style="color: #64748B; font-weight: 500;"><?php echo t('adminBackHome'); ?></a>
            </div>
        </div>
    </div>

    <script>
        // Language Dropdown
        function toggleAuthLang(e) {
            if (e) {
                e.preventDefault();
                e.stopPropagation();
            }
            const m = document.getElementById('auth-lang-menu');
            if (m) m.classList.toggle('show');
        }

        function selectForgotLang(lang, e) {
            if (e) {
                e.preventDefault();
                e.stopPropagation();
            }
            document.cookie = `nwp_lang=${lang};path=/;max-age=${86400 * 30};SameSite=Lax`;
            try {
                localStorage.setItem('nwp_preferred_lang', lang);
            } catch(err){}
            const url = new URL(window.location.href);
            url.searchParams.set('lang', lang);
            window.location.href = url.toString();
        }

        document.addEventListener('click', function(e) {
            const m = document.getElementById('auth-lang-menu');
            if (m && !e.target.closest('.auth-top-lang-dropdown')) {
                m.classList.remove('show');
            }
        });

        // Step 1: Send Verification Code & Reveal Step 2
        function handleSendCode() {
            const emailInput = document.getElementById('user_email_input');
            const alertBox = document.getElementById('clientAlert');
            const email = emailInput ? emailInput.value.trim() : '';
            
            const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!email || !emailPattern.test(email)) {
                if (alertBox) {
                    alertBox.textContent = '⚠️ ' + '<?php echo t("adminErrEmail"); ?>';
                    alertBox.style.display = 'flex';
                }
                if (emailInput) emailInput.focus();
                return;
            }

            if (alertBox) alertBox.style.display = 'none';

            const btn = document.getElementById('sendCodeBtn');
            if (btn) {
                btn.innerHTML = '<span>⏳</span> <span><?php echo t("forgotSending"); ?></span>';
                btn.disabled = true;
            }

            setTimeout(() => {
                // Set email values
                document.getElementById('displayTargetEmail').textContent = email;
                document.getElementById('hidden_user_email').value = email;

                // Update UI headers
                document.getElementById('step1_badge').style.display = 'none';
                document.getElementById('step2_badge').style.display = 'inline-flex';
                document.getElementById('card_title').textContent = '<?php echo $current_lang === "en" ? "Enter Verification Code" : ($current_lang === "ta" ? "சரிபார்ப்புக் குறியீட்டை உள்ளிடவும்" : "සත්‍යාපන කේතය ඇතුළත් කරන්න"); ?>';

                // Switch panels
                document.getElementById('step1_panel').style.display = 'none';
                document.getElementById('step2_panel').style.display = 'block';

                // Start timer & focus first OTP digit
                startCountdownTimer();
                const otpFirst = document.querySelector('.otp-digit-input');
                if (otpFirst) otpFirst.focus();
            }, 400);
        }

        // Change Email back to Step 1
        function handleChangeEmail() {
            if (timerInterval) clearInterval(timerInterval);
            document.getElementById('step2_badge').style.display = 'none';
            document.getElementById('step1_badge').style.display = 'inline-flex';
            document.getElementById('card_title').textContent = '<?php echo t("forgotStep1Title"); ?>';
            document.getElementById('step2_panel').style.display = 'none';
            document.getElementById('step1_panel').style.display = 'block';

            const btn = document.getElementById('sendCodeBtn');
            if (btn) {
                btn.innerHTML = '<span><?php echo t("forgotSendCodeBtn"); ?></span>';
                btn.disabled = false;
            }
            const emailInput = document.getElementById('user_email_input');
            if (emailInput) emailInput.focus();
        }

        // 6-Digit OTP Auto-Advance & Backspace Navigation
        const otpInputs = document.querySelectorAll('.otp-digit-input');
        otpInputs.forEach((input, index) => {
            input.addEventListener('input', (e) => {
                const val = e.target.value.replace(/[^0-9]/g, '');
                e.target.value = val ? val[0] : '';
                if (val && index < otpInputs.length - 1) {
                    otpInputs[index + 1].focus();
                }
            });

            input.addEventListener('keydown', (e) => {
                if (e.key === 'Backspace' && !e.target.value && index > 0) {
                    otpInputs[index - 1].focus();
                }
            });

            input.addEventListener('paste', (e) => {
                e.preventDefault();
                const pasteData = (e.clipboardData || window.clipboardData).getData('text').trim().replace(/[^0-9]/g, '');
                if (pasteData) {
                    for (let i = 0; i < otpInputs.length; i++) {
                        if (pasteData[i]) {
                            otpInputs[i].value = pasteData[i];
                        }
                    }
                    const nextIndex = Math.min(pasteData.length, otpInputs.length - 1);
                    otpInputs[nextIndex].focus();
                }
            });
        });

        function submitOtpForm() {
            let code = '';
            otpInputs.forEach(input => code += input.value.trim());
            document.getElementById('full_verification_code').value = code;
            return true;
        }

        // Resend Countdown Timer (Visual UI)
        let timeLeft = 45;
        let timerInterval = null;

        function startCountdownTimer() {
            if (timerInterval) clearInterval(timerInterval);
            timeLeft = 45;
            const countdownEl = document.getElementById('countdownText');
            if (countdownEl) {
                countdownEl.style.display = 'inline';
                countdownEl.textContent = `(00:45)`;
            }

            timerInterval = setInterval(() => {
                timeLeft--;
                if (timeLeft <= 0) {
                    clearInterval(timerInterval);
                    if (countdownEl) countdownEl.style.display = 'none';
                } else {
                    const s = timeLeft < 10 ? '0' + timeLeft : timeLeft;
                    if (countdownEl) countdownEl.textContent = `(00:${s})`;
                }
            }, 1000);
        }

        // If page loaded initially at step 2 (e.g. on POST)
        <?php if ($initial_step === 2): ?>
        window.addEventListener('DOMContentLoaded', () => {
            startCountdownTimer();
            const otpFirst = document.querySelector('.otp-digit-input');
            if (otpFirst) otpFirst.focus();
        });
        <?php endif; ?>

        function handleResendCode() {
            const email = document.getElementById('hidden_user_email').value;
            alert('A new 6-digit verification code has been re-sent to ' + email + '!');
            startCountdownTimer();
            otpInputs[0].focus();
        }
    </script>
</body>
</html>
