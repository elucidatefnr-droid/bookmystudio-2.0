<?php
/**
 * StudioHub PHPMailer & Email Dispatcher Helper
 */

namespace App\Helpers;

class MailerHelper {

    public static ?string $lastError = null;

    public static function getLastError(): ?string {
        return self::$lastError;
    }

    public static function send(string $toEmail, string $toName, string $subject, string $htmlBody): bool {
        self::$lastError = null;
        $phpmailerPath = __DIR__ . '/../../vendor/phpmailer/phpmailer/src/PHPMailer.php';
        if (!file_exists($phpmailerPath)) {
            self::$lastError = 'PHPMailer is not installed.';
            error_log('[MailerHelper] ' . self::$lastError);
            return false;
        }
        if (SMTP_USER === '' || SMTP_PASS === '' || SMTP_FROM_EMAIL === '') {
            self::$lastError = 'SMTP_USER, SMTP_PASS, and SMTP_FROM_EMAIL must be configured.';
            error_log('[MailerHelper] ' . self::$lastError);
            return false;
        }

        try {
            require_once __DIR__ . '/../../vendor/phpmailer/phpmailer/src/Exception.php';
            require_once __DIR__ . '/../../vendor/phpmailer/phpmailer/src/PHPMailer.php';
            require_once __DIR__ . '/../../vendor/phpmailer/phpmailer/src/SMTP.php';

            $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
            $mail->isSMTP();
            $mail->Host = SMTP_HOST;
            $mail->SMTPAuth = true;
            $mail->Username = SMTP_USER;
            // Gmail displays app passwords with spaces for readability; SMTP
            // authentication expects the compact value.
            $mail->Password = strtolower(SMTP_HOST) === 'smtp.gmail.com'
                ? preg_replace('/\s+/', '', SMTP_PASS)
                : SMTP_PASS;
            // Gmail SMTP supports LOGIN and PLAIN; selecting LOGIN explicitly
            // avoids PHPMailer choosing an advertised mechanism that the
            // account or relay may not accept for password-based SMTP auth.
            if (strtolower(SMTP_HOST) === 'smtp.gmail.com') {
                $mail->AuthType = 'LOGIN';
            }
            $mail->Port = SMTP_PORT;
            $mail->CharSet = 'UTF-8';
            $mail->Timeout = 15;
            if (SMTP_PORT === 465) {
                $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS;
            } elseif (SMTP_PORT === 587) {
                $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
            } else {
                throw new \RuntimeException('SMTP_PORT must be 465 or 587.');
            }
            $mail->setFrom(SMTP_FROM_EMAIL, SMTP_FROM_NAME);
            $mail->addAddress($toEmail, $toName);
            $mail->isHTML(true);
            $logoPath = __DIR__ . '/../../public/images/bookmystudio-logo.png';
            if (is_file($logoPath)) {
                $mail->addEmbeddedImage($logoPath, 'bookmystudio-logo', 'bookmystudio-logo.png', 'base64', 'image/png');
            }
            $mail->Subject = $subject;
            $mail->Body = self::getTemplateWrapper($subject, $htmlBody);
            $mail->send();
            return true;
        } catch (\Throwable $error) {
            self::$lastError = isset($mail) && $error instanceof \PHPMailer\PHPMailer\Exception && $mail->ErrorInfo !== ''
                ? $mail->ErrorInfo
                : $error->getMessage();
            error_log('[MailerHelper] SMTP delivery failed: ' . self::$lastError);
            return false;
        }
    }

