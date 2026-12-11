<?php
/**
 * Official Treasury Staff & Admin Registration
 * Pure PHP + MySQL User Registration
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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name'] ?? '');
    $username  = trim($_POST['username'] ?? '');
    $email     = trim($_POST['email'] ?? '');
    $password  = $_POST['password'] ?? '';
    $confirm   = $_POST['confirm_password'] ?? '';
    $role      = trim($_POST['role'] ?? 'Staff Officer');

    if (empty($full_name) || empty($username) || empty($email) || empty($password)) {
        $error = t('adminErrRequired');
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = t('adminErrEmail');
    } elseif (strlen($password) < 6) {
        $error = t('adminErrPassLen');
    } elseif ($password !== $confirm) {
        $error = t('adminErrPassMatch');
    } else {
        try {
            $db = get_db_connection();

            // Check if username or email already exists
            $stmt = $db->prepare("SELECT id FROM treasury_admins WHERE username = ? OR email = ? LIMIT 1");
            $stmt->execute([$username, $email]);
            if ($stmt->fetch()) {
                $error = t('adminErrUserExists');
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $ins = $db->prepare("INSERT INTO treasury_admins (full_name, username, email, password_hash, role) VALUES (?, ?, ?, ?, ?)");
                $ins->execute([$full_name, $username, $email, $hash, $role]);

                header('Location: ' . base_url('admin/login.php?registered=1&lang=' . $current_lang));
                exit;
            }
        } catch (Exception $e) {
            $error = 'Error: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="<?php echo htmlspecialchars($current_lang); ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo t('adminRegisterTitle'); ?> | <?php echo t('brandMain'); ?></title>
    <link rel="icon" type="image/svg+xml" href="<?php echo base_url('assets/topbar/Emblem_of_Sri_Lanka.svg'); ?>">
    <link rel="stylesheet" href="<?php echo base_url('assets/css/style.css?v=' . filemtime(__DIR__ . '/../assets/css/style.css')); ?>">
    <style>
        html, body {
            height: 100%;
            margin: 0;
            padding: 0;
            overflow: hidden;
        }

        @font-face {
            font-family: 'Iskoola Pota';
            src: local('Iskoola Pota'), local('IskoolaPota'), url('<?php echo base_url('assets/fonts/iskpota.ttf'); ?>') format('truetype');
            font-weight: 100 900;
            font-style: normal;
            unicode-range: U+0D80-0DFF, U+200C-200D;
            font-display: swap;
        }

        .auth-page {
            position: relative;
            height: 100vh;
            max-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: radial-gradient(ellipse at top center, #881337 0%, #6E1320 38%, #4E0D17 72%, #3D0912 100%);
            overflow: hidden;
            padding: 10px 16px;
            box-sizing: border-box;
            font-family: 'Iskoola Pota', 'Plus Jakarta Sans', 'Noto Sans Sinhala', sans-serif;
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

        /* Luminous Animated Mesh Blobs matching the Maroon & Gold Palette */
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

        /* Orb 1: Warm Treasury Gold Glow */
        .auth-orb-1 {
            width: 520px;
            height: 520px;
            background: radial-gradient(circle, #ECAC58 0%, rgba(236, 172, 88, 0) 70%);
            top: -120px;
            right: 5%;
            animation: floatOrb1 18s ease-in-out infinite alternate;
        }

        /* Orb 2: Vibrant Maroon Glow */
        .auth-orb-2 {
            width: 500px;
            height: 500px;
            background: radial-gradient(circle, #881337 0%, rgba(136, 19, 55, 0) 70%);
            bottom: -80px;
            left: 5%;
            animation: floatOrb2 22s ease-in-out infinite alternate;
        }

        /* Orb 3: Soft Rose Light */
        .auth-orb-3 {
            width: 440px;
            height: 440px;
            background: radial-gradient(circle, #FDA4AF 0%, rgba(253, 164, 175, 0) 70%);
            top: 25%;
            left: -100px;
            animation: floatOrb3 20s ease-in-out infinite alternate;
        }

        /* Orb 4: Subtle Treasury Gold Ambient Accent */
        .auth-orb-4 {
            width: 400px;
            height: 400px;
            background: radial-gradient(circle, #FDE047 0%, rgba(253, 224, 71, 0) 70%);
            bottom: 20%;
            right: -80px;
            opacity: 0.35;
            animation: floatOrb4 24s ease-in-out infinite alternate;
        }

        @keyframes floatOrb1 {
            0% { transform: translate(0, 0) scale(1); }
            50% { transform: translate(-60px, 80px) scale(1.12); }
            100% { transform: translate(-120px, 30px) scale(0.95); }
        }

        @keyframes floatOrb2 {
            0% { transform: translate(0, 0) scale(1); }
            50% { transform: translate(80px, -70px) scale(1.15); }
            100% { transform: translate(140px, -20px) scale(0.9); }
        }

        @keyframes floatOrb3 {
            0% { transform: translate(0, 0) scale(1); }
            50% { transform: translate(100px, 60px) scale(1.08); }
            100% { transform: translate(50px, 120px) scale(0.92); }
        }

        @keyframes floatOrb4 {
            0% { transform: translate(0, 0) scale(1); }
            50% { transform: translate(-80px, -90px) scale(1.1); }
            100% { transform: translate(-40px, -50px) scale(0.98); }
        }

        /* Fluid Animated Waves in Matching Blues */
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
            animation: waveShift 16s ease-in-out infinite alternate;
        }
        @keyframes waveShift {
            0% { transform: translateX(0); }
            100% { transform: translateX(-50%); }
        }
        .auth-wave-1 { fill: rgba(236, 172, 88, 0.22); }
        .auth-wave-2 { fill: rgba(136, 19, 55, 0.45); }
        .auth-wave-3 { fill: rgba(61, 9, 18, 0.85); }

        /* Crisp Glassmorphic Auth Card - Spacious View */
        .auth-card {
            position: relative;
            z-index: 10;
            background: rgba(255, 255, 255, 0.94);
            backdrop-filter: blur(28px) saturate(190%);
            -webkit-backdrop-filter: blur(28px) saturate(190%);
            border-radius: 20px;
            box-shadow: 
                0 25px 60px -10px rgba(61, 9, 18, 0.45),
                0 0 35px rgba(236, 172, 88, 0.25),
                inset 0 1.5px 1.5px #FFFFFF,
                inset 0 -1px 1px rgba(0, 0, 0, 0.04);
            max-width: 640px;
            width: 100%;
            padding: 26px 36px 20px 36px;
            box-sizing: border-box;
            border: 1.5px solid rgba(255, 255, 255, 0.95);
            overflow: hidden;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }

        .auth-card:hover {
            box-shadow: 
                0 30px 70px -10px rgba(61, 9, 18, 0.52),
                0 0 45px rgba(236, 172, 88, 0.35),
                inset 0 1.5px 1.5px #FFFFFF;
        }

        /* Glass Sheen Light Reflection */
        .auth-card::after {
            content: '';
            position: absolute;
            top: -60%;
            left: -60%;
            width: 220%;
            height: 220%;
            background: linear-gradient(
                135deg,
                rgba(255, 255, 255, 0.45) 0%,
                rgba(255, 255, 255, 0.12) 35%,
                transparent 60%
            );
            pointer-events: none;
            z-index: 1;
        }

        /* Card Top Multi-Color Treasury Brand Bar */
        .auth-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 5px;
            background: linear-gradient(90deg, #ECAC58 0%, #881337 50%, #4E0D17 100%);
            z-index: 3;
        }

        .auth-card > * {
            position: relative;
            z-index: 2;
        }

        .auth-header {
            text-align: center;
            margin-bottom: 14px;
        }
        .auth-emblems {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            margin-bottom: 6px;
        }
        .auth-crest { height: 42px; width: auto; filter: drop-shadow(0 2px 6px rgba(0,0,0,0.16)); object-fit: contain; }
        .auth-logo { height: 42px; width: auto; border-radius: 0; border: none; background: transparent; filter: drop-shadow(0 2px 6px rgba(0,0,0,0.16)); object-fit: contain; }
        .auth-title {
            font-size: 1.22rem;
            font-weight: 800;
            color: #4E0D17;
            margin: 0 0 2px 0;
            line-height: 1.2;
        }
        .auth-subtitle {
            font-size: 0.72rem;
            color: #64748B;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .auth-alert {
            padding: 8px 12px;
            border-radius: 8px;
            font-size: 0.78rem;
            line-height: 1.35;
            margin-bottom: 12px;
            background: rgba(254, 242, 242, 0.9);
            color: #991B1B;
            border: 1px solid #FCA5A5;
            backdrop-filter: blur(8px);
        }
        .auth-field {
            margin-bottom: 12px;
        }
        .auth-label {
            display: block;
            font-size: 0.76rem;
            font-weight: 700;
            color: #1E293B;
            margin-bottom: 4px;
        }
        .auth-input, .auth-select {
            width: 100%;
            padding: 9px 13px;
            border: 1.5px solid rgba(203, 213, 225, 0.85);
            border-radius: 9px;
            font-size: 0.84rem;
            font-family: inherit;
            color: #0F172A;
            transition: all 0.25s ease;
            box-sizing: border-box;
            background: rgba(255, 255, 255, 0.85);
            backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(8px);
        }
        .auth-input:focus, .auth-select:focus {
            outline: none;
            border-color: #881337;
            background: #FFFFFF;
            box-shadow: 0 0 0 4px rgba(136, 19, 55, 0.16), 0 3px 10px rgba(78, 13, 23, 0.1);
        }
        .auth-grid-2 {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 14px;
            align-items: end;
        }
        .auth-grid-2 > .auth-field {
            min-width: 0;
        }
        .auth-submit-btn {
            width: 100%;
            padding: 11px 18px;
            background: linear-gradient(135deg, #4E0D17 0%, #6E1320 55%, #881337 100%);
            color: #FFFFFF;
            font-size: 0.88rem;
            font-weight: 700;
            border: 1.5px solid #ECAC58;
            border-radius: 10px;
            cursor: pointer;
            transition: all 0.25s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            margin-top: 10px;
            box-shadow: 0 4px 14px rgba(78, 13, 23, 0.35);
        }
        .auth-submit-btn:hover {
            background: linear-gradient(135deg, #6E1320 0%, #881337 100%);
            box-shadow: 0 8px 24px rgba(78, 13, 23, 0.45);
            transform: translateY(-2px);
        }
        .auth-footer-links {
            margin-top: 10px;
            padding-top: 10px;
            border-top: 1px solid rgba(226, 232, 240, 0.8);
            text-align: center;
            font-size: 0.78rem;
            color: #475569;
            line-height: 1.4;
        }
        .auth-footer-links div {
            margin-top: 4px !important;
        }
        .auth-footer-links a {
            color: #881337;
            font-weight: 700;
            text-decoration: none;
        }
        .auth-footer-links a:hover {
            text-decoration: underline;
        }

        /* Top Bar: Left Back-to-Home & Right Language-Switcher */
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
            color: #4E0D17;
            font-size: 0.86rem;
            font-weight: 700;
            text-decoration: none;
            box-shadow: 0 8px 20px rgba(61, 9, 18, 0.18), 0 2px 6px rgba(0, 0, 0, 0.05);
            cursor: pointer;
            transition: all 0.25s cubic-bezier(0.25, 0.8, 0.25, 1);
            user-select: none;
            line-height: 1;
        }

        .auth-top-action-btn:hover {
            background: #FFFFFF;
            color: #881337;
            transform: translateY(-2px);
            box-shadow: 0 12px 28px rgba(61, 9, 18, 0.28);
        }

        .auth-top-lang-dropdown {
            position: relative;
        }

        .auth-lang-menu {
            display: none;
            position: absolute;
            top: calc(100% + 8px);
            right: 0;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border: 1.5px solid rgba(255, 255, 255, 0.95);
            border-radius: 14px;
            box-shadow: 0 15px 35px rgba(7, 25, 47, 0.2);
            min-width: 155px;
            padding: 6px;
            z-index: 100;
            flex-direction: column;
            gap: 2px;
        }

        .auth-lang-menu.show {
            display: flex;
            animation: fadeInDown 0.2s ease;
        }

        .auth-lang-opt {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 8px 12px;
            border: none;
            background: transparent;
            border-radius: 8px;
            color: #4E0D17;
            font-size: 0.85rem;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.2s ease;
            text-align: left;
            width: 100%;
        }

        .auth-lang-opt:hover {
            background: #FFF1F2;
            color: #881337;
        }

        .auth-lang-opt.active {
            background: #FFE4E6;
            color: #6E1320;
        }

        .auth-check {
            margin-left: auto;
            color: #881337;
            font-weight: 800;
        }

        @keyframes fadeInDown {
            from { opacity: 0; transform: translateY(-8px); }
            to { opacity: 1; transform: translateY(0); }
        }

        @media (max-width: 600px) {
            html, body {
                height: auto;
                overflow-y: auto;
            }
            .auth-page {
                height: auto;
                max-height: none;
                min-height: 100vh;
                padding: 74px 14px 28px;
            }
            .auth-grid-2 {
                grid-template-columns: 1fr;
                gap: 0;
            }
            .auth-top-bar {
                top: 14px;
                left: 14px;
                right: 14px;
            }
            .auth-top-action-btn {
                padding: 8px 14px;
                font-size: 0.8rem;
            }
        }
    </style>
</head>
<body class="auth-page">

    <!-- Top Floating Actions: Left Back to Home & Right Language Selection -->
    <div class="auth-top-bar">
        <a href="<?php echo base_url('?lang=' . $current_lang); ?>" class="auth-top-action-btn auth-back-btn" title="Back to Home">
            <span>🏠</span>
            <span><?php echo t('adminBackHome'); ?></span>
        </a>

        <div class="auth-top-lang-dropdown" id="auth-lang-dd">
            <button type="button" class="auth-top-action-btn auth-lang-trigger" onclick="toggleAuthLang(event)" title="Select Language">
                <span>🌐</span>
                <span id="auth-lang-label"><?php echo $current_lang_label; ?></span>
                <span>▾</span>
            </button>
            <div class="auth-lang-menu" id="auth-lang-menu">
                <button type="button" class="auth-lang-opt <?php echo $current_lang === 'si' ? 'active' : ''; ?>" onclick="selectRegisterLang('si', event)">
                    <span>🇱🇰</span>
                    <span>සිංහල</span>
                    <?php if ($current_lang === 'si'): ?><span class="auth-check">✓</span><?php endif; ?>
                </button>
                <button type="button" class="auth-lang-opt <?php echo $current_lang === 'ta' ? 'active' : ''; ?>" onclick="selectRegisterLang('ta', event)">
                    <span>🇱🇰</span>
                    <span>தமிழ்</span>
                    <?php if ($current_lang === 'ta'): ?><span class="auth-check">✓</span><?php endif; ?>
                </button>
                <button type="button" class="auth-lang-opt <?php echo $current_lang === 'en' ? 'active' : ''; ?>" onclick="selectRegisterLang('en', event)">
                    <span>🇬🇧</span>
                    <span>English</span>
                    <?php if ($current_lang === 'en'): ?><span class="auth-check">✓</span><?php endif; ?>
                </button>
            </div>
        </div>
    </div>

    <!-- Tech Blueprint Micro-Grid Overlay -->
    <div class="auth-grid-overlay" aria-hidden="true"></div>

    <!-- Animated Ambient Glowing Orbs -->
    <div class="auth-orbs" aria-hidden="true">
        <div class="auth-orb auth-orb-1"></div>
        <div class="auth-orb auth-orb-2"></div>
        <div class="auth-orb auth-orb-3"></div>
        <div class="auth-orb auth-orb-4"></div>
    </div>

    <!-- Fluid Animated Multi-Layer Waves at Bottom -->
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
            <h1 class="auth-title"><?php echo t('adminRegisterTitle'); ?></h1>
            <div class="auth-subtitle"><?php echo t('adminRegisterSub'); ?></div>
        </div>

        <?php if ($error): ?>
            <div class="auth-alert">⚠️ <?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="auth-field">
                <label class="auth-label" for="full_name"><?php echo t('adminFullNameLabel'); ?></label>
                <input type="text" id="full_name" name="full_name" class="auth-input" placeholder="<?php echo t('adminFullNamePlaceholder'); ?>" required value="<?php echo htmlspecialchars($_POST['full_name'] ?? ''); ?>">
            </div>

            <div class="auth-grid-2">
                <div class="auth-field">
                    <label class="auth-label" for="username"><?php echo t('adminUsernameOnlyLabel'); ?></label>
                    <input type="text" id="username" name="username" class="auth-input" placeholder="<?php echo t('adminUsernameOnlyPlaceholder'); ?>" required value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>">
                </div>

                <div class="auth-field">
                    <label class="auth-label" for="email"><?php echo t('adminEmailLabel'); ?></label>
                    <input type="email" id="email" name="email" class="auth-input" placeholder="<?php echo t('adminEmailPlaceholder'); ?>" required value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                </div>
            </div>

            <div class="auth-grid-2">
                <div class="auth-field">
                    <label class="auth-label" for="password"><?php echo t('adminPasswordLabelOnly'); ?></label>
                    <input type="password" id="password" name="password" class="auth-input" placeholder="<?php echo t('adminPasswordPlaceholderMin'); ?>" required>
                </div>

                <div class="auth-field">
                    <label class="auth-label" for="confirm_password"><?php echo t('adminConfirmPasswordLabel'); ?></label>
                    <input type="password" id="confirm_password" name="confirm_password" class="auth-input" placeholder="<?php echo t('adminConfirmPasswordPlaceholder'); ?>" required>
                </div>
            </div>

            <button type="submit" class="auth-submit-btn">
                <span><?php echo t('adminCreateAccountBtn'); ?></span>
            </button>
        </form>

        <div class="auth-footer-links">
            <?php echo t('adminAlreadyHaveAccount'); ?> <a href="<?php echo base_url('admin/login.php?lang=' . $current_lang); ?>"><?php echo t('adminSignInHere'); ?></a>
            <div style="margin-top: 10px;">
                <a href="<?php echo base_url('?lang=' . $current_lang); ?>" style="color: #64748B; font-weight: 500;"><?php echo t('adminBackToMainWeb'); ?></a>
            </div>
        </div>
    </div>

    <script>
        function toggleAuthLang(e) {
            if (e) {
                e.preventDefault();
                e.stopPropagation();
            }
            const m = document.getElementById('auth-lang-menu');
            if (m) m.classList.toggle('show');
        }

        function selectRegisterLang(lang, e) {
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
            const dd = document.getElementById('auth-lang-dd');
            if (dd && !dd.contains(e.target)) {
                const m = document.getElementById('auth-lang-menu');
                if (m) m.classList.remove('show');
            }
        });
    </script>
</body>
</html>
