<?php
declare(strict_types=1);

use PHPMailer\PHPMailer\PHPMailer;

function mswd_email_configured(): bool
{
    return !empty($_ENV['MAIL_HOST'])
        && !empty($_ENV['MAIL_USERNAME'])
        && !empty($_ENV['MAIL_PASSWORD'])
        && !empty($_ENV['MAIL_FROM_ADDRESS']);
}

function mswd_email_log(string $message): void
{
    $root = $GLOBALS['app']['root'] ?? dirname(__DIR__, 2);
    $logFile = $root . '/storage/logs/email.log';
    error_log('[MSWD email] ' . $message . PHP_EOL, 3, $logFile);
}

function mswd_absolute_url(string $path): string
{
    $base = rtrim((string)($_ENV['APP_URL'] ?? ''), '/');
    if ($base !== '') return $base . '/' . ltrim($path, '/');
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    return $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . '/' . ltrim($path, '/');
}

function mswd_email_template(string $title, string $intro, string $body, string $buttonLabel, string $buttonUrl): string
{
    $logoUrl = mswd_absolute_url('assets/images/logo.png');
    return '<!doctype html><html><body style="margin:0;background:#edf3fc;font-family:Arial,sans-serif;color:#0f172a">'
        . '<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="padding:28px 12px"><tr><td align="center">'
        . '<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:620px;background:#fff;border:1px solid #dbe7f5;border-radius:18px;overflow:hidden">'
        . '<tr><td style="height:7px;background:linear-gradient(90deg,#f21b2d,#d90429,#082b65)"></td></tr>'
        . '<tr><td style="padding:28px 34px 10px;text-align:center"><img src="' . e($logoUrl) . '" width="78" height="78" alt="MSWD Mahayag" style="display:inline-block;border:2px solid #e9b949;border-radius:50%;padding:4px;object-fit:contain"><div style="margin-top:12px;color:#082b65;font-size:13px;font-weight:bold;letter-spacing:1px">MSWD MAHAYAG</div></td></tr>'
        . '<tr><td style="padding:8px 34px 30px"><h1 style="margin:0 0 12px;color:#082b65;font-size:25px;line-height:1.25">' . e($title) . '</h1><p style="margin:0 0 18px;color:#475569;font-size:15px;line-height:1.6">' . e($intro) . '</p>' . $body
        . '<p style="margin:26px 0;text-align:center"><a href="' . e($buttonUrl) . '" style="display:inline-block;padding:13px 24px;border-radius:10px;background:linear-gradient(110deg,#f21b2d,#082b65);color:#fff;text-decoration:none;font-weight:bold">' . e($buttonLabel) . '</a></p>'
        . '<p style="margin:0;color:#64748b;font-size:12px;line-height:1.5">MSWD Mahayag System<br>Mahayag, Zamboanga del Sur</p></td></tr>'
        . '</table></td></tr></table></body></html>';
}

function mswd_send_email(string $recipient, string $subject, string $html): bool
{
    if (!class_exists(PHPMailer::class)) {
        mswd_email_log('Skipped email because Composer autoload/PHPMailer is unavailable.');
        return false;
    }
    if (!mswd_email_configured() || !filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
        mswd_email_log('Skipped email because SMTP or recipient configuration is incomplete.');
        return false;
    }
    try {
        $mail = new PHPMailer(true);
        $mail->isSMTP();
        $mail->Host = (string)($_ENV['MAIL_HOST'] ?? 'smtp.gmail.com');
        $mail->SMTPAuth = true;
        $mail->Username = (string)$_ENV['MAIL_USERNAME'];
        $mail->Password = (string)$_ENV['MAIL_PASSWORD'];
        $mail->SMTPSecure = strtolower((string)($_ENV['MAIL_ENCRYPTION'] ?? 'tls')) === 'ssl'
            ? PHPMailer::ENCRYPTION_SMTPS
            : PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = (int)($_ENV['MAIL_PORT'] ?? 587);
        $mail->CharSet = 'UTF-8';
        $mail->setFrom((string)$_ENV['MAIL_FROM_ADDRESS'], (string)($_ENV['MAIL_FROM_NAME'] ?? 'MSWD Mahayag System'));
        $mail->addAddress($recipient);
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body = $html;
        $mail->AltBody = strip_tags(str_replace(['<br>', '<br/>', '<br />'], PHP_EOL, $html));
        $mail->send();
        return true;
    } catch (Throwable $e) {
        mswd_email_log('Delivery failed: ' . get_class($e) . ' - ' . $e->getMessage());
        return false;
    }
}

function mswd_notify_admin_of_registration(array $officer): bool
{
    $recipient = (string)($_ENV['ADMIN_NOTIFICATION_EMAIL'] ?? '');
    $body = '<p style="margin:0 0 10px;color:#334155;font-size:14px;line-height:1.6"><strong>Officer:</strong> ' . e($officer['full_name']) . '<br><strong>Email:</strong> ' . e($officer['email']) . '<br><strong>Registration date:</strong> ' . e($officer['registration_date']) . '<br><strong>Status:</strong> Pending Approval</p>';
    return mswd_send_email($recipient, 'New MSWD officer registration awaiting approval', mswd_email_template('New officer registration', 'A new MSWD officer registration is ready for administrator review.', $body, 'Review account approval', mswd_absolute_url('?route=officer-requests')));
}

function mswd_notify_officer_approved(array $officer): bool
{
    $body = '<p style="margin:0;color:#334155;font-size:14px;line-height:1.6">Your MSWD Mahayag officer account has been approved. You can now sign in using the email address you registered.</p>';
    return mswd_send_email((string)$officer['email'], 'Your MSWD Mahayag officer account was approved', mswd_email_template('Account approved', 'Your officer registration has been approved by the MSWD Administrator.', $body, 'Sign in to MSWD Mahayag', mswd_absolute_url('?route=login')));
}

