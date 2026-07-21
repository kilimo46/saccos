<?php
// reset_password.php
session_start();

// Database connection
$host = 'localhost';
$dbname = 'saccos_db';
$user = 'root';
$pass = '';

error_reporting(E_ALL);
ini_set('display_errors', 1);

// Language handling
$current_lang = $_SESSION['lang'] ?? $_COOKIE['lang'] ?? 'en';

// Handle language switching
if (isset($_GET['lang'])) {
    $lang = $_GET['lang'];
    if ($lang == 'sw') {
        $_SESSION['lang'] = 'sw';
        setcookie('lang', 'sw', time() + (86400 * 30), '/');
        $current_lang = 'sw';
    } else {
        $_SESSION['lang'] = 'en';
        setcookie('lang', 'en', time() + (86400 * 30), '/');
        $current_lang = 'en';
    }
    // Preserve token parameter
    $token = $_GET['token'] ?? '';
    $redirect = "reset_password.php" . ($token ? "?token=" . urlencode($token) : "");
    header("Location: $redirect");
    exit();
}

$current_lang = $_SESSION['lang'] ?? $_COOKIE['lang'] ?? 'en';

// Translations
$translations = [
    'en' => [
        'page_title' => 'Reset Password | SACCOS MS',
        'brand_name' => 'SACCOS MS',
        'hero_title' => 'Create New Password',
        'hero_desc' => 'Choose a strong, unique password for your account. Make sure it\'s something you can remember but others can\'t guess.',
        'min_chars' => 'Minimum 6 characters',
        'min_chars_desc' => 'Use a mix of letters, numbers, and symbols',
        'password_encrypted' => 'Password encrypted',
        'password_encrypted_desc' => 'Your password is hashed and securely stored',
        'create_new_password' => 'Create New Password',
        'reset_desc' => 'Enter your new password below to reset your account access.',
        'new_password' => 'New Password',
        'confirm_new_password' => 'Confirm New Password',
        'enter_new_password' => 'Enter new password',
        'confirm_password_placeholder' => 'Confirm new password',
        'password_requirements' => 'Password Requirements:',
        'min_6_chars' => 'Minimum 6 characters',
        'mix_letters_numbers' => 'Use a mix of letters and numbers',
        'avoid_common' => 'Avoid common passwords',
        'reset_password' => 'Reset Password',
        'back_to_login' => 'Back to Login',
        'ssl_secured' => 'SSL Secured',
        'encrypted' => 'Encrypted',
        'password_strength' => 'Password strength',
        'weak' => 'Weak',
        'fair' => 'Fair',
        'good' => 'Good',
        'strong' => 'Strong',
        'very_strong' => 'Very Strong',
        'passwords_match' => '✓ Passwords match',
        'passwords_no_match' => '✗ Passwords do not match',
        'password_min_error' => 'Password must be at least 6 characters long.',
        'password_match_error' => 'Passwords do not match.',
        'reset_success' => 'Password reset successful!',
        'redirecting' => 'Redirecting to login page...',
        'invalid_token' => 'Invalid or expired reset link. Please request a new password reset.',
        'request_new_link' => 'Request new reset link →',
        'failed_reset' => 'Failed to reset password. Please try again.',
        'copyright' => '© 2026 SACCOS Management System. Tanzania.'
    ],
    'sw' => [
        'page_title' => 'Weka Nenosiri Jipya | SACCOS MS',
        'brand_name' => 'SACCOS MS',
        'hero_title' => 'Weka Nenosiri Jipya',
        'hero_desc' => 'Chagua nenosiri imara na ya kipekee kwa akaunti yako. Hakikisha ni nenosiri utakalokumbuka lakini wengine hawawezi kulikisia.',
        'min_chars' => 'Angalau herufi 6',
        'min_chars_desc' => 'Tumia mchanganyiko wa herufi, namba, na alama',
        'password_encrypted' => 'Nenosiri limefichwa',
        'password_encrypted_desc' => 'Nenosiri lako limefichwa na kuhifadhiwa kwa usalama',
        'create_new_password' => 'Weka Nenosiri Jipya',
        'reset_desc' => 'Ingiza nenosiri lako jipya hapa chini kuweka upya ufikiaji wa akaunti yako.',
        'new_password' => 'Nenosiri Jipya',
        'confirm_new_password' => 'Thibitisha Nenosiri Jipya',
        'enter_new_password' => 'Ingiza nenosiri jipya',
        'confirm_password_placeholder' => 'Thibitisha nenosiri jipya',
        'password_requirements' => 'Mahitaji ya Nenosiri:',
        'min_6_chars' => 'Angalau herufi 6',
        'mix_letters_numbers' => 'Tumia mchanganyiko wa herufi na namba',
        'avoid_common' => 'Epuka manenosiri ya kawaida',
        'reset_password' => 'Weka Nenosiri Jipya',
        'back_to_login' => 'Rudi kwa Kuingia',
        'ssl_secured' => 'Salama ya SSL',
        'encrypted' => 'ImeFichwa',
        'password_strength' => 'Nguvu ya nenosiri',
        'weak' => 'Dhaifu',
        'fair' => 'Wastani',
        'good' => 'Nzuri',
        'strong' => 'Imara',
        'very_strong' => 'Imara Sana',
        'passwords_match' => '✓ Manenosiri yanafanana',
        'passwords_no_match' => '✗ Manenosiri hayafanani',
        'password_min_error' => 'Nenosiri lazima iwe na angalau herufi 6.',
        'password_match_error' => 'Manenosiri hayafanani.',
        'reset_success' => 'Nenosiri limewekwa upya kikamilifu!',
        'redirecting' => 'Inaelekeza kwenye ukurasa wa kuingia...',
        'invalid_token' => 'Kiungo batili au kimeisha muda wake. Tafadhali omba kiungo kipya cha kuweka nenosiri jipya.',
        'request_new_link' => 'Omba kiungo kipya →',
        'failed_reset' => 'Imeshindwa kuweka nenosiri jipya. Tafadhali jaribu tena.',
        'copyright' => '© 2026 Mfumo wa Usimamizi wa SACCOS. Tanzania.'
    ]
];

