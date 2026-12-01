<?php
/* =====================================================================
   apis/account-api.php - sign in with e-mail + one time code (no password, no sign up form)
   Everything happens on the server and every answer is JSON.
   The code is valid for WAPTRIX_OTP_EXPIRY_MINUTES (10) minutes. People are rows of the `user` table.

   TEMPORARY DEMO MODE: any valid e-mail can sign in with the code 000000 (WAPTRIX_DEMO_CODE in config.php).
   The real flow (random code stored in `login_otp` + e-mail through SMTP) is kept below, commented out with //.
   To switch back: remove the demo lines and delete the // in front of the real code.

   POST ?action=request_otp   {"email": "a@b.com"}              (demo: just accepts the e-mail)
   POST ?action=verify_otp    {"email": "a@b.com", "code": "123456"}   signs in (a new e-mail is added to the `user` table automatically)
   POST ?action=logout
   ===================================================================== */

include_once __DIR__ . '/config.php';
// include_once __DIR__ . '/mail.php';   // TEMPORARY: the e-mail sender (SMTP) is switched off while the demo code 000000 is used

waptrix_json_headers();

$action = $_GET['action'] ?? '';

try {
    $pdo = waptrix_connect();
} catch (PDOException $e) {
    waptrix_server_error($e);
}

function ac_email($raw)
{
    $email = strtolower(trim((string) $raw));
    if ($email === '' || strlen($email) > 100 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return '';
    }
    return $email;
}

function ac_hash($email, $code)
{
    return hash_hmac('sha256', $code, WAPTRIX_OTP_SECRET . '|' . $email);
}

