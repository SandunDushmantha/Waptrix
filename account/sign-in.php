<?php
// account/sign-in.php - sign in page (URL: /Waptrix/account/sign-in.php). Only two fields: e-mail and the one time code.
require_once __DIR__ . '/../apis/config.php';
waptrix_page_init();

$redirect = waptrix_safe_redirect($_GET['redirect'] ?? '');
if ($isLoggedIn) {
    header('Location: ' . $redirect);
    exit;
}

$pageTitle = 'Sign in';
$pageDescription = 'Sign in to ' . WAPTRIX_SITE_NAME . ' with your email and a one time code.';
$robots = 'noindex, nofollow';
require __DIR__ . '/../components/header.php';
?>
<main id="main" class="auth" data-page="account" data-redirect="<?= waptrix_e($redirect) ?>" data-minutes="<?= (int) WAPTRIX_OTP_EXPIRY_MINUTES ?>">
  <div class="auth__box">
    <h1>Sign in</h1>
    <p class="auth__lead" id="authLead">Enter your email and we will send you a <?= (int) WAPTRIX_OTP_LENGTH ?> digit code to sign in. No password needed.</p>

    <form id="emailForm" novalidate>
      <div class="a-field">
        <label for="emailInput">Email address</label>
        <input class="a-input" id="emailInput" type="email" inputmode="email" autocomplete="email" maxlength="100" placeholder="you@example.com" required>
      </div>
      <button class="btn a-btn" type="submit" id="sendBtn">Send code</button>
    </form>

    <form id="otpForm" novalidate hidden>
      <div class="a-field">
        <label for="otpInput">Verification code</label>
        <input class="a-input a-otp" id="otpInput" type="text" inputmode="numeric" pattern="[0-9]*" autocomplete="one-time-code" maxlength="<?= (int) WAPTRIX_OTP_LENGTH ?>" placeholder="<?= str_repeat('•', (int) WAPTRIX_OTP_LENGTH) ?>" required>
      </div>
      <button class="btn a-btn" type="submit" id="verifyBtn">Sign in</button>
      <div class="a-actions">
        <button class="a-link" type="button" id="resendBtn" disabled>Resend code</button>
        <button class="a-link" type="button" id="changeBtn">Use a different email</button>
      </div>
    </form>

    <p class="a-status" id="authStatus" role="status" aria-live="polite"></p>
  </div>
</main>
<?php require __DIR__ . '/../components/footer.php'; ?>