function t($key) {
    global $translations, $current_lang;
    return $translations[$current_lang][$key] ?? $translations['en'][$key] ?? $key;
}

function getDB() {
    global $host, $dbname, $user, $pass;
    try {
        $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $user, $pass);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        return $pdo;
    } catch (PDOException $e) {
        return null;
    }
}

// Validate token
function validateToken($token) {
    $db = getDB();
    if (!$db) return null;
    
    try {
        $stmt = $db->prepare("SELECT * FROM password_resets WHERE token = ? AND used = 0 AND expires_at > NOW()");
        $stmt->execute([$token]);
        return $stmt->fetch();
    } catch (Exception $e) {
        return null;
    }
}

// Update password
function updatePassword($email, $password) {
    $db = getDB();
    if (!$db) return false;
    
    try {
        $hashed = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $db->prepare("UPDATE users SET password = ?, updated_at = NOW() WHERE email = ?");
        return $stmt->execute([$hashed, $email]);
    } catch (Exception $e) {
        return false;
    }
}

// Mark token as used
function markTokenUsed($token) {
    $db = getDB();
    if (!$db) return false;
    
    try {
        $stmt = $db->prepare("UPDATE password_resets SET used = 1 WHERE token = ?");
        return $stmt->execute([$token]);
    } catch (Exception $e) {
        return false;
    }
}

$token = $_GET['token'] ?? '';
$resetData = validateToken($token);
$error = '';
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $resetData) {
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';
    
    if (strlen($password) < 6) {
        $error = t('password_min_error');
    } elseif ($password !== $confirm) {
        $error = t('password_match_error');
    } else {
        $email = $resetData['email'];
        
        if (updatePassword($email, $password)) {
            markTokenUsed($token);
            $success = true;
        } else {
            $error = t('failed_reset');
        }
    }
}

