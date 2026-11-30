<?php
defined('KOPII_APP') or exit('Direct access denied.');

/**
 * Sign-up with a phone number (email is optional).
 *
 * Customers: one short form (name, phone, password, optional email), then the SMS code.
 * Businesses: three steps, each a normal form post so it works without JavaScript:
 *   1. You            name, phone (confirmed with an SMS code), password, optional email
 *   2. Your business  freelancer or business, its name, category, town
 *   3. Show customers a one-line summary and an optional photo (straight from the phone camera)
 * then a "What happens next" screen. Progress is kept in the session between steps, so a dropped
 * connection loses nothing; app.js also keeps what is typed on the phone until the step is sent.
 *
 * The phone is confirmed before the account exists, so nobody can claim someone else's number.
 * Where no SMS gateway is set up on a live site (Sms::available() is false), the code step is skipped
 * and the number is saved unconfirmed.
 */
class SignupController
{
    private const SESSION = 'signup';

    // --- Customers -------------------------------------------------------------------------------

    public function showCustomer(): void
    {
        if (is_logged_in()) {
            redirect_to('/dashboard');
        }
        View::render('auth/register_customer', [
            'pageTitle'    => 'Create a free account — Kopii',
            'currentRoute' => '/register',
            'smsAvailable' => Sms::available(),
        ]);
    }

    public function customer(): void
    {
        verify_csrf();
        if (!empty($_POST['company_fax_hp'])) {
            redirect_to('/');
        }
        if (self::tooManySignups()) {
            redirect_to('/register/customer');
        }

        [$you, $errors] = self::cleanYou($_POST);
        if (!empty($errors)) {
            set_old_input($_POST);
            flash('error', 'Nothing was saved yet. ' . implode(' ', $errors));
            redirect_to('/register/customer');
        }

        $_SESSION[self::SESSION] = ['kind' => 'customer', 'you' => $you, 'phone_ok' => false, 'step' => 1];
        self::askForCode($you['phone'], '/register/customer');
        if (!Sms::available()) {
            $this->finishCustomer();
        }
        redirect_to('/register/verify');
    }

    private function finishCustomer(): never
    {
        $s = $_SESSION[self::SESSION] ?? null;
        if (!is_array($s) || ($s['kind'] ?? '') !== 'customer') {
            redirect_to('/register/customer');
        }
        $userId = self::createUser($s['you'], 'client', !empty($s['phone_ok']));
        if ($userId === null) {
            redirect_to('/register/customer');
        }
        unset($_SESSION[self::SESSION]);
        $user = UserModel::findById($userId);
        if ($user !== null) {
            start_user_session($user);
        }
        flash('success', 'Welcome to Kopii, ' . $s['you']['full_name'] . '! Your account is ready.');
        $intended = pull_intended_url();
        if ($intended !== null) {
            header('Location: ' . base_path() . $intended, true, 302);
            exit;
        }
        redirect_to('/explore');
    }

    /** POST /register from the old single sign-up form (pages cached before this change). */
    public function legacy(): void
    {
        if (($_POST['account_role'] ?? '') === 'client') {
            $this->customer();
            return;
        }
        verify_csrf();
        flash('warning', 'Listing a business now takes three short steps. Please start here.');
        redirect_to('/register/business', ['step' => 1]);
    }

    // --- The SMS code step (customers, and step 1 for businesses) -------------------------------

    public function showVerify(): void
    {
        $s = $_SESSION[self::SESSION] ?? null;
        if (!is_array($s) || empty($s['you']['phone'])) {
            redirect_to('/register');
        }
        View::render('auth/verify_phone', [
            'pageTitle'    => 'Enter the code we sent — Kopii',
            'currentRoute' => '/register',
            'phone'        => (string) $s['you']['phone'],
            'action'       => '/register/verify',
            'resend'       => '/register/verify/resend',
            'change'       => ($s['kind'] ?? '') === 'business' ? route_url('/register/business', ['step' => 1]) : route_url('/register/customer'),
            'progress'     => ($s['kind'] ?? '') === 'business' ? 1 : null,
        ]);
    }

