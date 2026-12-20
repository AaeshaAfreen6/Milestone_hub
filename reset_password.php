<?php
include 'includes/db.php';
session_start();

$error = "";
$success = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    if (empty($email) || empty($password) || empty($confirm_password)) {
        $error = "Please fill in all fields.";
    } elseif ($password !== $confirm_password) {
        $error = "Passwords do not match.";
    } elseif (strlen($password) < 6) {
        $error = "Password must be at least 6 characters.";
    } else {

        // Check user
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user) {
            $error = "No account found with this email.";
        } else {

            // Hash new password
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);

            // Update password
            $stmt = $pdo->prepare(
                "UPDATE users SET password = ? WHERE id = ?"
            );

            $stmt->execute([
                $hashed_password,
                $user['id']
            ]);

            $success = "Password reset successfully!";
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Reset Password - Milestone Hub</title>

    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Segoe UI', Arial, sans-serif;
            background: linear-gradient(
                135deg,
                #1a3533,
                #316461,
                #47928e
            );

            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .card {
            background: white;
            width: 100%;
            max-width: 420px;
            padding: 35px 32px;
            border-radius: 16px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.2);
        }

        .logo {
            text-align: center;
            margin-bottom: 25px;
        }

        .logo-icon {
            width: 55px;
            height: 55px;
            margin: auto;
            margin-bottom: 12px;

            border-radius: 14px;

            background: linear-gradient(
                135deg,
                #47928e,
                #316461
            );

            display: flex;
            align-items: center;
            justify-content: center;

            color: white;
            font-size: 24px;
            font-weight: bold;
        }

        .logo h2 {
            color: #1a3533;
            font-size: 21px;
            margin-bottom: 5px;
        }

        .logo p {
            color: #888;
            font-size: 13px;
        }

        .field {
            margin-bottom: 18px;
        }

        label {
            display: block;
            margin-bottom: 7px;
            font-size: 13px;
            font-weight: 500;
            color: #444;
        }

        input {
            width: 100%;
            padding: 12px 14px;

            border: 1.5px solid #e5e5e5;
            border-radius: 10px;

            font-size: 14px;
            outline: none;
        }

        input:focus {
            border-color: #47928e;
        }

        .btn {
            width: 100%;
            padding: 12px;

            border: none;
            border-radius: 10px;

            background: linear-gradient(
                135deg,
                #47928e,
                #316461
            );

            color: white;
            font-size: 14px;
            font-weight: 500;

            cursor: pointer;
        }

        .btn:hover {
            opacity: 0.9;
        }

        .alert {
            padding: 11px 14px;
            border-radius: 9px;
            margin-bottom: 18px;

            font-size: 13px;
        }

        .error {
            background: #FEE2E2;
            color: #B91C1C;
        }

        .success {
            background: #e8f5f5;
            color: #316461;
        }

        .back {
            text-align: center;
            margin-top: 18px;
            font-size: 13px;
        }

        .back a {
            color: #47928e;
            text-decoration: none;
            font-weight: 500;
        }
    </style>
</head>

<body>

<div class="card">

    <div class="logo">

        <div class="logo-icon">
            M
        </div>

        <h2>Reset Password</h2>

        <p>Create a new password for your account</p>

    </div>


    <?php if ($error): ?>

        <div class="alert error">
            <?= htmlspecialchars($error) ?>
        </div>

    <?php endif; ?>


    <?php if ($success): ?>

        <div class="alert success">
            <?= htmlspecialchars($success) ?>
        </div>

        <div class="back">
            <a href="index.php">
                Go to Login
            </a>
        </div>

    <?php else: ?>


        <form method="POST">

            <div class="field">

                <label>Email Address</label>

                <input
                    type="email"
                    name="email"
                    placeholder="Enter your registered email"
                    required
                >

            </div>


            <div class="field">

                <label>New Password</label>

                <input
                    type="password"
                    name="password"
                    placeholder="Enter new password"
                    required
                >

            </div>


            <div class="field">

                <label>Confirm New Password</label>

                <input
                    type="password"
                    name="confirm_password"
                    placeholder="Re-enter new password"
                    required
                >

            </div>


            <button type="submit" class="btn">
                Reset Password
            </button>

        </form>


        <div class="back">

            Remember your password?
            <a href="index.php">Login here</a>

        </div>

    <?php endif; ?>

</div>

</body>
</html>