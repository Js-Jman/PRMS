<!DOCTYPE html>
<html>
<head>
    <style>
        body {
            font-family: 'Segoe UI', sans-serif;
            background: linear-gradient(135deg, #ff4ecd, #8f5eff, #5ecbff);
            padding: 40px;
            color: white;
        }
        .card {
            background: rgba(255,255,255,0.1);
            backdrop-filter: blur(15px);
            padding: 40px;
            border-radius: 20px;
            text-align: center;
        }
        .btn {
            display: inline-block;
            padding: 15px 30px;
            margin-top: 20px;
            background: white;
            color: #6a00ff;
            font-weight: bold;
            border-radius: 50px;
            text-decoration: none;
        }
    </style>
</head>
<body>
    <div class="card">
        <h1>Welcome {{ $user->name }} ✨</h1>
        <p>Please verify your email to activate your account.</p>
        <a href="{{ $verificationUrl }}" class="btn">Verify Email</a>
    </div>
</body>
</html>