    public function verify(): void
    {
        verify_csrf();
        $s = $_SESSION[self::SESSION] ?? null;
        if (!is_array($s) || empty($s['you']['phone'])) {
            redirect_to('/register');
        }
        if (!SmsCodeModel::check((string) $s['you']['phone'], 'register', (string) ($_POST['code'] ?? ''))) {
            flash('error', 'That code is not right, or it has expired. Check the SMS and try again, or ask for a new code.');
            redirect_to('/register/verify');
        }
        $_SESSION[self::SESSION]['phone_ok'] = true;

        if (($s['kind'] ?? '') === 'customer') {
            $this->finishCustomer();
        }
        $_SESSION[self::SESSION]['step'] = max(2, (int) ($s['step'] ?? 1));
        flash('success', 'Phone number confirmed.');
        redirect_to('/register/business', ['step' => 2]);
    }

    public function resend(): void
    {
        verify_csrf();
        $s = $_SESSION[self::SESSION] ?? null;
        if (!is_array($s) || empty($s['you']['phone'])) {
            redirect_to('/register');
        }
        self::askForCode((string) $s['you']['phone'], '/register/verify');
        flash('success', 'We sent a new code to ' . format_ug_mobile((string) $s['you']['phone']) . '.');
        redirect_to('/register/verify');
    }

    // --- Businesses: three steps -----------------------------------------------------------------

    public function showBusiness(): void
    {
        if (is_logged_in()) {
            redirect_to('/dashboard');
        }
        $s = $_SESSION[self::SESSION] ?? [];
        if (($s['kind'] ?? '') !== 'business') {
            $s = ['kind' => 'business', 'step' => 1];
        }
        $reached = (int) ($s['step'] ?? 1);
        // Step 2 needs a confirmed phone (when codes can be sent); step 3 needs step 2.
        $step = max(1, min((int) ($_GET['step'] ?? $reached), $reached, 3));

        $uganda = require KOPII_ROOT . '/app/config/uganda.php';
        View::render('auth/register_business', [
            'pageTitle'       => 'List your business free — Kopii',
            'metaDescription' => 'List your business on Kopii in three short steps. Free at launch. Customers in Uganda contact you by phone, WhatsApp or request.',
            'currentRoute'    => '/register',
            'step'            => $step,
            'data'            => $s,
            'categories'      => CategoryModel::allWithCounts(),
            'cities'          => $uganda['cities'],
            'smsAvailable'    => Sms::available(),
        ]);
    }

