<?php
require_once __DIR__ . '/config/config.php';

// If already logged in, redirect to dashboard
if (isset($_SESSION['user_id'])) {
    // Redirect based on role
    $role = $_SESSION['user_role'] ?? 'member';
    switch($role) {
        case 'admin':
            header("Location: admin/dashboard.php");
            break;
        case 'manager':
            header("Location: manager/dashboard.php");
            break;
        case 'accountant':
            header("Location: accountant/dashboard.php");
            break;
        case 'loan_officer':
            header("Location: loan_officer/dashboard.php");
            break;
        case 'auditor':
            header("Location: auditor/dashboard.php");
            break;
        default:
            header("Location: member/dashboard.php");
    }
    exit();
}

$page_title = 'Login | SACCOS MS';
$current_lang = $_SESSION['lang'] ?? $_COOKIE['lang'] ?? 'en';
$message = '';
$message_type = '';

// Handle language switching
if (isset($_GET['lang'])) {
    $lang = $_GET['lang'];
    if ($lang == 'sw') {
        $_SESSION['lang'] = 'sw';
        setcookie('lang', 'sw', time() + (86400 * 30), '/');
    } else {
        $_SESSION['lang'] = 'en';
        setcookie('lang', 'en', time() + (86400 * 30), '/');
    }
    header("Location: login.php");
    exit();
}

$current_lang = $_SESSION['lang'] ?? $_COOKIE['lang'] ?? 'en';

// Generate CSRF token
$csrf_token = generateCSRFToken();

// Handle login form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify CSRF token
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $message = t('invalid_token');
        $message_type = 'error';
    } else {
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        $remember = isset($_POST['remember']);
        
        if (empty($username) || empty($password)) {
            $message = t('fill_fields');
            $message_type = 'error';
        } else {
            try {
                // Database connection
                $host = 'localhost';
                $dbname = 'saccos_db';
                $user = 'root';
                $pass = '';
                
                $conn = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $user, $pass);
                $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                
                // Check user credentials
                $stmt = $conn->prepare("SELECT * FROM users WHERE (username = ? OR email = ?) AND is_active = 1");
                $stmt->execute([$username, $username]);
                $user = $stmt->fetch();
                
                if ($user && password_verify($password, $user['password'])) {
                    // Set session
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['username'] = $user['username'];
                    $_SESSION['user_email'] = $user['email'];
                    $_SESSION['user_name'] = $user['full_name'];
                    $_SESSION['user_role'] = $user['role'];
                    $_SESSION['member_id'] = $user['member_id'];
                    
                    // Update last login
                    $updateStmt = $conn->prepare("UPDATE users SET last_login = NOW(), last_ip = ? WHERE id = ?");
                    $updateStmt->execute([$_SERVER['REMOTE_ADDR'] ?? '', $user['id']]);
                    
                    // Handle remember me
                    if ($remember) {
                        $token = bin2hex(random_bytes(32));
                        $updateStmt = $conn->prepare("UPDATE users SET remember_token = ? WHERE id = ?");
                        $updateStmt->execute([$token, $user['id']]);
                        setcookie('remember_token', $token, time() + (86400 * 30), '/');
                    }
                    
                    // Log activity
                    $logStmt = $conn->prepare("INSERT INTO activity_logs (user_id, action, details, ip_address, user_agent) VALUES (?, ?, ?, ?, ?)");
                    $logStmt->execute([
                        $user['id'],
                        'login',
                        "User logged in successfully. Role: " . $user['role'],
                        $_SERVER['REMOTE_ADDR'] ?? '',
                        $_SERVER['HTTP_USER_AGENT'] ?? ''
                    ]);
                    
                    // Redirect based on role
                    $role = $user['role'];
                    switch($role) {
                        case 'admin':
                            header("Location: admin/dashboard.php");
                            break;
                        case 'manager':
                            header("Location: manager/dashboard.php");
                            break;
                        case 'accountant':
                            header("Location: accountant/dashboard.php");
                            break;
                        case 'loan_officer':
                            header("Location: loan_officer/dashboard.php");
                            break;
                        case 'auditor':
                            header("Location: auditor/dashboard.php");
                            break;
                        default:
                            header("Location: member/dashboard.php");
                    }
                    exit();
                } else {
                    // Check if account exists but is inactive
                    $stmt = $conn->prepare("SELECT is_active FROM users WHERE username = ? OR email = ?");
                    $stmt->execute([$username, $username]);
                    $inactiveUser = $stmt->fetch();
                    
                    if ($inactiveUser && $inactiveUser['is_active'] == 0) {
                        $message = t('account_inactive');
                    } else {
                        $message = t('login_failed');
                    }
                    $message_type = 'error';
                    
                    // Log failed attempt
                    $logStmt = $conn->prepare("INSERT INTO activity_logs (user_id, action, details, ip_address, user_agent) VALUES (NULL, 'login_failed', ?, ?, ?)");
                    $logStmt->execute([
                        "Failed login attempt for: $username",
                        $_SERVER['REMOTE_ADDR'] ?? '',
                        $_SERVER['HTTP_USER_AGENT'] ?? ''
                    ]);
                }
            } catch (Exception $e) {
                $message = 'System error. Please try again.';
                $message_type = 'error';
                error_log("Login error: " . $e->getMessage());
            }
        }
    }
}

