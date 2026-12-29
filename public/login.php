<?php 
session_start(); 
require_once __DIR__ . "/../src/config/db.php";

if( isset($_POST['login'])  ) {
    $userCode = trim((string)($_POST['user_code'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    if ($userCode === '' || $password === '') {
        $error = "User Code and Password are required.";
    } else {
        $sql = "SELECT * FROM users WHERE LOWER(TRIM(user_code)) = LOWER(?) LIMIT 1";
        $stmt = $conn->prepare($sql);

        if ($stmt === false) {
            $error = "Database error: " . $conn->error();
        } else {
            $stmt->bind_param("s", $userCode);
            if ($stmt->execute()) {
                $result = $stmt->get_result();

                if ($result->num_rows === 1) {
                    $user = $result->fetch_assoc();
                    $storedHash = (string)($user['password'] ?? '');
                    $isPasswordValid = password_verify($password, $storedHash);

                    // Safe transparent migration for legacy 32-char MD5 hashes
                    if (!$isPasswordValid && strlen($storedHash) === 32 && ctype_xdigit($storedHash) && hash_equals(strtolower($storedHash), md5($password))) {
                        $isPasswordValid = true;
                        $newHash = password_hash($password, PASSWORD_DEFAULT);
                        $updPw = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
                        if ($updPw) {
                            $uid = (int)$user['id'];
                            $updPw->bind_param("si", $newHash, $uid);
                            $updPw->execute();
                            $user['password'] = $newHash;
                        }
                    }

                    if ($isPasswordValid) {
                        $userStatus = strtolower(trim((string)($user['status'] ?? '')));
                        $isExplicitlyDisabled = in_array($userStatus, ['0', 'disabled', 'inactive'], true);
                        if (!$isExplicitlyDisabled) {
                            $_SESSION['user'] = $user;
                            header("Location: index.php");
                            exit;
                        }
                        $error = "This account is disabled. Contact an administrator.";
                    } else {
                        $error = "Invalid User Code or password.";
                    }
                } else {
                    $error = "Invalid User Code or password.";
                }
            } else {
                $error = "Database error: " . $conn->error();
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Om Sai Fabrication</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            background: linear-gradient(135deg, #185A9E 0%, #ED812F 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            position: relative;
            overflow: hidden;
        }

        body::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            width: 150%;
            height: 150%;
            background: radial-gradient(circle, rgba(24, 90, 158, 0.3) 0%, transparent 50%);
            animation: pulse 8s ease-in-out infinite;
        }

        @keyframes pulse {
            0%, 100% { opacity: 0.5; transform: translate(-50%, -50%) scale(1); }
            50% { opacity: 0.8; transform: translate(-50%, -50%) scale(1.1); }
        }

        .login-container {
            background: white;
            border-radius: 24px;
            box-shadow: 0 25px 80px rgba(0, 0, 0, 0.35), 0 10px 30px rgba(0, 0, 0, 0.2);
            display: flex;
            max-width: 1100px;
            width: 100%;
            min-height: 650px;
            overflow: hidden;
            animation: slideUp 0.8s ease-out;
            position: relative;
            z-index: 10;
        }

        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(40px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .login-left {
            flex: 1;
            background: linear-gradient(135deg, rgba(24, 90, 158, 0.85) 0%, rgba(237, 129, 47, 0.85) 100%);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            padding: 60px 50px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            text-align: center;
            color: white;
            position: relative;
            overflow: hidden;
            border-right: 1px solid rgba(255, 255, 255, 0.2);
        }

        .login-left::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-image: 
                linear-gradient(rgba(255, 255, 255, 0.05) 1px, transparent 1px),
                linear-gradient(90deg, rgba(255, 255, 255, 0.05) 1px, transparent 1px);
            background-size: 40px 40px;
            animation: gridMove 20s linear infinite;
        }

        @keyframes gridMove {
            0% { transform: translate(0, 0); }
            100% { transform: translate(40px, 40px); }
        }

        .login-left::after {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 70%);
            animation: rotate 25s linear infinite;
        }

        @keyframes rotate {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }

        .geometric-shapes {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            overflow: hidden;
            z-index: 1;
        }

        .shape {
            position: absolute;
            border: 2px solid rgba(255, 255, 255, 0.15);
        }

        .shape-1 {
            width: 100px;
            height: 100px;
            top: 10%;
            left: 10%;
            border-radius: 8px;
            animation-delay: 0s;
        }

        .shape-2 {
            width: 60px;
            height: 60px;
            top: 60%;
            right: 15%;
            border-radius: 50%;
            animation-delay: 2s;
        }

        .shape-3 {
            width: 80px;
            height: 80px;
            bottom: 20%;
            left: 20%;
            transform: rotate(45deg);
            animation-delay: 4s;
        }

        .shape-4 {
            width: 40px;
            height: 40px;
            top: 30%;
            right: 25%;
            border-radius: 50%;
            animation-delay: 6s;
        }

        @keyframes floatShape {
            0%, 100% { transform: translateY(0) rotate(0deg); opacity: 0.3; }
            50% { transform: translateY(-20px) rotate(180deg); opacity: 0.6; }
        }

        .logo-container {
            position: relative;
            z-index: 2;
            margin-bottom: 30px;
        }

        .logo-container img {
            width: 140px;
            height: auto;
            border-radius: 16px;
            box-shadow: 0 12px 32px rgba(0, 0, 0, 0.3);
            transition: all 0.4s ease;
        }

        .logo-container:hover img {
            box-shadow: 0 16px 40px rgba(24, 90, 158, 0.5);
            transform: scale(1.05);
        }

        .login-left h1 {
            font-size: 36px;
            font-weight: 700;
            margin-bottom: 16px;
            position: relative;
            z-index: 2;
            text-shadow: 0 2px 10px rgba(0, 0, 0, 0.2);
            animation: fadeInUp 1s ease-out 0.3s both;
        }

        .login-left p {
            font-size: 16px;
            opacity: 0.95;
            line-height: 1.7;
            position: relative;
            z-index: 2;
            animation: fadeInUp 1s ease-out 0.5s both;
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .login-right {
            flex: 1;
            padding: 70px 60px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            background: rgba(255, 255, 255, 0.98);
        }

        .login-right h2 {
            font-size: 32px;
            font-weight: 700;
            color: #1a1a2e;
            margin-bottom: 8px;
            animation: fadeInUp 1s ease-out 0.7s both;
        }

        .login-right p {
            color: #6b7280;
            font-size: 15px;
            margin-bottom: 40px;
            animation: fadeInUp 1s ease-out 0.9s both;
        }

        .form-group {
            margin-bottom: 28px;
            animation: fadeInUp 1s ease-out 1.1s both;
        }

        .form-group:nth-child(2) {
            animation-delay: 1.3s;
        }

        .form-group label {
            display: block;
            font-size: 14px;
            font-weight: 600;
            color: #374151;
            margin-bottom: 10px;
            letter-spacing: 0.5px;
        }

        .input-wrapper {
            position: relative;
        }

        .input-wrapper svg {
            position: absolute;
            left: 16px;
            top: 50%;
            transform: translateY(-50%);
            width: 20px;
            height: 20px;
            color: #9ca3af;
            transition: all 0.3s ease;
            z-index: 2;
        }

        .form-group input {
            width: 100%;
            padding: 16px 16px 16px 48px;
            border: 2px solid #e5e7eb;
            border-radius: 14px;
            font-size: 15px;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            outline: none;
            background: #f9fafb;
        }

        .form-group input:focus {
            border-color: #185A9E;
            background: white;
            box-shadow: 0 0 0 4px rgba(24, 90, 158, 0.1), 0 4px 20px rgba(24, 90, 158, 0.15);
            transform: translateY(-2px);
        }

        .form-group input:focus + svg {
            color: #185A9E;
            transform: translateY(-50%) scale(1.1);
        }

        .form-group input::placeholder {
            color: #9ca3af;
        }

        .login-btn {
            width: 100%;
            padding: 16px;
            background: linear-gradient(135deg, #185A9E 0%, #ED812F 100%);
            color: white;
            border: none;
            border-radius: 14px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            margin-top: 10px;
            position: relative;
            overflow: hidden;
            animation: fadeInUp 1s ease-out 1.5s both;
        }

        .login-btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
            transition: left 0.5s ease;
        }

        .login-btn:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 32px rgba(24, 90, 158, 0.4), 0 8px 24px rgba(237, 129, 47, 0.3);
        }

        .login-btn:hover::before {
            left: 100%;
        }

        .login-btn:active {
            transform: translateY(-2px);
        }

        .error-message {
            background: linear-gradient(135deg, #fee2e2 0%, #fecaca 100%);
            color: #991b1b;
            padding: 14px 18px;
            border-radius: 12px;
            font-size: 14px;
            margin-bottom: 28px;
            border-left: 4px solid #dc2626;
            animation: shake 0.5s ease-out;
        }

        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-10px); }
            75% { transform: translateX(10px); }
        }

        @media (max-width: 768px) {
            .login-container {
                flex-direction: column;
                min-height: auto;
                animation: slideUp 0.8s ease-out;
            }

            .login-left {
                padding: 50px 30px;
                min-height: 300px;
            }

            .login-right {
                padding: 50px 30px;
            }

            .login-left h1 {
                font-size: 28px;
            }

            .login-right h2 {
                font-size: 26px;
            }

            .logo-container img {
                width: 100px;
            }
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-left">
            <div class="geometric-shapes">
                <div class="shape shape-1"></div>
                <div class="shape shape-2"></div>
                <div class="shape shape-3"></div>
                <div class="shape shape-4"></div>
            </div>
            <div class="logo-container">
                <img src="assets/img/OM SAI LOGO.jpeg" alt="Om Sai Fabrication Logo">
            </div>
            <h1>Om Sai Fabrication</h1>
            <p>Premium Steel & Hardware Management System<br>Streamline your fabrication business with our comprehensive ERP solution</p>
        </div>
        <div class="login-right">
            <h2>Welcome Back</h2>
            <p>Sign in to your account to continue</p>
            
            <?php if (!empty($error)): ?>
                <div class="error-message">
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>
            
            <form action="login.php" method="POST">
                <div class="form-group">
                    <label for="user_code">User Code</label>
                    <div class="input-wrapper">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                        </svg>
                        <input 
                            type="text" 
                            id="user_code" 
                            name="user_code" 
                            placeholder="Enter your User Code (e.g. adm, RAH001)" 
                            required 
                            autocomplete="username"
                            style="text-transform: uppercase;"
                        >
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="password">Password</label>
                    <div class="input-wrapper">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                        </svg>
                        <input 
                            type="password" 
                            id="password" 
                            name="password" 
                            placeholder="Enter your password" 
                            required 
                            autocomplete="current-password"
                        >
                    </div>
                </div>
                
                <button type="submit" name="login" class="login-btn">
                    Sign In
                </button>
            </form>
        </div>
    </div>
</body>
</html>