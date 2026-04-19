<?php
require_once __DIR__ . '/includes/config.php';

if (getCurrentUser()) { header('Location: index.php'); exit; }

$pageTitle   = 'Sign In / Register';
$errors      = [];
$tab         = $_GET['tab'] ?? 'login'; 
$activeLogin = $tab !== 'register';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['form']) && $_POST['form'] === 'login') {
    $tab = 'login'; $activeLogin = true;
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        $errors['login'] = ['Invalid request.'];
    } else {
        $identity = trim($_POST['identity'] ?? '');
        $password = $_POST['password'] ?? '';

        if (!$identity || !$password) {
            $errors['login'] = ['Please fill in all fields.'];
        } else {
            $db   = getDB();
            $stmt = $db->prepare("SELECT * FROM users WHERE email = ? OR username = ? LIMIT 1");
            $stmt->execute([$identity, $identity]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password_hash'])) {
                $_SESSION['user_id'] = $user['id'];
                session_regenerate_id(true);
                setFlash('success', 'Welcome back, ' . $user['full_name'] . '! 🌿');
                header('Location: ' . ($_GET['redirect'] ?? 'index.php'));
                exit;
            } else {
                $errors['login'] = ['Invalid email/username or password.'];
            }
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['form']) && $_POST['form'] === 'register') {
    $tab = 'register'; $activeLogin = false;
    $errs = [];
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        $errs[] = 'Invalid request.';
    } else {
        $fullName = trim($_POST['full_name'] ?? '');
        $username = trim($_POST['username']  ?? '');
        $email    = trim($_POST['email']     ?? '');
        $phone    = trim($_POST['phone']     ?? '');
        $password = $_POST['password']       ?? '';
        $confirm  = $_POST['confirm']        ?? '';
        $role     = in_array($_POST['role'] ?? '', ['farmer','dealer']) ? $_POST['role'] : 'farmer';

        if (!$fullName) $errs[] = 'Full name is required.';
        if (!$username || !preg_match('/^[a-zA-Z0-9_]{3,30}$/', $username))
            $errs[] = 'Username must be 3–30 alphanumeric characters.';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errs[] = 'Valid email required.';
        if (strlen($password) < 8) $errs[] = 'Password must be at least 8 characters.';
        if ($password !== $confirm) $errs[] = 'Passwords do not match.';

        if (empty($errs)) {
            $db = getDB();
            $dup = $db->prepare("SELECT id FROM users WHERE email = ? OR username = ?");
            $dup->execute([$email, $username]);
            if ($dup->fetch()) {
                $errs[] = 'Email or username already taken.';
            } else {
                $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
                $ins  = $db->prepare("INSERT INTO users (username,email,password_hash,full_name,phone,role,is_verified) VALUES (?,?,?,?,?,?,1)");
                $ins->execute([$username, $email, $hash, $fullName, $phone, $role]);
                $_SESSION['user_id'] = $db->lastInsertId();
                session_regenerate_id(true);
                setFlash('success', 'Welcome to AgroRent, ' . $fullName . '! 🌱');
                header('Location: index.php');
                exit;
            }
        }
        if (!empty($errs)) $errors['register'] = $errs;
    }
}

include __DIR__ . '/includes/header.php';
?>

