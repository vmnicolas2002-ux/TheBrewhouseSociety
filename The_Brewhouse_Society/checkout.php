<?php
// Start session after some HTML output with output buffering
ob_start();
session_start();
require 'config.php';

// Check if user is logged in
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header("Location: login.php");
    exit();
}

// Initialize variables
$error = '';
$success = '';
$cart_items = [];
$total_amount = 0;
$shipping_cost = 50; // MUR 50 shipping

// Handle cart data sent from cart.php
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cart_data'])) {
    $cart_data = json_decode($_POST['cart_data'], true);
    if (is_array($cart_data)) {
        $_SESSION['checkout_cart'] = $cart_data;
        $cart_items = $cart_data;
    }
}

// Get cart data from session (if already set)
if (isset($_SESSION['checkout_cart'])) {
    $cart_items = $_SESSION['checkout_cart'];
}

// If no cart data in session, redirect to cart
if (empty($cart_items)) {
    // Try to get from localStorage via JavaScript
    echo "<script>
            const cart = JSON.parse(localStorage.getItem('brewhouse_cart')) || [];
            if (cart.length > 0) {
                // Send cart data to server
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = 'checkout.php';
                
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'cart_data';
                input.value = JSON.stringify(cart);
                
                form.appendChild(input);
                document.body.appendChild(form);
                form.submit();
            } else {
                // No items in cart, redirect to cart page
                window.location.href = 'cart.php';
            }
          </script>";
    exit();
}