if (!$resetData && !$success && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    $error = t('invalid_token');
}
?>
<!DOCTYPE html>
<html class="light" lang="<?php echo $current_lang; ?>">
<head>
<meta charset="utf-8"/>
<meta content="width=device-width, initial-scale=1.0" name="viewport"/>
<title><?php echo t('page_title'); ?></title>
<script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
<link href="https://fonts.googleapis.com/css2?family=Hanken+Grotesk:wght@400;500;600;700;800&amp;family=Inter:wght@300;400;500;600&amp;display=swap" rel="stylesheet"/>
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=swap" rel="stylesheet"/>
<script id="tailwind-config">
        tailwind.config = {
            darkMode: "class",
            theme: {
                extend: {
                    "colors": {
                        "on-secondary": "#ffffff",
                        "on-primary-fixed-variant": "#0e5138",
                        "inverse-primary": "#95d4b3",
                        "error-container": "#ffdad6",
                        "surface-container-low": "#f2f4f6",
                        "surface-container-highest": "#e0e3e5",
                        "on-primary": "#ffffff",
                        "outline": "#707973",
                        "on-primary-fixed": "#002114",
                        "primary": "#0f5238",
                        "surface-container-lowest": "#ffffff",
                        "secondary-fixed-dim": "#bcc8d6",
                        "surface": "#f7f9fb",
                        "tertiary-fixed": "#a1f4c8",
                        "outline-variant": "#bfc9c1",
                        "on-primary-container": "#a8e7c5",
                        "on-tertiary-fixed-variant": "#005236",
                        "on-tertiary-container": "#98eabf",
                        "tertiary": "#005236",
                        "surface-variant": "#e0e3e5",
                        "on-error-container": "#93000a",
                        "tertiary-fixed-dim": "#86d7ad",
                        "inverse-on-surface": "#eff1f3",
                        "surface-bright": "#f7f9fb",
                        "surface-container": "#eceef0",
                        "on-secondary-container": "#5a6572",
                        "surface-container-high": "#e6e8ea",
                        "background": "#f7f9fb",
                        "on-error": "#ffffff",
                        "surface-dim": "#d8dadc",
                        "secondary-fixed": "#d8e4f3",
                        "primary-container": "#2d6a4f",
                        "error": "#ba1a1a",
                        "primary-fixed": "#b1f0ce",
                        "surface-tint": "#2c694e",
                        "inverse-surface": "#2d3133",
                        "on-tertiary": "#ffffff",
                        "on-secondary-fixed": "#111d27",
                        "primary-fixed-dim": "#95d4b3",
                        "tertiary-container": "#116c4a",
                        "on-tertiary-fixed": "#002113",
                        "secondary": "#545f6c",
                        "on-surface-variant": "#404943",
                        "on-secondary-fixed-variant": "#3d4854",
                        "on-surface": "#191c1e",
                        "on-background": "#191c1e",
                        "secondary-container": "#d8e4f3"
                    },
                    "borderRadius": {
                        "DEFAULT": "1rem",
                        "lg": "2rem",
                        "xl": "3rem",
                        "full": "9999px"
                    },
                    "spacing": {
                        "gutter": "24px",
                        "margin-mobile": "16px",
                        "margin-desktop": "64px",
                        "card-padding": "32px",
                        "base": "8px"
                    },
                    "fontFamily": {
                        "body-lg": ["Inter"],
                        "label-md": ["Inter"],
                        "label-sm": ["Inter"],
                        "headline-md": ["Hanken Grotesk"],
                        "headline-sm": ["Hanken Grotesk"],
                        "headline-lg": ["Hanken Grotesk"],
                        "body-md": ["Inter"],
                        "headline-lg-mobile": ["Hanken Grotesk"]
                    },
                    "fontSize": {
                        "body-lg": ["18px", {"lineHeight": "1.6", "fontWeight": "400"}],
                        "label-md": ["14px", {"lineHeight": "1.2", "fontWeight": "500"}],
                        "label-sm": ["12px", {"lineHeight": "1.2", "letterSpacing": "0.05em", "fontWeight": "600"}],
                        "headline-md": ["28px", {"lineHeight": "1.3", "fontWeight": "600"}],
                        "headline-sm": ["20px", {"lineHeight": "1.4", "fontWeight": "600"}],
                        "headline-lg": ["40px", {"lineHeight": "1.2", "fontWeight": "700"}],
                        "body-md": ["16px", {"lineHeight": "1.6", "fontWeight": "400"}],
                        "headline-lg-mobile": ["32px", {"lineHeight": "1.2", "fontWeight": "700"}]
                    }
                },
            },
        }
    </script>