// Translations
$translations = [
    'en' => [
        'page_title' => 'Login | SACCOS MS',
        'brand_name' => 'SACCOS MS',
        'hero_title' => 'Empowering Tanzanian Communities Through Secure Finance',
        'hero_desc' => 'Manage your shares, loans, and savings with confidence. Our institutional-grade security ensures your cooperative\'s growth is protected by the latest financial technology.',
        'encryption' => 'Bank-Level Encryption',
        'members_support' => 'Supporting 50,000+ Members',
        'welcome_back' => 'Welcome Back',
        'enter_details' => 'Please enter your details to access your account.',
        'email_username' => 'Email Address / Username',
        'password' => 'Password',
        'forgot_password' => 'Forgot Password?',
        'remember_me' => 'Remember me for 30 days',
        'login' => 'Login',
        'authenticating' => 'Authenticating...',
        'no_account' => 'Don\'t have an account?',
        'register_here' => 'Register here',
        'pci_compliant' => 'PCI Compliant',
        'ssl_secured' => 'SSL Secured',
        'copyright' => '© 2026 SACCOS Management System. Tanzania.',
        'login_failed' => 'Invalid username or password.',
        'fill_fields' => 'Please fill in all fields.',
        'invalid_token' => 'Invalid security token. Please refresh the page.',
        'too_many_attempts' => 'Too many login attempts. Please try again later.',
        'account_inactive' => 'Your account is inactive. Please contact administrator.'
    ],
    'sw' => [
        'page_title' => 'Ingia | SACCOS MS',
        'brand_name' => 'SACCOS MS',
        'hero_title' => 'Kuwezesha Jumuiya za Tanzania Kupitia Fedha Salama',
        'hero_desc' => 'Dhibiti hisa zako, mikopo, na akiba kwa ujasiri. Usalama wetu wa kiwango cha kitaasisi unahakikisha ukuaji wa ushirika wako unalindwa na teknolojia ya kisasa ya kifedha.',
        'encryption' => 'Usimbaji Ficho wa Benki',
        'members_support' => 'Kusaidia Wanachama 50,000+',
        'welcome_back' => 'Karibu Tena',
        'enter_details' => 'Tafadhali ingiza maelezo yako kufikia akaunti yako.',
        'email_username' => 'Anwani ya Barua Pepe / Jina la Mtumiaji',
        'password' => 'Nenosiri',
        'forgot_password' => 'Umesahau Nenosiri?',
        'remember_me' => 'Nikumbuke kwa siku 30',
        'login' => 'Ingia',
        'authenticating' => 'Inathibitisha...',
        'no_account' => 'Huna akaunti?',
        'register_here' => 'Jisajili hapa',
        'pci_compliant' => 'Inatii PCI',
        'ssl_secured' => 'Salama ya SSL',
        'copyright' => '© 2026 Mfumo wa Usimamizi wa SACCOS. Tanzania.',
        'login_failed' => 'Jina la mtumiaji au nenosiri si sahihi.',
        'fill_fields' => 'Tafadhali jaza sehemu zote.',
        'invalid_token' => 'Tokeni isiyo sahihi. Tafadhali onyesha upya ukurasa.',
        'too_many_attempts' => 'Majaribio mengi ya kuingia. Tafadhali jaribu tena baadaye.',
        'account_inactive' => 'Akaunti yako haifanyi kazi. Tafadhali wasiliana na msimamizi.'
    ]
];

