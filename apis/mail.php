<?php
/* =====================================================================
   apis/mail.php - sends e-mails through Gmail SMTP (used for the sign in code)

   HOW TO SET UP GMAIL
   1. Open your Google Account > Security and turn on 2-Step Verification.
   2. Security > "App passwords" > create one (name: Waptrix).
   3. Paste the 16 letter app password into $SMTP_PASSWORD below.
      (A normal Gmail password does NOT work for SMTP.)
   Never share this file or upload it to GitHub with the password inside.
   ===================================================================== */

if (defined('WAPTRIX_MAIL_LOADED')) {
    return;
}
define('WAPTRIX_MAIL_LOADED', true);

/* ---------------------------------------------------------------------
   SETTINGS
   --------------------------------------------------------------------- */
$MAIL_MODE       = 'smtp';                          // 'smtp' = send with Gmail | 'log' = do not send, write the mail to the PHP error log (testing only)
$SMTP_HOST       = 'smtp.gmail.com';
$SMTP_PORT       = 465;                             // 465 with 'ssl'  |  587 with 'tls'
$SMTP_SECURE     = 'ssl';                           // 'ssl', 'tls' or 'none'
$SMTP_USERNAME   = 'dushmanthasandundev@gmail.com';
$SMTP_PASSWORD   = 'nblbpiwuxmihkjif';                              // <-- Gmail APP PASSWORD (16 letters, spaces are ignored)
$SMTP_FROM_EMAIL = 'dushmanthasandundev@gmail.com'; // Gmail only allows your own address here
$SMTP_FROM_NAME  = 'Waptrix';
$SMTP_VERIFY_PEER = true;                           // keep true. If XAMPP says "certificate verify failed", set openssl.cafile in php.ini instead of turning this off

/* ---------------------------------------------------------------------
   SMTP client (no libraries needed)
   --------------------------------------------------------------------- */
class WaptrixSmtpException extends RuntimeException
{
}

// Finds a CA certificate file so Gmail's SSL certificate can be verified.
// php.ini (openssl.cafile) wins. If it is empty (typical XAMPP) common locations are tried.
function waptrix_find_cafile()
{
    $ini = (string) ini_get('openssl.cafile');
    if ($ini !== '' && is_file($ini)) {
        return $ini;
    }
    $paths = [
        dirname(PHP_BINARY) . '/extras/ssl/cacert.pem',           // XAMPP (php/extras/ssl)
        dirname(PHP_BINARY) . '/../apache/bin/curl-ca-bundle.crt', // XAMPP (apache/bin)
        'C:/xampp/php/extras/ssl/cacert.pem',
        'C:/xampp/apache/bin/curl-ca-bundle.crt',
        '/Applications/XAMPP/xamppfiles/share/curl/curl-ca-bundle.crt',
        '/opt/lampp/share/curl/curl-ca-bundle.crt',
        '/etc/ssl/certs/ca-certificates.crt',                    // Debian / Ubuntu
        '/etc/pki/tls/certs/ca-bundle.crt',                      // CentOS / CloudLinux (cPanel)
        '/etc/ssl/cert.pem',
    ];
    foreach ($paths as $f) {
        if (@is_file($f)) {
            return $f;
        }
    }
    return '';
}

class WaptrixSmtpMailer
{
    private $sock;
    private $host, $port, $secure, $username, $password, $timeout, $verifyPeer;
    private $log = [];

    public function __construct($host, $port, $secure, $username, $password, $timeout = 15, $verifyPeer = true)
    {
        $this->host = $host;
        $this->port = (int) $port;
        $this->secure = $secure;
        $this->username = $username;
        $this->password = str_replace(' ', '', (string) $password);
        $this->timeout = $timeout;
        $this->verifyPeer = $verifyPeer;
    }

    public function getLog()
    {
        return $this->log;
    }

