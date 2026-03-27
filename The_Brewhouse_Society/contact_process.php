<?php
// contact_process.php
header('Content-Type: application/json');

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $response = array();
    
    // Get form data
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $subject = trim($_POST['subject']);
    $message = trim($_POST['message']);
    
    // Validation
    $errors = array();
    
    if (empty($name)) {
        $errors[] = "Name is required";
    }
    
    if (empty($email)) {
        $errors[] = "Email is required";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Please enter a valid email address";
    }
    
    if (empty($subject)) {
        $errors[] = "Subject is required";
    }
    
    if (empty($message)) {
        $errors[] = "Message is required";
    }
    
    if (count($errors) > 0) {
        $response['success'] = false;
        $response['message'] = implode('<br>', $errors);
    } else {
        try {
            // Database connection
            require 'config.php';
            
            // Check connection
            if ($conn->connect_error) {
                throw new Exception("Database connection failed: " . $conn->connect_error);
            }
            
            // Check if table exists, if not create it
            $table_check = $conn->query("SHOW TABLES LIKE 'contact_messages'");
            if ($table_check->num_rows == 0) {
                // Create the table if it doesn't exist
                $create_table = "CREATE TABLE contact_messages (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    name VARCHAR(100) NOT NULL,
                    email VARCHAR(255) NOT NULL,
                    subject VARCHAR(255) NOT NULL,
                    message TEXT NOT NULL,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    is_read TINYINT DEFAULT 0
                )";
                
                if (!$conn->query($create_table)) {
                    throw new Exception("Failed to create table: " . $conn->error);
                }
            }
            
            // Prepare SQL statement
            $sql = "INSERT INTO contact_messages (name, email, subject, message) VALUES (?, ?, ?, ?)";
            $stmt = $conn->prepare($sql);
            
            if (!$stmt) {
                throw new Exception("Prepare failed: " . $conn->error);
            }
            
            // Bind parameters and execute
            $stmt->bind_param("ssss", $name, $email, $subject, $message);
            
            if ($stmt->execute()) {
                $response['success'] = true;
                $response['message'] = "Thank you for your message, $name! We'll get back to you within 24 hours.";
                $response['message_id'] = $stmt->insert_id;
            } else {
                throw new Exception("Execute failed: " . $stmt->error);
            }
            
            $stmt->close();
            $conn->close();
            
        } catch (Exception $e) {
            $response['success'] = false;
            $response['message'] = "Sorry, there was an error sending your message. Please try again.";
            // For debugging - remove in production
            $response['debug'] = $e->getMessage();
        }
    }
    
    echo json_encode($response);
    exit;
}
?>