    public function business(): void
    {
        verify_csrf();
        if (!empty($_POST['company_fax_hp'])) {
            redirect_to('/');
        }
        $step = (int) ($_POST['step'] ?? 1);
        $s    = $_SESSION[self::SESSION] ?? [];
        if (($s['kind'] ?? '') !== 'business') {
            $s = ['kind' => 'business', 'step' => 1];
        }

        if ($step === 1) {
            if (self::tooManySignups()) {
                redirect_to('/register/business', ['step' => 1]);
            }
            [$you, $errors] = self::cleanYou($_POST);
            if (!empty($errors)) {
                set_old_input($_POST);
                flash('error', 'Nothing was saved yet. ' . implode(' ', $errors));
                redirect_to('/register/business', ['step' => 1]);
            }
            $phoneChanged = ($s['you']['phone'] ?? '') !== $you['phone'];
            $s['you'] = $you;
            $s['step'] = max(1, (int) ($s['step'] ?? 1));
            $s['phone_ok'] = !$phoneChanged && !empty($s['phone_ok']);
            $_SESSION[self::SESSION] = $s;

            if (!$s['phone_ok'] && Sms::available()) {
                self::askForCode($you['phone'], '/register/business?step=1');
                redirect_to('/register/verify');
            }
            $_SESSION[self::SESSION]['step'] = max(2, (int) $s['step']);
            redirect_to('/register/business', ['step' => 2]);
        }

        if ($step === 2) {
            if (empty($s['you']) || (Sms::available() && empty($s['phone_ok']))) {
                redirect_to('/register/business', ['step' => 1]);
            }
            $uganda = require KOPII_ROOT . '/app/config/uganda.php';
            $biz = [
                'provider_type' => ($_POST['provider_type'] ?? '') === 'business' ? 'business' : 'freelancer',
                'business_name' => trim((string) ($_POST['business_name'] ?? '')),
                'category_id'   => (int) ($_POST['category_id'] ?? 0),
                'city'          => trim((string) ($_POST['city'] ?? '')),
            ];
            $errors = [];
            if (empty($_POST['provider_type'])) {
                $errors[] = 'Choose "Freelancer" or "Business".';
            }
            if (text_length($biz['business_name']) < 2 || text_length($biz['business_name']) > 120) {
                $errors[] = 'Enter the name customers know you by (2 to 120 letters).';
            }
            if ($biz['category_id'] <= 0 || CategoryModel::findById($biz['category_id']) === null) {
                $errors[] = 'Choose what kind of work you do.';
            }
            if (!in_array($biz['city'], $uganda['cities'], true)) {
                $errors[] = 'Choose your town from the list.';
            }
            if (!empty($errors)) {
                set_old_input($_POST);
                flash('error', 'Please fix this first: ' . implode(' ', $errors));
                redirect_to('/register/business', ['step' => 2]);
            }
            $s['biz'] = $biz;
            $s['step'] = 3;
            $_SESSION[self::SESSION] = $s;
            redirect_to('/register/business', ['step' => 3]);
        }

        // Step 3: summary and photo, then the account and the listing are created.
        if (empty($s['you']) || empty($s['biz'])) {
            redirect_to('/register/business', ['step' => empty($s['you']) ? 1 : 2]);
        }
        $headline = trim((string) preg_replace('/\s+/u', ' ', (string) ($_POST['headline'] ?? '')));
        if (text_length($headline) < 10 || text_length($headline) > 160) {
            set_old_input($_POST);
            flash('error', 'Write one line about what you do (10 to 160 letters), e.g. "Wedding photography in Kampala".');
            redirect_to('/register/business', ['step' => 3]);
        }

        // Check the photo before anything is created, so a bad file does not leave half an account.
        $photoPath = null;
        try {
            $photoPath = upload_image($_FILES['work_photo'] ?? [], 'portfolios');
        } catch (Throwable $e) {
            set_old_input($_POST);
            flash('error', report_exception($e, 'We could not use that photo. Try another one, or skip it for now.'));
            redirect_to('/register/business', ['step' => 3]);
        }

        $you = $s['you'];
        $biz = $s['biz'];
        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            $userId = self::insertUser($you, 'provider', !empty($s['phone_ok']));
            $providerId = ProviderModel::create([
                'user_id'            => $userId,
                'category_id'        => $biz['category_id'],
                'business_name'      => $biz['business_name'],
                'provider_type'      => $biz['provider_type'],
                'headline'           => $headline,
                'bio'                => $headline,
                'city'               => $biz['city'],
                'neighborhood'       => '',
                'service_areas'      => '',
                'phone'              => $you['phone'],
                'whatsapp'           => $you['phone'],
                'public_email'       => $you['email'] !== '' ? $you['email'] : null,
                'starting_price_ugx' => 0,
                'specialties'        => '',
            ]);
            if ($photoPath !== null) {
                ProviderModel::addPortfolioItem($providerId, [
                    'title'       => $biz['business_name'] . ' — our work',
                    'is_featured' => 1,
                    'image_path'  => $photoPath,
                ]);
            }
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            delete_upload($photoPath);
            $duplicate = $e instanceof PDOException && (string) $e->getCode() === '23000';
            flash('error', $duplicate
                ? 'An account with this email already exists. Log in, or leave the email empty.'
                : report_exception($e, 'We could not create your listing right now. Please try again in a moment.'));
            redirect_to('/register/business', ['step' => $duplicate ? 1 : 3]);
        }