function mswd_notify_beneficiary_officer_approved(array $application): bool
{
    $name = trim((string)$application['first_name'] . ' ' . (string)$application['last_name']);
    $body = '<p style="margin:0 0 10px;color:#334155;font-size:14px;line-height:1.6">Your membership application for <strong>' . e((string)$application['category_name']) . '</strong> has been reviewed and approved by the assigned MSWD Officer.</p>'
        . '<p style="margin:0;color:#334155;font-size:14px;line-height:1.6">Your application is now waiting for final Administrator approval. You will receive another email once the final decision is complete.</p>';
    return mswd_send_email((string)$application['email'], 'MSWD membership application: officer review completed', mswd_email_template('Officer review completed', 'Hello ' . $name . ', your MSWD Mahayag membership application has moved to the final review stage.', $body, 'Check application status', mswd_absolute_url('?route=beneficiary-login')));
}

function mswd_notify_beneficiary_admin_approved(array $application): bool
{
    $name = trim((string)$application['first_name'] . ' ' . (string)$application['last_name']);
    $body = '<p style="margin:0 0 10px;color:#334155;font-size:14px;line-height:1.6">Your MSWD Mahayag beneficiary membership account has been approved by the Administrator.</p>'
        . '<p style="margin:0;color:#334155;font-size:14px;line-height:1.6">You may now sign in to the Beneficiary Portal to request membership forms, apply for assistance, and monitor your service applications.</p>';
    return mswd_send_email((string)$application['email'], 'Your MSWD Mahayag beneficiary account is approved', mswd_email_template('Membership approved', 'Congratulations ' . $name . ', your beneficiary account is ready to use.', $body, 'Open Beneficiary Portal', mswd_absolute_url('?route=beneficiary-login')));
}

function mswd_notify_beneficiary_decision(array $application, string $stage, string $decision, string $remarks = ''): bool
{
    $name = trim((string)$application['first_name'] . ' ' . (string)$application['last_name']);
    $body = '<p style="margin:0 0 10px;color:#334155;font-size:14px;line-height:1.6">Your membership application for <strong>' . e((string)$application['category_name']) . '</strong> was marked <strong>' . e($decision) . '</strong> during ' . e($stage) . '.</p>';
    if ($remarks !== '') $body .= '<p style="margin:0;color:#334155;font-size:14px;line-height:1.6"><strong>Remarks:</strong> ' . e($remarks) . '</p>';
    return mswd_send_email((string)$application['email'], 'MSWD membership application update', mswd_email_template('Application update', 'Hello ' . $name . ', there is an update to your MSWD Mahayag application.', $body, 'Open Beneficiary Portal', mswd_absolute_url('?route=beneficiary-login')));
}

function mswd_notify_beneficiary_assistance_decision(array $application, string $decision, string $remarks = ''): bool
{
    $name = trim((string)$application['first_name'] . ' ' . (string)$application['last_name']);
    $body = '<p style="margin:0 0 10px;color:#334155;font-size:14px;line-height:1.6">Your request for <strong>' . e((string)$application['service_name']) . '</strong> was marked <strong>' . e($decision) . '</strong> by the MSWD Administrator.</p>';
    if ($remarks !== '') $body .= '<p style="margin:0;color:#334155;font-size:14px;line-height:1.6"><strong>Remarks:</strong> ' . e($remarks) . '</p>';
    return mswd_send_email((string)$application['email'], 'MSWD assistance request update', mswd_email_template('Assistance request update', 'Hello ' . $name . ', your MSWD Mahayag service request has been updated.', $body, 'Open Beneficiary Portal', mswd_absolute_url('?route=beneficiary-login')));
}

function mswd_notify_beneficiary_assistance_officer_approved(array $application): bool
{
    $name = trim((string)$application['first_name'] . ' ' . (string)$application['last_name']);
    $body = '<p style="margin:0 0 10px;color:#334155;font-size:14px;line-height:1.6">Your request for <strong>' . e((string)$application['service_name']) . '</strong> has been checked and endorsed by the assigned MSWD Officer.</p><p style="margin:0;color:#334155;font-size:14px;line-height:1.6">It is now under final Administrator review. We will notify you when the final decision is recorded.</p>';
    return mswd_send_email((string)$application['email'], 'MSWD assistance request: under Administrator review', mswd_email_template('Officer review completed', 'Hello ' . $name . ', your assistance request has moved to the final review stage.', $body, 'Open Beneficiary Portal', mswd_absolute_url('?route=beneficiary-login')));
}

function mswd_notify_beneficiary_assistance_revision(array $application, string $remarks = ''): bool
{
    $name = trim((string)$application['first_name'] . ' ' . (string)$application['last_name']);
    $body = '<p style="margin:0 0 10px;color:#334155;font-size:14px;line-height:1.6">Your request for <strong>' . e((string)$application['service_name']) . '</strong> needs additional documents or information before it can be endorsed.</p>';
    if ($remarks !== '') $body .= '<p style="margin:0;color:#334155;font-size:14px;line-height:1.6"><strong>Officer notes:</strong> ' . e($remarks) . '</p>';
    return mswd_send_email((string)$application['email'], 'Action needed: MSWD assistance request', mswd_email_template('Additional information needed', 'Hello ' . $name . ', your assigned MSWD officer returned your request for completion.', $body, 'Open Beneficiary Portal', mswd_absolute_url('?route=beneficiary-login')));
}