try {
    waptrix_require_method('POST');
    waptrix_check_origin();
    $input = waptrix_json_input();

    switch ($action) {

        case 'request_otp':
            $email = ac_email($input['email'] ?? '');
            if ($email === '') {
                waptrix_fail(422, 'Please enter a valid email address.');
            }
            // ---------- DEMO MODE (temporary): no code is generated, stored or e-mailed ----------
            waptrix_ok(
                ['email' => $email, 'expires_in' => WAPTRIX_OTP_EXPIRY_MINUTES * 60, 'cooldown' => 0],
                'Demo mode: enter the code ' . WAPTRIX_DEMO_CODE . ' to sign in.'
            );

            // ---------- REAL FLOW (switched off): random code + `login_otp` table + SMTP e-mail ----------
            // $ip = waptrix_client_ip();

            // clean old codes
            // $pdo->exec('DELETE FROM login_otp WHERE created_at < (NOW() - INTERVAL 1 DAY)');

            // 1) wait between two codes
            // $last = $pdo->prepare('SELECT TIMESTAMPDIFF(SECOND, created_at, NOW()) FROM login_otp WHERE email = :e ORDER BY id DESC LIMIT 1');
            // $last->execute([':e' => $email]);
            // $ago = $last->fetchColumn();
            // if ($ago !== false && (int) $ago < WAPTRIX_OTP_COOLDOWN_SECONDS) {
            //     $wait = WAPTRIX_OTP_COOLDOWN_SECONDS - (int) $ago;
            //     waptrix_fail(429, "Please wait $wait seconds before asking for a new code.", ['retry_after' => $wait]);
            // }
            // 2) codes per hour (per e-mail and per IP)
            // $cnt = $pdo->prepare('SELECT COUNT(*) FROM login_otp WHERE email = :e AND created_at > (NOW() - INTERVAL 1 HOUR)');
            // $cnt->execute([':e' => $email]);
            // if ((int) $cnt->fetchColumn() >= WAPTRIX_OTP_MAX_PER_HOUR) {
            //     waptrix_fail(429, 'Too many codes were requested for this email. Please try again in an hour.');
            // }
            // if ($ip !== '') {
            //     $cip = $pdo->prepare('SELECT COUNT(*) FROM login_otp WHERE ip = :ip AND created_at > (NOW() - INTERVAL 1 HOUR)');
            //     $cip->execute([':ip' => $ip]);
            //     if ((int) $cip->fetchColumn() >= WAPTRIX_OTP_MAX_PER_IP_HOUR) {
            //         waptrix_fail(429, 'Too many requests from your network. Please try again later.');
            //     }
            // }

            // new code: older unused codes of this e-mail stop working
            // $code = str_pad((string) random_int(0, 999999), WAPTRIX_OTP_LENGTH, '0', STR_PAD_LEFT);
            // $pdo->prepare('UPDATE login_otp SET used_at = NOW() WHERE email = :e AND used_at IS NULL')->execute([':e' => $email]);
            // $pdo->prepare(
            //     'INSERT INTO login_otp (email, code_hash, ip, expires_at) VALUES (:e, :h, :ip, DATE_ADD(NOW(), INTERVAL ' . (int) WAPTRIX_OTP_EXPIRY_MINUTES . ' MINUTE))'
            // )->execute([':e' => $email, ':h' => ac_hash($email, $code), ':ip' => $ip !== '' ? $ip : null]);
            // $otpId = (int) $pdo->lastInsertId();

            // if (!waptrix_send_otp_email($email, $code)) {
            //     $pdo->prepare('DELETE FROM login_otp WHERE id = :id')->execute([':id' => $otpId]);
            //     $detail = WAPTRIX_DEBUG ? ' (' . ($GLOBALS['last_mail_error'] ?? 'unknown error') . ')' : '';
            //     waptrix_fail(502, 'We could not send the email. Please try again in a moment.' . $detail);
            // }
            // waptrix_ok(
            //     ['email' => $email, 'expires_in' => WAPTRIX_OTP_EXPIRY_MINUTES * 60, 'cooldown' => WAPTRIX_OTP_COOLDOWN_SECONDS],
            //     'We sent a ' . WAPTRIX_OTP_LENGTH . ' digit code to ' . $email . '.'
            // );
            break;

        case 'verify_otp':
            $email = ac_email($input['email'] ?? '');
            $code = preg_replace('/\D+/', '', (string) ($input['code'] ?? ''));
            if ($email === '') {
                waptrix_fail(422, 'Please enter a valid email address.');
            }
            if (strlen($code) !== WAPTRIX_OTP_LENGTH) {
                waptrix_fail(422, 'Please enter the ' . WAPTRIX_OTP_LENGTH . ' digit code.');
            }

            // ---------- DEMO MODE (temporary): the only accepted code is WAPTRIX_DEMO_CODE ----------
            if (!hash_equals(WAPTRIX_DEMO_CODE, $code)) {
                waptrix_fail(400, 'Invalid code. please try again later.');
            }

            // ---------- REAL CHECK (switched off): compares with the code saved in `login_otp` ----------
            // $stmt = $pdo->prepare(
            //     'SELECT id, code_hash, attempts, (expires_at > NOW()) AS still_valid
            //      FROM login_otp WHERE email = :e AND used_at IS NULL ORDER BY id DESC LIMIT 1'
            // );
            // $stmt->execute([':e' => $email]);
            // $otp = $stmt->fetch();
            // if (!$otp || !(int) $otp['still_valid']) {
            //     waptrix_fail(400, 'This code has expired. Please ask for a new one.');
            // }
            // if ((int) $otp['attempts'] >= WAPTRIX_OTP_MAX_ATTEMPTS) {
            //     waptrix_fail(429, 'Too many wrong tries. Please ask for a new code.');
            // }
            // if (!hash_equals($otp['code_hash'], ac_hash($email, $code))) {
            //     $pdo->prepare('UPDATE login_otp SET attempts = attempts + 1 WHERE id = :id')->execute([':id' => $otp['id']]);
            //     $left = WAPTRIX_OTP_MAX_ATTEMPTS - (int) $otp['attempts'] - 1;
            //     waptrix_fail(400, $left > 0 ? "That code is not correct. $left tries left." : 'That code is not correct. Please ask for a new code.');
            // }

            // correct code
            // $pdo->prepare('UPDATE login_otp SET used_at = NOW() WHERE id = :id')->execute([':id' => $otp['id']]);

            // signed in: find or create the user
            $exists = $pdo->prepare('SELECT id FROM `user` WHERE email = :e LIMIT 1');
            $exists->execute([':e' => $email]);
            $userId = $exists->fetchColumn();
            if ($userId === false) {
                $pdo->prepare('INSERT INTO `user` (email, last_login_at) VALUES (:e, NOW())')->execute([':e' => $email]);
                $userId = $pdo->lastInsertId();
            } else {
                $pdo->prepare('UPDATE `user` SET last_login_at = NOW() WHERE id = :id')->execute([':id' => $userId]);
            }

            waptrix_start_session();
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int) $userId;
            session_write_close();
            waptrix_ok(['email' => $email], 'Signed in.');
            break;

        case 'logout':
            waptrix_start_session();
            $_SESSION = [];
            $params = session_get_cookie_params();
            setcookie(WAPTRIX_SESSION_NAME, '', [
                'expires'  => time() - 3600,
                'path'     => $params['path'],
                'secure'   => $params['secure'],
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
            session_destroy();
            waptrix_ok([], 'Signed out.');
            break;

        default:
            waptrix_fail(400, 'Invalid action.');
    }
} catch (Throwable $e) {
    waptrix_server_error($e);
}