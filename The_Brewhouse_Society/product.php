<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require 'config.php';

// product id from URL
$product_id = isset($_GET['product_id']) ? $_GET['product_id'] : '';


$product = null;

if ($product_id) {
    // Query database product_coffee
    $sql = "SELECT * FROM product_coffee WHERE product_id = ?";
    $stmt = $conn->prepare($sql);
    
    if ($stmt) {
        $stmt->bind_param("s", $product_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $product = $result->fetch_assoc(); 
        }
        $stmt->close();
    }
}
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>
        <?php 
        if ($product) {
            echo htmlspecialchars($product['coffee_name']) . " - The Brewhouse Society";
        } else {
            echo "Product Not Found - The Brewhouse Society";
        }
        ?>
    </title>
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
            <li><a href="login.html">Login</a></li>
        </ul>
    </nav>

    <div class="back-to-shop">
        <a href="shop.php" class="back-btn">&larr; Back to Shop</a>
    </div>

    <?php if ($product): ?>
        <!-- DISPLAY PRODUCT IF FOUND -->
        <div class="product-detail-container">
            <div class="product-images">
                <img src="images/<?php echo strtolower(str_replace([' ', "'"], ['_', ''], $product['coffee_name'])); ?>.png" 
                     alt="<?php echo htmlspecialchars($product['coffee_name']); ?>"
                     onerror="this.src='images/coffee_placeholder.jpg'">
            </div>

            <div class="product-info">
                <?php if (!empty($product['special_tag'])): ?>
                    <div class="special-badge <?php echo htmlspecialchars($product['special_tag']); ?>">
                        <?php 
                        if ($product['special_tag'] == 'seasonal') echo 'Seasonal';
                        elseif ($product['special_tag'] == 'collaboration') echo 'Collaboration';
                        elseif ($product['special_tag'] == 'limited') echo 'Limited Edition';
                        ?>
                    </div>
                <?php endif; ?>

                <h1><?php echo htmlspecialchars($product['coffee_name']); ?></h1>
                <p class="roast-level"><?php echo ucfirst($product['roast']); ?> Roast</p>
                
                <div class="tasting-section">
                    <h3>Tasting Notes</h3>
                    <p><?php echo htmlspecialchars($product['tasting_notes']); ?></p>
                </div>
                
                <div class="blend-section">
                    <h3>Blend Composition</h3>
                    <p><?php echo htmlspecialchars($product['blend_composition']); ?></p>
                </div>

                <div class="product-price">MUR <?php echo number_format($product['price'], 2); ?></div>

                <div class="grind-selector">
                    <label for="grind">Grind Type:</label>
                    <select id="grind" name="grind">
                        <option value="1">Whole Bean</option>
                        <option value="2">French Press(Coarse)</option>
                        <option value="3">Espresso (Fine)</option>
                    </select>
                </div>
                
                <button class="add-to-cart-btn" 
                        onclick="addToCart(
                            '<?php echo $product['product_id']; ?>', 
                            '<?php echo addslashes($product['coffee_name']); ?>', 
                            <?php echo $product['price']; ?>
                        )">
                    Add to Cart
                </button>
            </div>
        </div>

        <script>
            function addToCart(productId, productName, productPrice) {
                const quantity = document.getElementById('grind').value;
                
                // 1. Update the visual cart counter
                let currentCount = parseInt(document.querySelector('.cart-count').textContent) || 0;
                currentCount += parseInt(quantity);
                document.querySelector('.cart-count').textContent = currentCount;
                
                // 2. Actually store the cart data (so it remembers)
                let cart = JSON.parse(localStorage.getItem('brewhouse_cart')) || [];
                
                // Check if product already exists in cart
                const existingItemIndex = cart.findIndex(item => item.id === productId);
                
                if (existingItemIndex !== -1) {
                    // Update quantity if product already in cart
                    cart[existingItemIndex].quantity += parseInt(quantity);
                } else {
                    // Add new item to cart
                    cart.push({
                        id: productId,
                        name: productName,
                        price: productPrice,
                        quantity: parseInt(quantity),
                        image: '<?php echo strtolower(str_replace([" ", "'"], ["_", ""], $product['coffee_name'])); ?>.png'
                    });
                }
                
                // Save updated cart back to localStorage
                localStorage.setItem('brewhouse_cart', JSON.stringify(cart));
                
                // Optional: Show confirmation message
                alert('Added ' + quantity + ' ' + productName + ' to cart!');
            }
            // Add this function to your existing JavaScript
function updateCartCount() {
    const cart = JSON.parse(localStorage.getItem('brewhouse_cart')) || [];
    const totalItems = cart.reduce((sum, item) => sum + item.quantity, 0);
    const cartCountElements = document.querySelectorAll('.cart-count');
    
    cartCountElements.forEach(element => {
        element.textContent = totalItems;
    });
}

// Call this when the page loads
document.addEventListener('DOMContentLoaded', function() {
    updateCartCount();
});
        </script>

    <?php else: ?>
        <!-- SHOW ERROR IF PRODUCT NOT FOUND -->
        <div style="text-align: center; padding: 4rem;">
            <h2>Product Not Found</h2>
            <p>Sorry, the product you're looking for doesn't exist or couldn't be loaded.</p>
            <p>Product ID: <?php echo htmlspecialchars($product_id); ?></p>
            <a href="shop.php" class="cta-button">Back to Shop</a>
        </div>
    <?php endif; ?>
</body>
</html>