function t($key) {
    global $translations, $current_lang;
    return $translations[$current_lang][$key] ?? $translations['en'][$key] ?? $key;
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
                <span class="font-headline-sm text-headline-sm font-bold text-on-primary">SACCOS MS</span>
            </div>
            <div class="max-w-xl">
                <h1 class="font-headline-lg text-headline-lg text-on-primary mb-6 leading-tight drop-shadow-lg">
                    <?php echo t('hero_title'); ?>
                </h1>
                <p class="font-body-lg text-body-lg text-on-primary/80 mb-10 drop-shadow-md">
                    <?php echo t('hero_desc'); ?>
                </p>
                <div class="space-y-4">
                    <div class="flex items-center gap-3 text-tertiary-fixed">
                        <span class="material-symbols-outlined drop-shadow-md">verified_user</span>
                        <span class="font-label-md text-label-md drop-shadow-md"><?php echo t('encryption'); ?></span>
                    </div>
                    <div class="flex items-center gap-3 text-tertiary-fixed">
                        <span class="material-symbols-outlined drop-shadow-md">group</span>
                        <span class="font-label-md text-label-md drop-shadow-md"><?php echo t('members_support'); ?></span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quick Stats Cards -->
        <div class="relative z-10 grid grid-cols-2 gap-4 mt-12">
            <div class="stat-card rounded-xl p-4 text-white">
                <div class="flex items-center gap-2 mb-1">
                    <span class="material-symbols-outlined text-lg">groups</span>
                    <span class="font-label-sm text-label-sm text-white/70"><?php echo t('total_members'); ?></span>
                </div>
                <p class="font-headline-sm text-headline-sm text-white">12,847</p>
                <span class="font-label-sm text-label-sm text-white/50">+12.5% this year</span>
            </div>
            <div class="stat-card rounded-xl p-4 text-white">
                <div class="flex items-center gap-2 mb-1">
                    <span class="material-symbols-outlined text-lg">payments</span>
                    <span class="font-label-sm text-label-sm text-white/70"><?php echo t('total_loans'); ?></span>
                </div>
                <p class="font-headline-sm text-headline-sm text-white">TSh 3.2B</p>
                <span class="font-label-sm text-label-sm text-white/50">2,341 active loans</span>
            </div>
            <div class="stat-card rounded-xl p-4 text-white">
                <div class="flex items-center gap-2 mb-1">
                    <span class="material-symbols-outlined text-lg">savings</span>
                    <span class="font-label-sm text-label-sm text-white/70"><?php echo t('total_savings'); ?></span>
                </div>
                <p class="font-headline-sm text-headline-sm text-white">TSh 8.7B</p>
                <span class="font-label-sm text-label-sm text-white/50">98.3% growth</span>
            </div>
            <div class="stat-card rounded-xl p-4 text-white">
                <div class="flex items-center gap-2 mb-1">
                    <span class="material-symbols-outlined text-lg">trending_up</span>
                    <span class="font-label-sm text-label-sm text-white/70"><?php echo t('total_shares'); ?></span>
                </div>
                <p class="font-headline-sm text-headline-sm text-white">TSh 5.1B</p>
                <span class="font-label-sm text-label-sm text-white/50">+8.2% this quarter</span>
            </div>
        </div>

        <!-- Subtle background decorative element -->
        <div class="absolute top-0 right-0 w-96 h-96 bg-primary opacity-10 blur-[120px] rounded-full -mr-48 -mt-48"></div>
    </section>

    <!-- Right Side: Login Form -->
    <section class="flex-1 relative flex items-center justify-center min-h-screen p-margin-mobile md:p-gutter">
        <!-- Language Toggle (Fixed Top Right) -->
        <div class="absolute top-gutter right-gutter z-20">
            <div class="bg-surface-container-high rounded-full p-1 flex items-center shadow-sm">
                <a href="?lang=en" class="px-4 py-1.5 rounded-full text-label-sm font-label-sm <?php echo $current_lang == 'en' ? 'bg-primary text-on-primary shadow-sm' : 'text-on-surface-variant hover:bg-surface-container-highest'; ?> transition-colors">EN</a>
                <a href="?lang=sw" class="px-4 py-1.5 rounded-full text-label-sm font-label-sm <?php echo $current_lang == 'sw' ? 'bg-primary text-on-primary shadow-sm' : 'text-on-surface-variant hover:bg-surface-container-highest'; ?> transition-colors">SW</a>
            </div>
        </div>

        <!-- Background Image -->
        <div class="absolute inset-0 z-0">
            <div class="w-full h-full bg-cover bg-center" style="background-image: url('https://lh3.googleusercontent.com/aida-public/AB6AXuCf1btM1-OeWGqtG_PwbEvtV0721Ewmh76Lxxv_h2hr6f_G5TUsqQXCBNBypFBrbaFONm1ykNZMHAbkLaiHRg88UvXPGJF4rRN8RJI6LSgSyE2Wttv4JLPe6Aqo2fX4s1ZhQz7jUYwj_UY9QzrHUhQ2aiqaz3zy43LGPHpMFK4d46NlLkD-F4a36u_L_SRygTCE7YBgDn_vYN8l8xnV5wpm53L43aR32HfkZNrVpAYwTaVu2UF-vPxj')"></div>
            <div class="absolute inset-0 bg-white/60 backdrop-blur-[2px]"></div>
        </div>

        <!-- Login Card -->
        <div class="w-full max-w-[560px] bg-surface-container-lowest rounded-lg p-card-padding shadow-[0px_4px_20px_rgba(0,0,0,0.05)] relative z-10 border border-outline-variant/30">
            <div class="text-center mb-10">
                <h2 class="font-headline-md text-headline-md text-on-surface mb-2"><?php echo t('welcome_back'); ?></h2>
                <p class="font-body-md text-body-md text-on-surface-variant"><?php echo t('enter_details'); ?></p>
            </div>

            <!-- Display error/success message -->
            <?php if ($message): ?>
            <div class="mb-6 p-4 rounded-xl <?php echo $message_type == 'success' ? 'bg-green-50 text-green-700 border border-green-200' : 'bg-red-50 text-red-700 border border-red-200'; ?> text-center message-fade">
                <?php echo $message; ?>
            </div>
            <?php endif; ?>

            <form method="POST" action="" class="space-y-6">
                <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">

                <!-- Email/Username -->
                <div class="space-y-2">
                    <label class="font-label-md text-label-md text-on-surface-variant ml-4"><?php echo t('email_username'); ?></label>
                    <div class="relative group">
                        <span class="material-symbols-outlined absolute left-5 top-1/2 -translate-y-1/2 text-outline group-focus-within:text-primary transition-colors">person</span>
                        <input 
                            class="w-full pl-14 pr-6 py-4 bg-surface border border-outline-variant rounded-full font-body-md text-on-surface focus:border-primary focus:ring-0 transition-all" 
                            placeholder="<?php echo $current_lang == 'sw' ? 'Mfano: kilimobenedict@gmail.com' : 'e.g. john.doe@example.com'; ?>" 
                            type="text" 
                            name="username"
                            id="username"
                            required
                            value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>"
                            autocomplete="username"
                        />
                    </div>
                </div>

                <!-- Password -->
                <div class="space-y-2">
                    <div class="flex justify-between items-center ml-4">
                        <label class="font-label-md text-label-md text-on-surface-variant"><?php echo t('password'); ?></label>
                        <a class="font-label-sm text-label-sm text-primary hover:underline" href="forgot_password.php"><?php echo t('forgot_password'); ?></a>
                    </div>
                    <div class="relative group">
                        <span class="material-symbols-outlined absolute left-5 top-1/2 -translate-y-1/2 text-outline group-focus-within:text-primary transition-colors">lock</span>
                        <input 
                            class="w-full pl-14 pr-14 py-4 bg-surface border border-outline-variant rounded-full font-body-md text-on-surface focus:border-primary focus:ring-0 transition-all" 
                            placeholder="••••••••" 
                            type="password" 
                            name="password"
                            id="password"
                            required
                            autocomplete="current-password"
                        />
                        <button type="button" id="togglePassword" class="absolute right-5 top-1/2 -translate-y-1/2 text-outline hover:text-on-surface-variant">
                            <span class="material-symbols-outlined">visibility</span>
                        </button>
                    </div>
                </div>

                <!-- Remember Me -->
                <div class="flex items-center gap-3 ml-2">
                    <input class="w-5 h-5 rounded border-outline-variant text-primary focus:ring-primary/20" id="remember" name="remember" type="checkbox" <?php echo isset($_POST['remember']) ? 'checked' : ''; ?>/>
                    <label class="font-label-md text-label-md text-on-surface-variant cursor-pointer" for="remember"><?php echo t('remember_me'); ?></label>
                </div>

                <!-- Submit Button -->
                <button type="submit" id="loginBtn" class="w-full py-4 bg-primary text-on-primary font-label-md text-label-md rounded-full shadow-lg hover:bg-primary-container transition-all flex items-center justify-center gap-2 group active:scale-95 duration-150">
                    <span id="btnText"><?php echo t('login'); ?></span>
                    <span class="material-symbols-outlined group-hover:translate-x-1 transition-transform" id="btnIcon">login</span>
                </button>

                <!-- Registration Link -->
                <div class="text-center pt-2">
                    <p class="font-body-md text-body-md text-on-surface-variant">
                        <?php echo t('no_account'); ?> <a class="text-primary font-bold hover:underline" href="register.php"><?php echo t('register_here'); ?></a>
                    </p>
                </div>
            </form>

            <!-- Form Footer Icons -->
            <div class="mt-12 pt-8 border-t border-outline-variant/30 flex justify-center gap-8 text-on-secondary-container">
                <div class="flex items-center gap-2">
                    <span class="material-symbols-outlined text-[20px]">verified</span>
                    <span class="font-label-sm text-label-sm uppercase tracking-wider"><?php echo t('pci_compliant'); ?></span>
                </div>
                <div class="flex items-center gap-2">
                    <span class="material-symbols-outlined text-[20px]">encrypted</span>
                    <span class="font-label-sm text-label-sm uppercase tracking-wider"><?php echo t('ssl_secured'); ?></span>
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
    // Toggle password visibility
    const toggleBtn = document.getElementById('togglePassword');
    const passInput = document.getElementById('password');
    
    if (toggleBtn && passInput) {
        toggleBtn.addEventListener('click', () => {
            const isPassword = passInput.type === 'password';
            passInput.type = isPassword ? 'text' : 'password';
            toggleBtn.querySelector('span').textContent = isPassword ? 'visibility_off' : 'visibility';
        });
    }

    // Auto-hide message after 5 seconds
    <?php if ($message): ?>
    setTimeout(function() {
        const msgDiv = document.querySelector('.bg-red-50, .bg-green-50');
        if (msgDiv) {
            msgDiv.style.transition = 'opacity 0.5s';
            msgDiv.style.opacity = '0';
            setTimeout(function() {
                msgDiv.style.display = 'none';
            }, 500);
        }
    }, 5000);
    <?php endif; ?>

    // Form loading state
    document.querySelector('form')?.addEventListener('submit', function(e) {
        const btn = document.getElementById('loginBtn');
        const btnText = document.getElementById('btnText');
        const btnIcon = document.getElementById('btnIcon');
        
        btnText.textContent = '<?php echo t('authenticating'); ?>';
        btnIcon.textContent = 'hourglass_top';
        btn.disabled = true;
        btn.classList.add('opacity-70', 'cursor-not-allowed');
    });
</script>
</body>
</html>