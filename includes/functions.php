<?php
$EXAMS = [
    'UT1' => ['Unit Test 1 (Sem 1)', 20],
    'UT2' => ['Unit Test 2 (Sem 1)', 20],
    'UT3' => ['Unit Test 3 (Sem 2)', 20],
    'UT4' => ['Unit Test 4 (Sem 2)', 20],
];
require_once __DIR__ . '/../config/config.php';

function e($s)
{
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

function role()
{
    return $_SESSION['role'] ?? '';
}

function need()
{
    if (!isset($_SESSION['uid'])) {
        header('Location: ' . BASE . 'index.php');
        exit;
    }
}

function staff_only()
{
    need();
    if (role() == 'student') {
        header('Location: ' . BASE . 'dashboard.php');
        exit;
    }
}

function can_edit($t = '')
{
    return role() == 'admin';
}

function my_classes()
{
    global $db;
    if (role() != 'teacher') {
        $q = $db->query("SELECT class_id,class_standard FROM `class` ORDER BY class_id");
        return $q->fetchAll(PDO::FETCH_KEY_PAIR);
    }
    $id = (int)$_SESSION['uid'];
    $q = $db->prepare("SELECT DISTINCT c.class_id,c.class_standard FROM `class` c LEFT JOIN teacher_classes tc ON tc.class_id=c.class_id LEFT JOIN subjects su ON su.class_id=c.class_id LEFT JOIN teacher_subjects ts ON ts.sub_id=su.sub_id WHERE c.st_id=? OR tc.st_id=? OR su.st_id=? OR ts.st_id=? ORDER BY c.class_id");
    $q->execute([$id, $id, $id, $id]);
    return $q->fetchAll(PDO::FETCH_KEY_PAIR);
}

function my_subjects()
{
    global $db;
    $id = (int)($_SESSION['uid'] ?? 0);
    $q = $db->prepare("SELECT DISTINCT su.sub_id,su.sub_code,su.sub_name,su.class_id,c.class_standard FROM subjects su JOIN `class` c ON c.class_id=su.class_id LEFT JOIN teacher_subjects ts ON ts.sub_id=su.sub_id WHERE su.st_id=? OR ts.st_id=? ORDER BY su.class_id,su.sub_code");
    $q->execute([$id, $id]);
    return $q->fetchAll();
}

function grid($head, $rows)
{
    echo '<div class="tw"><table><tr>';
    foreach ($head as $h) {
        echo '<th>' . e($h) . '</th>';
    }
    echo '</tr>';
    foreach ($rows as $r) {
        echo '<tr>';
        foreach ($r as $c) {
            echo '<td>' . e($c) . '</td>';
        }
        echo '</tr>';
    }
    echo '</table></div>';
}

function http_post_json(string $url, array $headers, array $payload): array
{
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 20,
        CURLOPT_HTTPHEADER => array_merge(['Content-Type: application/json', 'Accept: application/json'], $headers),
        CURLOPT_POSTFIELDS => json_encode($payload),
    ]);
    $body = curl_exec($ch);
    $errno = curl_errno($ch);
    $error = curl_error($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    return [
        'ok' => $errno === 0 && $status >= 200 && $status < 300,
        'status' => $status,
        'body' => (string)$body,
        'error' => $error,
    ];
}

