<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shop - The Brewhouse Society</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <nav class="main-nav">
        <div class="logo">
            <span>The Brewhouse Society</span>
        </div>
        <ul>
            <li><a href="index.html">Home</a></li>
            <li><a href="shop.php" class="active">Shop</a></li>
            <li><a href="about.html">Our Story</a></li>
            <li><a href="contact.php">Contact</a></li>
            <li><a href="cart.php" class = "cart-link">Cart<span class ="cart-count">0</span></a></li>
            <li><a href="login.php">Login</a></li>
        </ul>
    </nav>

    <section class="shop-hero">
        <div class="hero-content">
            <h1>Our Coffee Collection</h1>
            <p>Discover exceptional blends crafted for every moment</p>
        </div>
    </section>

    <section class="shop-controls">
        <div class="controls-container">
             <!--filter controls -->
            <div class="filter-section">
                <h3>Roast Level</h3>
                <div class="filter-options">
                    <button class="filter-btn active" data-filter="roast-all">All Roasts</button>
                    <button class="filter-btn" data-filter="light">Light</button>
                    <button class="filter-btn" data-filter="medium">Medium</button>
                    <button class="filter-btn" data-filter="dark">Dark</button>
                </div>
            </div>
            
        </div>
    </section>

    <section class="products-grid">
        <div class="container">
            <?php
            require 'config.php';
            
            // Query product_coffee table
            $sql = "SELECT * FROM product_coffee";
            $result = $conn->query($sql);
            
            if ($result->num_rows > 0) {
                while($row = $result->fetch_assoc()) {
            ?>
                    <div class="product-card" data-roast="<?php echo $row['roast']; ?>" 
                    data-price="<?php echo $row['price']; ?>" data-special="<?php echo $row['special_tag']; ?>">
                        
                        
                        <?php if (!empty($row['special_tag'])): ?>
                            <div class="special-badge <?php echo $row['special_tag']; ?>">
                                <?php 
                                if ($row['special_tag'] == 'seasonal') echo 'Seasonal';
                                elseif ($row['special_tag'] == 'collaboration') echo 'Collaboration';
                                elseif ($row['special_tag'] == 'limited') echo 'Limited Edition';
                                ?>
                            </div>
                        <?php endif; ?>
                        
                        <!--Product Image-->
                        <img src="images/<?php echo strtolower(str_replace([' ', "'"], ['_', ''], $row['coffee_name'])); ?>.png" 
                             alt="<?php echo htmlspecialchars($row['coffee_name']); ?>"
                             onerror="this.src='images/coffee_placeholder.jpg'">
                        
                        <!--Product Info-->
                        <div class="product-info">
                            <h3><?php echo htmlspecialchars($row['coffee_name']); ?></h3>
                            <p><?php echo ucfirst($row['roast']); ?> Roast • <?php echo $row['tasting_notes']; ?></p>
                            <p class="price">MUR <?php echo number_format($row['price'], 2); ?></p>
                        </div>
                        
                        <!--Product Retrieval-->
                        <a href="product.php?product_id=<?php echo $row['product_id']; ?>" class="cta-button">
                            View Details
                        </a>
                    </div>
            <?php
                }
            } else {
                echo '<div class="product-card placeholder">';
                echo '<div class="placeholder-content">';
                echo '<span>No products available at the moment.</span>';
                echo '</div>';
                echo '</div>';
            }
            
            $conn->close();
            ?>
        </div>
    </section>

    <script>
        
        document.addEventListener('DOMContentLoaded', function() {
            const filterBtns = document.querySelectorAll('.filter-btn');
            const productCards = document.querySelectorAll('.product-card');
            //Filter buttons
            
            filterBtns.forEach(btn => {
                btn.addEventListener('click', function() {
                    const filterType = this.parentElement.parentElement.querySelector('h3').textContent;
                    const filterValue = this.getAttribute('data-filter');
                    
                    //Update visual active state
                    const siblingBtns = this.parentElement.querySelectorAll('.filter-btn');
                    siblingBtns.forEach(b => b.classList.remove('active'));
                    this.classList.add('active');
                    
                    // filter products in real time
                    productCards.forEach(card => {
                        const roast = card.getAttribute('data-roast');
                        const price = parseFloat(card.getAttribute('data-price'));
                        const special = card.getAttribute('data-special');
                        
                        let show = true;
                        
                        // Roast filter
                        if (filterValue !== 'roast-all' && filterValue !== roast) {
                            show = false;
                        }
                        
                        
                        card.style.display = show ? 'block' : 'none';
                    });
                });
            });
        });
    </script>
</body>
</html>