// Process checkout form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['checkout_submit'])) {
    try {
        $conn->begin_transaction();

        // Get form data
        $customer_name = $conn->real_escape_string(trim($_POST['customer_name']));
        $customer_email = $conn->real_escape_string(trim($_POST['customer_email']));
        $customer_phone = $conn->real_escape_string(trim($_POST['customer_phone']));
        $customer_address = $conn->real_escape_string(trim($_POST['customer_address']));
        $payment_method = $conn->real_escape_string(trim($_POST['payment_method']));
        
        // Validate required fields
        if (empty($customer_name) || empty($customer_email) || empty($customer_phone) || empty($customer_address)) {
            throw new Exception("Please fill in all required fields.");
        }

        if (!filter_var($customer_email, FILTER_VALIDATE_EMAIL)) {
            throw new Exception("Please enter a valid email address.");
        }

        // Calculate total amount
        $subtotal = 0;
        foreach ($cart_items as $item) {
            $subtotal += $item['price'] * $item['quantity'];
        }
        $total_amount = $subtotal + $shipping_cost;

        // Insert into orders table
        $order_sql = "INSERT INTO orders (customer_name, customer_email, customer_phone, customer_address, payment_method, total_amount) 
                     VALUES (?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($order_sql);
        
        if (!$stmt) {
            throw new Exception("Prepare failed: " . $conn->error);
        }
        
        $stmt->bind_param("sssssd", $customer_name, $customer_email, $customer_phone, $customer_address, $payment_method, $total_amount);
        
        if (!$stmt->execute()) {
            throw new Exception("Error creating order: " . $stmt->error);
        }
        
        $order_id = $conn->insert_id;
        $stmt->close();

        $conn->query("UPDATE orders SET status = 'confirmed' WHERE order_id = $order_id");

        // Insert into order_items table
        $item_sql = "INSERT INTO order_items (order_id, product_id, product_name, quantity, price) 
                    VALUES (?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($item_sql);
        
        if (!$stmt) {
            throw new Exception("Prepare failed for order items: " . $conn->error);
        }

        foreach ($cart_items as $item) {
            $stmt->bind_param("issid", $order_id, $item['id'], $item['name'], $item['quantity'], $item['price']);
            if (!$stmt->execute()) {
                throw new Exception("Error adding order item: " . $stmt->error);
            }
        }
        $stmt->close();

        $conn->commit();
        
        // Clear cart and session
        unset($_SESSION['checkout_cart']);
        
        // Also clear localStorage cart
        echo "<script>localStorage.removeItem('brewhouse_cart');</script>";
        
        $success = "Order placed successfully! Order ID: #" . $order_id . ". Thank you for your purchase!";
        
    } catch (Exception $e) {
        $conn->rollback();
        $error = "Order failed: " . $e->getMessage();
    }
}

// Calculate display totals
$subtotal = 0;
foreach ($cart_items as $item) {
    $subtotal += $item['price'] * $item['quantity'];
}
$total_amount = $subtotal + $shipping_cost;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - The Brewhouse Society</title>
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
            <li><a href="contact.html">Contact</a></li>
            <li><a href="cart.php" class="cart-link">Cart<span class="cart-count">0</span></a></li>
            <li><a href="login.php">Login</a></li>
        </ul>
    </nav>

    <div class="checkout-container">
        <h1>Checkout</h1>
        
        <?php if ($error): ?>
            <div class="message error">
                <strong>Error:</strong> <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="message success">
                <strong>Success!</strong> <?php echo htmlspecialchars($success); ?>
                <div style="margin-top: 1rem;">
                    <a href="shop.php" class="cta-button">Continue Shopping</a>
                    <a href="index.html" class="cta-button" style="background: #666; margin-left: 10px;">Return Home</a>
                </div>
                
                <!-- FEEDBACK FORM -->
                <div class="feedback-section" style="margin-top: 2rem; padding: 1.5rem; background: #f8f5f0; border: 1px solid #C19A6B; border-radius: 8px;">
                    <h3>How was your shopping experience?</h3>
                    <p>We'd love to hear your feedback to improve our service!</p>
                    
                    <form method="POST" action="feedback.php" style="margin-top: 1rem;">
                        <div style="margin-bottom: 1rem;">
                            <label style="display: block; margin-bottom: 0.5rem; font-weight: bold;">Rating:</label>
                            <select name="rating" style="width: 100%; padding: 8px; border: 1px solid #C19A6B; border-radius: 4px;" required>
                                <option value="">Select your rating</option>
                                <option value="5">★★★★★ Excellent</option>
                                <option value="4">★★★★ Very Good</option>
                                <option value="3">★★★ Good</option>
                                <option value="2">★★ Fair</option>
                                <option value="1">★ Poor</option>
                            </select>
                        </div>
                        
                        <div style="margin-bottom: 1rem;">
                            <label style="display: block; margin-bottom: 0.5rem; font-weight: bold;">Your Feedback:</label>
                            <textarea name="feedback" placeholder="What did you like? How can we improve?" 
                                      style="width: 100%; padding: 10px; border: 1px solid #C19A6B; border-radius: 4px; height: 100px;" 
                                      required></textarea>
                        </div>
                        
                        <div style="margin-bottom: 1rem;">
                            <input type="email" name="email" placeholder="Your email (optional)"
                                   style="width: 100%; padding: 8px; border: 1px solid #C19A6B; border-radius: 4px;"
                                   value="<?php echo isset($_SESSION['user_email']) ? htmlspecialchars($_SESSION['user_email']) : ''; ?>">
                        </div>
                        
                        <button type="submit" style="background: #1C1C1C; color: #C19A6B; padding: 12px 24px; border: none; border-radius: 4px; cursor: pointer;">
                            Submit Feedback
                        </button>
                    </form>
                </div>
            </div>
        <?php else: ?>
        
        <div class="checkout-content">
            <div class="checkout-form">
                <h2>Shipping Information</h2>
                <form method="POST" id="checkoutForm">
                    <input type="hidden" name="checkout_submit" value="1">
                    
                    <div class="form-group">
                        <label for="customer_name">Full Name *</label>
                        <input type="text" id="customer_name" name="customer_name" 
                               value="<?php echo isset($_SESSION['username']) ? htmlspecialchars($_SESSION['username']) : ''; ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="customer_email">Email *</label>
                        <input type="email" id="customer_email" name="customer_email" 
                               value="<?php echo isset($_SESSION['user_email']) ? htmlspecialchars($_SESSION['user_email']) : ''; ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="customer_phone">Phone Number *</label>
                        <input type="tel" id="customer_phone" name="customer_phone" 
                               pattern="[+]?[\d\s\-\(\)]{10,}" 
                               title="Please enter a valid phone number" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="customer_address">Shipping Address *</label>
                        <textarea id="customer_address" name="customer_address" rows="3" 
                                  placeholder="Full address including street, city, and postal code" required></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label for="payment_method">Payment Method *</label>
                        <select id="payment_method" name="payment_method" required>
                            <option value="">Select Payment Method</option>
                            <option value="credit_card">Credit Card</option>
                            <option value="debit_card">Debit Card</option>
                            <option value="cash_on_delivery">Cash on Delivery</option>
                            <option value="bank_transfer">Bank Transfer</option>
                        </select>
                    </div>
                    
                    <button type="submit" class="checkout-btn" id="submitBtn">Place Order</button>
                </form>
            </div>
            
            <div class="order-summary">
                <h2>Order Summary</h2>
                <div class="summary-items">
                    <?php foreach ($cart_items as $item): ?>
                        <div class="summary-item">
                            <div class="item-info">
                                <span class="item-name"><?php echo htmlspecialchars($item['name']); ?></span>
                                <span class="item-quantity">Qty: <?php echo $item['quantity']; ?></span>
                            </div>
                            <span class="item-price">MUR <?php echo number_format($item['price'], 2); ?> each</span>
                            <span class="item-total">MUR <?php echo number_format($item['price'] * $item['quantity'], 2); ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
                
                <div class="summary-totals">
                    <div class="summary-row">
                        <span>Subtotal:</span>
                        <span>MUR <?php echo number_format($subtotal, 2); ?></span>
                    </div>
                    <div class="summary-row">
                        <span>Shipping:</span>
                        <span>MUR <?php echo number_format($shipping_cost, 2); ?></span>
                    </div>
                    <div class="summary-row total">
                        <span>Total:</span>
                        <span>MUR <?php echo number_format($total_amount, 2); ?></span>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <script>
        // Update cart count
        function updateCartCount() {
            const cart = JSON.parse(localStorage.getItem('brewhouse_cart')) || [];
            const totalItems = cart.reduce((sum, item) => sum + item.quantity, 0);
            document.querySelector('.cart-count').textContent = totalItems;
        }

        // Form submission handling
        document.getElementById('checkoutForm').addEventListener('submit', function() {
            document.getElementById('submitBtn').disabled = true;
            document.getElementById('submitBtn').textContent = 'Processing Order...';
        });

        // Initialize when page loads
        document.addEventListener('DOMContentLoaded', function() {
            updateCartCount();
        });
    </script>

    <style>
        .checkout-container {
            max-width: 1200px;
            margin: 2rem auto;
            padding: 0 2rem;
        }

        .checkout-container h1 {
            text-align: center;
            margin-bottom: 2rem;
            color: #1C1C1C;
        }

        .checkout-content {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 3rem;
            align-items: start;
        }

        .checkout-form {
            background: white;
            padding: 2rem;
            border: 1px solid #C19A6B;
            border-radius: 8px;
        }

        .checkout-form h2 {
            color: #1C1C1C;
            margin-bottom: 1.5rem;
            font-weight: normal;
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            color: #1C1C1C;
            font-weight: bold;
        }

        .form-group input,
        .form-group textarea,
        .form-group select {
            width: 100%;
            padding: 10px;
            border: 1px solid #C19A6B;
            background: #F8F5F0;
            color: #1C1C1C;
            font-size: 1rem;
            border-radius: 4px;
        }

        .form-group input:focus,
        .form-group textarea:focus,
        .form-group select:focus {
            outline: none;
            border-color: #1C1C1C;
        }

        .checkout-btn {
            width: 100%;
            padding: 15px;
            background: #1C1C1C;
            color: #C19A6B;
            border: none;
            font-size: 1.1rem;
            text-transform: uppercase;
            letter-spacing: 1px;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-top: 1rem;
        }

        .checkout-btn:hover:not(:disabled) {
            background: #C19A6B;
            color: #1C1C1C;
        }

        .checkout-btn:disabled {
            background: #666;
            cursor: not-allowed;
        }

        .order-summary {
            background: #F8F5F0;
            padding: 2rem;
            border: 1px solid #C19A6B;
            border-radius: 8px;
            position: sticky;
            top: 2rem;
        }

        .order-summary h2 {
            color: #1C1C1C;
            margin-bottom: 1.5rem;
            font-weight: normal;
        }

        .summary-items {
            margin-bottom: 2rem;
        }

        .summary-item {
            display: grid;
            grid-template-columns: 2fr 1fr 1fr;
            gap: 1rem;
            padding: 1rem 0;
            border-bottom: 1px solid #C19A6B;
            align-items: center;
        }

        .item-info {
            display: flex;
            flex-direction: column;
        }

        .item-name {
            font-weight: bold;
            color: #1C1C1C;
            margin-bottom: 0.25rem;
        }

        .item-quantity {
            font-size: 0.9rem;
            color: #666;
        }

        .item-price {
            font-size: 0.9rem;
            color: #666;
            text-align: center;
        }

        .item-total {
            font-weight: bold;
            color: #1C1C1C;
            text-align: right;
        }

        .summary-totals {
            border-top: 2px solid #C19A6B;
            padding-top: 1rem;
        }

        .summary-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 1rem;
            font-size: 1.1rem;
        }

        .summary-row.total {
            font-size: 1.3rem;
            font-weight: bold;
            color: #1C1C1C;
            border-top: 1px solid #C19A6B;
            padding-top: 1rem;
            margin-top: 1rem;
        }

        .message {
            padding: 1.5rem;
            margin-bottom: 2rem;
            border-radius: 8px;
            text-align: center;
        }

        .message.success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .message.error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        @media (max-width: 768px) {
            .checkout-content {
                grid-template-columns: 1fr;
                gap: 2rem;
            }
            
            .order-summary {
                position: static;
            }
            
            .summary-item {
                grid-template-columns: 1fr;
                text-align: center;
                gap: 0.5rem;
            }
        }
    </style>
</body>
</html>
<?php ob_end_flush(); ?>