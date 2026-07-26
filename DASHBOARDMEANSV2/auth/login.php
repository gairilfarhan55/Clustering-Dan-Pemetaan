<?php
session_start();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | Sistem Analisis Data Kesehatan & Stunting</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        html,
        body {
            width: 100%;
            min-height: 100%;
        }

        body {
            font-family: 'Segoe UI', 'Roboto', system-ui, sans-serif;
            background: #f5f5f5;
            color: #1a1a1a;
            font-size: 14px;
            line-height: 1.5;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            overflow-x: hidden;
            -webkit-font-smoothing: antialiased;
        }

        .login-page {
            width: 100%;
            max-width: 430px;
        }

        .login-card {
            width: 100%;
            background: #ffffff;
            border: 1px solid #e8e8e8;
            border-radius: 16px;
            box-shadow: 0 8px 24px rgba(0,0,0,0.08);
            overflow: hidden;
            animation: fadeUp 0.35s ease-out;
        }

        @keyframes fadeUp {
            from {
                opacity: 0;
                transform: translateY(12px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .login-header {
            background: #1a1a1a;
            padding: 28px 24px;
            color: #ffffff;
            text-align: center;
        }

        .logo-icon {
            width: 64px;
            height: 64px;
            margin: 0 auto 14px;
            border-radius: 14px;
            background: #ffffff;
            color: #1a1a1a;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 28px;
        }

        .login-header h2 {
            font-size: 21px;
            font-weight: 800;
            line-height: 1.25;
            margin: 0 0 5px;
        }

        .login-header p {
            font-size: 13px;
            color: rgba(255,255,255,0.78);
            margin: 0;
        }

        .login-body {
            padding: 24px;
        }

        .alert-message {
            width: 100%;
            padding: 10px 12px;
            border-radius: 10px;
            margin-bottom: 14px;
            font-size: 13px;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .error-message {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .success-message {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .input-group {
            margin-bottom: 14px;
        }

        .input-group label {
            display: block;
            font-size: 12px;
            font-weight: 700;
            color: #333333;
            margin-bottom: 6px;
        }

        .input-wrapper {
            position: relative;
            display: flex;
            align-items: center;
        }

        .input-icon {
            position: absolute;
            left: 12px;
            color: #777777;
            font-size: 14px;
            z-index: 2;
        }

        .input-wrapper input {
            width: 100%;
            height: 40px;
            padding: 0 42px 0 38px;
            border: 1px solid #d9d9d9;
            border-radius: 8px;
            background: #ffffff;
            color: #1a1a1a;
            font-size: 13px;
            outline: none;
            transition: all 0.2s ease;
        }

        .input-wrapper input:focus {
            border-color: #1a1a1a;
            box-shadow: 0 0 0 2px rgba(0,0,0,0.05);
        }

        .toggle-pw {
            position: absolute;
            right: 12px;
            width: 28px;
            height: 28px;
            border: none;
            background: transparent;
            color: #777777;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 6px;
            transition: all 0.2s ease;
        }

        .toggle-pw:hover {
            background: #f0f0f0;
            color: #1a1a1a;
        }

        .login-btn {
            width: 100%;
            height: 40px;
            border: none;
            border-radius: 8px;
            background: #1a1a1a;
            color: #ffffff;
            font-size: 13px;
            font-weight: 800;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            margin-top: 8px;
            transition: all 0.2s ease;
        }

        .login-btn:hover {
            background: #333333;
            transform: translateY(-1px);
            box-shadow: 0 6px 16px rgba(0,0,0,0.12);
        }

        .login-footer-note {
            margin-top: 16px;
            padding-top: 14px;
            border-top: 1px solid #eeeeee;
            text-align: center;
            font-size: 12px;
            color: #777777;
        }

        @media (max-width: 480px) {
            body {
                padding: 14px;
            }

            .login-header {
                padding: 24px 18px;
            }

            .login-body {
                padding: 20px;
            }

            .logo-icon {
                width: 56px;
                height: 56px;
                font-size: 24px;
            }

            .login-header h2 {
                font-size: 19px;
            }
        }
    </style>
</head>
<body>

<div class="login-page">
    <div class="login-card">
        <div class="login-header">
            <div class="logo-icon">
                <i class="fas fa-chart-line"></i>
            </div>
            <h2>Sistem Analisis Data</h2>
            <p>K-Means & Pemetaan</p>
        </div>

        <div class="login-body">
            <?php if (isset($_SESSION['login_error']) && !empty($_SESSION['login_error'])): ?>
                <div class="alert-message error-message">
                    <i class="fas fa-circle-exclamation"></i>
                    <span><?= htmlspecialchars($_SESSION['login_error']); ?></span>
                </div>
                <?php unset($_SESSION['login_error']); ?>
            <?php endif; ?>

            <?php if (isset($_GET['logout']) && $_GET['logout'] == 'success'): ?>
                <div class="alert-message success-message">
                    <i class="fas fa-check-circle"></i>
                    <span>Anda telah berhasil logout.</span>
                </div>
            <?php endif; ?>

            <form method="POST" action="proses_login.php">
                <div class="input-group">
                    <label>Username</label>
                    <div class="input-wrapper">
                        <i class="fas fa-user input-icon"></i>
                        <input type="text" name="username" placeholder="Masukkan username" autocomplete="username" required>
                    </div>
                </div>

                <div class="input-group">
                    <label>Password</label>
                    <div class="input-wrapper">
                        <i class="fas fa-lock input-icon"></i>
                        <input type="password" name="password" id="passwordField" placeholder="Masukkan password" autocomplete="current-password" required>
                        <button type="button" class="toggle-pw" id="togglePasswordBtn" aria-label="Tampilkan atau sembunyikan password">
                            <i class="far fa-eye-slash" id="eyeIcon"></i>
                        </button>
                    </div>
                </div>

                <button type="submit" class="login-btn">
                    <i class="fas fa-arrow-right-to-bracket"></i>
                    <span>Masuk Dashboard</span>
                </button>
            </form>

            <div class="login-footer-note">
                Sistem Analisis Data Kesehatan Desa
            </div>
        </div>
    </div>
</div>

<script>
const toggleBtn = document.getElementById('togglePasswordBtn');
const passwordInput = document.getElementById('passwordField');
const eyeIcon = document.getElementById('eyeIcon');

if (toggleBtn && passwordInput && eyeIcon) {
    toggleBtn.addEventListener('click', function () {
        const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
        passwordInput.setAttribute('type', type);

        if (type === 'text') {
            eyeIcon.classList.remove('fa-eye-slash');
            eyeIcon.classList.add('fa-eye');
        } else {
            eyeIcon.classList.remove('fa-eye');
            eyeIcon.classList.add('fa-eye-slash');
        }
    });
}
</script>

</body>
</html>
