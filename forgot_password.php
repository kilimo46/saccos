<?php
// forgot_password.php
session_start();

// Database connection
$db_host = 'localhost';
$db_name = 'saccos_db';
$db_user = 'root';
$db_pass = '';

// Error Reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Create logs directory if not exists
$logDir = __DIR__ . '/logs';
if (!file_exists($logDir)) {
    mkdir($logDir, 0777, true);
}

// Load PHPMailer
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/config/phpmailer/PHPMailer.php';
require_once __DIR__ . '/config/phpmailer/SMTP.php';
require_once __DIR__ . '/config/phpmailer/Exception.php';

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
    header("Location: forgot_password.php");
    exit();
}

$current_lang = $_SESSION['lang'] ?? $_COOKIE['lang'] ?? 'en';

// Translations
$translations = [
    'en' => [
        'page_title' => 'Reset Password | SACCOS MS',
        'brand_name' => 'SACCOS MS',
        'hero_title' => 'Securing your financial future.',
        'hero_desc' => 'Your account security is our top priority. We use industry-standard encryption and multi-factor authentication to ensure your savings and investments remain protected at all times.',
        'bank_grade_encryption' => 'Bank-Grade Encryption',
        'bank_grade_desc' => 'All data transmissions are protected by 256-bit SSL technology.',
        'regulated_security' => 'Regulated Security',
        'regulated_desc' => 'Compliant with BOT and local financial security mandates.',
        'reset_password' => 'Reset Your Password',
        'reset_desc' => 'Enter the email address associated with your account and we\'ll send you instructions to reset your password.',
        'email_address' => 'Email Address',
        'send_reset_link' => 'Send Reset Link',
        'back_to_login' => 'Back to Login',
        'ssl_secured' => 'SSL Secured',
        'pci_compliant' => 'PCI Compliant',
        'verified' => 'Verified',
        'check_inbox' => 'Check your inbox',
        'inbox_message' => 'We\'ve sent a secure reset link to your email. The link expires in 24 hours.',
        'sending' => 'Sending...',
        'email_required' => 'Please enter your email address.',
        'email_invalid' => 'Please enter a valid email address.',
        'email_not_found' => 'Email address not found in our system. Please enter a valid registered email.',
        'email_failed' => 'Failed to send email. Please try again later.',
        'copyright' => '© 2026 SACCOS Management System. Tanzania.'
    ],
    'sw' => [
        'page_title' => 'Weka Nenosiri Jipya | SACCOS MS',
        'brand_name' => 'SACCOS MS',
        'hero_title' => 'Kuweka usalama wa maisha yako ya kifedha.',
        'hero_desc' => 'Usalama wa akaunti yako ndio kipaumbele chetu cha juu. Tunatumia usimbaji wa viwango vya benki na uthibitisho wa vipengele vingi ili kuhakikisha akiba yako na uwekezaji wako yanalindwa wakati wote.',
        'bank_grade_encryption' => 'Usimbaji wa Kiwango cha Benki',
        'bank_grade_desc' => 'Mawasiliano yote yanalindwa na teknolojia ya SSL ya 256-bit.',
        'regulated_security' => 'Usalama Ulioidhinishwa',
        'regulated_desc' => 'Inatii mahitaji ya BOT na usalama wa kifedha nchini.',
        'reset_password' => 'Weka Nenosiri Jipya',
        'reset_desc' => 'Ingiza anwani yako ya barua pepe iliyosajiliwa na akaunti yako ili tukupe maelekezo ya kuweka nenosiri jipya.',
        'email_address' => 'Anwani ya Barua Pepe',
        'send_reset_link' => 'Tuma Kiungo cha Kuweka Nenosiri Jipya',
        'back_to_login' => 'Rudi kwa Kuingia',
        'ssl_secured' => 'Salama ya SSL',
        'pci_compliant' => 'Inatii PCI',
        'verified' => 'Imethibitishwa',
        'check_inbox' => 'Angalia kikasha chako',
        'inbox_message' => 'Tumetuma kiungo salama cha kuweka nenosiri jipya kwenye barua pepe yako. Kiungo kinaisha baada ya masaa 24.',
        'sending' => 'Inatuma...',
        'email_required' => 'Tafadhali ingiza anwani yako ya barua pepe.',
        'email_invalid' => 'Tafadhali ingiza anwani sahihi ya barua pepe.',
        'email_not_found' => 'Anwani ya barua pepe haipatikani katika mfumo wetu. Tafadhali ingiza barua pepe iliyosajiliwa.',
        'email_failed' => 'Imeshindwa kutuma barua pepe. Tafadhali jaribu tena baadaye.',
        'copyright' => '© 2026 Mfumo wa Usimamizi wa SACCOS. Tanzania.'
    ]
];

