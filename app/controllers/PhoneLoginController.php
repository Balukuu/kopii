<?php
defined('KOPII_APP') or exit('Direct access denied.');

/**
 * Logging in, and getting back in, with a phone instead of an email:
 *
 *   /login/code              log in with a one-time SMS code (no password needed)
 *   /forgot-password/phone   set a new password after confirming an SMS code
 *
 * Both answer the same way whether or not the number has an account, so they cannot be used to find
 * out who uses Kopii. Codes, their limits and lock-outs are in SmsCodeModel.
 */
class PhoneLoginController
{
    // --- Log in with a code ----------------------------------------------------------------------

    public function showCodeLogin(): void
    {
        if (is_logged_in()) {
            redirect_to('/dashboard');
        }
        if (!Sms::available()) {
            flash('warning', 'Logging in with an SMS code is not available yet. Log in with your password.');
            redirect_to('/login');
        }
        View::render('auth/phone_start', [
            'pageTitle'    => 'Log in with an SMS code — Kopii',
            'currentRoute' => '/login',
            'title'        => 'Log in with an SMS code',
            'lede'         => 'No password needed. We send a 6-digit code to your phone.',
            'action'       => '/login/code',
            'button'       => 'Send me a code',
        ]);
    }

    public function sendLoginCode(): void
    {
        verify_csrf();
        $phone = normalize_ug_mobile((string) ($_POST['phone'] ?? ''));
        if ($phone === null) {
            set_old_input($_POST);
            flash('error', 'Enter a Ugandan mobile number like 0772 123 456.');
            redirect_to('/login/code');
        }
        $_SESSION['phone_login'] = $phone;
        $user = UserModel::findByPhone($phone);
        // Only a confirmed number can log in by code; others get the same screen and no SMS.
        if ($user !== null && !empty($user['phone_verified_at']) && empty($user['suspended_at'])) {
            $problem = SmsCodeModel::send($phone, 'login');
            if ($problem !== null) {
                flash('error', $problem);
                redirect_to('/login/code');
            }
        }
        redirect_to('/login/code/verify');
    }

    public function showLoginVerify(): void
    {
        $phone = (string) ($_SESSION['phone_login'] ?? '');
        if ($phone === '') {
            redirect_to('/login/code');
        }
        View::render('auth/verify_phone', [
            'pageTitle'    => 'Enter the code — Kopii',
            'currentRoute' => '/login',
            'phone'        => $phone,
            'action'       => '/login/code/verify',
            'resend'       => '/login/code/resend',
            'change'       => route_url('/login/code'),
            'progress'     => null,
            'submitLabel'  => 'Log in',
        ]);
    }

    public function verifyLogin(): void
    {
        verify_csrf();
        $phone = (string) ($_SESSION['phone_login'] ?? '');
        $user  = $phone !== '' ? UserModel::findByPhone($phone) : null;
        if ($user === null || empty($user['phone_verified_at']) || !SmsCodeModel::check($phone, 'login', (string) ($_POST['code'] ?? ''))) {
            flash('error', 'That code is not right, or it has expired. If this number has no Kopii account yet, create one first.');
            redirect_to('/login/code/verify');
        }
        if (!empty($user['suspended_at'])) {
            flash('error', 'This account has been suspended. Please contact the Kopii team if you think that is a mistake.');
            redirect_to('/login');
        }
        unset($_SESSION['phone_login']);
        start_user_session($user);
        flash('success', 'Welcome back, ' . $user['full_name'] . '!');
        AuthController::afterLogin($user);
    }

    public function resendLogin(): void
    {
        verify_csrf();
        $phone = (string) ($_SESSION['phone_login'] ?? '');
        $user  = $phone !== '' ? UserModel::findByPhone($phone) : null;
        if ($user !== null && !empty($user['phone_verified_at'])) {
            $problem = SmsCodeModel::send($phone, 'login');
            if ($problem !== null) {
                flash('error', $problem);
                redirect_to('/login/code/verify');
            }
        }
        flash('success', 'If this number has a Kopii account, a new code is on its way.');
        redirect_to('/login/code/verify');
    }

    // --- New password by SMS ---------------------------------------------------------------------

    public function sendResetCode(): void
    {
        verify_csrf();
        $phone = normalize_ug_mobile((string) ($_POST['phone'] ?? ''));
        if ($phone === null) {
            set_old_input($_POST);
            flash('error', 'Enter a Ugandan mobile number like 0772 123 456.');
            redirect_to('/forgot-password');
        }
        $_SESSION['phone_reset'] = $phone;
        $user = UserModel::findByPhone($phone);
        if ($user !== null && empty($user['suspended_at'])) {
            $problem = SmsCodeModel::send($phone, 'reset');
            if ($problem !== null) {
                flash('error', $problem);
                redirect_to('/forgot-password');
            }
        }
        redirect_to('/reset-password/phone');
    }

    public function showResetVerify(): void
    {
        $phone = (string) ($_SESSION['phone_reset'] ?? '');
        if ($phone === '') {
            redirect_to('/forgot-password');
        }
        View::render('auth/verify_phone', [
            'pageTitle'    => 'Set a new password — Kopii',
            'currentRoute' => '/login',
            'phone'        => $phone,
            'action'       => '/reset-password/phone',
            'resend'       => '/reset-password/phone/resend',
            'change'       => route_url('/forgot-password'),
            'progress'     => null,
            'submitLabel'  => 'Save my new password',
            'extraFields'  => ['new_password' => ['New password (at least 8 letters or numbers) *', 'password', 'autocomplete="new-password" minlength="8" maxlength="200" required']],
        ]);
    }

    public function reset(): void
    {
        verify_csrf();
        $phone    = (string) ($_SESSION['phone_reset'] ?? '');
        $password = (string) ($_POST['new_password'] ?? '');
        if (strlen($password) < 8 || strlen($password) > 200) {
            flash('error', 'Choose a password of at least 8 letters or numbers.');
            redirect_to('/reset-password/phone');
        }
        $user = $phone !== '' ? UserModel::findByPhone($phone) : null;
        if ($user === null || !SmsCodeModel::check($phone, 'reset', (string) ($_POST['code'] ?? ''))) {
            flash('error', 'That code is not right, or it has expired. Ask for a new code and try again.');
            redirect_to('/reset-password/phone');
        }
        UserModel::updatePassword((int) $user['id'], $password);
        UserModel::markPhoneVerified((int) $user['id'], $phone); // the code proved the number is theirs
        unset($_SESSION['phone_reset']);
        try {
            Notifier::passwordChanged($user);
            Sms::send($phone, 'Your Kopii password was just changed. If this was not you, reply HELP or contact Kopii.');
        } catch (Throwable $e) {
            report_exception($e);
        }
        $fresh = UserModel::findById((int) $user['id']);
        if ($fresh !== null) {
            start_user_session($fresh);
        }
        flash('success', 'Your new password is saved and you are logged in.');
        AuthController::afterLogin($fresh ?? $user);
    }

    public function resendReset(): void
    {
        verify_csrf();
        $phone = (string) ($_SESSION['phone_reset'] ?? '');
        if ($phone !== '' && UserModel::findByPhone($phone) !== null) {
            $problem = SmsCodeModel::send($phone, 'reset');
            if ($problem !== null) {
                flash('error', $problem);
                redirect_to('/reset-password/phone');
            }
        }
        flash('success', 'If this number has a Kopii account, a new code is on its way.');
        redirect_to('/reset-password/phone');
    }
}
