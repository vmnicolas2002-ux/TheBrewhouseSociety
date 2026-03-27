<?php
// Change file extension to .php and add this at the top
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact - The Brewhouse Society</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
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
            <li><a href="contact.php" class="active">Contact</a></li>
            <li><a href="cart.php" class="cart-link">Cart<span class="cart-count">0</span></a></li>
            <li><a href="login.php">Login</a></li>
        </ul>
    </nav>

    <div class="contact-container">
        <div class="contact-form">
            <h2>Get in Touch</h2>
            
            <!-- Message Display Area -->
            <div id="form-message" style="display: none;"></div>
            
            <form id="contactForm">
                <div class="form-group">
                    <input type="text" id="name" name="name" placeholder="Your Name" required>
                </div>
                <div class="form-group">
                    <input type="email" id="email" name="email" placeholder="Your Email" required>
                </div>
                <div class="form-group">
                    <input type="text" id="subject" name="subject" placeholder="Subject" required>
                </div>
                <div class="form-group">
                    <textarea id="message" name="message" placeholder="Your Message" rows="5" required></textarea>
                </div>
                <button type="submit" class="contact-btn" id="submit-btn">
                    Send Message
                </button>
            </form>
        </div>

        <div class="contact-info">
            <h3>Follow Us</h3>
            <div class="social-icons">
                <a href="#" class="social-icon">
                    <i class="fab fa-tiktok"></i>
                </a>
                <a href="#" class="social-icon">
                    <i class="fab fa-instagram"></i>
                </a>
                <a href="#" class="social-icon">
                    <i class="fab fa-twitter"></i>
                </a>
            </div>
            
            <div class="email-contact">
                <h3>Email Us</h3>
                <p><i class="fas fa-envelope"></i> hello@brewhousesociety.com</p>
            </div>
        </div>
    </div>

    <script>
    $(document).ready(function() {
        $('#contactForm').on('submit', function(e) {
            e.preventDefault();
            
            
            var formData = $(this).serialize();
            
           
            var submitBtn = $('#submit-btn');
            var originalText = submitBtn.text();
            submitBtn.text('Sending...').prop('disabled', true);
            
          
            $('#form-message').hide().removeClass('success error').html('');
            
            // AJAX 
            $.ajax({
                url: 'contact_process.php',
                type: 'POST',
                data: formData,
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                       
                        $('#form-message').addClass('success').html(
                            '<i class="fas fa-check-circle"></i> ' + response.message
                        ).show();
                        
                       
                        $('#contactForm')[0].reset();
                    } else {
                        $('#form-message').addClass('error').html(
                            '<i class="fas fa-exclamation-circle"></i> ' + response.message
                        ).show();
                    }
                },
                error: function() {
                  
                    $('#form-message').addClass('error').html(
                        '<i class="fas fa-exclamation-circle"></i> Sorry, there was an error sending your message. Please try again.'
                    ).show();
                },
                complete: function() {
                    
                    submitBtn.text(originalText).prop('disabled', false);
                }
            });
        });
    });
    </script>

    <style>
    /* Add these styles to your existing CSS */
    #form-message {
        padding: 12px 15px;
        margin-bottom: 20px;
        border-radius: 4px;
        font-size: 0.9rem;
    }
    
    #form-message.success {
        background: #d4edda;
        color: #155724;
        border: 1px solid #c3e6cb;
    }
    
    #form-message.error {
        background: #f8d7da;
        color: #721c24;
        border: 1px solid #f5c6cb;
    }
    
    #form-message i {
        margin-right: 8px;
    }
    
    .contact-btn:disabled {
        background: #666;
        cursor: not-allowed;
    }
    
    .contact-btn:disabled:hover {
        background: #666;
        color: #C19A6B;
    }
    </style>
</body>
</html>