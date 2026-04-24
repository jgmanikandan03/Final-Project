<?php

require_once __DIR__ . '/mail_config.php';

if (!defined('BOSS_NOTIFICATION_EMAIL')) {
    define('BOSS_NOTIFICATION_EMAIL', '');
}

function getBossNotificationEmail()
{
    $email = trim((string) BOSS_NOTIFICATION_EMAIL);
    if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
        return '';
    }
    return $email;
}

function sendAppointmentEmail($to, $subject, $body)
{
    if (empty($to) || filter_var($to, FILTER_VALIDATE_EMAIL) === false) {
        return false;
    }

    $fromEmail = defined('SMTP_FROM_EMAIL') ? SMTP_FROM_EMAIL : '';
    $fromName  = defined('SMTP_FROM_NAME') ? SMTP_FROM_NAME : 'BOSS Hospital';

    if ($fromEmail === '' || filter_var($fromEmail, FILTER_VALIDATE_EMAIL) === false) {
        $fromEmail = $to;
    }

    $ok = smtpSendMail($to, $subject, $body, $fromEmail, $fromName);
    if ($ok) {
        return true;
    }

    // Fallback: try PHP mail() (may not work on many Windows/XAMPP setups)
    $headers  = "From: " . $fromName . " <" . $fromEmail . ">\r\n";
    $headers .= "Reply-To: " . $fromEmail . "\r\n";
    $headers .= "MIME-Version: 1.0\r\n";
    $headers .= "Content-Type: text/html; charset=UTF-8\r\n";

    return @mail($to, $subject, $body, $headers) ? true : false;
}

function smtpSendMail($to, $subject, $htmlBody, $fromEmail, $fromName)
{
    if (!defined('SMTP_HOST') || !defined('SMTP_PORT') || !defined('SMTP_USERNAME') || !defined('SMTP_PASSWORD')) {
        return false;
    }
    if (SMTP_USERNAME === '' || SMTP_PASSWORD === '') {
        return false;
    }

    $host = SMTP_HOST;
    $port = (int) SMTP_PORT;

    $socket = @stream_socket_client("tcp://{$host}:{$port}", $errno, $errstr, 15);
    if (!$socket) {
        return false;
    }
    stream_set_timeout($socket, 15);

    $read = function () use ($socket) {
        $data = '';
        while (!feof($socket)) {
            $line = fgets($socket, 515);
            if ($line === false) {
                break;
            }
            $data .= $line;
            // stop when the line is not a continued response (e.g. "250 " not "250-")
            if (preg_match('/^\\d{3} /', $line)) {
                break;
            }
        }
        return $data;
    };

    $write = function ($cmd) use ($socket) {
        return fwrite($socket, $cmd . "\r\n");
    };

    $expect = function ($resp, $codes) {
        foreach ((array) $codes as $code) {
            if (strpos($resp, (string) $code) === 0) {
                return true;
            }
        }
        return false;
    };

    $banner = $read();
    if (!$expect($banner, 220)) {
        fclose($socket);
        return false;
    }

    $write("EHLO localhost");
    $ehlo = $read();
    if (!$expect($ehlo, 250)) {
        fclose($socket);
        return false;
    }

    $write("STARTTLS");
    $starttls = $read();
    if (!$expect($starttls, 220)) {
        fclose($socket);
        return false;
    }

    $cryptoOk = @stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);
    if ($cryptoOk !== true) {
        fclose($socket);
        return false;
    }

    $write("EHLO localhost");
    $ehlo2 = $read();
    if (!$expect($ehlo2, 250)) {
        fclose($socket);
        return false;
    }

    $write("AUTH LOGIN");
    $auth1 = $read();
    if (!$expect($auth1, 334)) {
        fclose($socket);
        return false;
    }
    $write(base64_encode(SMTP_USERNAME));
    $auth2 = $read();
    if (!$expect($auth2, 334)) {
        fclose($socket);
        return false;
    }
    $write(base64_encode(SMTP_PASSWORD));
    $auth3 = $read();
    if (!$expect($auth3, 235)) {
        fclose($socket);
        return false;
    }

    $write("MAIL FROM:<{$fromEmail}>");
    $mf = $read();
    if (!$expect($mf, array(250))) {
        fclose($socket);
        return false;
    }

    $write("RCPT TO:<{$to}>");
    $rt = $read();
    if (!$expect($rt, array(250, 251))) {
        fclose($socket);
        return false;
    }

    $write("DATA");
    $dataResp = $read();
    if (!$expect($dataResp, 354)) {
        fclose($socket);
        return false;
    }

    $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
    $headers  = "From: " . $fromName . " <" . $fromEmail . ">\r\n";
    $headers .= "To: <" . $to . ">\r\n";
    $headers .= "Subject: " . $encodedSubject . "\r\n";
    $headers .= "MIME-Version: 1.0\r\n";
    $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
    $headers .= "Content-Transfer-Encoding: 8bit\r\n";

    $message = $headers . "\r\n" . $htmlBody;
    $message = str_replace("\r\n.\r\n", "\r\n..\r\n", $message);

    fwrite($socket, $message . "\r\n.\r\n");
    $sent = $read();
    $write("QUIT");
    fclose($socket);

    return $expect($sent, 250);
}

