<?php
// Start session and include config
require_once __DIR__ . '/config/config.php';

// If already logged in, redirect to dashboard
if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit();
}

$message = '';
$message_type = '';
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
    header("Location: register.php");
    exit();
}

$current_lang = $_SESSION['lang'] ?? $_COOKIE['lang'] ?? 'en';

// Generate CSRF token
$csrf_token = generateCSRFToken();

// Translations
$translations = [
    'en' => [
        'page_title' => 'Register | SACCOS MS',
        'brand_name' => 'SACCOS MS',
        'hero_title' => 'Empowering Tanzanian Communities Through Secure Finance',
        'hero_desc' => 'Join over 500 cooperatives across the nation. Manage your savings, apply for loans, and grow your shares with the most trusted financial management platform in Tanzania.',
        'nida_integrated' => 'NIDA Integrated',
        'nida_desc' => 'Our system is directly linked with the National Identification Authority (NIDA) to ensure seamless and secure member verification.',
        'create_account' => 'Create Account',
        'fill_details' => 'Fill in the details below to register your SACCOS profile.',
        'full_name' => 'Full Name',
        'email' => 'Email Address',
        'phone' => 'Phone Number',
        'nida' => 'NIDA Number (Optional)',
        'nida_note' => 'Note: If you already registered with this NIDA, please use a different NIDA or contact support.',
        'gender' => 'Gender',
        'select_gender' => 'Select Gender',
        'male' => 'Male',
        'female' => 'Female',
        'dob' => 'Date of Birth',
        'password' => 'Password',
        'password_note' => 'Must be at least 8 characters long.',
        'confirm_password' => 'Confirm Password',
        'terms' => 'I agree to the Terms of Service and Privacy Policy of the SACCOS Management System.',
        'complete_registration' => 'Complete Registration',
        'already_account' => 'Already have a member account?',
        'login_here' => 'Login here',
        'copyright' => '© 2026 SACCOS Management System. Tanzania.',
        'registration_success' => 'Registration Successful!',
        'registration_failed' => 'Registration Failed',
        'pci_compliant' => 'PCI Compliant',
        'ssl_secured' => 'SSL Secured',
        'members_support' => 'Supporting 50,000+ Members',
        'encryption' => 'Bank-Level Encryption'
    ],
    'sw' => [
        'page_title' => 'Jisajili | SACCOS MS',
        'brand_name' => 'SACCOS MS',
        'hero_title' => 'Kuwezesha Jumuiya za Tanzania Kupitia Fedha Salama',
        'hero_desc' => 'Jiunge na vyama zaidi ya 500 nchini kote. Dhibiti akiba yako, omba mikopo, na kukuza hisa zako kwa jukwaa la usimamizi wa fedha la kuaminika zaidi nchini Tanzania.',
        'nida_integrated' => 'Imeunganishwa na NIDA',
        'nida_desc' => 'Mfumo wetu umeunganishwa moja kwa moja na Mamlaka ya Utambulisho ya Kitaifa (NIDA) ili kuhakikisha uthibitishaji wa wanachama ni salama na rahisi.',
        'create_account' => 'Fungua Akaunti',
        'fill_details' => 'Jaza maelezo hapa chini kujiandikisha kwenye wasifu wako wa SACCOS.',
        'full_name' => 'Jina Kamili',
        'email' => 'Barua pepe',
        'phone' => 'Nambari ya Simu',
        'nida' => 'Nambari ya NIDA (Si Lazima)',
        'nida_note' => 'Kumbuka: Kama tayari umejisajili na NIDA hii, tafadhali tumia NIDA tofauti au wasiliana na usaidizi.',
        'gender' => 'Jinsia',
        'select_gender' => 'Chagua Jinsia',
        'male' => 'Me (Mume)',
        'female' => 'Ke (Mke)',
        'dob' => 'Tarehe ya Kuzaliwa',
        'password' => 'Nenosiri',
        'password_note' => 'Lazima iwe na angalau herufi 8.',
        'confirm_password' => 'Thibitisha Nenosiri',
        'terms' => 'Nakubali Masharti ya Huduma na Sera ya Faragha ya Mfumo wa Usimamizi wa SACCOS.',
        'complete_registration' => 'Maliza Usajili',
        'already_account' => 'Tayari una akaunti ya mwanachama?',
        'login_here' => 'Ingia hapa',
        'copyright' => '© 2026 Mfumo wa Usimamizi wa SACCOS. Tanzania.',
        'registration_success' => 'Usajili Umefanikiwa!',
        'registration_failed' => 'Usajili Umeshindiwa',
        'pci_compliant' => 'Inatii PCI',
        'ssl_secured' => 'Salama ya SSL',
        'members_support' => 'Kusaidia Wanachama 50,000+',
        'encryption' => 'Usimbaji Ficho wa Benki'
    ]
];