    /**
     * Send 2-Step Login OTP Verification Email
     */
    public static function sendOtpEmail(string $toEmail, string $toName, string $otpCode): bool {
        $subject = 'Your BookMyStudio sign-in verification code';
        $safeName = htmlspecialchars($toName, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $body = <<<HTML
<div style="text-align:center; padding:8px 0 4px; color:#344054;">
    <h2 style="color:#172033; font-size:22px; line-height:1.3; margin:0 0 12px;">Your sign-in code</h2>
    <p style="color:#5c667a; font-size:15px; line-height:1.6; margin:0 0 18px;">Hello <strong>{$safeName}</strong>,<br>Use this one-time code to securely sign in to your BookMyStudio account.</p>
    <div style="background:#f5f1ff; border:1px solid #e3d8ff; border-radius:12px; padding:16px 24px; display:inline-block; margin:8px auto 12px;"><span style="font-family:'Courier New',Courier,monospace; font-size:34px; font-weight:800; letter-spacing:9px; color:#6428e8;">{$otpCode}</span></div>
    <p style="color:#667085; font-size:13px; line-height:1.6; margin:12px 0 0;">This code expires in <strong>10 minutes</strong>. Never share it with anyone.</p>
    <div style="margin-top:22px; padding:12px 14px; background:#fff8ed; border:1px solid #f8dfb2; border-radius:8px; font-size:12px; line-height:1.5; color:#805b18; text-align:left;">If you did not request this code, you can ignore this email. Your account remains secure.</div>
</div>
HTML;
        return self::send($toEmail, $toName, $subject, $body);
    }

    /**
     * Send 2-Step Registration Account Verification Email
     */
    public static function sendRegistrationOtpEmail(string $toEmail, string $toName, string $otpCode): bool {
        $subject = 'Verify your BookMyStudio account';
        $safeName = htmlspecialchars($toName, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $body = <<<HTML
<div style="text-align:center; padding:8px 0 4px; color:#344054;">
    <h2 style="color:#172033; font-size:22px; line-height:1.3; margin:0 0 12px;">Welcome to BookMyStudio</h2>
    <p style="color:#5c667a; font-size:15px; line-height:1.6; margin:0 0 18px;">Hello <strong>{$safeName}</strong>,<br>Thanks for registering. Enter this code to verify your email address and activate your account.</p>
    <div style="background:#f5f1ff; border:1px solid #e3d8ff; border-radius:12px; padding:16px 24px; display:inline-block; margin:8px auto 12px;"><span style="font-family:'Courier New',Courier,monospace; font-size:34px; font-weight:800; letter-spacing:9px; color:#6428e8;">{$otpCode}</span></div>
    <p style="color:#667085; font-size:13px; line-height:1.6; margin:12px 0 0;">This verification code is valid for <strong>10 minutes</strong>.</p>
    <div style="margin-top:22px; padding:12px 14px; background:#f8f9fc; border:1px solid #e7eaf0; border-radius:8px; font-size:12px; line-height:1.5; color:#667085; text-align:left;">If you didn't create a BookMyStudio account, you can safely ignore this email.</div>
</div>
HTML;
        return self::send($toEmail, $toName, $subject, $body);
    }

    private static function getTemplateWrapper(string $title, string $content): string {
        $appName = htmlspecialchars(APP_NAME, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $logoUrl = 'cid:bookmystudio-logo';
        $logoLink = rtrim(APP_URL, '/');
        $safeTitle = htmlspecialchars($title, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        return <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{$safeTitle}</title>
</head>
<body style="margin:0; padding:24px 12px; background:#f4f6fa; color:#344054; font-family:Arial,Helvetica,sans-serif;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background:#f4f6fa;">
      <tr><td align="center">
        <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="max-width:600px; background:#ffffff; border:1px solid #e8ebf1; border-radius:14px; overflow:hidden;">
          <tr><td align="center" style="padding:22px 24px 18px; background:#ffffff; border-bottom:1px solid #edf0f5;">
            <a href="{$logoLink}" style="display:inline-block; text-decoration:none;" aria-label="{$appName}">
              <img src="{$logoUrl}" width="260" alt="{$appName}" style="display:block; width:260px; max-width:100%; height:auto; border:0; outline:none; text-decoration:none;">
            </a>
          </td></tr>
          <tr><td style="padding:28px 32px 30px; background:#ffffff;">{$content}</td></tr>
          <tr><td align="center" style="padding:16px 24px 20px; background:#ffffff; border-top:1px solid #edf0f5; color:#8992a3; font-size:12px; line-height:1.6;">
            &copy; 2026 {$appName}. All rights reserved.<br>Automated notification from BookMyStudio. Please do not reply directly.
          </td></tr>
        </table>
      </td></tr>
    </table>
</body>
</html>
HTML;
    }
    public static function sendBookingConfirmation(array $booking, array $studio, string $userEmail, string $userName): bool {
        $subject = "Booking Confirmed #{$booking['booking_number']} - {$studio['name']}";
        $safeUserName = htmlspecialchars($userName, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $safeStudioName = htmlspecialchars((string)$studio['name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $safeBookingNumber = htmlspecialchars((string)$booking['booking_number'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $safeBookingDate = htmlspecialchars((string)$booking['booking_date'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $safeStartTime = htmlspecialchars((string)$booking['start_time'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $safeEndTime = htmlspecialchars((string)$booking['end_time'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $body = "<h2 style='color:#172033;'>Booking Confirmed!</h2>"
            . "<p style='color:#5c667a;line-height:1.6;'>Hi <strong>{$safeUserName}</strong>, your studio slot has been successfully reserved.</p>"
            . "<table style='width:100%; border-collapse:collapse; margin-top:15px; color:#344054;'>"
            . "<tr><td style='padding:8px 0;'><strong>Booking No:</strong></td><td>{$safeBookingNumber}</td></tr>"
            . "<tr><td style='padding:8px 0;'><strong>Studio:</strong></td><td>{$safeStudioName}</td></tr>"
            . "<tr><td style='padding:8px 0;'><strong>Date:</strong></td><td>{$safeBookingDate}</td></tr>"
            . "<tr><td style='padding:8px 0;'><strong>Time:</strong></td><td>{$safeStartTime} - {$safeEndTime}</td></tr>"
            . "<tr><td style='padding:8px 0;'><strong>Total Paid:</strong></td><td>&#8377;" . number_format((float)$booking['final_amount'], 2) . "</td></tr>"
            . "</table>"
            . "<br><a href='" . rtrim(APP_URL, '/') . "/user/bookings' style='display:inline-block;background:#f2bd50;color:#172033;padding:12px 20px;border-radius:8px;text-decoration:none;font-weight:bold;'>View Booking Details</a>";

        return self::send($userEmail, $userName, $subject, $body);
    }

    public static function sendStudioListingCreated(string $toEmail, string $studioName, int $studioId): bool {
        $subject = 'Your studio is now listed on BookMyStudio';
        $safeName = htmlspecialchars($studioName, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $studioUrl = htmlspecialchars(rtrim(APP_URL, '/') . '/studios/' . $studioId, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $body = "<h2 style='color:#172033;'>Your studio listing is live</h2>"
            . "<p style='color:#5c667a;line-height:1.6;'>Hello, your studio has been added to BookMyStudio and is now available for customers to view.</p>"
            . "<p style='color:#344054;'><strong>Studio:</strong> {$safeName}</p>"
            . "<p><a href='{$studioUrl}' style='display:inline-block;background:#1268f5;color:#fff;padding:12px 20px;border-radius:8px;text-decoration:none;font-weight:bold;'>View your studio</a></p>";

        return self::send($toEmail, $studioName, $subject, $body);
    }
}
