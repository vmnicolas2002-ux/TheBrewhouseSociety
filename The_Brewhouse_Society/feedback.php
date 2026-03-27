<?php
// feedback.php
session_start();
require 'config.php';

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $email = $conn->real_escape_string(trim($_POST['email'] ?? ''));
        $feedback = $conn->real_escape_string(trim($_POST['feedback']));
        $rating = intval($_POST['rating'] ?? 0);

        // Validate required fields
        if (empty($feedback) || $rating === 0) {
            throw new Exception("Please provide both rating and feedback.");
        }

        // Check if table exists, if not create it
        $table_check = $conn->query("SHOW TABLES LIKE 'feedback'");
        if ($table_check->num_rows == 0) {
            // Create feedback table
            $create_table = "CREATE TABLE feedback (
                feedback_id INT AUTO_INCREMENT PRIMARY KEY,
                customer_email VARCHAR(255),
                rating INT NOT NULL,
                feedback_text TEXT NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            )";
            
            if (!$conn->query($create_table)) {
                throw new Exception("Error creating table: " . $conn->error);
            }
        }

        // Insert feedback
        $stmt = $conn->prepare("INSERT INTO feedback (customer_email, rating, feedback_text) VALUES (?, ?, ?)");
        $stmt->bind_param("sis", $email, $rating, $feedback);
        
        if ($stmt->execute()) {
            $message = "success:Thank you for your valuable feedback! We appreciate you helping us improve.";
        } else {
            throw new Exception("Error saving feedback: " . $stmt->error);
        }
        
        $stmt->close();
        
    } catch (Exception $e) {
        $message = "error:" . $e->getMessage();
    }
}

// Show simple confirmation page
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Feedback Submitted - The Brewhouse Society</title>
    <link rel="stylesheet" href="style.css">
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
            <li><a href="cart.php" class="cart-link">Cart<span class="cart-count">0</span></a></li>
            <li><a href="login.php">Login</a></li>
        </ul>
    </nav>

    <div class="checkout-container">
        <?php if (strpos($message, 'success:') === 0): ?>
            <div class="message success">
                <strong>Thank You! 🙏</strong>
                <p><?php echo htmlspecialchars(substr($message, 8)); ?></p>
                <div style="margin-top: 1.5rem;">
                    <a href="shop.php" class="cta-button">Continue Shopping</a>
                    <a href="index.html" class="cta-button" style="background: #666; margin-left: 10px;">Return Home</a>
                </div>
            </div>
        <?php elseif (strpos($message, 'error:') === 0): ?>
            <div class="message error">
                <strong>Oops!</strong>
                <p><?php echo htmlspecialchars(substr($message, 6)); ?></p>
                <div style="margin-top: 1.5rem;">
                    <a href="checkout.php" class="cta-button">Try Again</a>
                    <a href="index.html" class="cta-button" style="background: #666; margin-left: 10px;">Return Home</a>
                </div>
            </div>
        <?php else: ?>
            <div class="message error">
                <strong>Invalid Request</strong>
                <p>Please submit feedback from the checkout page.</p>
                <div style="margin-top: 1.5rem;">
                    <a href="shop.php" class="cta-button">Go Shopping</a>
                    <a href="index.html" class="cta-button" style="background: #666; margin-left: 10px;">Return Home</a>
                </div>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>