    public function send($fromEmail, $fromName, $toEmail, $subject, $htmlBody, $altBody)
    {
        foreach ([$fromEmail, $toEmail] as $addr) {
            if (!filter_var($addr, FILTER_VALIDATE_EMAIL) || preg_match('/[\r\n]/', $addr)) {
                throw new WaptrixSmtpException('Invalid e-mail address.');
            }
        }
        $transport = $this->secure === 'ssl' ? 'ssl://' : '';
        $ssl = [
            'verify_peer'      => $this->verifyPeer,
            'verify_peer_name' => $this->verifyPeer,
            'peer_name'        => $this->host,
            'SNI_enabled'      => true,
        ];
        $cafile = waptrix_find_cafile();
        if ($cafile !== '' && $this->verifyPeer) {
            $ssl['cafile'] = $cafile;
        }
        $context = stream_context_create(['ssl' => $ssl]);
        $this->sock = @stream_socket_client(
            $transport . $this->host . ':' . $this->port,
            $errno,
            $errstr,
            $this->timeout,
            STREAM_CLIENT_CONNECT,
            $context
        );
        if (!$this->sock) {
            throw new WaptrixSmtpException("Could not connect to {$this->host}:{$this->port} ({$errstr})");
        }
        stream_set_timeout($this->sock, $this->timeout);

        try {
            $this->expect(220);
            $this->command('EHLO ' . $this->heloName(), 250);

            if ($this->secure === 'tls') {
                $this->command('STARTTLS', 220);
                if (!@stream_socket_enable_crypto($this->sock, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                    throw new WaptrixSmtpException('STARTTLS failed (check openssl.cafile in php.ini).');
                }
                $this->command('EHLO ' . $this->heloName(), 250);
            }

            if ($this->username !== '') {
                $this->command('AUTH LOGIN', 334);
                $this->command(base64_encode($this->username), 334);
                $this->command(base64_encode($this->password), 235, true);
            }

            $this->command('MAIL FROM:<' . $fromEmail . '>', 250);
            $this->command('RCPT TO:<' . $toEmail . '>', 250);
            $this->command('DATA', 354);

            $boundary = 'waptrix-' . bin2hex(random_bytes(8));
            $domain = substr(strrchr($fromEmail, '@'), 1) ?: 'localhost';
            $headers = [
                'Date: ' . date('r'),
                'From: ' . $this->encodeAddress($fromName, $fromEmail),
                'To: <' . $toEmail . '>',
                'Subject: ' . $this->encodeText($subject),
                'MIME-Version: 1.0',
                'Content-Type: multipart/alternative; boundary="' . $boundary . '"',
                'Message-ID: <' . bin2hex(random_bytes(12)) . '@' . $domain . '>',
            ];
            $body = "--{$boundary}\r\n"
                . "Content-Type: text/plain; charset=UTF-8\r\n"
                . "Content-Transfer-Encoding: 8bit\r\n\r\n"
                . $this->dotStuff($altBody) . "\r\n\r\n"
                . "--{$boundary}\r\n"
                . "Content-Type: text/html; charset=UTF-8\r\n"
                . "Content-Transfer-Encoding: 8bit\r\n\r\n"
                . $this->dotStuff($htmlBody) . "\r\n\r\n"
                . "--{$boundary}--\r\n";

            $this->write(implode("\r\n", $headers) . "\r\n\r\n" . $body . "\r\n.");
            $this->expect(250);
            $this->command('QUIT', 221);
        } finally {
            if (is_resource($this->sock)) {
                fclose($this->sock);
            }
            $this->sock = null;
        }
    }

    private function heloName()
    {
        return !empty($_SERVER['SERVER_NAME']) ? preg_replace('/[^A-Za-z0-9.\-]/', '', $_SERVER['SERVER_NAME']) : 'localhost';
    }

    private function dotStuff($text)
    {
        $text = str_replace(["\r\n", "\r", "\n"], "\r\n", $text);
        return preg_replace('/^\./m', '..', $text);
    }

    private function encodeText($text)
    {
        $text = str_replace(["\r", "\n"], ' ', $text);
        return preg_match('/[^\x20-\x7E]/', $text) ? '=?UTF-8?B?' . base64_encode($text) . '?=' : $text;
    }

    private function encodeAddress($name, $email)
    {
        $name = str_replace(['"', "\r", "\n"], '', $name);
        return $name !== '' ? $this->encodeText($name) . ' <' . $email . '>' : $email;
    }

    private function write($line, $secret = false)
    {
        $this->log[] = '> ' . ($secret ? '[hidden]' : (strlen($line) > 120 ? substr($line, 0, 120) . '...' : $line));
        if (@fwrite($this->sock, $line . "\r\n") === false) {
            throw new WaptrixSmtpException('Connection to the mail server was lost.');
        }
    }

    private function readLine()
    {
        $line = @fgets($this->sock, 1024);
        $meta = stream_get_meta_data($this->sock);
        if ($line === false || !empty($meta['timed_out'])) {
            throw new WaptrixSmtpException('The mail server did not respond in time.');
        }
        $this->log[] = '< ' . rtrim($line);
        return $line;
    }

    private function expect($expectedCode)
    {
        do {
            $line = $this->readLine();
            $code = (int) substr($line, 0, 3);
            $more = isset($line[3]) && $line[3] === '-';
        } while ($more);

        if ($code !== $expectedCode) {
            throw new WaptrixSmtpException('Unexpected reply from mail server: ' . trim($line));
        }
        return $line;
    }

    private function command($line, $expectedCode, $secret = false)
    {
        $this->write($line, $secret);
        return $this->expect($expectedCode);
    }
}

/* ---------------------------------------------------------------------
   Sign in code e-mail
   --------------------------------------------------------------------- */
function waptrix_otp_email_html($code, $minutes)
{
    $e = function ($v) {
        return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
    };
    $name = $e(WAPTRIX_SITE_NAME);
    $font = "'Segoe UI',Roboto,Helvetica,Arial,sans-serif";
    return '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"></head>'
        . '<body style="margin:0;padding:0;background-color:#FFF7ED;">'
        . '<div style="display:none;max-height:0;overflow:hidden;opacity:0;">Your ' . $name . ' sign in code is ' . $e($code) . '</div>'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:#FFF7ED;"><tr><td align="center" style="padding:32px 16px;">'
        . '<table role="presentation" width="480" cellpadding="0" cellspacing="0" border="0" style="width:100%;max-width:480px;">'
        . '<tr><td align="center" style="padding:0 0 18px 0;font-family:' . $font . ';font-size:26px;font-weight:800;letter-spacing:-1px;color:#1C1917;">' . $name . '<span style="color:#F97316;">.</span></td></tr>'
        . '<tr><td style="background-color:#ffffff;border:1px solid #FED7AA;border-radius:16px;padding:32px 28px;font-family:' . $font . ';color:#1C1917;">'
        . '<h1 style="margin:0 0 10px 0;font-size:22px;line-height:1.3;">Your sign in code</h1>'
        . '<p style="margin:0 0 20px 0;font-size:15px;line-height:1.6;color:#57534E;">Enter this code to sign in to ' . $name . '.</p>'
        . '<div style="background-color:#FFEDD5;border:1px solid #FDBA74;border-radius:12px;padding:22px 12px;text-align:center;font-family:Consolas,Menlo,monospace;font-size:36px;font-weight:700;letter-spacing:10px;color:#C2410C;">' . $e($code) . '</div>'
        . '<p style="margin:20px 0 0 0;font-size:13px;line-height:1.6;color:#57534E;">This code expires in <strong>' . (int) $minutes . ' minutes</strong>. Do not share it with anyone. If you did not ask for it, you can ignore this e-mail.</p>'
        . '</td></tr>'
        . '<tr><td align="center" style="padding:18px 8px 0 8px;font-family:' . $font . ';font-size:12px;color:#78716C;">&copy; ' . date('Y') . ' ' . $name . '. This is an automated message, please do not reply.</td></tr>'
        . '</table></td></tr></table></body></html>';
}

// Sends the sign in code. Returns true on success, false on failure (reason in $GLOBALS['last_mail_error']).
function waptrix_send_otp_email($toEmail, $code)
{
    global $MAIL_MODE, $SMTP_HOST, $SMTP_PORT, $SMTP_SECURE, $SMTP_USERNAME, $SMTP_PASSWORD, $SMTP_FROM_EMAIL, $SMTP_FROM_NAME, $SMTP_VERIFY_PEER;

    $minutes = WAPTRIX_OTP_EXPIRY_MINUTES;
    $subject = 'Your ' . WAPTRIX_SITE_NAME . ' sign in code';
    $alt = "Your " . WAPTRIX_SITE_NAME . " sign in code is: $code\r\n\r\n"
        . "This code expires in $minutes minutes. Do not share it with anyone.\r\n"
        . "If you did not ask for it, you can ignore this e-mail.";

    if ($MAIL_MODE === 'log') {
        error_log("[waptrix-mail] (log mode, nothing was sent) to=$toEmail | $alt");
        return true;
    }
    if ($SMTP_PASSWORD === '') {
        $GLOBALS['last_mail_error'] = 'The Gmail app password is empty. Set $SMTP_PASSWORD in apis/mail.php.';
        error_log('[waptrix-mail] ' . $GLOBALS['last_mail_error']);
        return false;
    }

    // Try the configured port first. If the host blocks it (could not connect), try the other Gmail port.
    $attempts = [[$SMTP_PORT, $SMTP_SECURE]];
    if ($SMTP_HOST === 'smtp.gmail.com') {
        $attempts[] = ((int) $SMTP_PORT === 465) ? [587, 'tls'] : [465, 'ssl'];
    }
    $lastError = '';
    foreach ($attempts as $i => $try) {
        $mailer = new WaptrixSmtpMailer($SMTP_HOST, $try[0], $try[1], $SMTP_USERNAME, $SMTP_PASSWORD, 15, $SMTP_VERIFY_PEER);
        try {
            $mailer->send($SMTP_FROM_EMAIL, $SMTP_FROM_NAME, $toEmail, $subject, waptrix_otp_email_html($code, $minutes), $alt);
            return true;
        } catch (WaptrixSmtpException $e) {
            $lastError = $e->getMessage();
            error_log('[waptrix-mail] ' . $lastError . ' (port ' . $try[0] . ') | conversation: ' . implode(' \\ ', $mailer->getLog()));
            // only try the other port when we could not even connect (wrong login etc. would fail the same way)
            if (strpos($lastError, 'Could not connect') !== 0) {
                break;
            }
        }
    }
    if (stripos($lastError, '535') !== false || stripos($lastError, 'Username and Password') !== false) {
        $lastError .= ' -> The Gmail App Password is wrong. Create a new one (Google Account > Security > 2-Step Verification > App passwords) and paste it in apis/mail.php.';
    }
    $GLOBALS['last_mail_error'] = $lastError;
    return false;
}
