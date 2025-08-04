<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CBT Exam System - Adamawa State College of Education, Hong</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f5f5f5;
            margin: 0;
            padding: 0;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
        }
        .login-container {
            background-color: white;
            border-radius: 8px;
            box-shadow: 0 0 20px rgba(0, 0, 0, 0.1);
            padding: 30px;
            width: 400px;
            text-align: center;
        }
        .logo {
            margin-bottom: 20px;
        }
        .logo img {
            max-width: 150px;
        }
        h1 {
            color: #2c3e50;
            margin-bottom: 30px;
        }
        .login-option {
            margin-bottom: 20px;
        }
        .btn {
            display: inline-block;
            padding: 12px 24px;
            background-color: #3498db;
            color: white;
            text-decoration: none;
            border-radius: 4px;
            font-weight: bold;
            transition: background-color 0.3s;
            width: 100%;
            box-sizing: border-box;
            text-align: center;
        }
        .btn:hover {
            background-color: #2980b9;
        }
        .btn-admin {
            background-color: #2ecc71;
        }
        .btn-admin:hover {
            background-color: #27ae60;
        }
        .institution-name {
            margin-top: 30px;
            color: #7f8c8d;
            font-size: 14px;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="logo">
            <!-- Placeholder for institution logo -->
            <div style="width: 150px; height: 150px; background-color: #eee; margin: 0 auto;"></div>
        </div>
        <h1>CBT Exam System</h1>
        
        <div class="login-option">
            <a href="admin/login.php" class="btn btn-admin">Admin Login</a>
        </div>
        
        <div class="login-option">
            <a href="student/login.php" class="btn">Student Login</a>
        </div>
        
        <div class="institution-name">
            Adamawa State College of Education, Hong
        </div>
    </div>
</body>
</html>