function t($key) {
    global $translations, $current_lang;
    return $translations[$current_lang][$key] ?? $translations['en'][$key] ?? $key;
}

// Database connection function
function getDB() {
    global $db_host, $db_name, $db_user, $db_pass;
    try {
        $pdo = new PDO("mysql:host=$db_host;dbname=$db_name;charset=utf8mb4", $db_user, $db_pass);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        return $pdo;
    } catch (PDOException $e) {
        error_log("Database connection error: " . $e->getMessage());
        return null;
    }
}

// Generate secure token
function generateToken($length = 64) {
    return bin2hex(random_bytes($length));
}

// Get user by email
function getUserByEmail($email) {
    $db = getDB();
    if (!$db) return null;
    
    try {
        $stmt = $db->prepare("SELECT u.id, u.email, u.full_name, u.username, u.role, 
                              m.id as member_id, m.first_name, m.last_name 
                              FROM users u 
                              LEFT JOIN members m ON u.member_id = m.id 
                              WHERE u.email = ? AND u.is_active = 1");
        $stmt->execute([$email]);
        return $stmt->fetch();
    } catch (Exception $e) {
        error_log("getUserByEmail error: " . $e->getMessage());
        return null;
    }
}

// Create password reset token - MUDA WA 24 HOURS
function createResetToken($email) {
    $db = getDB();
    if (!$db) return ['success' => false, 'error' => 'Database connection failed'];
    
    try {
        // Clean old expired tokens (zaidi ya 24 hours)
        $cleanup = $db->prepare("DELETE FROM password_resets WHERE expires_at < DATE_SUB(NOW(), INTERVAL 24 HOUR) OR used = 1");
        $cleanup->execute();
        
        // Create new token
        $token = generateToken();
        $expiresAt = date('Y-m-d H:i:s', time() + 86400); // 24 HOURS = 86400 seconds
        
        $stmt = $db->prepare("INSERT INTO password_resets (email, token, expires_at) VALUES (?, ?, ?)");
        $stmt->execute([$email, $token, $expiresAt]);
        
        return ['success' => true, 'token' => $token];
        
    } catch (Exception $e) {
        error_log("createResetToken error: " . $e->getMessage());
        return ['success' => false, 'error' => 'Failed to create reset token'];
    }
}

// Send password reset email
function sendResetEmail($email, $name, $token) {
    $resetLink = (isset($_SERVER['HTTPS']) ? "https://" : "http://") . $_SERVER['HTTP_HOST'] . dirname($_SERVER['SCRIPT_NAME']) . "/reset_password.php?token=" . urlencode($token);
    
    $mail = new PHPMailer(true);
    
    try {
        // Server settings
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'husseinali2334@gmail.com';
        $mail->Password   = 'ayajnyhbtqmsfzcs';
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;
        
        // Disable SSL verification
        $mail->SMTPOptions = array(
            'ssl' => array(
                'verify_peer' => false,
                'verify_peer_name' => false,
                'allow_self_signed' => true
            )
        );
        
        // Timeout settings
        $mail->Timeout = 60;
        
        // Recipients
        $mail->setFrom('husseinali2334@gmail.com', 'SACCOS Tanzania');
        $mail->addAddress($email, $name);
        
        // Content
        $mail->isHTML(true);
        $mail->CharSet = 'UTF-8';
        $mail->Subject = 'SACCOS Tanzania - Password Reset Request';
        
        $mail->Body = "
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset='UTF-8'>
            <title>Password Reset</title>
            <style>
                body { font-family: Arial, sans-serif; }
                .container { max-width: 600px; margin: 0 auto; background: #ffffff; border-radius: 8px; overflow: hidden; }
                .header { background: linear-gradient(135deg, #051125 0%, #1b263b 100%); color: white; padding: 30px 20px; text-align: center; }
                .content { padding: 30px; }
                .button { display: inline-block; padding: 12px 30px; background-color: #2c694e; color: white; text-decoration: none; border-radius: 5px; margin: 20px 0; }
                .warning { background: #fff3cd; border-left: 4px solid #ffc107; padding: 15px; margin: 20px 0; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1>SACCOS Tanzania</h1>
                    <p>Secure Password Reset</p>
                </div>
                <div class='content'>
                    <h2>Hello " . htmlspecialchars($name) . ",</h2>
                    <p>Click the button below to reset your password:</p>
                    <div style='text-align: center;'>
                        <a href='" . $resetLink . "' class='button'>Reset My Password</a>
                    </div>
                    <div class='warning'>
                        <strong>⚠️ Security Notice:</strong>
                        <ul>
                            <li>This link expires in 24 hours</li>
                            <li>If you didn't request this, ignore this email</li>
                        </ul>
                    </div>
                    <p>Or copy this link: <br>" . $resetLink . "</p>
                </div>
                <div class='footer'>
                    <p>&copy; " . date('Y') . " SACCOS Tanzania</p>
                </div>
            </div>
        </body>
        </html>";
        
        $mail->AltBody = "Hello " . $name . ",\n\nReset your password: " . $resetLink . "\n\nThis link expires in 24 hours.";
        
        $mail->send();
        error_log("SUCCESS: Email sent to $email at " . date('Y-m-d H:i:s'));
        return true;
        
    } catch (Exception $e) {
        error_log("FAILED: " . $mail->ErrorInfo);
        error_log("Exception: " . $e->getMessage());
        $GLOBALS['smtp_error'] = $mail->ErrorInfo;
        return false;
    }
}

// Process form submission
$error = '';
$success = false;
$showToast = false;
$smtp_error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    
    if (empty($email)) {
        $error = t('email_required');
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = t('email_invalid');
    } else {
        $user = getUserByEmail($email);
        
        if ($user) {
            $result = createResetToken($email);
            
            if ($result['success']) {
                $name = $user['full_name'] ?: ($user['first_name'] . ' ' . $user['last_name']);
                if (empty(trim($name))) $name = $user['username'];
                
                if (sendResetEmail($email, $name, $result['token'])) {
                    $showToast = true;
                    $success = true;
                } else {
                    $error = t('email_failed');
                }
            } else {
                $error = $result['error'];
            }
        } else {
            $error = t('email_not_found');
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
        .animate-spin {
            animation: spin 1s linear infinite;
        }
        @keyframes spin {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }
        .toast-slide {
            transition: transform 0.5s ease, opacity 0.5s ease;
        }
        .toast-hidden {
            transform: translateY(100%);
            opacity: 0;
        }
        .toast-visible {
            transform: translateY(0);
            opacity: 1;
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
                        <span class="material-symbols-outlined drop-shadow-md mt-1">verified_user</span>
                        <div>
                            <p class="font-label-md text-label-md drop-shadow-md text-white"><?php echo t('bank_grade_encryption'); ?></p>
                            <p class="font-body-sm text-body-sm text-on-primary/70"><?php echo t('bank_grade_desc'); ?></p>
                        </div>
                    </div>
                    <div class="flex items-start gap-4 text-tertiary-fixed">
                        <span class="material-symbols-outlined drop-shadow-md mt-1">policy</span>
                        <div>
                            <p class="font-label-md text-label-md drop-shadow-md text-white"><?php echo t('regulated_security'); ?></p>
                            <p class="font-body-sm text-body-sm text-on-primary/70"><?php echo t('regulated_desc'); ?></p>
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

    <!-- Right Side: Recovery Form -->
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

        <!-- Recovery Card -->
        <div class="w-full max-w-[560px] bg-surface-container-lowest rounded-lg p-card-padding shadow-[0px_4px_20px_rgba(0,0,0,0.05)] relative z-10 border border-outline-variant/30">
            <div class="text-center mb-8">
                <h2 class="font-headline-md text-headline-md text-on-surface mb-2"><?php echo t('reset_password'); ?></h2>
                <p class="font-body-md text-body-md text-on-surface-variant"><?php echo t('reset_desc'); ?></p>
            </div>

            <!-- Display error message -->
            <?php if ($error): ?>
            <div class="mb-6 p-4 rounded-xl bg-red-50 text-red-700 border border-red-200 text-center message-fade">
                <div class="flex items-center justify-center gap-2">
                    <span class="material-symbols-outlined">error</span>
                    <span><?php echo htmlspecialchars($error); ?></span>
                </div>
            </div>
            <?php endif; ?>

            <form method="POST" action="" class="space-y-6" id="recoveryForm">
                <!-- Email -->
                <div class="space-y-1.5">
                    <label class="font-label-md text-label-md text-on-surface-variant ml-2" for="email"><?php echo t('email_address'); ?></label>
                    <div class="relative group">
                        <span class="material-symbols-outlined absolute left-4 top-1/2 -translate-y-1/2 text-outline group-focus-within:text-primary transition-colors">mail</span>
                        <input 
                            class="w-full pl-12 pr-4 py-3.5 bg-surface border border-outline-variant rounded-full font-body-md text-on-surface form-input transition-all" 
                            id="email" 
                            name="email" 
                            placeholder="john.doe@example.com" 
                            required 
                            type="email"
                            value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>"
                        />
                    </div>
                </div>

                <!-- Submit Button -->
                <button type="submit" id="submitBtn" class="w-full py-4 bg-primary text-on-primary font-label-md text-label-md rounded-full shadow-lg hover:bg-primary-container transition-all flex items-center justify-center gap-2 group active:scale-95 duration-150">
                    <span id="btnText"><?php echo t('send_reset_link'); ?></span>
                    <span class="material-symbols-outlined group-hover:translate-x-1 transition-transform" id="btnIcon">arrow_forward</span>
                </button>

                <!-- Back to Login Link -->
                <div class="text-center pt-2">
                    <a class="inline-flex items-center gap-2 text-primary font-label-md text-label-md hover:underline transition-all" href="login.php">
                        <span class="material-symbols-outlined text-base">arrow_back</span>
                        <?php echo t('back_to_login'); ?>
                    </a>
                </div>
            </form>

            <!-- Form Footer Icons -->
            <div class="mt-8 pt-6 border-t border-outline-variant/30 flex flex-wrap justify-center gap-6 text-on-secondary-container">
                <div class="flex items-center gap-2">
                    <span class="material-symbols-outlined text-[20px]">lock</span>
                    <span class="font-label-sm text-label-sm uppercase tracking-wider"><?php echo t('ssl_secured'); ?></span>
                </div>
                <div class="flex items-center gap-2">
                    <span class="material-symbols-outlined text-[20px]">shield_lock</span>
                    <span class="font-label-sm text-label-sm uppercase tracking-wider"><?php echo t('pci_compliant'); ?></span>
                </div>
                <div class="flex items-center gap-2">
                    <span class="material-symbols-outlined text-[20px]">gpp_maybe</span>
                    <span class="font-label-sm text-label-sm uppercase tracking-wider"><?php echo t('verified'); ?></span>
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

<!-- Success Toast Notification -->
<div id="successToast" class="fixed bottom-8 right-8 z-50 max-w-md toast-slide <?php echo $showToast ? 'toast-visible' : 'toast-hidden'; ?>">
    <div class="bg-primary text-white p-6 rounded-xl shadow-2xl border-l-4 border-tertiary-fixed">
        <div class="flex items-start gap-4">
            <span class="material-symbols-outlined text-tertiary-fixed text-3xl">check_circle</span>
            <div>
                <p class="font-headline-sm text-headline-sm mb-1 text-white"><?php echo t('check_inbox'); ?></p>
                <p class="font-body-sm text-body-sm text-on-primary/80"><?php echo t('inbox_message'); ?></p>
            </div>
        </div>
    </div>
</div>

<script>
    // Form submission handler
    document.getElementById('recoveryForm')?.addEventListener('submit', function(e) {
        const email = document.getElementById('email').value;
        if (!email) {
            e.preventDefault();
            alert('<?php echo t('email_required'); ?>');
            return;
        }
        
        const btn = document.getElementById('submitBtn');
        const btnText = document.getElementById('btnText');
        const btnIcon = document.getElementById('btnIcon');
        
        btnText.textContent = '<?php echo t('sending'); ?>';
        btnIcon.textContent = 'progress_activity';
        btnIcon.classList.add('animate-spin');
        btn.disabled = true;
        btn.classList.add('opacity-70', 'cursor-not-allowed');
    });

    <?php if ($showToast): ?>
    // Show toast notification
    const toast = document.getElementById('successToast');
    setTimeout(() => {
        toast.classList.remove('toast-hidden');
        toast.classList.add('toast-visible');
    }, 100);
    
    // Auto-hide toast after 6 seconds
    setTimeout(() => {
        toast.classList.remove('toast-visible');
        toast.classList.add('toast-hidden');
    }, 6000);
    <?php endif; ?>
</script>
</body>
</html>