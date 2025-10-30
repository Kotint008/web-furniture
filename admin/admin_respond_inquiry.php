<?php
session_start();
require_once '../dbconnection.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
  header("Location: ../login.php");
  exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['inquiry_id'])) {
  $inquiryId = $_POST['inquiry_id'];
  $toEmail = $_POST['to_email'];
  $subject = $_POST['subject'];
  $message = $_POST['message'];
  
  // In a real application, you would send the email here
  // For this example, we'll just update the inquiry status
  
  $stmt = $pdo->prepare("UPDATE contact_inquiries SET status = 'responded' WHERE id = ?");
  $stmt->execute([$inquiryId]);
  
  header("Location: adminpanel.php?page=inquiries&message=Response+sent+successfully");
  exit();
} else {
  header("Location: adminpanel.php?page=inquiries");
  exit();
}
?>