<?php
include 'includes/db.php';
session_start();

$error   = "";
$success = "";

if($_SERVER['REQUEST_METHOD'] == 'POST'){
    $email = trim($_POST['email']);

    // Check if email exists
    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if(!$user){
        $error = "No account found with this email address.";
    } else {
        // Generate token
        $token   = bin2hex(random_bytes(32));
        $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));

        // Save token to database
        $stmt = $pdo->prepare("UPDATE users SET reset_token = ?, reset_expires = ? WHERE email = ?");
        $stmt->execute([$token, $expires, $email]);

        // Create reset link
        $reset_link = "http://localhost:8080/Milestone_hub/reset_password.php?token=" . $token;

        // Send email using PHP mail()
        $to      = $email;
        $subject = "Milestone Hub - Password Reset Request";
        $message = "
Hello " . $user['name'] . ",

You requested a password reset for your Milestone Hub account.

Click the link below to reset your password:
" . $reset_link . "

This link will expire in 1 hour.

If you did not request this, please ignore this email.

Regards,
Milestone Hub Team
        ";

        $headers = "From: noreply@milestonehub.com\r\n";
        $headers .= "Reply-To: noreply@milestonehub.com\r\n";

        $mail_sent = @mail($to, $subject, $message, $headers);

        // Always show the link on localhost for testing
$success = "Reset link generated! <a href='" . $reset_link . "' style='color:#316461;font-weight:600'>Click here to reset your password</a>";
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Forgot Password - Milestone Hub</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            font-family: 'Segoe UI', Arial, sans-serif;
            background: linear-gradient(135deg, #1a3533 0%, #316461 50%, #47928e 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .card {
            background: #fff;
            border-radius: 16px;
            padding: 36px 32px;
            width: 100%;
            max-width: 420px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.2);
        }

        .logo {
            text-align: center;
            margin-bottom: 24px;
        }

        .logo-icon {
            width: 56px; height: 56px;
            border-radius: 14px;
            background: linear-gradient(135deg, #47928e, #316461);
            display: flex; align-items: center; justify-content: center;
            margin: 0 auto 12px;
            font-size: 24px; color: #fff; font-weight: 700;
        }

        .logo h2 { font-size: 20px; font-weight: 600; color: #1a3533; margin-bottom: 4px; }
        .logo p  { font-size: 13px; color: #888; }

        .divider { height: 1px; background: #f0eeee; margin: 20px 0; }

        .info-box {
            background: #e8f5f5;
            border-radius: 10px;
            padding: 14px 16px;
            margin-bottom: 20px;
            font-size: 13px;
            color: #316461;
            line-height: 1.6;
        }

        .field { margin-bottom: 18px; }

        .field label {
            display: block;
            font-size: 13px;
            font-weight: 500;
            color: #444;
            margin-bottom: 7px;
        }

        .input-wrap { position: relative; display: flex; align-items: center; }

        .input-wrap input {
            width: 100%;
            padding: 11px 14px 11px 40px;
            border: 1.5px solid #e8e8e8;
            border-radius: 10px;
            font-size: 14px;
            color: #1a1a2e;
            background: #fafafa;
            outline: none;
            font-family: inherit;
        }

        .input-wrap input:focus { border-color: #47928e; background: #fff; }

        .input-icon {
            position: absolute;
            left: 13px;
            font-size: 15px;
            color: #aaa;
        }

        .btn-submit {
            width: 100%;
            padding: 12px;
            background: linear-gradient(135deg, #47928e, #316461);
            border: none;
            border-radius: 10px;
            color: #fff;
            font-size: 14px;
            font-weight: 500;
            cursor: pointer;
            font-family: inherit;
        }

        .btn-submit:hover { opacity: 0.9; }

        .back-link {
            text-align: center;
            margin-top: 18px;
            font-size: 13px;
            color: #888;
        }

        .back-link a { color: #47928e; text-decoration: none; font-weight: 500; }

        .alert {
            padding: 11px 14px;
            border-radius: 9px;
            font-size: 13px;
            margin-bottom: 16px;
            line-height: 1.6;
        }

        .alert-error   { background: #FEE2E2; color: #B91C1C; }
        .alert-success { background: #e8f5f5; color: #316461; }

        .home-btn {
            position: fixed;
            top: 16px; right: 24px;
            display: flex; align-items: center; gap: 8px;
            text-decoration: none;
            background: rgba(255,255,255,0.15);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255,255,255,0.25);
            padding: 8px 16px;
            border-radius: 20px;
        }

        .home-btn-icon {
            width: 26px; height: 26px;
            border-radius: 7px;
            background: linear-gradient(135deg, #47928e, #316461);
            display: flex; align-items: center; justify-content: center;
            color: #fff; font-size: 13px; font-weight: 700;
        }

        .home-btn-text { font-size: 13px; font-weight: 500; color: #fff; }
    </style>
</head>
<body>

<a href="landing.php" class="home-btn">
    <div class="home-btn-icon">M</div>
    <div class="home-btn-text">Milestone Hub</div>
</a>

<div class="card">
    <div class="logo">
        <div class="logo-icon">M</div>
        <h2>Forgot Password</h2>
        <p>Enter your email to receive a reset link</p>
    </div>

    <div class="divider"></div>

    <?php if($error): ?>
        <div class="alert alert-error"><?= $error ?></div>
    <?php endif; ?>

    <?php if($success): ?>
        <div class="alert alert-success"><?= $success ?></div>
    <?php endif; ?>

    <?php if(empty($success)): ?>
        <div class="info-box">
            Enter your registered email address and we will send you a link to reset your password.
        </div>

        <form method="POST">
            <div class="field">
                <label>Email Address</label>
                <div class="input-wrap">
                    <span class="input-icon">✉</span>
                    <input type="email" name="email"
                           placeholder="Enter your email address"
                           value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                           required/>
                </div>
            </div>
            <button type="submit" class="btn-submit">Send Reset Link</button>
        </form>
    <?php endif; ?>

    <div class="back-link">
        Remember your password? <a href="index.php">Login here</a>
    </div>
</div>

</body>
</html>