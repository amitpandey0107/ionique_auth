<?php
/**
 * E-mail sending through PHPMailer (SMTP).
 * When mail.log_only = true the message is written to storage/mail.log instead.
 */

use PHPMailer\PHPMailer\Exception as MailException;
use PHPMailer\PHPMailer\PHPMailer;

function send_mail(string $toEmail, string $toName, string $subject, string $html, string $text): bool
{
    if (config('mail.log_only')) {
        $entry = sprintf(
            "[%s] TO: %s <%s>\nSUBJECT: %s\n%s\n%s\n\n",
            date('Y-m-d H:i:s'),
            $toName,
            $toEmail,
            $subject,
            $text,
            str_repeat('-', 60)
        );
        // On read-only hosts (e.g. Vercel) fall back to the temp dir and the error log.
        $logFile = is_writable(BASE_PATH . '/storage') ? BASE_PATH . '/storage/mail.log' : sys_get_temp_dir() . '/mail.log';
        error_log('[mail.log_only] ' . $entry);
        return (bool) @file_put_contents($logFile, $entry, FILE_APPEND | LOCK_EX);
    }

    if (!class_exists(PHPMailer::class)) {
        error_log('PHPMailer not installed. Run "composer install" in the project folder.');
        return false;
    }

    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = config('mail.host');
        $mail->Port       = (int) config('mail.port', 587);
        $mail->SMTPAuth   = true;
        $mail->Username   = config('mail.username');
        $mail->Password   = config('mail.password');
        $mail->SMTPSecure = config('mail.encryption') === 'ssl'
            ? PHPMailer::ENCRYPTION_SMTPS
            : PHPMailer::ENCRYPTION_STARTTLS;
        $mail->SMTPDebug  = (int) config('mail.debug', 0);
        $mail->CharSet    = 'UTF-8';
        $mail->Timeout    = 20;

        $mail->setFrom(config('mail.from_email'), config('mail.from_name'));
        $mail->addAddress($toEmail, $toName);

        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $html;
        $mail->AltBody = $text;

        return $mail->send();
    } catch (MailException $e) {
        error_log('Mail error: ' . $mail->ErrorInfo);
        return false;
    }
}

function send_otp_mail(string $email, string $name, string $code): bool
{
    $app     = config('app.name');
    $minutes = (int) config('otp.ttl_minutes', 10);
    $subject = "{$code} is your {$app} verification code";

    $safeName = e($name);
    $safeApp  = e($app);
    $digits   = '';
    foreach (str_split($code) as $d) {
        $digits .= '<span style="display:inline-block;width:42px;height:52px;line-height:52px;margin:0 4px;'
                 . 'border-radius:10px;background:#0f1729;border:1px solid #2a3758;color:#ffffff;'
                 . 'font:700 24px/52px Arial,sans-serif;text-align:center;">' . e($d) . '</span>';
    }

    $html = <<<HTML
<!doctype html>
<html><body style="margin:0;padding:0;background:#060a14;">
  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#060a14;padding:32px 12px;">
    <tr><td align="center">
      <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:520px;background:#0b1222;border:1px solid #1d2742;border-radius:18px;">
        <tr><td style="padding:32px 32px 8px;font-family:Arial,sans-serif;">
          <div style="font-size:13px;letter-spacing:2px;text-transform:uppercase;color:#38e1ff;font-weight:700;">{$safeApp}</div>
          <h1 style="margin:16px 0 8px;font-size:22px;color:#ffffff;">Your verification code</h1>
          <p style="margin:0;color:#a7b1c8;font-size:15px;line-height:1.6;">Hi {$safeName}, use the code below to continue. It expires in {$minutes} minutes.</p>
        </td></tr>
        <tr><td align="center" style="padding:24px 16px;">{$digits}</td></tr>
        <tr><td style="padding:0 32px 32px;font-family:Arial,sans-serif;">
          <p style="margin:0;color:#6f7a94;font-size:13px;line-height:1.6;">If you didn't request this code, you can safely ignore this e-mail. Never share this code with anyone.</p>
        </td></tr>
      </table>
    </td></tr>
  </table>
</body></html>
HTML;

    $text = "Hi {$name},\n\nYour {$app} verification code is: {$code}\nIt expires in {$minutes} minutes.\n\nIf you didn't request this, ignore this e-mail.";

    return send_mail($email, $name, $subject, $html, $text);
}