        self::afterCreate($userId, $you);
        $category = CategoryModel::findById((int) $biz['category_id']);
        Notifier::listingSubmitted([
            'id'            => $providerId,
            'business_name' => $biz['business_name'],
            'city'          => $biz['city'],
            'category_name' => $category['name'] ?? '',
        ]);
        unset($_SESSION[self::SESSION]);
        $user = UserModel::findById($userId);
        if ($user !== null) {
            start_user_session($user);
        }
        redirect_to('/register/business/done');
    }

    public function done(): void
    {
        $user = require_auth();
        $provider = ProviderModel::findByUserId((int) $user['id']);
        View::render('auth/register_done', [
            'pageTitle'    => 'Your listing is with us — Kopii',
            'currentRoute' => '/register',
            'provider'     => $provider,
            'smsAvailable' => Sms::available(),
        ]);
    }

    // --- Shared ----------------------------------------------------------------------------------

    /**
     * Name, phone, password and optional email, checked and tidied.
     *
     * @return array{0: array, 1: list<string>}
     */
    private static function cleanYou(array $post): array
    {
        $you = [
            'full_name' => trim((string) preg_replace('/\s+/u', ' ', (string) ($post['full_name'] ?? ''))),
            'phone'     => normalize_ug_mobile((string) ($post['phone'] ?? '')) ?? '',
            'email'     => strtolower(trim((string) ($post['email'] ?? ''))),
        ];
        $password = (string) ($post['new_password'] ?? '');
        $errors   = [];
        if (text_length($you['full_name']) < 2 || text_length($you['full_name']) > 120) {
            $errors[] = 'Enter your name.';
        }
        if ($you['phone'] === '') {
            $errors[] = 'Enter a Ugandan mobile number like 0772 123 456.';
        } elseif (UserModel::phoneTakenByVerified($you['phone'])) {
            $errors[] = 'This number already has a Kopii account. Log in instead, or use "Forgot password?".';
        }
        if ($you['email'] !== '') {
            if (!filter_var($you['email'], FILTER_VALIDATE_EMAIL) || strlen($you['email']) > 190 || !is_real_email($you['email'])) {
                $errors[] = 'Check the email address, or leave it empty.';
            } elseif (UserModel::findByEmail($you['email']) !== null) {
                $errors[] = 'This email already has a Kopii account. Log in instead, or leave the email empty.';
            }
        }
        if (strlen($password) < 8) {
            $errors[] = 'Choose a password of at least 8 letters or numbers.';
        } elseif (strlen($password) > 200) {
            $errors[] = 'Choose a shorter password.';
        }
        $you['password_hash'] = password_hash($password, PASSWORD_DEFAULT);
        return [$you, $errors];
    }

    private static function askForCode(string $e164, string $backOnError): void
    {
        if (!Sms::available()) {
            return;
        }
        $problem = SmsCodeModel::send($e164, 'register');
        if ($problem !== null) {
            flash('error', $problem);
            header('Location: ' . base_path() . $backOnError, true, 302);
            exit;
        }
    }

    private static function tooManySignups(): bool
    {
        $ip = client_ip();
        if (RateLimiter::tooMany('register', $ip, 20, 3600)) {
            flash('error', 'Too many sign-ups from this connection. Please try again in an hour.');
            return true;
        }
        RateLimiter::hit('register', $ip);
        return false;
    }

    private static function insertUser(array $you, string $role, bool $phoneOk): int
    {
        return UserModel::create([
            'full_name'      => $you['full_name'],
            'email'          => $you['email'] !== '' ? $you['email'] : placeholder_email_for($you['phone']),
            'phone'          => $you['phone'],
            'password_hash'  => $you['password_hash'],
            'role'           => $role,
            'phone_verified' => $phoneOk,
        ]);
    }

    /** Create a customer account (outside a transaction). Null when it failed; a flash says why. */
    private static function createUser(array $you, string $role, bool $phoneOk): ?int
    {
        try {
            $id = self::insertUser($you, $role, $phoneOk);
        } catch (Throwable $e) {
            $duplicate = $e instanceof PDOException && (string) $e->getCode() === '23000';
            flash('error', $duplicate
                ? 'An account with this email already exists. Log in, or leave the email empty.'
                : report_exception($e, 'We could not create your account right now. Please try again in a moment.'));
            return null;
        }
        self::afterCreate($id, $you);
        return $id;
    }

    /** An email address, when one was given, still gets its confirmation link. */
    private static function afterCreate(int $userId, array $you): void
    {
        if ($you['email'] === '') {
            return;
        }
        try {
            $token = EmailVerificationModel::issue($userId);
            Notifier::verifyEmail(['full_name' => $you['full_name'], 'email' => $you['email']], absolute_url('/verify-email', ['token' => $token]));
        } catch (Throwable $e) {
            report_exception($e);
        }
    }
}