<div class="auth-page">
    <div class="auth-card form-card">
        <div class="auth-tabs">
            <div class="auth-tab <?= $activeLogin ? 'active' : '' ?>" onclick="switchTab('login',this)">Sign In</div>
            <div class="auth-tab <?= !$activeLogin ? 'active' : '' ?>" onclick="switchTab('register',this)">Register</div>
        </div>

        <div class="auth-panel <?= $activeLogin ? 'active' : '' ?>" id="panel-login">
            <div class="auth-header">
                <div class="auth-icon">🌿</div>
                <h2>Welcome Back</h2>
                <p>Sign in to access your account and rentals</p>
            </div>

            <?php if (!empty($errors['login'])): ?>
            <div class="alert alert-danger"><?= implode('<br>', array_map('clean', $errors['login'])) ?></div>
            <?php endif; ?>

            <form method="POST" action="" novalidate>
                <input type="hidden" name="form" value="login">
                <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">

                <div class="form-group">
                    <label for="identity">Email or Username</label>
                    <input type="text" id="identity" name="identity" class="form-control"
                           autocomplete="username" required>
                </div>
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" class="form-control"
                            autocomplete="current-password" required>
                </div>

                <button type="submit" class="btn btn-primary btn-lg btn-block">Sign In →</button>
            </form>

            <div class="divider"><span>or</span></div>
            <div class="auth-footer">
                Don't have an account?
                <a href="#" onclick="switchTab('register')">Create one free</a>
            </div>
        </div>

        <div class="auth-panel <?= !$activeLogin ? 'active' : '' ?>" id="panel-register">
            <div class="auth-header">
                <div class="auth-icon">🌱</div>
                <h2>Join AgroRent</h2>
                <p>Create your free account and start renting today</p>
            </div>

            <?php if (!empty($errors['register'])): ?>
            <div class="alert alert-danger"><?= implode('<br>', array_map('clean', $errors['register'])) ?></div>
            <?php endif; ?>

            <form method="POST" action="" novalidate>
                <input type="hidden" name="form" value="register">
                <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">

                <div class="form-row">
                    <div class="form-group">
                        <label for="full_name">Full Name *</label>
                        <input type="text" id="full_name" name="full_name" class="form-control"
                                required>
                    </div>
                    <div class="form-group">
                        <label for="reg_username">Username *</label>
                        <input type="text" id="reg_username" name="username" class="form-control"
                                autocomplete="username" required pattern="[a-zA-Z0-9_]{3,30}">
                    </div>
                </div>

                <div class="form-group">
                    <label for="reg_email">Email Address *</label>
                    <input type="email" id="reg_email" name="email" class="form-control"
                            autocomplete="email" required>
                </div>

                <div class="form-group">
                    <label for="reg_phone">Phone Number</label>
                    <input type="tel" id="reg_phone" name="phone" class="form-control"
                           >
                </div>

                <div class="form-group">
                    <label for="reg_role">I am a</label>
                    <select id="reg_role" name="role" class="form-control">
                        <option value="farmer">🌾 Farmer — looking to rent equipment</option>
                        <option value="dealer">🏭 Dealer / Owner — listing equipment for rent</option>
                    </select>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="reg_password">Password *</label>
                        <input type="password" id="reg_password" name="password" class="form-control"
                               placeholder="Min eight character" autocomplete="new-password" required minlength="8">
                    </div>
                    <div class="form-group">
                        <label for="confirm">Confirm Password *</label>
                        <input type="password" id="confirm" name="confirm" class="form-control"
                            autocomplete="new-password" required>
                    </div>
                </div>

                <p style="font-size:.78rem;color:var(--text-muted);margin-bottom:1rem;">
                    By registering you agree to our Terms of Service and Privacy Policy.
                </p>

                <button type="submit" class="btn btn-primary btn-lg btn-block">Create Account 🌿</button>
            </form>

            <div class="divider"><span>or</span></div>
            <div class="auth-footer">
                Already have an account?
                <a href="#" onclick="switchTab('login')">Sign in</a>
            </div>
        </div>
    </div>
</div>

<script>
function switchTab(tab, el) {
    document.querySelectorAll('.auth-tab').forEach(t => t.classList.remove('active'));
    document.querySelectorAll('.auth-panel').forEach(p => p.classList.remove('active'));
    document.getElementById('panel-' + tab).classList.add('active');
    if (el) {
        el.classList.add('active');
    } else {
        document.querySelectorAll('.auth-tab').forEach((t, i) => {
            if ((tab === 'login' && i === 0) || (tab === 'register' && i === 1))
                t.classList.add('active');
        });
    }
}

document.getElementById('confirm')?.addEventListener('input', function() {
    const pw = document.getElementById('reg_password').value;
    this.style.borderColor = this.value && this.value !== pw ? 'var(--danger)' : '';
});
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