function t($key) {
    global $translations, $current_lang;
    return $translations[$current_lang][$key] ?? $translations['en'][$key] ?? $key;
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify CSRF token
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $message = 'Invalid security token. Please refresh the page.';
        $message_type = 'error';
    } else {
        // Get form data
        $fullname = trim($_POST['fullname'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $nida = trim($_POST['nida'] ?? '');
        $gender = $_POST['gender'] ?? '';
        $dob = $_POST['dob'] ?? '';
        $password = $_POST['password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';
        $terms = isset($_POST['terms']);
        
        // Validation
        $errors = [];
        
        if (empty($fullname)) $errors[] = t('full_name') . ' is required';
        if (empty($email)) $errors[] = t('email') . ' is required';
        elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Please enter a valid email address';
        
        if (empty($phone)) $errors[] = t('phone') . ' is required';
        else {
            $cleanPhone = preg_replace('/[^0-9]/', '', $phone);
            if (strlen($cleanPhone) < 9) $errors[] = 'Please enter a valid phone number';
        }
        
        if (empty($gender)) $errors[] = 'Please select gender';
        if (empty($dob)) $errors[] = 'Date of birth is required';
        if (empty($password)) $errors[] = 'Password is required';
        elseif (strlen($password) < 8) $errors[] = 'Password must be at least 8 characters';
        if ($password !== $confirm_password) $errors[] = 'Passwords do not match';
        if (!$terms) $errors[] = 'You must agree to the Terms of Service';
        
        // If no errors, proceed with registration
        if (empty($errors)) {
            try {
                // Direct database connection
                $host = 'localhost';
                $dbname = 'saccos_db';
                $user = 'root';
                $pass = '';
                
                $conn = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $user, $pass);
                $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                
                // Check if email exists
                $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
                $stmt->execute([$email]);
                if ($stmt->fetch()) $errors[] = 'Email address already registered';
                
                // Check if phone exists
                $stmt = $conn->prepare("SELECT id FROM members WHERE phone = ?");
                $stmt->execute([$cleanPhone]);
                if ($stmt->fetch()) $errors[] = 'Phone number already registered';
                
                // Check if NIDA exists (if provided)
                if (!empty($nida)) {
                    $stmt = $conn->prepare("SELECT id FROM members WHERE national_id = ?");
                    $stmt->execute([$nida]);
                    if ($stmt->fetch()) $errors[] = 'NIDA number already registered. Please use a different NIDA or contact support.';
                }
                
                if (empty($errors)) {
                    // Split name
                    $nameParts = explode(' ', $fullname, 2);
                    $firstName = $nameParts[0];
                    $lastName = $nameParts[1] ?? '';
                    
                    // Generate username
                    $username = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $firstName)) . rand(100, 999);
                    
                    // Generate member number
                    $member_number = 'M' . date('Y') . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
                    
                    // Start transaction
                    $conn->beginTransaction();
                    
                    // Insert member
                    $stmt = $conn->prepare("INSERT INTO members (member_number, first_name, last_name, gender, date_of_birth, national_id, phone, email, membership_date, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, CURDATE(), 'active')");
                    $stmt->execute([
                        $member_number,
                        $firstName,
                        $lastName,
                        $gender,
                        $dob,
                        !empty($nida) ? $nida : null,
                        $cleanPhone,
                        $email
                    ]);
                    $member_id = $conn->lastInsertId();
                    
                    // Create user account
                    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                    $stmt = $conn->prepare("INSERT INTO users (username, email, password, full_name, role, member_id, is_active) VALUES (?, ?, ?, ?, 'member', ?, 1)");
                    $stmt->execute([
                        $username,
                        $email,
                        $hashedPassword,
                        $fullname,
                        $member_id
                    ]);
                    $user_id = $conn->lastInsertId();
                    
                    // Log registration
                    $stmt = $conn->prepare("INSERT INTO activity_logs (user_id, action, details, ip_address, user_agent) VALUES (?, ?, ?, ?, ?)");
                    $stmt->execute([
                        $user_id,
                        'register',
                        "New member registered: $fullname ($member_number)",
                        $_SERVER['REMOTE_ADDR'] ?? '',
                        $_SERVER['HTTP_USER_AGENT'] ?? ''
                    ]);
                    
                    $conn->commit();
                    
                    $message = "Registration successful! Your member number is: $member_number";
                    $message_type = 'success';
                    
                    // Clear POST data
                    $_POST = [];
                }
            } catch (Exception $e) {
                if (isset($conn)) $conn->rollBack();
                if (strpos($e->getMessage(), 'Duplicate entry') !== false && strpos($e->getMessage(), 'national_id') !== false) {
                    $errors[] = 'This NIDA number is already registered in our system. Please use a different NIDA or contact support.';
                } else {
                    $errors[] = 'Registration failed: ' . $e->getMessage();
                }
            }
        }
        
        if (!empty($errors)) {
            $message = implode('<br>', $errors);
            $message_type = 'error';
        }
    }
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
        input:focus, select:focus {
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

    <!-- Right Side: Registration Form -->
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

        <!-- Registration Card -->
        <div class="w-full max-w-[560px] bg-surface-container-lowest rounded-lg p-card-padding shadow-[0px_4px_20px_rgba(0,0,0,0.05)] relative z-10 border border-outline-variant/30 max-h-[90vh] overflow-y-auto">
            <div class="text-center mb-8">
                <h2 class="font-headline-md text-headline-md text-on-surface mb-2"><?php echo t('create_account'); ?></h2>
                <p class="font-body-md text-body-md text-on-surface-variant"><?php echo t('fill_details'); ?></p>
            </div>

            <!-- Display error/success message -->
            <?php if ($message): ?>
            <div class="mb-6 p-4 rounded-xl <?php echo $message_type == 'success' ? 'bg-green-50 text-green-700 border border-green-200' : 'bg-red-50 text-red-700 border border-red-200'; ?> text-center message-fade">
                <?php echo $message; ?>
            </div>
            <?php endif; ?>

            <form method="POST" action="" class="space-y-5">
                <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">

                <!-- Full Name -->
                <div class="space-y-1.5">
                    <label class="font-label-md text-label-md text-on-surface-variant ml-2" for="fullname"><?php echo t('full_name'); ?></label>
                    <div class="relative group">
                        <span class="material-symbols-outlined absolute left-4 top-1/2 -translate-y-1/2 text-outline group-focus-within:text-primary transition-colors">person</span>
                        <input 
                            class="w-full pl-12 pr-4 py-3.5 bg-surface border border-outline-variant rounded-full font-body-md text-on-surface form-input transition-all" 
                            id="fullname" 
                            name="fullname" 
                            value="<?php echo htmlspecialchars($_POST['fullname'] ?? ''); ?>" 
                            placeholder="<?php echo $current_lang == 'sw' ? 'John Joseph Magu' : 'John Joseph Magu'; ?>" 
                            required 
                            type="text"
                        />
                    </div>
                </div>

                <!-- Email -->
                <div class="space-y-1.5">
                    <label class="font-label-md text-label-md text-on-surface-variant ml-2" for="email"><?php echo t('email'); ?></label>
                    <div class="relative group">
                        <span class="material-symbols-outlined absolute left-4 top-1/2 -translate-y-1/2 text-outline group-focus-within:text-primary transition-colors">email</span>
                        <input 
                            class="w-full pl-12 pr-4 py-3.5 bg-surface border border-outline-variant rounded-full font-body-md text-on-surface form-input transition-all" 
                            id="email" 
                            name="email" 
                            value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" 
                            placeholder="john@example.co.tz" 
                            required 
                            type="email"
                        />
                    </div>
                </div>

                <!-- Phone -->
                <div class="space-y-1.5">
                    <label class="font-label-md text-label-md text-on-surface-variant ml-2" for="phone"><?php echo t('phone'); ?></label>
                    <div class="relative group">
                        <span class="material-symbols-outlined absolute left-4 top-1/2 -translate-y-1/2 text-outline group-focus-within:text-primary transition-colors">phone</span>
                        <span class="absolute left-12 top-1/2 -translate-y-1/2 font-body-md text-on-surface-variant text-sm">+255</span>
                        <input 
                            class="w-full pl-[72px] pr-4 py-3.5 bg-surface border border-outline-variant rounded-full font-body-md text-on-surface form-input transition-all" 
                            id="phone" 
                            name="phone" 
                            value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>" 
                            placeholder="712 345 678" 
                            required 
                            type="tel"
                        />
                    </div>
                </div>

                <!-- NIDA -->
                <div class="space-y-1.5">
                    <label class="font-label-md text-label-md text-on-surface-variant ml-2" for="nida"><?php echo t('nida'); ?></label>
                    <div class="relative group">
                        <span class="material-symbols-outlined absolute left-4 top-1/2 -translate-y-1/2 text-outline group-focus-within:text-primary transition-colors">badge</span>
                        <input 
                            class="w-full pl-12 pr-4 py-3.5 bg-surface border border-outline-variant rounded-full font-body-md text-on-surface form-input transition-all" 
                            id="nida" 
                            name="nida" 
                            value="<?php echo htmlspecialchars($_POST['nida'] ?? ''); ?>" 
                            placeholder="19900101-XXXXX-XXXXX-XX" 
                            type="text"
                        />
                    </div>
                    <p class="font-label-sm text-label-sm text-error ml-2 mt-1"><?php echo t('nida_note'); ?></p>
                </div>

                <!-- Gender & DOB Grid -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="space-y-1.5">
                        <label class="font-label-md text-label-md text-on-surface-variant ml-2" for="gender"><?php echo t('gender'); ?></label>
                        <select 
                            class="w-full px-4 py-3.5 bg-surface border border-outline-variant rounded-full font-body-md text-on-surface form-input transition-all appearance-none" 
                            id="gender" 
                            name="gender"
                        >
                            <option value=""><?php echo t('select_gender'); ?></option>
                            <option value="male" <?php echo (isset($_POST['gender']) && $_POST['gender'] == 'male') ? 'selected' : ''; ?>><?php echo t('male'); ?></option>
                            <option value="female" <?php echo (isset($_POST['gender']) && $_POST['gender'] == 'female') ? 'selected' : ''; ?>><?php echo t('female'); ?></option>
                        </select>
                    </div>
                    <div class="space-y-1.5">
                        <label class="font-label-md text-label-md text-on-surface-variant ml-2" for="dob"><?php echo t('dob'); ?></label>
                        <input 
                            class="w-full px-4 py-3.5 bg-surface border border-outline-variant rounded-full font-body-md text-on-surface form-input transition-all" 
                            id="dob" 
                            name="dob" 
                            value="<?php echo htmlspecialchars($_POST['dob'] ?? ''); ?>" 
                            required 
                            type="date"
                        />
                    </div>
                </div>

                <!-- Password -->
                <div class="space-y-1.5">
                    <label class="font-label-md text-label-md text-on-surface-variant ml-2" for="password"><?php echo t('password'); ?></label>
                    <div class="relative group">
                        <span class="material-symbols-outlined absolute left-4 top-1/2 -translate-y-1/2 text-outline group-focus-within:text-primary transition-colors">lock</span>
                        <input 
                            class="w-full pl-12 pr-12 py-3.5 bg-surface border border-outline-variant rounded-full font-body-md text-on-surface form-input transition-all" 
                            id="password" 
                            name="password" 
                            placeholder="••••••••" 
                            required 
                            type="password"
                        />
                        <button type="button" id="togglePassword" class="absolute right-4 top-1/2 -translate-y-1/2 text-outline hover:text-on-surface-variant">
                            <span class="material-symbols-outlined">visibility</span>
                        </button>
                    </div>
                    <p class="font-label-sm text-label-sm text-on-surface-variant/70 ml-2"><?php echo t('password_note'); ?></p>
                </div>

                <!-- Confirm Password -->
                <div class="space-y-1.5">
                    <label class="font-label-md text-label-md text-on-surface-variant ml-2" for="confirm_password"><?php echo t('confirm_password'); ?></label>
                    <div class="relative group">
                        <span class="material-symbols-outlined absolute left-4 top-1/2 -translate-y-1/2 text-outline group-focus-within:text-primary transition-colors">lock</span>
                        <input 
                            class="w-full pl-12 pr-12 py-3.5 bg-surface border border-outline-variant rounded-full font-body-md text-on-surface form-input transition-all" 
                            id="confirm_password" 
                            name="confirm_password" 
                            placeholder="••••••••" 
                            required 
                            type="password"
                        />
                        <button type="button" id="toggleConfirmPassword" class="absolute right-4 top-1/2 -translate-y-1/2 text-outline hover:text-on-surface-variant">
                            <span class="material-symbols-outlined">visibility</span>
                        </button>
                    </div>
                </div>

                <!-- Terms -->
                <div class="flex items-start gap-3 ml-2 pt-2">
                    <input 
                        class="mt-1 w-5 h-5 rounded border-outline-variant text-primary focus:ring-primary/20 cursor-pointer" 
                        id="terms" 
                        name="terms" 
                        type="checkbox" 
                        <?php echo isset($_POST['terms']) ? 'checked' : ''; ?>
                    />
                    <label class="font-body-sm text-body-sm text-on-surface-variant cursor-pointer" for="terms">
                        <?php echo t('terms'); ?>
                    </label>
                </div>

                <!-- Submit Button -->
                <button type="submit" id="registerBtn" class="w-full py-4 bg-primary text-on-primary font-label-md text-label-md rounded-full shadow-lg hover:bg-primary-container transition-all flex items-center justify-center gap-2 group active:scale-95 duration-150">
                    <span id="btnText"><?php echo t('complete_registration'); ?></span>
                    <span class="material-symbols-outlined group-hover:translate-x-1 transition-transform" id="btnIcon">how_to_reg</span>
                </button>

                <!-- Login Link -->
                <div class="text-center pt-2">
                    <p class="font-body-md text-body-md text-on-surface-variant">
                        <?php echo t('already_account'); ?> <a class="text-primary font-bold hover:underline" href="login.php"><?php echo t('login_here'); ?></a>
                    </p>
                </div>
            </form>

            <!-- Form Footer Icons -->
            <div class="mt-8 pt-6 border-t border-outline-variant/30 flex justify-center gap-8 text-on-secondary-container">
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

<!-- SweetAlert2 for notifications -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<?php if ($message && $message_type == 'success'): ?>
<script>
Swal.fire({
    icon: 'success',
    title: '<?php echo t('registration_success'); ?>',
    html: '<?php echo addslashes($message); ?>',
    confirmButtonColor: '#0f5238',
    confirmButtonText: '<?php echo $current_lang == 'sw' ? 'Ingia Sasa' : 'Login Now'; ?>'
}).then(() => {
    window.location.href = 'login.php';
});
</script>
<?php elseif ($message && $message_type == 'error'): ?>
<script>
Swal.fire({
    icon: 'error',
    title: '<?php echo t('registration_failed'); ?>',
    html: '<?php echo addslashes($message); ?>',
    confirmButtonColor: '#0f5238'
});
</script>
<?php endif; ?>

<script>
// Toggle password visibility
const togglePassword = document.getElementById('togglePassword');
const passwordInput = document.getElementById('password');

if (togglePassword && passwordInput) {
    togglePassword.addEventListener('click', () => {
        const isPassword = passwordInput.type === 'password';
        passwordInput.type = isPassword ? 'text' : 'password';
        togglePassword.querySelector('span').textContent = isPassword ? 'visibility_off' : 'visibility';
    });
}

// Toggle confirm password visibility
const toggleConfirmPassword = document.getElementById('toggleConfirmPassword');
const confirmPasswordInput = document.getElementById('confirm_password');

if (toggleConfirmPassword && confirmPasswordInput) {
    toggleConfirmPassword.addEventListener('click', () => {
        const isPassword = confirmPasswordInput.type === 'password';
        confirmPasswordInput.type = isPassword ? 'text' : 'password';
        toggleConfirmPassword.querySelector('span').textContent = isPassword ? 'visibility_off' : 'visibility';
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
    const btn = document.getElementById('registerBtn');
    const btnText = document.getElementById('btnText');
    const btnIcon = document.getElementById('btnIcon');
    
    btnText.textContent = '<?php echo $current_lang == 'sw' ? 'Inasajili...' : 'Registering...'; ?>';
    btnIcon.textContent = 'hourglass_top';
    btn.disabled = true;
    btn.classList.add('opacity-70', 'cursor-not-allowed');
});

// NIDA Format Helper
const nidaInput = document.getElementById('nida');
if (nidaInput) {
    nidaInput.addEventListener('input', (e) => {
        let value = e.target.value.replace(/\D/g, '');
        if (value.length > 20) value = value.slice(0, 20);
        e.target.value = value;
    });
}
</script>
</body>
</html>