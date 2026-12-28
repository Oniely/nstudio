<?php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . "/config.php";
require_once __DIR__ . "/PHPMailer/src/Exception.php";
require_once __DIR__ . "/PHPMailer/src/PHPMailer.php";
require_once __DIR__ . "/PHPMailer/src/SMTP.php";

function generateOTP($length = 6)
{
    $characters = '0123456789';
    $otp = '';
    for ($i = 0; $i < $length; $i++) {
        $otp .= $characters[random_int(0, strlen($characters) - 1)];
    }
    return $otp;
}

function sendEmail($email)
{
    if (!smtp_configured()) {
        error_log('Password recovery email skipped: SMTP is not configured.');
        return false;
    }

    $smtp = smtp_settings();
    $mail = new PHPMailer(true);

    try {
        $mail->isSMTP();
        $mail->Host = $smtp['host'];
        $mail->SMTPAuth = true;
        $mail->Username = $smtp['user'];
        $mail->Password = $smtp['password'];
        $mail->SMTPSecure = $smtp['port'] === 465 ? PHPMailer::ENCRYPTION_SMTPS : PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = $smtp['port'];

        $mail->setFrom($smtp['from'], $smtp['from_name']);
        $mail->addAddress($email); /* Receiver */
        $mail->isHTML(true);

        $otp = generateOTP();
        $safeEmail = htmlspecialchars($email, ENT_QUOTES, 'UTF-8');

        $mail->Subject = 'Nechma Studio Password Recovery OTP';
        // prettier-ignore
        $mail->Body = "
Dear $safeEmail,<br><br>

We hope this message finds you well. If you've requested to recover your Nechma Studio account password, we're here to assist you.<br><br>

Your One-Time Password (OTP) for Nechma Studio is: [$otp]<br><br>

Please use this OTP to securely reset your password and regain access to your account. For security reasons, do not share this OTP with anyone.<br><br>

If you didn't initiate this password recovery or have any concerns, please reach out to our support team immediately at <a href='mailto:nechmastudio@gmail.com'>nechmastudio@gmail.com</a>.<br><br>

Thank you for entrusting Nechma Studio with your fashion choices. We're committed to ensuring a seamless and secure experience for our valued customers.<br><br>

Best regards,<br>
Nechma Studio Team<br>
<a href='http://www.nechma-studio.com'>www.nechma-studio.com</a>";

        $mail->send();
        $_SESSION['otp'] = $otp;
        return true;
    } catch (Exception $e) {
        error_log('Password recovery email failed: ' . $mail->ErrorInfo);
        return false;
    }
}
