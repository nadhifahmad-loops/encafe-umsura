<?php
// Load .env file manually (simple version)
$envPath = __DIR__ . '/../.env';

if (file_exists($envPath)) {
    $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

    foreach ($lines as $line) {
        if (strpos(trim($line), '#') === 0) continue;

        list($name, $value) = explode('=', $line, 2);
        $name = trim($name);
        $value = trim($value, "\"' ");

        $_ENV[$name] = $value;
        putenv("$name=$value");
    }
}
/**
 * Email Configuration for UMKM Wonosunyo
 * 
 * This file contains SMTP settings for sending emails.
 * For security, use environment variables in production!
 */

// ============================================================================
// SMTP Configuration
// ============================================================================

// Choose email provider (uncomment one):
define('EMAIL_PROVIDER', $_ENV['EMAIL_PROVIDER'] ?? 'gmail'); // Options: 'gmail', 'mailtrap', 'smtp2go', 'sendgrid'

// ============================================================================
// Gmail SMTP Configuration (FREE - Recommended for small apps)
// ============================================================================

if (EMAIL_PROVIDER === 'gmail') {
    define('SMTP_HOST', $_ENV['SMTP_HOST']);
    define('SMTP_PORT', $_ENV['SMTP_PORT']);
    define('SMTP_USERNAME', $_ENV['SMTP_USERNAME']);
    define('SMTP_PASSWORD', $_ENV['SMTP_PASSWORD']);
    define('SMTP_SECURE', $_ENV['SMTP_SECURE']);
    define('SMTP_FROM_EMAIL', $_ENV['SMTP_FROM_EMAIL']);
    define('SMTP_FROM_NAME', $_ENV['SMTP_FROM_NAME']);
}

// ============================================================================
// Mailtrap SMTP Configuration (FREE - Best for TESTING)
// ============================================================================

if (EMAIL_PROVIDER === 'mailtrap') {
    define('SMTP_HOST', 'sandbox.smtp.mailtrap.io');
    define('SMTP_PORT', 2525);
    define('SMTP_USERNAME', 'your-mailtrap-username'); // Get from Mailtrap dashboard
    define('SMTP_PASSWORD', 'your-mailtrap-password'); // Get from Mailtrap dashboard
    define('SMTP_SECURE', 'tls');
    define('SMTP_FROM_EMAIL', 'noreply@wonosunyo.com');
    define('SMTP_FROM_NAME', 'UMKM Wonosunyo');
}

// ============================================================================
// SMTP2GO Configuration (FREE tier available)
// ============================================================================

if (EMAIL_PROVIDER === 'smtp2go') {
    define('SMTP_HOST', 'mail.smtp2go.com');
    define('SMTP_PORT', 2525);
    define('SMTP_USERNAME', 'your-smtp2go-username');
    define('SMTP_PASSWORD', 'your-smtp2go-password');
    define('SMTP_SECURE', 'tls');
    define('SMTP_FROM_EMAIL', 'noreply@wonosunyo.com');
    define('SMTP_FROM_NAME', 'UMKM Wonosunyo');
}

// ============================================================================
// Email Settings
// ============================================================================

define('EMAIL_CHARSET', 'UTF-8');
define('EMAIL_DEBUG', 0); // 0 = off, 1 = client messages, 2 = client and server messages

// Reset link expiry time (in seconds)
define('RESET_TOKEN_EXPIRY', 3600); // 1 hour (3600 seconds)

// Rate limiting
define('MAX_RESET_REQUESTS_PER_HOUR', 3);

// Application URLs
define('APP_URL', $_ENV['APP_URL'] ?? 'http://localhost');
define('APP_NAME', $_ENV['APP_NAME'] ?? 'Encafe');

// ============================================================================
// Email Helper Functions
// ============================================================================

/**
 * Send email using PHPMailer
 * 
 * @param string $to Recipient email
 * @param string $subject Email subject
 * @param string $body Email body (HTML)
 * @param string $altBody Plain text alternative
 * @return bool Success status
 */
