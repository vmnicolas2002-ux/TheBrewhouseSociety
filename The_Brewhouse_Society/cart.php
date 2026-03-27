<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cart - The Brewhouse Society</title>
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
            <li><a href="cart.php" class="cart-link active">Cart<span class="cart-count">0</span></a></li>
            <li><a href="login.php">Login</a></li>
        </ul>
    </nav>

    <div class="cart-container">
        <h1>Your Shopping Cart</h1>
        
        <div id="cart-content">
           
        </div>

        <div class="cart-actions">
            <a href="shop.php" class="continue-shopping-btn">Continue Shopping</a>
            <button id="checkout-btn" class="checkout-btn">Proceed to Checkout</button>
        </div>
    </div>

    <script>
        // Function to update cart display
        function updateCartDisplay() {
            const cart = JSON.parse(localStorage.getItem('brewhouse_cart')) || [];
            const cartContent = document.getElementById('cart-content');
            const cartCount = document.querySelector('.cart-count');
            const checkoutBtn = document.getElementById('checkout-btn');
            
            // Update cart count in navigation
            const totalItems = cart.reduce((sum, item) => sum + item.quantity, 0);
            cartCount.textContent = totalItems;

            if (cart.length === 0) {
                cartContent.innerHTML = `
                    <div class="empty-cart">
                        <p>Your cart is empty</p>
                        <a href="shop.php" class="cta-button">Start Shopping</a>
                    </div>
                `;
                checkoutBtn.style.display = 'none';
                return;
            }

            let cartHTML = `
                <div class="cart-items">
                    <div class="cart-header">
                        <span>Product</span>
                        <span>Price</span>
                        <span>Quantity</span>
                        <span>Total</span>
                        <span>Action</span>
                    </div>
            `;

            let subtotal = 0;

            cart.forEach((item, index) => {
                const itemTotal = item.price * item.quantity;
                subtotal += itemTotal;

                cartHTML += `
                    <div class="cart-item" data-index="${index}">
                        <div class="item-info">
                            <img src="images/${item.image}" alt="${item.name}" onerror="this.src='images/coffee_placeholder.jpg'">
                            <div class="item-details">
                                <h3>${item.name}</h3>
                            </div>
                        </div>
                        <div class="item-price">MUR ${item.price.toFixed(2)}</div>
                        <div class="item-quantity">
                            <button class="quantity-btn" onclick="updateQuantity(${index}, -1)">-</button>
                            <span class="quantity">${item.quantity}</span>
                            <button class="quantity-btn" onclick="updateQuantity(${index}, 1)">+</button>
                        </div>
                        <div class="item-total">MUR ${itemTotal.toFixed(2)}</div>
                        <div class="item-actions">
                            <button class="remove-btn" onclick="removeFromCart(${index})">Remove</button>
                        </div>
                    </div>
                `;
            });

            const shipping = subtotal > 0 ? 50 : 0; // MUR 50 shipping
            const total = subtotal + shipping;

            cartHTML += `
                </div>
                <div class="cart-summary">
                    <div class="summary-row">
                        <span>Subtotal:</span>
                        <span>MUR ${subtotal.toFixed(2)}</span>
                    </div>
                    <div class="summary-row">
                        <span>Shipping:</span>
                        <span>MUR ${shipping.toFixed(2)}</span>
                    </div>
                    <div class="summary-row total">
                        <span>Total:</span>
                        <span>MUR ${total.toFixed(2)}</span>
                    </div>
                </div>
            `;

            cartContent.innerHTML = cartHTML;
            checkoutBtn.style.display = 'block';
        }

        // Function to update item quantity
        function updateQuantity(index, change) {
            const cart = JSON.parse(localStorage.getItem('brewhouse_cart')) || [];
            
            if (cart[index]) {
                cart[index].quantity += change;
                
                // Remove item if quantity becomes 0 or less
                if (cart[index].quantity <= 0) {
                    cart.splice(index, 1);
                }
                
                localStorage.setItem('brewhouse_cart', JSON.stringify(cart));
                updateCartDisplay();
            }
        }

        // Function to remove item from cart
        function removeFromCart(index) {
            const cart = JSON.parse(localStorage.getItem('brewhouse_cart')) || [];
            
            if (cart[index]) {
                cart.splice(index, 1);
                localStorage.setItem('brewhouse_cart', JSON.stringify(cart));
                updateCartDisplay();
            }
        }

        // Checkout function 
        function proceedToCheckout() {
            const cart = JSON.parse(localStorage.getItem('brewhouse_cart')) || [];
            
            if (cart.length === 0) {
                alert('Your cart is empty!');
                return;
            }

            // Send cart data to checkout.php via form submission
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
        }

        // Initialize cart display when page loads
        document.addEventListener('DOMContentLoaded', function() {
            updateCartDisplay();
            
            // Add event listener for checkout button
            document.getElementById('checkout-btn').addEventListener('click', proceedToCheckout);
        });

        // Function to update cart count on other pages
        function updateCartCount() {
            const cart = JSON.parse(localStorage.getItem('brewhouse_cart')) || [];
            const totalItems = cart.reduce((sum, item) => sum + item.quantity, 0);
            const cartCountElements = document.querySelectorAll('.cart-count');
            
            cartCountElements.forEach(element => {
                element.textContent = totalItems;
            });
        }

        // Call this on other pages to update cart count
        updateCartCount();
    </script>

    <style>
        .cart-container {
            max-width: 1000px;
            margin: 2rem auto;
            padding: 0 2rem;
        }

        .cart-container h1 {
            text-align: center;
            margin-bottom: 2rem;
            color: #1C1C1C;
        }

        .empty-cart {
            text-align: center;
            padding: 4rem 2rem;
            background: #F8F5F0;
            border: 1px solid #C19A6B;
            border-radius: 8px;
        }

        .empty-cart p {
            font-size: 1.2rem;
            margin-bottom: 2rem;
            color: #666;
        }

        .cart-header {
            display: grid;
            grid-template-columns: 2fr 1fr 1fr 1fr 1fr;
            gap: 1rem;
            padding: 1rem;
            background: #1C1C1C;
            color: #C19A6B;
            font-weight: bold;
            border-radius: 8px 8px 0 0;
        }

        .cart-item {
            display: grid;
            grid-template-columns: 2fr 1fr 1fr 1fr 1fr;
            gap: 1rem;
            padding: 1rem;
            border: 1px solid #C19A6B;
            border-top: none;
            align-items: center;
        }

        .cart-item:last-child {
            border-radius: 0 0 8px 8px;
        }

        .item-info {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .item-info img {
            width: 60px;
            height: 60px;
            object-fit: cover;
            border-radius: 4px;
            border: 1px solid #C19A6B;
        }

        .item-details h3 {
            margin: 0;
            color: #1C1C1C;
        }

        .item-price, .item-total {
            font-weight: bold;
            color: #1C1C1C;
        }

        .item-quantity {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .quantity-btn {
            width: 30px;
            height: 30px;
            background: #1C1C1C;
            color: #C19A6B;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-weight: bold;
        }

        .quantity-btn:hover {
            background: #C19A6B;
            color: #1C1C1C;
        }

        .quantity {
            padding: 0 10px;
            font-weight: bold;
        }

        .remove-btn {
            background: #ff4444;
            color: white;
            border: none;
            padding: 5px 10px;
            border-radius: 4px;
            cursor: pointer;
        }

        .remove-btn:hover {
            background: #cc0000;
        }

        .cart-summary {
            margin-top: 2rem;
            padding: 1.5rem;
            background: #F8F5F0;
            border: 1px solid #C19A6B;
            border-radius: 8px;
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

        .cart-actions {
            display: flex;
            justify-content: space-between;
            margin-top: 2rem;
            gap: 1rem;
        }

        .continue-shopping-btn {
            padding: 12px 24px;
            background: transparent;
            color: #C19A6B;
            border: 1px solid #C19A6B;
            text-decoration: none;
            text-transform: uppercase;
            letter-spacing: 1px;
            transition: all 0.3s ease;
        }

        .continue-shopping-btn:hover {
            background: #C19A6B;
            color: #1C1C1C;
        }

        .checkout-btn {
            padding: 12px 24px;
            background: #1C1C1C;
            color: #C19A6B;
            border: 1px solid #1C1C1C;
            text-transform: uppercase;
            letter-spacing: 1px;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .checkout-btn:hover {
            background: #C19A6B;
            color: #1C1C1C;
        }

        @media (max-width: 768px) {
            .cart-header {
                display: none;
            }

            .cart-item {
                grid-template-columns: 1fr;
                gap: 0.5rem;
                text-align: center;
            }

            .item-info {
                flex-direction: column;
                text-align: center;
            }

            .cart-actions {
                flex-direction: column;
            }
        }
    </style>
</body>
</html>