<style>
        .glass-overlay {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(8px);
        }
        .material-symbols-outlined {
            font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24;
            vertical-align: middle;
        }
        input:focus {
            outline: none;
            box-shadow: 0 0 0 2px rgba(15, 82, 56, 0.2);
        }
        .message-fade {
            animation: fadeInDown 0.5s ease-out;
        }
        @keyframes fadeInDown {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        .stat-card {
            background: rgba(255, 255, 255, 0.08);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.15);
            transition: all 0.3s ease;
        }
        .stat-card:hover {
            transform: translateY(-4px);
            background: rgba(255, 255, 255, 0.15);
        }
        .form-input {
            transition: all 0.2s ease;
        }
        .form-input:focus {
            border-color: #0f5238;
            box-shadow: 0 0 0 3px rgba(15, 82, 56, 0.15);
        }
        .password-strength {
            height: 4px;
            transition: all 0.3s ease;
        }
        .animate-spin {
            animation: spin 1s linear infinite;
        }
        @keyframes spin {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }
    </style>
</head>
<body class="bg-background text-on-background font-body-md overflow-x-hidden">
<main class="min-h-screen flex flex-col md:flex-row">
    <!-- Left Side: Branding & Value Proposition -->
    <section class="hidden md:flex md:w-1/2 bg-on-background p-margin-desktop flex-col justify-between relative overflow-hidden">
        <!-- Background Image with Overlay -->
        <div class="absolute inset-0">
            <img 
                class="w-full h-full object-cover" 
                alt="Tanzanian Shillings" 
                src="https://lh3.googleusercontent.com/aida-public/AB6AXuCf1btM1-OeWGqtG_PwbEvtV0721Ewmh76Lxxv_h2hr6f_G5TUsqQXCBNBypFBrbaFONm1ykNZMHAbkLaiHRg88UvXPGJF4rRN8RJI6LSgSyE2Wttv4JLPe6Aqo2fX4s1ZhQz7jUYwj_UY9QzrHUhQ2aiqaz3zy43LGPHpMFK4d46NlLkD-F4a36u_L_SRygTCE7YBgDn_vYN8l8xnV5wpm53L43aR32HfkZNrVpAYwTaVu2UF-vPxj'
            />
            <div class="absolute inset-0 bg-gradient-to-br from-primary/90 via-primary/70 to-primary/40"></div>
        </div>

        <!-- Brand Anchor Header -->
        <div class="relative z-10">
            <div class="flex items-center gap-3 mb-16">
                <div class="w-10 h-10 bg-primary/20 backdrop-blur-sm flex items-center justify-center rounded-full border border-white/20">
                    <span class="material-symbols-outlined text-on-primary">account_balance</span>
                </div>
                <span class="font-headline-sm text-headline-sm font-bold text-on-primary"><?php echo t('brand_name'); ?></span>
            </div>
            <div class="max-w-xl">
                <h1 class="font-headline-lg text-headline-lg text-on-primary mb-6 leading-tight drop-shadow-lg">
                    <?php echo t('hero_title'); ?>
                </h1>
                <p class="font-body-lg text-body-lg text-on-primary/80 mb-10 drop-shadow-md">
                    <?php echo t('hero_desc'); ?>
                </p>
                <div class="space-y-4">
                    <div class="flex items-start gap-4 text-tertiary-fixed">
                        <span class="material-symbols-outlined drop-shadow-md mt-1">lock</span>
                        <div>
                            <p class="font-label-md text-label-md drop-shadow-md text-white"><?php echo t('min_chars'); ?></p>
                            <p class="font-body-sm text-body-sm text-on-primary/70"><?php echo t('min_chars_desc'); ?></p>
                        </div>
                    </div>
                    <div class="flex items-start gap-4 text-tertiary-fixed">
                        <span class="material-symbols-outlined drop-shadow-md mt-1">shield_lock</span>
                        <div>
                            <p class="font-label-md text-label-md drop-shadow-md text-white"><?php echo t('password_encrypted'); ?></p>
                            <p class="font-body-sm text-body-sm text-on-primary/70"><?php echo t('password_encrypted_desc'); ?></p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quick Stats Cards -->
        <div class="relative z-10 grid grid-cols-2 gap-4 mt-12">
            <div class="stat-card rounded-xl p-4 text-white">
                <div class="flex items-center gap-2 mb-1">
                    <span class="material-symbols-outlined text-lg">groups</span>
                    <span class="font-label-sm text-label-sm text-white/70">Total Members</span>
                </div>
                <p class="font-headline-sm text-headline-sm text-white">12,847</p>
                <span class="font-label-sm text-label-sm text-white/50">+12.5% this year</span>
            </div>
            <div class="stat-card rounded-xl p-4 text-white">
                <div class="flex items-center gap-2 mb-1">
                    <span class="material-symbols-outlined text-lg">payments</span>
                    <span class="font-label-sm text-label-sm text-white/70">Active Loans</span>
                </div>
                <p class="font-headline-sm text-headline-sm text-white">TSh 3.2B</p>
                <span class="font-label-sm text-label-sm text-white/50">2,341 active loans</span>
            </div>
            <div class="stat-card rounded-xl p-4 text-white">
                <div class="flex items-center gap-2 mb-1">
                    <span class="material-symbols-outlined text-lg">savings</span>
                    <span class="font-label-sm text-label-sm text-white/70">Total Savings</span>
                </div>
                <p class="font-headline-sm text-headline-sm text-white">TSh 8.7B</p>
                <span class="font-label-sm text-label-sm text-white/50">98.3% growth</span>
            </div>
            <div class="stat-card rounded-xl p-4 text-white">
                <div class="flex items-center gap-2 mb-1">
                    <span class="material-symbols-outlined text-lg">trending_up</span>
                    <span class="font-label-sm text-label-sm text-white/70">Total Shares</span>
                </div>
                <p class="font-headline-sm text-headline-sm text-white">TSh 5.1B</p>
                <span class="font-label-sm text-label-sm text-white/50">+8.2% this quarter</span>
            </div>
        </div>

        <!-- Subtle background decorative element -->
        <div class="absolute top-0 right-0 w-96 h-96 bg-primary opacity-10 blur-[120px] rounded-full -mr-48 -mt-48"></div>
    </section>

    <!-- Right Side: Reset Form -->
    <section class="flex-1 relative flex items-center justify-center min-h-screen p-margin-mobile md:p-gutter">
        <!-- Language Toggle (Fixed Top Right) -->
        <div class="absolute top-gutter right-gutter z-20">
            <div class="bg-surface-container-high rounded-full p-1 flex items-center shadow-sm">
                <a href="?lang=en<?php echo $token ? '&token=' . urlencode($token) : ''; ?>" class="px-4 py-1.5 rounded-full text-label-sm font-label-sm <?php echo $current_lang == 'en' ? 'bg-primary text-on-primary shadow-sm' : 'text-on-surface-variant hover:bg-surface-container-highest'; ?> transition-colors">EN</a>
                <a href="?lang=sw<?php echo $token ? '&token=' . urlencode($token) : ''; ?>" class="px-4 py-1.5 rounded-full text-label-sm font-label-sm <?php echo $current_lang == 'sw' ? 'bg-primary text-on-primary shadow-sm' : 'text-on-surface-variant hover:bg-surface-container-highest'; ?> transition-colors">SW</a>
            </div>
        </div>

        <!-- Background Image -->
        <div class="absolute inset-0 z-0">
            <div class="w-full h-full bg-cover bg-center" style="background-image: url('https://lh3.googleusercontent.com/aida-public/AB6AXuCf1btM1-OeWGqtG_PwbEvtV0721Ewmh76Lxxv_h2hr6f_G5TUsqQXCBNBypFBrbaFONm1ykNZMHAbkLaiHRg88UvXPGJF4rRN8RJI6LSgSyE2Wttv4JLPe6Aqo2fX4s1ZhQz7jUYwj_UY9QzrHUhQ2aiqaz3zy43LGPHpMFK4d46NlLkD-F4a36u_L_SRygTCE7YBgDn_vYN8l8xnV5wpm53L43aR32HfkZNrVpAYwTaVu2UF-vPxj')"></div>
            <div class="absolute inset-0 bg-white/60 backdrop-blur-[2px]"></div>
        </div>

        <!-- Reset Card -->
        <div class="w-full max-w-[560px] bg-surface-container-lowest rounded-lg p-card-padding shadow-[0px_4px_20px_rgba(0,0,0,0.05)] relative z-10 border border-outline-variant/30">
            <div class="text-center mb-8">
                <h2 class="font-headline-md text-headline-md text-on-surface mb-2"><?php echo t('create_new_password'); ?></h2>
                <p class="font-body-md text-body-md text-on-surface-variant"><?php echo t('reset_desc'); ?></p>
            </div>

            <!-- Display error message -->
            <?php if ($error && !$success): ?>
            <div class="mb-6 p-4 rounded-xl bg-red-50 text-red-700 border border-red-200 text-center message-fade">
                <div class="flex items-center justify-center gap-2">
                    <span class="material-symbols-outlined">error</span>
                    <span><?php echo htmlspecialchars($error); ?></span>
                </div>
                <?php if (strpos($error, 'expired') !== false || strpos($error, 'Invalid') !== false || strpos($error, 'batili') !== false): ?>
                <div class="mt-3">
                    <a href="forgot_password.php" class="text-red-600 hover:underline text-sm font-medium"><?php echo t('request_new_link'); ?></a>
                </div>
                <?php endif; ?>
            </div>
            <?php endif; ?>

            <!-- Success message -->
            <?php if ($success): ?>
            <div class="mb-6 p-4 rounded-xl bg-green-50 text-green-700 border border-green-200 text-center message-fade">
                <div class="flex items-center justify-center gap-2">
                    <span class="material-symbols-outlined">check_circle</span>
                    <div>
                        <p class="font-medium"><?php echo t('reset_success'); ?></p>
                        <p class="text-sm mt-1"><?php echo t('redirecting'); ?></p>
                    </div>
                </div>
            </div>
            <script>
                setTimeout(function() {
                    window.location.href = 'login.php';
                }, 3000);
            </script>
            <?php endif; ?>

            <!-- Reset Form -->
            <?php if (!$success && $resetData): ?>
            <form method="POST" action="" class="space-y-5" id="resetForm">
                <!-- New Password -->
                <div class="space-y-1.5">
                    <label class="font-label-md text-label-md text-on-surface-variant ml-2" for="password"><?php echo t('new_password'); ?></label>
                    <div class="relative group">
                        <span class="material-symbols-outlined absolute left-4 top-1/2 -translate-y-1/2 text-outline group-focus-within:text-primary transition-colors">lock</span>
                        <input 
                            class="w-full pl-12 pr-4 py-3.5 bg-surface border border-outline-variant rounded-full font-body-md text-on-surface form-input transition-all" 
                            id="password" 
                            name="password" 
                            placeholder="<?php echo t('enter_new_password'); ?>" 
                            required 
                            type="password"
                        />
                    </div>
                    <!-- Password Strength Bar -->
                    <div class="mt-2">
                        <div class="password-strength bg-gray-200 rounded-full overflow-hidden">
                            <div id="strengthBar" class="h-full w-0 transition-all duration-300 rounded-full"></div>
                        </div>
                        <p id="strengthText" class="font-label-sm text-label-sm mt-1 text-on-surface-variant"><?php echo t('password_strength'); ?></p>
                    </div>
                </div>

                <!-- Confirm Password -->
                <div class="space-y-1.5">
                    <label class="font-label-md text-label-md text-on-surface-variant ml-2" for="confirm_password"><?php echo t('confirm_new_password'); ?></label>
                    <div class="relative group">
                        <span class="material-symbols-outlined absolute left-4 top-1/2 -translate-y-1/2 text-outline group-focus-within:text-primary transition-colors">lock</span>
                        <input 
                            class="w-full pl-12 pr-4 py-3.5 bg-surface border border-outline-variant rounded-full font-body-md text-on-surface form-input transition-all" 
                            id="confirm_password" 
                            name="confirm_password" 
                            placeholder="<?php echo t('confirm_password_placeholder'); ?>" 
                            required 
                            type="password"
                        />
                    </div>
                    <p id="matchMessage" class="font-label-sm text-label-sm mt-1"></p>
                </div>

                <!-- Password Requirements Box -->
                <div class="bg-yellow-50 border border-yellow-200 rounded-xl p-4">
                    <div class="flex items-start gap-3">
                        <span class="material-symbols-outlined text-yellow-600">info</span>
                        <div class="font-body-sm text-body-sm text-yellow-800">
                            <p class="font-medium mb-1"><?php echo t('password_requirements'); ?></p>
                            <ul class="space-y-1">
                                <li>✓ <?php echo t('min_6_chars'); ?></li>
                                <li>✓ <?php echo t('mix_letters_numbers'); ?></li>
                                <li>✓ <?php echo t('avoid_common'); ?></li>
                            </ul>
                        </div>
                    </div>
                </div>

                <!-- Submit Button -->
                <button type="submit" id="submitBtn" class="w-full py-4 bg-primary text-on-primary font-label-md text-label-md rounded-full shadow-lg hover:bg-primary-container transition-all flex items-center justify-center gap-2 group active:scale-95 duration-150">
                    <span id="btnText"><?php echo t('reset_password'); ?></span>
                    <span class="material-symbols-outlined group-hover:translate-x-1 transition-transform" id="btnIcon">check_circle</span>
                </button>
            </form>
            <?php endif; ?>

            <!-- Back to Login Link -->
            <div class="text-center pt-4">
                <a class="inline-flex items-center gap-2 text-primary font-label-md text-label-md hover:underline transition-all" href="login.php">
                    <span class="material-symbols-outlined text-base">arrow_back</span>
                    <?php echo t('back_to_login'); ?>
                </a>
            </div>

            <!-- Form Footer Icons -->
            <div class="mt-8 pt-6 border-t border-outline-variant/30 flex justify-center gap-8 text-on-secondary-container">
                <div class="flex items-center gap-2">
                    <span class="material-symbols-outlined text-[20px]">lock</span>
                    <span class="font-label-sm text-label-sm uppercase tracking-wider"><?php echo t('ssl_secured'); ?></span>
                </div>
                <div class="flex items-center gap-2">
                    <span class="material-symbols-outlined text-[20px]">shield_lock</span>
                    <span class="font-label-sm text-label-sm uppercase tracking-wider"><?php echo t('encrypted'); ?></span>
                </div>
            </div>
        </div>

        <!-- Footer for small screens -->
        <footer class="md:hidden absolute bottom-4 text-center w-full px-4">
            <p class="font-label-sm text-label-sm text-on-surface-variant/60">
                <?php echo t('copyright'); ?>
            </p>
        </footer>
    </section>
