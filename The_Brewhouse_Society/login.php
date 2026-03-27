<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - The Brewhouse Society</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Georgia', serif;
            background-color: #F8F5F0;
            color: #1C1C1C;
        }
        
        .main-nav {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1.5rem 3rem;
            background-color: #1C1C1C;
            color: #C19A6B;
            border-bottom: 3px solid #C19A6B;
        }
        
        .logo {
            font-size: 1.5rem;
            font-weight: bold;
            letter-spacing: 2px;
            text-transform: uppercase;
            color: #C19A6B;
        }
        
        .main-nav ul {
            display: flex;
            list-style: none;
            gap: 2rem;
        }
        
        .main-nav a {
            color: #C19A6B;
            text-decoration: none;
            font-size: 0.9rem;
            letter-spacing: 1px;
            text-transform: uppercase;
        }
        
        .login-container {
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 80vh;
            padding: 2rem;
        }
        
        .login-form {
            background: white;
            padding: 3rem;
            border-radius: 8px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
            width: 100%;
            max-width: 400px;
            border: 1px solid #C19A6B;
        }
        
        .login-form h2 {
            text-align: center;
            color: #1C1C1C;
            margin-bottom: 2rem;
            font-weight: normal;
        }
        
        .form-group {
            margin-bottom: 1.5rem;
        }
        
        .form-group input {
            width: 100%;
            padding: 12px;
            border: 1px solid #C19A6B;
            background: #F8F5F0;
            color: #1C1C1C;
            font-size: 1rem;
        }
        
        .login-btn {
            width: 100%;
            padding: 12px;
            background: #1C1C1C;
            color: #C19A6B;
            border: none;
            font-size: 1rem;
            text-transform: uppercase;
            letter-spacing: 1px;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .login-btn:hover {
            background: #C19A6B;
            color: #1C1C1C;
        }
        
        .register-link {
            text-align: center;
            margin-top: 1.5rem;
            color: #666;
        }
        
        .message {
            padding: 10px;
            margin-top: 15px;
            border-radius: 4px;
            text-align: center;
        }
        
        .success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
    </style>
</head>
<body>
    <nav class="main-nav">
        <div class="logo">The Brewhouse Society</div>
        <ul>
            <li><a href="index.html">Home</a></li>
            <li><a href="shop.php">Shop</a></li>
            <li><a href="about.html">Our Story</a></li>
            <li><a href="contact.php">Contact</a></li>
            <li><a href="cart.php" class = "cart-link">Cart<span class ="cart-count">0</span></a></li>
            <li><a href="login.php" class="active">Login</a></li>
        </ul>
    </nav>

    <div class="login-container">
        <div class="login-form">
            <h2>Welcome Back!</h2>
            
            <?php
            //error reporting
            error_reporting(E_ALL);
            ini_set('display_errors', 1);
            
            // Check if form was submitted
            if ($_SERVER["REQUEST_METHOD"] == "POST") {
                echo "<div class='message'>";
                
                try {
                    // Database connection
                    $servername = "localhost";
                    $username = "root";
                    $password = "";
                    $dbname = "brewhouse_db";
                    
                    $conn = new mysqli($servername, $username, $password, $dbname);
                    
                    if ($conn->connect_error) {
                        throw new Exception("Database connection failed: " . $conn->connect_error);
                    }
                    
                    // Get form data
                    $email = trim($_POST['email']);
                    $password = $_POST['password'];
                    
                    // Basic validation
                    if (empty($email) || empty($password)) {
                        throw new Exception("Please fill in all fields.");
                    }
                    
                    // Check if user exists
                    $sql = "SELECT user_id, user_email, user_password, username FROM user WHERE user_email = ?";
                    $stmt = $conn->prepare($sql);
                    
                    if (!$stmt) {
                        throw new Exception("Prepare failed: " . $conn->error);
                    }
                    
                    $stmt->bind_param("s", $email);
                    $stmt->execute();
                    $result = $stmt->get_result();
                    
                    if ($result->num_rows === 1) {
                        $user = $result->fetch_assoc();
                        
                        // Verify password
                        if (password_verify($password, $user['user_password'])) {
                            // Start session
                            session_start();
                            $_SESSION['user_id'] = $user['user_id'];
                            $_SESSION['user_email'] = $user['user_email'];
                            $_SESSION['username'] = $user['username'];
                            $_SESSION['logged_in'] = true;
                            
                            echo "<div class='success'>Login successful! Redirecting...</div>";
                            echo "<script>setTimeout(function() { window.location.href = 'index.html'; }, 2000);</script>";
                        } else {
                            throw new Exception("Invalid email or password.");
                        }
                    } else {
                        throw new Exception("No account found with this email.");
                    }
                    
                    $stmt->close();
                    $conn->close();
                    
                } catch (Exception $e) {
                    echo "<div class='error'>" . $e->getMessage() . "</div>";
                }
                
                echo "</div>";
            }
            ?>
            
            <form method="POST" action="">
                <div class="form-group">
                    <input type="email" name="email" placeholder="Email" required 
                           value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                </div>
                <div class="form-group">
                    <input type="password" name="password" placeholder="Password" required>
                </div>
                <button type="submit" class="login-btn">Login</button>
            </form>
            
            <p class="register-link">Don't have an account? <a href="register.php">Register here</a></p>
        </div>
    </div>

    <script>
        // Simple JavaScript for better UX
        document.addEventListener('DOMContentLoaded', function() {
            const form = document.querySelector('form');
            const submitBtn = form.querySelector('.login-btn');
            
            form.addEventListener('submit', function() {
                // Show loading state
                submitBtn.textContent = 'Logging in...';
                submitBtn.disabled = true;
            });
        });
    </script>
</body>
</html>