<?php
// Enable error reporting for debugging (disable in production)
ini_set('display_errors', 0);
error_reporting(E_ALL);

// Set JSON content type
header('Content-Type: application/json');

// Database configuration
$host = 'localhost';
$dbname = 'furniture_platform';
$username = 'root';
$password = '';

// Response array
$response = [
    'success' => false,
    'message' => '',
    'errors' => []
];

try {
    // Validate request method
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Invalid request method.');
    }

    // Get and sanitize form data
    $name = filter_input(INPUT_POST, 'name', FILTER_SANITIZE_STRING);
    $email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);
    $subject = filter_input(INPUT_POST, 'subject', FILTER_SANITIZE_STRING);
    $message = filter_input(INPUT_POST, 'message', FILTER_SANITIZE_STRING);
    $honeypot = filter_input(INPUT_POST, 'website', FILTER_SANITIZE_STRING);

    // Honeypot validation (spam prevention)
    if (!empty($honeypot)) {
        // This is likely a bot - just return success without processing
        $response['success'] = true;
        $response['message'] = 'Thank you for your message! We will get back to you soon.';
        echo json_encode($response);
        exit;
    }

    // Validate required fields
    $errors = [];
    
    if (empty($name)) {
        $errors['name'] = 'Please enter your name.';
    } elseif (strlen($name) < 2) {
        $errors['name'] = 'Name must be at least 2 characters long.';
    }
    
    if (empty($email)) {
        $errors['email'] = 'Please enter your email address.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Please enter a valid email address.';
    }
    
    if (empty($subject)) {
        $errors['subject'] = 'Please enter a subject.';
    } elseif (strlen($subject) < 3) {
        $errors['subject'] = 'Subject must be at least 3 characters long.';
    }
    
    if (empty($message)) {
        $errors['message'] = 'Please enter your message.';
    } elseif (strlen($message) < 10) {
        $errors['message'] = 'Message must be at least 10 characters long.';
    }

    // If there are validation errors, return them
    if (!empty($errors)) {
        $response['errors'] = $errors;
        $response['message'] = 'Please correct the errors below.';
        echo json_encode($response);
        exit;
    }

    // Connect to database
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);

    // Check for duplicate submissions (same email, subject and similar message within last hour)
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as count 
        FROM contact_inquiries 
        WHERE email = :email 
        AND subject = :subject 
        AND created_at > DATE_SUB(NOW(), INTERVAL 1 HOUR)
    ");
    $stmt->execute([':email' => $email, ':subject' => $subject]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($result['count'] > 0) {
        $response['message'] = 'You have already submitted a similar message recently. Please wait before submitting again.';
        echo json_encode($response);
        exit;
    }

    // Insert into database
    $stmt = $pdo->prepare("
        INSERT INTO contact_inquiries (name, email, subject, message, ip_address, user_agent) 
        VALUES (:name, :email, :subject, :message, :ip_address, :user_agent)
    ");

    $stmt->execute([
        ':name' => $name,
        ':email' => $email,
        ':subject' => $subject,
        ':message' => $message,
        ':ip_address' => $_SERVER['REMOTE_ADDR'],
        ':user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? ''
    ]);

    // Get the inserted ID for logging
    $inquiryId = $pdo->lastInsertId();

    // Send email notification (configure with your SMTP settings)
    $to = "support@nexaconnect.com"; // Change to your support email
    $email_subject = "New Contact Form Submission: " . $subject;
    $email_body = "
    You have received a new message from your website contact form.

    Inquiry ID: $inquiryId
    Name: $name
    Email: $email
    Subject: $subject

    Message:
    $message

    IP Address: {$_SERVER['REMOTE_ADDR']}
    User Agent: {$_SERVER['HTTP_USER_AGENT']}
    Timestamp: " . date('Y-m-d H:i:s') . "
    ";

    $headers = "From: $email" . "\r\n" .
               "Reply-To: $email" . "\r\n" .
               "X-Mailer: PHP/" . phpversion();

    // Uncomment to actually send email (configure your mail server first)
    // mail($to, $email_subject, $email_body, $headers);

    // Log the submission
    error_log("Contact form submitted: ID $inquiryId, Name: $name, Email: $email");

    // Set success response
    $response['success'] = true;
    $response['message'] = 'Thank you for your message! We will get back to you within 24 hours.';
    
} catch (PDOException $e) {
    // Log database errors
    error_log("Database error in contact form: " . $e->getMessage());
    $response['message'] = 'Sorry, there was a problem processing your request. Please try again later.';
} catch (Exception $e) {
    // Log general errors
    error_log("Contact form error: " . $e->getMessage());
    $response['message'] = 'Sorry, there was an unexpected error. Please try again later.';
}

// Return JSON response
echo json_encode($response);