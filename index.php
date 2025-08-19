<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Welcome to FreshCart</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        body {
            background-color: #eef1f2;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
        }
        .portal-container {
            text-align: center;
            background-color: #fff;
            padding: 50px;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        .portal-container h1 {
            font-size: 3rem;
            color: #2c3e50;
        }
        .portal-container p {
            font-size: 1.2rem;
            color: #555;
            margin-bottom: 40px;
        }
        .portal-links {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }
        .portal-link {
            display: block;
            padding: 20px;
            border-radius: 5px;
            text-decoration: none;
            color: #fff;
            font-weight: bold;
            font-size: 1.1rem;
            transition: transform 0.2s;
        }
        .portal-link:hover {
            transform: translateY(-5px);
            text-decoration: none;
        }
        .portal-link.customer { background-color: #3498db; }
        .portal-link.restaurant { background-color: #2ecc71; }
        .portal-link.delivery { background-color: #e67e22; }
        .portal-link.admin { background-color: #9b59b6; }
    </style>
</head>
<body>

    <div class="portal-container">
        <h1>Welcome to FreshCart</h1>
        <p>Your one-stop shop for fresh, local goods.</p>
        <div class="portal-links">
            <a href="user/login.php" class="portal-link customer">
                Customer Shopping
            </a>
            <a href="restaurant/login.php" class="portal-link restaurant">
                Restaurant Portal
            </a>
            <a href="delivery/login.php" class="portal-link delivery">
                Delivery Team Login
            </a>
            <a href="admin/login.php" class="portal-link admin">
                Admin Panel
            </a>
        </div>
    </div>

</body>
</html>
