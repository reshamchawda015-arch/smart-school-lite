<?php
// Existing demo accounts retain their OTP flow; accounts created through registration use their password.
$stu = $as === 'student';
$err = '';
$title = $stu ? 'Student login' : 'Teacher login';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $in = trim($_POST['id'] ?? '');
    $pass = $_POST['password'] ?? '';
    if ($stu) {
        $by = strpos($in, '@') !== false;
        $s = $db->prepare('SELECT s_id id,s_name n,s_email em,s_contact_no ph,s_password pw FROM student WHERE ' . ($by ? 's_email' : 's_id') . '=?');
        $s->execute([$by ? strtolower($in) : (int)preg_replace('/\D/', '', $in)]);
    } else {
        $s = $db->prepare('SELECT st_id id,st_name n,st_email em,st_contact_no ph,st_designation d,st_password pw FROM staff WHERE st_email=?');
        $s->execute([strtolower($in)]);
    }
    if ($u = $s->fetch()) {
        if (!empty($u['pw']) && password_verify($pass, $u['pw'])) {
            session_regenerate_id(true);
            $_SESSION['uid'] = $u['id'];
            $_SESSION['name'] = $u['n'];
            $_SESSION['role'] = $stu ? 'student' : strtolower($u['d']);
            header('Location: ' . BASE . 'dashboard.php');
            exit;
        }
        if (empty($u['pw'])) {
            $code = (string)random_int(100000, 999999);
            if (!OTP_DEMO) {
                $sent = send_registration_otp($u['em'], $u['n'], $code);
                if ($sent !== true) {
                    $err = $sent;
                }
            }
            if (!$err) {
                $_SESSION['otp'] = [
                    'code' => $code,
                    'id' => $u['id'],
                    'name' => $u['n'],
                    'email' => $u['em'],
                    'role' => $stu ? 'student' : strtolower($u['d']),
                    'ph' => substr((string)$u['ph'], -4),
                    'exp' => time() + 300,
                ];
                header('Location: ' . BASE . 'verify.php');
                exit;
            }
        } else {
            $err = 'Incorrect password.';
        }
    } else {
        $err = 'No account found with these details.';
    }
}
require __DIR__ . '/header.php';
?>
<div class="box">
  <h1><?=$title?></h1>
  <p>Registered accounts: sign in using your email and password.<?=OTP_DEMO ? ' Original demo accounts can continue using their existing enrolment number/email and demo OTP.' : ''?></p>
  <?php if ($err) echo '<p class="msg">' . e($err) . '</p>'; ?>
  <form class="stack" method="post">
    <label><?=$stu ? 'Enrolment number or email' : 'Teacher email'?><input name="id" required autofocus></label>
    <label>Password<?=OTP_DEMO ? ' (registered accounts)' : ''?><input type="password" name="password" autocomplete="current-password"></label>
    <button>Sign in</button>
  </form>
  <p class="form-bottom"><?php if ($stu) { ?>New student? <a href="register.php">Register here</a><?php } else { ?>New teacher? <a href="teacher_register.php">Register as a teacher</a><?php } ?></p>
</div>
<?php require __DIR__ . '/footer.php'; ?>
