<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - The Brewhouse Society</title>
    <link rel="stylesheet" href="style.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
</head>
<body>
    <nav class="main-nav">
        <div class="logo">
            <span>The Brewhouse Society</span>
        </div>
        <ul>
            <li><a href="index.html">Home</a></li>
            <li><a href="shop.php">Shop</a></li>
            <li><a href="about.html">Our Story</a></li>
            <li><a href="contact.php">Contact</a></li>
            <li><a href="cart.php" class="cart-link">Cart <span class="cart-count">0</span></a></li>
            <li><a href="login.php">Login</a></li>
        </ul>
    </nav>

    <div class="register-container">
        <div class="register-form">
            <h2>Join The Brewhouse Society</h2>
            
            <form id="registerForm" method="POST" action="">
                <div class="form-group">
                    <input type="text" id="username" name="username" placeholder="Username" required>
                </div>
                
                <div class="form-group">
                    <input type="email" id="email" name="user_email" placeholder="Email" required>
                </div>
                
                <div class="form-group">
                    <input type="password" id="password" name="user_password" placeholder="Password" required>
                </div>
                
                <div class="form-group">
                    <input type="tel" id="phone" name="phone" placeholder="Phone Number" required>
                </div>
                
                <div class="form-group">
                    <input type="text" id="country" name="country" placeholder="Country" required>
                </div>
                
                <div class="form-group">
                    <input type="text" id="address" name="address" placeholder="Address" required>
                </div>
                
                <div class="form-row">
                    <div class="form-group half">
                        <input type="text" id="city" name="city" placeholder="City" required>
                    </div>
                    <div class="form-group half">
                        <input type="text" id="postal_code" name="postal_code" placeholder="Postal Code" required>
                    </div>
                </div>
                
                <button type="submit" class="register-btn">Create Account</button>
            </form>
            
            <p class="login-link">Already have an account? <a href="login.php">Login here</a></p>
            
            <div id="formMessage"></div>
        </div>
    </div>

    <script>
    $(document).ready(function() {
        $('#registerForm').on('submit', function(e) {
            e.preventDefault();
            
            // Clear previous messages
            $('#formMessage').removeClass('success error').text('');
            
            // Basic validation
            var isValid = true;
            var errors = [];
            
            if (!$('#username').val()) {
                errors.push('Username is required');
                isValid = false;
            }
            
            if (!$('#email').val()) {
                errors.push('Email is required');
                isValid = false;
            } else if (!isValidEmail($('#email').val())) {
                errors.push('Please enter a valid email');
                isValid = false;
            }
            
            if (!$('#password').val()) {
                errors.push('Password is required');
                isValid = false;
            } else if ($('#password').val().length < 6) {
                errors.push('Password must be at least 6 characters');
                isValid = false;
            }
            
            if (!$('#phone').val()) {
                errors.push('Phone number is required');
                isValid = false;
            }
            
            if (!isValid) {
                $('#formMessage').addClass('error').html
                ('<strong>Please fix the following errors:</strong><br>' + errors.join('<br>'));
                return;
            }
            
            // Show loading state
            var submitBtn = $('.register-btn');
            var originalText = submitBtn.text();
            submitBtn.text('Creating Account...').prop('disabled', true);
            
            // Submit form normally (non-AJAX)
            this.submit();
        });
        
        function isValidEmail(email) {
            var emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            return emailRegex.test(email);
        }
    });
    </script>

    <?php
    if ($_SERVER["REQUEST_METHOD"] == "POST") {
        echo "<div style='margin-top: 20px; padding: 15px; border-radius: 4px;'>";
        echo "<h4>Processing Registration...</h4>";
        
        $servername = "localhost";
        $username_db = "root";
        $password_db = "";
        $dbname = "brewhouse_db";
        
        $conn = new mysqli($servername, $username_db, $password_db, $dbname);
        
        if ($conn->connect_error) {
            echo "<div style='color: red;'>Database error: " . $conn->connect_error . "</div>";
        } else {
            $username = $conn->real_escape_string($_POST['username']);
            $user_email = $conn->real_escape_string($_POST['user_email']);
            $user_password = password_hash($_POST['user_password'], PASSWORD_DEFAULT);
            $phone = $conn->real_escape_string($_POST['phone']);
            $country = $conn->real_escape_string($_POST['country']);
            $address = $conn->real_escape_string($_POST['address']);
            $city = $conn->real_escape_string($_POST['city']);
            $postal_code = $conn->real_escape_string($_POST['postal_code']);
            
            // Check if username or email already exists FIRST
            $check_sql = "SELECT user_id FROM user WHERE username = '$username' OR user_email = '$user_email'";
            $result = $conn->query($check_sql);
            
            if ($result->num_rows > 0) {
                echo "<div style='color: red;'>ERROR: Username or email already exists!</div>";
            } else {
                // Insert without specifying user_id (AUTO_INCREMENT will do it)
                $sql = "INSERT INTO user (username, user_email, user_password, phone, country, address, city, postal_code) 
                        VALUES ('$username', '$user_email', '$user_password', '$phone', '$country', '$address', '$city', '$postal_code')";
                
                if ($conn->query($sql) === TRUE) {
                    echo "<div style='color: green;'>SUCCESS! User registered in database.</div>";
                    echo "<div style='color: green;'>New user ID: " . $conn->insert_id . "</div>";
                    echo "<script>
                            setTimeout(function() {
                                window.location.href = 'login.php';
                            }, 3000);
                          </script>";
                } else {
                    echo "<div style='color: red;'>ERROR: " . $conn->error . "</div>";
                }
            }
            
            $conn->close();
        }
        echo "</div>";
    }
    ?>
</body>
</html>