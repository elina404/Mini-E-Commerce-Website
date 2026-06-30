<?php
/**
 * user/confirm.php
 * Two-factor / email verification simulation.
 */
session_start();
require_once __DIR__ . '/../db.php';

// ----- Security Lockout Access -----
if (empty($_SESSION['allow_confirm']) || empty($_SESSION['pending_user_id'])) {
    http_response_code(403);
    echo '<!DOCTYPE html><html><head><title>Forbidden</title><link rel="stylesheet" href="../style.css"></head><body class="auth-body">';
    echo '<div class="auth-wrapper"><div class="auth-card"><h1 class="auth-logo">Forbidden Access</h1>';
    echo '<p>You are not allowed to view this page directly. Please sign up or log in first.</p>';
    echo '<a class="btn-primary" href="../index.php" style="display:inline-block;text-align:center;text-decoration:none;">Back to Login</a>';
    echo '</div></div></body></html>';
    exit;
}

$userId = $_SESSION['pending_user_id'];
$error  = '';
$resendMessage = '';

// ----- Handle POST actions (verify code / resend code) -----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'verify';

    if ($action === 'resend') {
        // Resend Cooldown Timer: enforce 1-minute cooldown using DB timestamp
        $stmt = $pdo->prepare('SELECT created_at FROM confirm_codes WHERE user_id = ?');
        $stmt->execute([$userId]);
        $row = $stmt->fetch();

        $canResend = true;
        if ($row) {
            $createdAt = strtotime($row['created_at']);
            if (time() - $createdAt < 60) {
                $canResend = false;
                $secondsLeft = 60 - (time() - $createdAt);
                $error = "Please wait {$secondsLeft} more second(s) before requesting a new code.";
            }
        }

        if ($canResend) {
            $newCode = (string) random_int(100000, 999999);
            $stmt = $pdo->prepare(
                'INSERT INTO confirm_codes (user_id, confirmation_code, created_at)
                 VALUES (?, ?, NOW())
                 ON DUPLICATE KEY UPDATE confirmation_code = ?, created_at = NOW()'
            );
            $stmt->execute([$userId, $newCode, $newCode]);
            $_SESSION['demo_code'] = $newCode;
            $resendMessage = 'A new code has been generated.';
        }
    } else {
        // ----- Validate Input Code -----
        $typedCode = trim($_POST['code'] ?? '');

        $stmt = $pdo->prepare('SELECT confirmation_code FROM confirm_codes WHERE user_id = ?');
        $stmt->execute([$userId]);
        $row = $stmt->fetch();

        if ($row && $typedCode !== '' && hash_equals($row['confirmation_code'], $typedCode)) {
            // Mark user verified
            $stmt = $pdo->prepare('UPDATE users SET confirm_status = 1 WHERE user_id = ?');
            $stmt->execute([$userId]);

            // ----- Clear Status Variables -----
            $stmt = $pdo->prepare('DELETE FROM confirm_codes WHERE user_id = ?');
            $stmt->execute([$userId]);

            unset($_SESSION['allow_confirm'], $_SESSION['pending_user_id'], $_SESSION['demo_code']);

            $_SESSION['login_success'] = 'Account verified successfully! You can now log in.';
            header('Location: ../index.php');
            exit;
        } else {
            $error = 'Incorrect verification code. Please try again.';
        }
    }
}

$demoCode = $_SESSION['demo_code'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify Account &mdash; ShopEase</title>
    <link rel="stylesheet" href="../style.css">
</head>
<body class="auth-body">

<div class="auth-wrapper">
    <div class="auth-card">
        <h1 class="auth-logo">Shop<span>Ease</span></h1>
        <h2 class="auth-subtitle">Verify Your Account</h2>

        <?php if ($demoCode !== ''): ?>
            <div class="flash flash-info">
                Simulated email &mdash; your verification code is: <strong><?php echo htmlspecialchars($demoCode); ?></strong>
            </div>
        <?php endif; ?>

        <?php if ($error !== ''): ?>
            <div class="flash flash-error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <?php if ($resendMessage !== ''): ?>
            <div class="flash flash-success"><?php echo htmlspecialchars($resendMessage); ?></div>
        <?php endif; ?>

        <form action="confirm.php" method="POST" class="auth-form">
            <input type="hidden" name="action" value="verify">
            <label for="code">Enter 6-digit code</label>
            <input type="text" id="code" name="code" maxlength="6" pattern="\d{6}" required>
            <button type="submit" class="btn-primary">Verify</button>
        </form>

        <form action="confirm.php" method="POST" id="resend-form" class="auth-form" style="margin-top:10px;">
            <input type="hidden" name="action" value="resend">
            <button type="submit" id="resend-btn" class="btn-secondary">Resend Code</button>
        </form>
    </div>
</div>

<script>
    // Client-side 60s cooldown UI on top of the server-side enforced check
    const resendBtn = document.getElementById('resend-btn');
    const resendForm = document.getElementById('resend-form');
    let cooldown = 0;

    function startCooldown(seconds) {
        cooldown = seconds;
        resendBtn.disabled = true;
        const tick = () => {
            if (cooldown <= 0) {
                resendBtn.disabled = false;
                resendBtn.textContent = 'Resend Code';
                return;
            }
            resendBtn.textContent = `Resend Code (${cooldown}s)`;
            cooldown--;
            setTimeout(tick, 1000);
        };
        tick();
    }

    resendForm.addEventListener('submit', function () {
        startCooldown(60);
    });
</script>

</body>
</html>