function send_email($to, $subject, $body, $altBody = '') {
    // Check if PHPMailer is available via Composer
    if (file_exists(__DIR__ . '/../vendor/autoload.php')) {
        // Load via Composer
        require_once __DIR__ . '/../vendor/autoload.php';
    } 
    // Check if PHPMailer is available manually
    elseif (file_exists(__DIR__ . '/phpmailer/PHPMailer.php')) {
        // Load manually
        require_once __DIR__ . '/phpmailer/PHPMailer.php';
        require_once __DIR__ . '/phpmailer/SMTP.php';
        require_once __DIR__ . '/phpmailer/Exception.php';
    } else {
        error_log("PHPMailer not found! Please install PHPMailer.");
        return false;
    }
    
    // Use PHPMailer with namespace
    $mail = new PHPMailer\PHPMailer\PHPMailer(true);
    
    try {
        // Server settings
        $mail->isSMTP();
        $mail->Host       = SMTP_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = SMTP_USERNAME;
        $mail->Password   = SMTP_PASSWORD;
        $mail->SMTPSecure = SMTP_SECURE;
        $mail->Port       = SMTP_PORT;
        $mail->CharSet    = EMAIL_CHARSET;
        
        if (EMAIL_DEBUG > 0) {
            $mail->SMTPDebug = EMAIL_DEBUG;
        }
        
        // Recipients
        $mail->setFrom(SMTP_FROM_EMAIL, SMTP_FROM_NAME);
        $mail->addAddress($to);
        $mail->addReplyTo($to);
        $mail->isHTML(true);
        $mail->SMTPAuth = true;
        $mail->Timeout = 10;
        
        // Content
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $body;
        $mail->AltBody = $altBody ?: strip_tags($body);
        
        $mail->send();
        return true;
        
    } catch (Exception $e) {
        error_log("Email send failed: {$mail->ErrorInfo}");
        return false;
    }
}

/**
 * Generate password reset email body
 * 
 * @param string $username Username
 * @param string $resetLink Reset link URL
 * @return string HTML email body
 */
function get_reset_email_template($username, $resetLink) {
    $expiryMinutes = RESET_TOKEN_EXPIRY / 60;
    
    return <<<HTML
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password - UMKM Wonosunyo</title>
</head>
<body style="margin: 0; padding: 0; font-family: Arial, sans-serif; background-color: #f4f4f4;">
    <table width="100%" cellpadding="0" cellspacing="0" style="background-color: #f4f4f4; padding: 20px 0;">
        <tr>
            <td align="center">
                <table width="600" cellpadding="0" cellspacing="0" style="background-color: #ffffff; border-radius: 10px; overflow: hidden; box-shadow: 0 4px 6px rgba(0,0,0,0.1);">
                    
                    <!-- Header -->
                    <tr>
                        <td style="background: linear-gradient(135deg, #0a6b4e, #0f8f68); padding: 40px 30px; text-align: center;">
                            <h1 style="margin: 0; color: #ffffff; font-size: 28px;">Reset Password</h1>
                            <p style="margin: 10px 0 0; color: #ffffff; opacity: 0.9;">UMKM Wonosunyo Management System</p>
                        </td>
                    </tr>
                    
                    <!-- Body -->
                    <tr>
                        <td style="padding: 40px 30px;">
                            <p style="margin: 0 0 20px; color: #333; font-size: 16px;">Halo <strong>{$username}</strong>,</p>
                            
                            <p style="margin: 0 0 20px; color: #666; line-height: 1.6;">
                                Kami menerima permintaan untuk reset password akun Anda. Klik tombol di bawah ini untuk membuat password baru:
                            </p>
                            
                            <!-- Button -->
                            <table width="100%" cellpadding="0" cellspacing="0" style="margin: 30px 0;">
                                <tr>
                                    <td align="center">
                                        <a href="{$resetLink}" 
                                           style="display: inline-block; padding: 16px 40px; background: linear-gradient(135deg, #0a6b4e, #0f8f68); color: #ffffff; text-decoration: none; border-radius: 8px; font-weight: bold; font-size: 16px;">
                                            Reset Password
                                        </a>
                                    </td>
                                </tr>
                            </table>
                            
                            <p style="margin: 20px 0; color: #666; font-size: 14px; line-height: 1.6;">
                                Atau copy dan paste link berikut ke browser Anda:
                            </p>
                            
                            <p style="margin: 0 0 20px; padding: 15px; background: #f8f8f8; border-radius: 5px; word-break: break-all; color: #0a6b4e; font-size: 14px;">
                                {$resetLink}
                            </p>
                            
                            <!-- Warning Box -->
                            <div style="margin: 30px 0; padding: 15px; background: #fff3cd; border-left: 4px solid #ffc107; border-radius: 5px;">
                                <p style="margin: 0; color: #856404; font-size: 14px; line-height: 1.6;">
                                    ⚠️ <strong>Perhatian:</strong><br>
                                    • Link ini akan kadaluarsa dalam <strong>{$expiryMinutes} menit</strong><br>
                                    • Jika Anda tidak meminta reset password, abaikan email ini<br>
                                    • Jangan bagikan link ini kepada siapapun
                                </p>
                            </div>
                            
                            <p style="margin: 20px 0 0; color: #999; font-size: 13px;">
                                Jika Anda mengalami masalah dengan tombol di atas, copy dan paste URL tersebut ke browser Anda.
                            </p>
                        </td>
                    </tr>
                    
                    <!-- Footer -->
                    <tr>
                        <td style="background: #f8f8f8; padding: 30px; text-align: center; border-top: 1px solid #e0e0e0;">
                            <p style="margin: 0 0 10px; color: #666; font-size: 14px;">
                                Email ini dikirim secara otomatis, mohon tidak membalas.
                            </p>
                            <p style="margin: 0; color: #999; font-size: 12px;">
                                © 2024 UMKM Wonosunyo. All rights reserved.
                            </p>
                        </td>
                    </tr>
                    
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
HTML;
}

