<?php
session_start();

// Kalau sudah login, redirect ke dashboard
if (isset($_SESSION['role'])) {
    header("Location: ../index.php");
    exit;
}

include '../config/koneksi.php';

$error = '';

if (isset($_POST['login'])) {
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    if (empty($username) || empty($password)) {
        $error = 'Username dan password wajib diisi.';
    } else {
        // Cegah SQL Injection dengan prepared statement
        $stmt = mysqli_prepare($koneksi, "SELECT * FROM user WHERE username = ?");
        mysqli_stmt_bind_param($stmt, "s", $username);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $data   = mysqli_fetch_assoc($result);

        // Verifikasi password dengan password_verify (bcrypt)
        if ($data && password_verify($password, $data['password'])) {
            $_SESSION['id_user']  = $data['id_user'];
            $_SESSION['username'] = $data['username'];
            $_SESSION['role']     = $data['role'];
            header("Location: ../index.php");
            exit;
        } else {
            $error = 'Username atau password salah.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — Absensi Sekolah</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@300;400;500;600&family=Playfair+Display:wght@600&display=swap" rel="stylesheet">
    <style>
        :root {
            --p1: #6367FF;
            --p2: #8494FF;
            --p3: #C9BEFF;
            --p4: #FFDBFD;
            --white: #ffffff;
            --gray-50: #fafafa;
            --gray-100: #f4f4f6;
            --gray-400: #9b9bae;
            --gray-700: #3d3d52;
            --gray-900: #1a1a2e;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            min-height: 100vh;
            font-family: 'DM Sans', sans-serif;
            background: var(--gray-100);
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            position: relative;
        }

        /* — Animated background blobs — */
        .bg-blob {
            position: fixed;
            border-radius: 50%;
            filter: blur(80px);
            opacity: 0.45;
            animation: drift 10s ease-in-out infinite alternate;
            pointer-events: none;
        }
        .bg-blob-1 {
            width: 520px; height: 520px;
            background: var(--p3);
            top: -120px; left: -100px;
            animation-duration: 12s;
        }
        .bg-blob-2 {
            width: 400px; height: 400px;
            background: var(--p4);
            bottom: -80px; right: -80px;
            animation-duration: 9s;
            animation-delay: -4s;
        }
        .bg-blob-3 {
            width: 280px; height: 280px;
            background: var(--p2);
            top: 50%; right: 15%;
            opacity: 0.2;
            animation-duration: 14s;
            animation-delay: -7s;
        }
        @keyframes drift {
            from { transform: translate(0, 0) scale(1); }
            to   { transform: translate(30px, 20px) scale(1.05); }
        }

        /* — Card — */
        .card {
            position: relative;
            z-index: 10;
            width: 420px;
            background: rgba(255,255,255,0.75);
            backdrop-filter: blur(24px);
            -webkit-backdrop-filter: blur(24px);
            border: 1px solid rgba(255,255,255,0.9);
            border-radius: 24px;
            padding: 48px 44px 44px;
            box-shadow: 0 20px 60px rgba(99,103,255,0.12), 0 4px 16px rgba(0,0,0,0.06);
            animation: slideUp 0.55s cubic-bezier(.22,.68,0,1.2) both;
        }
        @keyframes slideUp {
            from { opacity: 0; transform: translateY(32px) scale(0.97); }
            to   { opacity: 1; transform: translateY(0) scale(1); }
        }

        /* — Logo badge — */
        .logo-badge {
            width: 52px; height: 52px;
            background: linear-gradient(135deg, var(--p1), var(--p2));
            border-radius: 14px;
            display: flex; align-items: center; justify-content: center;
            margin-bottom: 24px;
            box-shadow: 0 6px 20px rgba(99,103,255,0.35);
        }
        .logo-badge svg { width: 26px; height: 26px; color: white; }

        .card-title {
            font-family: 'Playfair Display', serif;
            font-size: 26px;
            color: var(--gray-900);
            margin-bottom: 6px;
        }
        .card-subtitle {
            font-size: 13.5px;
            color: var(--gray-400);
            margin-bottom: 32px;
            font-weight: 400;
        }

        /* — Error alert — */
        .alert-error {
            background: rgba(255,80,80,0.08);
            border: 1px solid rgba(255,80,80,0.25);
            color: #c0392b;
            padding: 11px 14px;
            border-radius: 10px;
            font-size: 13px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 8px;
            animation: shake 0.4s ease;
        }
        @keyframes shake {
            0%,100% { transform: translateX(0); }
            20%,60%  { transform: translateX(-6px); }
            40%,80%  { transform: translateX(6px); }
        }

        /* — Input groups — */
        .field { margin-bottom: 18px; }

        .field label {
            display: block;
            font-size: 12.5px;
            font-weight: 600;
            color: var(--gray-700);
            letter-spacing: 0.04em;
            text-transform: uppercase;
            margin-bottom: 7px;
        }

        .input-wrap {
            position: relative;
            display: flex;
            align-items: center;
        }

        .input-icon {
            position: absolute;
            left: 14px;
            width: 17px; height: 17px;
            color: var(--gray-400);
            pointer-events: none;
            transition: color 0.2s;
        }

        .field input {
            width: 100%;
            padding: 12px 14px 12px 42px;
            background: var(--gray-50);
            border: 1.5px solid #e4e4f0;
            border-radius: 11px;
            font-family: 'DM Sans', sans-serif;
            font-size: 14.5px;
            color: var(--gray-900);
            outline: none;
            transition: border-color 0.2s, box-shadow 0.2s, background 0.2s;
        }
        .field input::placeholder { color: var(--gray-400); }
        .field input:focus {
            border-color: var(--p1);
            background: var(--white);
            box-shadow: 0 0 0 4px rgba(99,103,255,0.1);
        }
        .field input:focus ~ .input-icon,
        .input-wrap:focus-within .input-icon { color: var(--p1); }

        /* toggle password eye */
        .eye-btn {
            position: absolute;
            right: 13px;
            background: none;
            border: none;
            cursor: pointer;
            color: var(--gray-400);
            display: flex;
            padding: 4px;
            transition: color 0.2s;
        }
        .eye-btn:hover { color: var(--p1); }
        .eye-btn svg { width: 17px; height: 17px; }

        /* — Submit button — */
        .btn-login {
            width: 100%;
            padding: 13px;
            background: linear-gradient(135deg, var(--p1) 0%, var(--p2) 100%);
            border: none;
            border-radius: 11px;
            color: var(--white);
            font-family: 'DM Sans', sans-serif;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            margin-top: 8px;
            position: relative;
            overflow: hidden;
            transition: transform 0.15s, box-shadow 0.2s;
            box-shadow: 0 6px 20px rgba(99,103,255,0.35);
        }
        .btn-login::after {
            content: '';
            position: absolute;
            inset: 0;
            background: rgba(255,255,255,0);
            transition: background 0.2s;
        }
        .btn-login:hover { transform: translateY(-1px); box-shadow: 0 10px 28px rgba(99,103,255,0.42); }
        .btn-login:hover::after { background: rgba(255,255,255,0.07); }
        .btn-login:active { transform: translateY(1px); box-shadow: 0 4px 14px rgba(99,103,255,0.3); }

        /* — Footer note — */
        .card-footer {
            text-align: center;
            margin-top: 24px;
            font-size: 12.5px;
            color: var(--gray-400);
        }
        .card-footer strong { color: var(--p1); }
    </style>
</head>
<body>

    <div class="bg-blob bg-blob-1"></div>
    <div class="bg-blob bg-blob-2"></div>
    <div class="bg-blob bg-blob-3"></div>

    <div class="card">

        <div class="logo-badge">
            <!-- Graduation cap icon -->
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none"
                 stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M22 10v6M2 10l10-5 10 5-10 5z"/>
                <path d="M6 12v5c3 3 9 3 12 0v-5"/>
            </svg>
        </div>

        <h1 class="card-title">Selamat Datang</h1>
        <p class="card-subtitle">Masuk ke Sistem Absensi Sekolah</p>

        <?php if ($error): ?>
        <div class="alert-error">
            <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24"
                 fill="none" stroke="currentColor" stroke-width="2">
                <circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/>
                <line x1="12" y1="16" x2="12.01" y2="16"/>
            </svg>
            <?= htmlspecialchars($error) ?>
        </div>
        <?php endif; ?>

        <form method="post" autocomplete="off">

            <div class="field">
                <label for="username">Username</label>
                <div class="input-wrap">
                    <input type="text" id="username" name="username"
                           placeholder="Masukkan username"
                           value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
                           required autofocus>
                    <svg class="input-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"
                         fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
                        <circle cx="12" cy="7" r="4"/>
                    </svg>
                </div>
            </div>

            <div class="field">
                <label for="password">Password</label>
                <div class="input-wrap">
                    <input type="password" id="password" name="password"
                           placeholder="Masukkan password" required>
                    <svg class="input-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"
                         fill="none" stroke="currentColor" stroke-width="2">
                        <rect x="3" y="11" width="18" height="11" rx="2" ry="2"/>
                        <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                    </svg>
                    <button type="button" class="eye-btn" onclick="togglePwd()" title="Tampilkan password">
                        <svg id="eye-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"
                             fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                            <circle cx="12" cy="12" r="3"/>
                        </svg>
                    </button>
                </div>
            </div>

            <button type="submit" name="login" class="btn-login">Masuk</button>
        </form>

        <div class="card-footer">
            Default login: <strong>admin</strong> / <strong>password</strong>
        </div>
    </div>

    <script>
        function togglePwd() {
            const inp = document.getElementById('password');
            const icon = document.getElementById('eye-icon');
            if (inp.type === 'password') {
                inp.type = 'text';
                icon.innerHTML = `
                    <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8
                             a18.45 18.45 0 0 1 5.06-5.94"/>
                    <path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8
                             a18.5 18.5 0 0 1-2.16 3.19"/>
                    <line x1="1" y1="1" x2="23" y2="23"/>`;
            } else {
                inp.type = 'password';
                icon.innerHTML = `
                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                    <circle cx="12" cy="12" r="3"/>`;
            }
        }
    </script>
</body>
</html>