function send_registration_otp($email, $name, $code)
{
    global $MAIL;

    $fromEmail = $MAIL['from_email'] ?? '';
    $fromName = $MAIL['from_name'] ?? 'Modern School';
    $subject = 'Verify your Modern School registration';
    $html = '
        <div style="font-family:Arial,sans-serif;padding:20px">
            <h2>Welcome to Modern School!</h2>
            <p>Hello ' . e($name) . ',</p>
            <p>Your registration verification code is:</p>
            <h1 style="letter-spacing:8px;color:#39734c">' . e($code) . '</h1>
            <p>This OTP expires in 5 minutes.</p>
            <p>If you did not request this code, please ignore this email.</p>
        </div>
    ';
    $text = "Hello $name, your Modern School registration OTP is $code. It expires in 5 minutes.";

    $driver = $MAIL['driver'] ?? 'auto';
    if ($driver === 'auto') {
        if (!empty($MAIL['resend_api_key'])) {
            $driver = 'resend';
        } elseif (!empty($MAIL['brevo_api_key'])) {
            $driver = 'brevo';
        } else {
            $driver = 'smtp';
        }
    }

    if ($fromEmail === '') {
        error_log('Modern School: SMTP_FROM_EMAIL / MAIL_FROM_EMAIL is not configured.');
        return 'Email settings are incomplete. Please contact the administrator.';
    }

    // 1) Resend HTTPS API (recommended on Render Free tier; uses port 443).
    if ($driver === 'resend') {
        if (empty($MAIL['resend_api_key'])) {
            error_log('Modern School: RESEND_API_KEY is missing.');
            return 'Email settings are incomplete. Please contact the administrator.';
        }
        $res = http_post_json(
            'https://api.resend.com/emails',
            ['Authorization: Bearer ' . $MAIL['resend_api_key']],
            [
                'from' => $fromName . ' <' . $fromEmail . '>',
                'to' => [$email],
                'subject' => $subject,
                'html' => $html,
                'text' => $text,
            ]
        );
        if ($res['ok']) {
            return true;
        }
        error_log('Resend OTP error (HTTP ' . $res['status'] . '): ' . ($res['error'] ?: $res['body']));
        return APP_DEBUG
            ? 'OTP ERROR (Resend HTTP ' . $res['status'] . '): ' . ($res['error'] ?: $res['body'])
            : 'Could not send verification email right now. Please try again later.';
    }

    // 2) Brevo HTTPS API (works on Render Free tier; uses port 443).
    if ($driver === 'brevo') {
        if (empty($MAIL['brevo_api_key'])) {
            error_log('Modern School: BREVO_API_KEY is missing.');
            return 'Email settings are incomplete. Please contact the administrator.';
        }
        $res = http_post_json(
            'https://api.brevo.com/v3/smtp/email',
            ['api-key: ' . $MAIL['brevo_api_key']],
            [
                'sender' => ['name' => $fromName, 'email' => $fromEmail],
                'to' => [['email' => $email, 'name' => $name]],
                'subject' => $subject,
                'htmlContent' => $html,
                'textContent' => $text,
            ]
        );
        if ($res['ok']) {
            return true;
        }
        error_log('Brevo OTP error (HTTP ' . $res['status'] . '): ' . ($res['error'] ?: $res['body']));
        return APP_DEBUG
            ? 'OTP ERROR (Brevo HTTP ' . $res['status'] . '): ' . ($res['error'] ?: $res['body'])
            : 'Could not send verification email right now. Please try again later.';
    }

    // 3) PHPMailer SMTP (local development and paid Render instances — blocked on Render Free tier).
    $autoload = __DIR__ . '/../vendor/autoload.php';
    if (!file_exists($autoload)) {
        return 'Email service is not installed. Please install PHPMailer.';
    }
    require_once $autoload;

    if (empty($MAIL['host']) || empty($MAIL['username']) || empty($MAIL['password'])) {
        error_log('Modern School: SMTP configuration is incomplete.');
        return 'Email settings are incomplete. Please contact the administrator.';
    }

    try {
        $mail = new PHPMailer\PHPMailer\PHPMailer(true);
        $mail->isSMTP();
        $mail->Host = $MAIL['host'];
        $mail->SMTPAuth = true;
        $mail->Username = $MAIL['username'];
        $mail->Password = $MAIL['password'];
        $mail->SMTPSecure = $MAIL['encryption'];
        $mail->Port = (int)$MAIL['port'];
        $mail->Timeout = 15;
        $mail->SMTPKeepAlive = false;
        $mail->CharSet = 'UTF-8';

        $mail->setFrom($fromEmail, $fromName);
        $mail->addAddress($email, $name);
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body = $html;
        $mail->AltBody = $text;

        $mail->send();
        return true;
    } catch (Throwable $x) {
        error_log('Registration OTP SMTP error: ' . $x->getMessage());
        return APP_DEBUG
            ? 'OTP ERROR: ' . $x->getMessage()
            : 'Could not send verification email right now. Please try again later.';
    }
}
