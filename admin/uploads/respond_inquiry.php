<?php
session_start();
if (!isset($_SESSION['user_id']) || !isset($_SESSION['is_admin']) || !$_SESSION['is_admin']) {
    header('HTTP/1.1 403 Forbidden');
    exit;
}

$host = 'localhost';
$dbname = 'furniture_platform';
$username = 'root';
$password = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        $inquiryId = $_POST['inquiry_id'];
        $toEmail = $_POST['to_email'];
        $subject = $_POST['subject'];
        $message = $_POST['message'];
        
        // Update inquiry status to responded
        $stmt = $pdo->prepare("UPDATE contact_inquiries SET status = 'responded' WHERE id = ?");
        $stmt->execute([$inquiryId]);
        
        // In a real application, you would send the email here
        // mail($toEmail, $subject, $message, "From: support@yourwebsite.com");
        
        // For demo purposes, we'll just log it
        error_log("Response sent to inquiry #$inquiryId: $subject");
        
        header('Location: contact_inquiries.php?message=Response sent successfully');
        exit;
    } catch (PDOException $e) {
        header('Location: contact_inquiries.php?message=Error sending response');
        exit;
    }
}
?>