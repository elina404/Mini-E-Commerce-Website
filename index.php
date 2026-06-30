<?php
/**
 * index.php
 * Entry Portal: shows Login / Signup forms.
 * - Auto-forwards already-logged-in users to user/auth.php
 * - Restores signup inputs (Name, Email, Gender) after a failed signup
 * - Displays login/signup errors stored in the session
 */
session_start();
require_once __DIR__ . '/db.php';

// Auto-Forward Logged-In Users
if (isset($_SESSION['user']) || isset($_COOKIE['remember_token'])) {
    header('Location: user/auth.php');
    exit;
}

// Pull any saved errors / old input values, then clear the one-time ones
$signupError = $_SESSION['signup_error'] ?? '';
$loginError  = $_SESSION['login_error'] ?? '';
$oldName     = $_SESSION['old_name'] ?? '';
$oldEmail    = $_SESSION['old_email'] ?? '';
$oldGender   = $_SESSION['old_gender'] ?? '';
$logoutMsg   = $_SESSION['logout_message'] ?? '';
$loginSuccess = $_SESSION['login_success'] ?? '';

unset($_SESSION['signup_error'], $_SESSION['login_error'], $_SESSION['logout_message'], $_SESSION['login_success']);
// old_* values are intentionally left until signup.php clears them on success,
// so the user doesn't lose their typed data after an error.

$showSignup = $signupError !== '' ? true : false;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ShopEase &mdash; Login / Sign Up</title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="auth-body">

<div class="auth-wrapper">
    <div class="auth-card">
        <h1 class="auth-logo">Shop<span>Ease</span></h1>

        <div class="auth-tabs">
            <button type="button" id="tab-login" class="auth-tab <?php echo !$showSignup ? 'active' : ''; ?>" onclick="showLogin()">Login</button>
            <button type="button" id="tab-signup" class="auth-tab <?php echo $showSignup ? 'active' : ''; ?>" onclick="showSignup()">Sign Up</button>
        </div>

        <!-- ============== LOGIN FORM ============== -->
        <form action="user/login.php" method="POST" id="login-form" class="auth-form <?php echo !$showSignup ? '' : 'hidden'; ?>">
            <?php if ($loginSuccess !== ''): ?>
                <div class="flash flash-success"><?php echo htmlspecialchars($loginSuccess); ?></div>
            <?php endif; ?>
            <?php if ($logoutMsg !== ''): ?>
                <div class="flash flash-success"><?php echo htmlspecialchars($logoutMsg); ?></div>
            <?php endif; ?>
            <?php if ($loginError !== ''): ?>
                <div class="flash flash-error"><?php echo htmlspecialchars($loginError); ?></div>
            <?php endif; ?>

            <label for="login-email">Email</label>
            <input type="email" id="login-email" name="email" required>

            <label for="login-password">Password</label>
            <input type="password" id="login-password" name="password" required>

            <label class="checkbox-row">
                <input type="checkbox" name="remember_me" value="1">
                Remember Me
            </label>

            <button type="submit" class="btn-primary">Login</button>
        </form>

        <!-- ============== SIGNUP FORM ============== -->
        <form action="user/signup.php" method="POST" id="signup-form" class="auth-form <?php echo $showSignup ? '' : 'hidden'; ?>">
            <?php if ($signupError !== ''): ?>
                <div class="flash flash-error"><?php echo htmlspecialchars($signupError); ?></div>
            <?php endif; ?>

            <label for="signup-name">Full Name</label>
            <input type="text" id="signup-name" name="name" value="<?php echo htmlspecialchars($oldName); ?>" required>

            <label for="signup-email">Email</label>
            <input type="email" id="signup-email" name="email" value="<?php echo htmlspecialchars($oldEmail); ?>" required>

            <label for="signup-gender">Gender</label>
            <select id="signup-gender" name="gender" required>
                <option value="" disabled <?php echo $oldGender === '' ? 'selected' : ''; ?>>Select gender</option>
                <option value="Male" <?php echo $oldGender === 'Male' ? 'selected' : ''; ?>>Male</option>
                <option value="Female" <?php echo $oldGender === 'Female' ? 'selected' : ''; ?>>Female</option>
                <option value="Other" <?php echo $oldGender === 'Other' ? 'selected' : ''; ?>>Other</option>
            </select>

            <label for="signup-password">Password</label>
            <input type="password" id="signup-password" name="password" required>

            <label for="signup-confirm">Confirm Password</label>
            <input type="password" id="signup-confirm" name="confirm_password" required>

            <label class="checkbox-row">
                <input type="checkbox" name="terms" value="1" required>
                I agree to the Terms &amp; Conditions
            </label>

            <button type="submit" class="btn-primary">Create Account</button>
        </form>
    </div>
</div>

<script src="script.js"></script>
<script>
    function showLogin() {
        document.getElementById('login-form').classList.remove('hidden');
        document.getElementById('signup-form').classList.add('hidden');
        document.getElementById('tab-login').classList.add('active');
        document.getElementById('tab-signup').classList.remove('active');
    }
    function showSignup() {
        document.getElementById('signup-form').classList.remove('hidden');
        document.getElementById('login-form').classList.add('hidden');
        document.getElementById('tab-signup').classList.add('active');
        document.getElementById('tab-login').classList.remove('active');
    }
</script>

</body>
</html>