function buildAppointmentBookedEmail($patientName, $doctorName, $date, $time)
{
    $safePatient = htmlspecialchars($patientName, ENT_QUOTES, 'UTF-8');
    $safeDoctor  = htmlspecialchars($doctorName, ENT_QUOTES, 'UTF-8');
    $safeDate    = htmlspecialchars($date, ENT_QUOTES, 'UTF-8');
    $safeTime    = htmlspecialchars(date('g:i A', strtotime($time)), ENT_QUOTES, 'UTF-8');

    $html  = "<html><body>";
    $html .= "<h2>BOSS Hospital - Appointment Confirmed</h2>";
    $html .= "<p>Dear {$safePatient},</p>";
    $html .= "<p>Your appointment has been successfully booked with <strong>{$safeDoctor}</strong>.</p>";
    $html .= "<p><strong>Date:</strong> {$safeDate}<br>";
    $html .= "<strong>Time:</strong> {$safeTime}</p>";
    $html .= "<p>If you did not request this appointment, please contact the hospital.</p>";
    $html .= "<p>Thank you,<br>BOSS Hospital</p>";
    $html .= "</body></html>";

    return $html;
}

function buildAppointmentCancelledEmail($patientName, $doctorName, $date, $time, $cancelledBy)
{
    $safePatient = htmlspecialchars($patientName, ENT_QUOTES, 'UTF-8');
    $safeDoctor  = htmlspecialchars($doctorName, ENT_QUOTES, 'UTF-8');
    $safeDate    = htmlspecialchars($date, ENT_QUOTES, 'UTF-8');
    $safeTime    = htmlspecialchars(date('g:i A', strtotime($time)), ENT_QUOTES, 'UTF-8');

    if ($cancelledBy === 'doctor') {
        $who = 'the doctor';
    } else {
        $who = 'you';
    }

    $html  = "<html><body>";
    $html .= "<h2>BOSS Hospital - Appointment Cancelled</h2>";
    $html .= "<p>Dear {$safePatient},</p>";
    $html .= "<p>Your appointment with <strong>{$safeDoctor}</strong> has been cancelled by {$who}.</p>";
    $html .= "<p><strong>Date:</strong> {$safeDate}<br>";
    $html .= "<strong>Time:</strong> {$safeTime}</p>";
    $html .= "<p>If this is unexpected, please contact the hospital to reschedule.</p>";
    $html .= "<p>Thank you,<br>BOSS Hospital</p>";
    $html .= "</body></html>";

    return $html;
}

function buildDoctorConfirmedEmailForBoss($patientName, $patientEmail, $doctorName, $date, $time)
{
    $safePatient = htmlspecialchars($patientName, ENT_QUOTES, 'UTF-8');
    $safeEmail   = htmlspecialchars($patientEmail, ENT_QUOTES, 'UTF-8');
    $safeDoctor  = htmlspecialchars($doctorName, ENT_QUOTES, 'UTF-8');
    $safeDate    = htmlspecialchars($date, ENT_QUOTES, 'UTF-8');
    $safeTime    = htmlspecialchars(date('g:i A', strtotime($time)), ENT_QUOTES, 'UTF-8');

    $html  = "<html><body>";
    $html .= "<h2>BOSS Hospital - Doctor Confirmed Appointment</h2>";
    $html .= "<p><strong>Doctor:</strong> {$safeDoctor}</p>";
    $html .= "<p><strong>Patient:</strong> {$safePatient}<br>";
    $html .= "<strong>Patient Email:</strong> {$safeEmail}</p>";
    $html .= "<p><strong>Date:</strong> {$safeDate}<br>";
    $html .= "<strong>Time:</strong> {$safeTime}</p>";
    $html .= "</body></html>";

    return $html;
}

function buildDoctorConfirmedEmailForPatient($patientName, $doctorName, $date, $time)
{
    $safePatient = htmlspecialchars($patientName, ENT_QUOTES, 'UTF-8');
    $safeDoctor  = htmlspecialchars($doctorName, ENT_QUOTES, 'UTF-8');
    $safeDate    = htmlspecialchars($date, ENT_QUOTES, 'UTF-8');
    $safeTime    = htmlspecialchars(date('g:i A', strtotime($time)), ENT_QUOTES, 'UTF-8');

    $html  = "<html><body>";
    $html .= "<h2>BOSS Hospital - Appointment Confirmed</h2>";
    $html .= "<p>Dear {$safePatient},</p>";
    $html .= "<p>Your appointment has been confirmed by <strong>{$safeDoctor}</strong>.</p>";
    $html .= "<p><strong>Date:</strong> {$safeDate}<br>";
    $html .= "<strong>Time:</strong> {$safeTime}</p>";
    $html .= "<p>Please arrive 10 minutes early. If you cannot attend, you can cancel from your patient dashboard.</p>";
    $html .= "</body></html>";

    return $html;
}



function sendEmailJSNotification($template_params) {
    $url = 'https://api.emailjs.com/api/v1.0/email/send';
    $data = array(
        'service_id' => 'service_iwr2nle',
        'template_id' => 'template_h63rjln',
        'user_id' => 'hfkSMCc2xj1xMT7l2',
        'accessToken' => 'nemm3hNcNUgQCQZh2GV5K',
        'template_params' => $template_params
    );
    $options = array(
        'http' => array(
            'header'  => "Content-type: application/json\r\n",
            'method'  => 'POST',
            'content' => json_encode($data)
        )
    );
    $context  = stream_context_create($options);
    $result = @file_get_contents($url, false, $context);
    return $result !== false;
}