/**
 * Generate welcome/email verification email
 */
function get_verification_email_template($username, $verificationLink) {
    return <<<HTML
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verifikasi Email - UMKM Wonosunyo</title>
</head>
<body style="margin: 0; padding: 0; font-family: Arial, sans-serif; background-color: #f4f4f4;">
    <table width="100%" cellpadding="0" cellspacing="0" style="background-color: #f4f4f4; padding: 20px 0;">
        <tr>
            <td align="center">
                <table width="600" cellpadding="0" cellspacing="0" style="background-color: #ffffff; border-radius: 10px; overflow: hidden; box-shadow: 0 4px 6px rgba(0,0,0,0.1);">
                    
                    <tr>
                        <td style="background: linear-gradient(135deg, #0a6b4e, #0f8f68); padding: 40px 30px; text-align: center;">
                            <h1 style="margin: 0; color: #ffffff; font-size: 28px;">Selamat Datang!</h1>
                            <p style="margin: 10px 0 0; color: #ffffff; opacity: 0.9;">UMKM Wonosunyo Management System</p>
                        </td>
                    </tr>
                    
                    <tr>
                        <td style="padding: 40px 30px;">
                            <p style="margin: 0 0 20px; color: #333; font-size: 16px;">Halo <strong>{$username}</strong>,</p>
                            
                            <p style="margin: 0 0 20px; color: #666; line-height: 1.6;">
                                Terima kasih telah mendaftar di UMKM Wonosunyo Management System. Silakan verifikasi email Anda dengan klik tombol di bawah:
                            </p>
                            
                            <table width="100%" cellpadding="0" cellspacing="0" style="margin: 30px 0;">
                                <tr>
                                    <td align="center">
                                        <a href="{$verificationLink}" 
                                           style="display: inline-block; padding: 16px 40px; background: linear-gradient(135deg, #0a6b4e, #0f8f68); color: #ffffff; text-decoration: none; border-radius: 8px; font-weight: bold; font-size: 16px;">
                                            Verifikasi Email
                                        </a>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                    
                    <tr>
                        <td style="background: #f8f8f8; padding: 30px; text-align: center; border-top: 1px solid #e0e0e0;">
                            <p style="margin: 0; color: #999; font-size: 12px;">
                                © 2024 UMKM Wonosunyo. All rights reserved.
                            </p>
                        </td>
                    </tr>
                    
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
HTML;
}

// ============================================================================
// Setup Instructions
// ============================================================================

/*
HOW TO SETUP GMAIL SMTP (FREE):

1. Enable 2-Factor Authentication on your Gmail account
   - Go to: https://myaccount.google.com/security
   - Enable "2-Step Verification"

2. Generate App Password:
   - Go to: https://myaccount.google.com/apppasswords
   - Select "Mail" and your device
   - Copy the 16-character password
   
3. Update this file:
   - Set SMTP_USERNAME to your Gmail address
   - Set SMTP_PASSWORD to the App Password (NOT your Gmail password!)
   - Set APP_URL to your actual domain (production) or localhost (development)
   
4. Test it!

TROUBLESHOOTING:
- If emails not sending, check:
  ✓ App Password is correct (not Gmail password)
  ✓ 2FA is enabled on Gmail
  ✓ PHP has openssl extension enabled
  ✓ Check error logs (see EMAIL_DEBUG setting)
  
- Gmail limits: 
  ✓ 500 emails per day
  ✓ 100 recipients per email
  
FOR PRODUCTION:
- Use dedicated email service (SendGrid, Mailgun, etc.)
- Never commit credentials to Git (use .env file)
- Enable HTTPS
*/