</main>

<script>
    // Password strength checker
    const passwordInput = document.getElementById('password');
    const confirmInput = document.getElementById('confirm_password');
    const strengthBar = document.getElementById('strengthBar');
    const strengthText = document.getElementById('strengthText');
    const matchMessage = document.getElementById('matchMessage');
    
    const strengthLabels = {
        'weak': '<?php echo t('weak'); ?>',
        'fair': '<?php echo t('fair'); ?>',
        'good': '<?php echo t('good'); ?>',
        'strong': '<?php echo t('strong'); ?>',
        'very_strong': '<?php echo t('very_strong'); ?>'
    };
    
    function checkPasswordStrength(password) {
        let strength = 0;
        if (password.length >= 6) strength++;
        if (password.length >= 8) strength++;
        if (password.match(/[a-z]/) && password.match(/[A-Z]/)) strength++;
        if (password.match(/\d/)) strength++;
        if (password.match(/[^a-zA-Z\d]/)) strength++;
        
        let percent = Math.min(strength * 20, 100);
        let color, label;
        
        if (percent <= 20) { color = '#ef4444'; label = strengthLabels.weak; }
        else if (percent <= 40) { color = '#f59e0b'; label = strengthLabels.fair; }
        else if (percent <= 60) { color = '#eab308'; label = strengthLabels.good; }
        else if (percent <= 80) { color = '#3b82f6'; label = strengthLabels.strong; }
        else { color = '#10b981'; label = strengthLabels.very_strong; }
        
        strengthBar.style.width = percent + '%';
        strengthBar.style.backgroundColor = color;
        strengthText.textContent = label;
        strengthText.style.color = color;
    }
    
    function checkMatch() {
        const password = passwordInput.value;
        const confirm = confirmInput.value;
        
        if (confirm.length === 0) {
            matchMessage.textContent = '';
            return;
        }
        
        if (password === confirm) {
            matchMessage.textContent = '<?php echo t('passwords_match'); ?>';
            matchMessage.style.color = '#10b981';
        } else {
            matchMessage.textContent = '<?php echo t('passwords_no_match'); ?>';
            matchMessage.style.color = '#ef4444';
        }
    }
    
    passwordInput?.addEventListener('input', function() {
        checkPasswordStrength(this.value);
        checkMatch();
    });
    
    confirmInput?.addEventListener('input', checkMatch);
    
    // Form submission handler
    document.getElementById('resetForm')?.addEventListener('submit', function(e) {
        const password = passwordInput.value;
        const confirm = confirmInput.value;
        
        if (password.length < 6) {
            e.preventDefault();
            alert('<?php echo t('password_min_error'); ?>');
            return;
        }
        
        if (password !== confirm) {
            e.preventDefault();
            alert('<?php echo t('password_match_error'); ?>');
            return;
        }
        
        const btn = document.getElementById('submitBtn');
        const btnText = document.getElementById('btnText');
        const btnIcon = document.getElementById('btnIcon');
        
        btnText.textContent = '<?php echo $current_lang == 'sw' ? 'Inaweka...' : 'Resetting...'; ?>';
        btnIcon.textContent = 'progress_activity';
        btnIcon.classList.add('animate-spin');
        btn.disabled = true;
        btn.classList.add('opacity-70', 'cursor-not-allowed');
    });
</script>
</body>
</html>