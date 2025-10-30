<?php
// THIS MUST BE THE VERY FIRST LINE IN YOUR FILE
session_start();

$user = null;
if (isset($_SESSION['user_id'])) {
    try {
        $host = 'localhost';
        $dbname = 'furniture_platform';
        $username = 'root';
        $password = '';

        $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        $stmt = $pdo->prepare("SELECT first_name, last_name, email FROM users WHERE user_id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Database error: " . $e->getMessage());
    }
}

// Pre-fill form if user is logged in
$prefill_name = '';
$prefill_email = '';
if ($user) {
    $prefill_name = htmlspecialchars($user['first_name'] . ' ' . $user['last_name']);
    $prefill_email = htmlspecialchars($user['email']);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Contact Us - IKEA Style Page</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
    <link rel="stylesheet" href="../style.css">
    <script src="../Js/cart.js"></script>
    <style>
:root {
  /* Contact page specific colors */
  --contact-white: #ffffff;
  --contact-gray-50: #f9fafb;
  --contact-gray-100: #f3f4f6;
  --contact-gray-200: #e5e7eb;
  --contact-gray-300: #d1d5db;
  --contact-gray-400: #9ca3af;
  --contact-gray-500: #6b7280;
  --contact-gray-600: #4b5563;
  --contact-gray-700: #374151;
  --contact-gray-800: #1f2937;
  --contact-gray-900: #111827;
  
  --contact-primary: #d4af37;
  --contact-primary-hover: #c6a467;
  --contact-primary-active: #1e40af;
  --contact-error: #dc2626;
  --contact-error-light: #fee2e2;
  --contact-success: #16a34a;
  --contact-warning: #d97706;
  
  --contact-radius-sm: 4px;
  --contact-radius-md: 6px;
  --contact-radius-lg: 8px;
  
  --contact-shadow-sm: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
  --contact-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.1), 0 1px 2px 0 rgba(0, 0, 0, 0.06);
  --contact-shadow-md: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
  
  --contact-transition: all 0.15s ease;
}

/* Contact Page Specific Styles */
.contact-page * {
  box-sizing: border-box;
  margin: 0;
  padding: 0;
}

.contact-page {
  font-family: 'Inter', system-ui, -apple-system, sans-serif;
  line-height: 1.5;
  color: var(--contact-gray-900);
  background-color: var(--contact-gray-50);
  -webkit-font-smoothing: antialiased;
}

/* Layout */
.contact-container {
 width: 90%;
    margin: 0 auto;
    padding: 0 2rem;
}

.contact-section {
  padding: 3rem 0;
}

.contact-grid-2 {
  display: grid;
  gap: 2rem;
  grid-template-columns: 1fr 1fr;
}

@media (max-width: 768px) {
  .contact-grid-2 {
    grid-template-columns: 1fr;
  }
}

/* Header */
.contact-header {
  background-color: var(--contact-white);
  box-shadow: var(--contact-shadow);
  position: sticky;
  top: 0;
  z-index: 50;
}

.contact-header-inner {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 1rem 0;
}

.contact-brand {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  text-decoration: none;
  font-weight: 700;
  font-size: 1.25rem;
  color: var(--contact-gray-900);
}

.contact-brand-logo {
  width: 36px;
  height: 36px;
  background-color: var(--contact-primary);
  color: var(--contact-white);
  border-radius: var(--contact-radius-md);
  display: flex;
  align-items: center;
  justify-content: center;
}

/* Navigation */
.contact-nav {
  display: flex;
  gap: 1rem;
  align-items: center;
}

.contact-nav a {
  color: var(--contact-gray-600);
  text-decoration: none;
  font-weight: 500;
  padding: 0.5rem 0.75rem;
  border-radius: var(--contact-radius-md);
  transition: var(--contact-transition);
}

.contact-nav a:hover {
  color: var(--contact-primary);
}

.contact-nav a.active {
  color: var(--contact-primary);
  background-color: var(--contact-gray-100);
}

.contact-nav-toggle {
  display: none;
  background: none;
  border: none;
  color: var(--contact-gray-600);
  width: 40px;
  height: 40px;
  border-radius: var(--contact-radius-md);
  cursor: pointer;
}

@media (max-width: 768px) {
  .contact-nav {
    display: none;
    position: absolute;
    top: 100%;
    left: 0;
    right: 0;
    background-color: var(--contact-white);
    padding: 1rem;
    box-shadow: var(--contact-shadow-md);
    flex-direction: column;
    align-items: flex-start;
  }
  
  .contact-nav.open {
    display: flex;
  }
  
  .contact-nav-toggle {
    display: flex;
    align-items: center;
    justify-content: center;
  }
}

/* Hero */
.contact-hero {
  padding: 2rem 0;
  background-color: var(--contact-white);
  border-bottom: 1px solid var(--contact-gray-200);
}

.contact-hero-title {
  font-size: 1.875rem;
  font-weight: 700;
  margin-top: 3rem;
  color: var(--contact-gray-900);
}

.contact-hero-lead {
  color: var(--contact-gray-600);
  max-width: 700px;
  margin-bottom: 1.5rem;
}

.contact-chips {
  display: flex;
  gap: 0.75rem;
  flex-wrap: wrap;
}

.contact-chip {
  display: inline-flex;
  align-items: center;
  gap: 0.5rem;
  background-color: var(--contact-gray-100);
  color: var(--contact-gray-700);
  padding: 0.5rem 0.875rem;
  border-radius: 999px;
  font-size: 0.875rem;
  font-weight: 500;
}

/* Contact Form Section */
.contact-form-section {
  background-color: var(--contact-white);
  border-radius: var(--contact-radius-lg);
  box-shadow: var(--contact-shadow);
  padding: 2rem;
}

.contact-form-title {
  font-size: 1.5rem;
  font-weight: 700;
  margin-bottom: 1.5rem;
  color: var(--contact-gray-900);
}

/* Form Styles */
.contact-form-group {
  margin-bottom: 1.25rem;
}

.contact-form-label {
  display: block;
  font-size: 0.875rem;
  font-weight: 500;
  color: var(--contact-gray-700);
  margin-bottom: 0.5rem;
}

.contact-form-control {
  width: 100%;
  padding: 0.75rem 1rem;
  font-size: 1rem;
  line-height: 1.5;
  color: var(--contact-gray-900);
  background-color: var(--contact-white);
  border: 1px solid var(--contact-gray-300);
  border-radius: var(--contact-radius-md);
  transition: var(--contact-transition);
}

.contact-form-control:focus {
  outline: none;
  border-color: var(--contact-primary);
  box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
}

textarea.contact-form-control {
  min-height: 150px;
  resize: vertical;
}

.contact-form-help {
  font-size: 0.75rem;
  color: var(--contact-gray-500);
  margin-top: 0.5rem;
}

.contact-form-error {
  font-size: 0.75rem;
  color: var(--contact-error);
  margin-top: 0.5rem;
  display: none;
}

.contact-is-invalid .contact-form-control {
  border-color: var(--contact-error);
}

.contact-is-invalid .contact-form-control:focus {
  box-shadow: 0 0 0 3px rgba(220, 38, 38, 0.1);
}

.contact-is-invalid .contact-form-error {
  display: block;
}
.content-view {
  margin-bottom: 20px;
}

/* Buttons */
.contact-btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 0.5rem;
  padding: 0.75rem 1.5rem;
  font-size: 1rem;
  font-weight: 600;
  line-height: 1.5;
  color: var(--contact-white);
  background-color: var(--contact-primary);
  border: none;
  border-radius: var(--contact-radius-md);
  cursor: pointer;
  transition: var(--contact-transition);
  box-shadow: var(--contact-shadow-sm);
}

.contact-btn:hover {
  background-color: var(--contact-primary-hover);
}

.contact-btn:active {
  background-color: var(--contact-primary-active);
}

.contact-btn:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}

.contact-btn-secondary {
  color: var(--contact-gray-700);
  background-color: var(--contact-white);
  border: 1px solid var(--contact-gray-300);
}

.contact-btn-secondary:hover {
  background-color: var(--contact-gray-50);
}

.contact-btn-group {
  display: flex;
  gap: 1rem;
  flex-wrap: wrap;
}

/* Contact Info */
.contact-info-section {
  background-color: var(--contact-white);
  border-radius: var(--contact-radius-lg);
  box-shadow: var(--contact-shadow);
  padding: 2rem;
}

.contact-info-title {
  font-size: 1.5rem;
  font-weight: 700;
  margin-bottom: 1.5rem;
  color: var(--contact-gray-900);
}

.contact-info-list {
  display: grid;
  gap: 1.25rem;
}

.contact-info-item {
  display: flex;
  gap: 1rem;
  align-items: flex-start;
}

.contact-info-icon {
  width: 48px;
  height: 48px;
  border-radius: var(--contact-radius-md);
  background-color: var(--contact-gray-100);
  color: var(--contact-primary);
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}

.contact-info-content h3 {
  font-size: 1rem;
  font-weight: 600;
  color: var(--contact-gray-900);
  margin-bottom: 0.25rem;
}

.contact-info-content p,
.contact-info-content a {
  font-size: 0.9375rem;
  color: var(--contact-gray-600);
  text-decoration: none;
}

.contact-info-content a:hover {
  color: var(--contact-primary);
  text-decoration: underline;
}

/* Social Links */
.contact-social-links {
  display: flex;
  gap: 0.75rem;
  margin-top: 2rem;
}

.contact-social-link {
  width: 40px;
  height: 40px;
  border-radius: var(--contact-radius-md);
  background-color: var(--contact-gray-100);
  color: var(--contact-gray-600);
  display: flex;
  align-items: center;
  justify-content: center;
  transition: var(--contact-transition);
}

.contact-social-link:hover {
  background-color: var(--contact-gray-200);
  color: var(--contact-gray-700);
}

/* Map */
.contact-map-container {
  margin-top: 3rem;
}

.contact-map-title {
  font-size: 1.5rem;
  font-weight: 700;
  margin-bottom: 1.5rem;
  color: var(--contact-gray-900);
}

.contact-map {
  height: 400px;
  width: 100%;
  border-radius: var(--contact-radius-md);
  overflow: hidden;
  box-shadow: var(--contact-shadow);
  border: 1px solid var(--contact-gray-200);
}

.contact-map iframe {
  width: 100%;
  height: 100%;
  border: none;
}

/* FAQ */
.contact-faq-section {
  margin-top: 3rem;
}

.contact-faq-title {
  font-size: 1.5rem;
  font-weight: 700;
  margin-bottom: 1.5rem;
  color: var(--contact-gray-900);
}

.contact-accordion {
  border: 1px solid var(--contact-gray-200);
  border-radius: var(--contact-radius-md);
  overflow: hidden;
  margin-bottom: 0.75rem;
}

.contact-accordion-header {
  width: 100%;
  padding: 1rem 1.5rem;
  background-color: var(--contact-white);
  border: none;
  text-align: left;
  font-size: 1rem;
  font-weight: 600;
  color: var(--contact-gray-900);
  display: flex;
  align-items: center;
  justify-content: space-between;
  cursor: pointer;
  transition: var(--contact-transition);
}

.contact-accordion-header:hover {
  background-color: var(--contact-gray-50);
}

.contact-accordion-icon {
  transition: transform 0.2s ease;
}

.contact-accordion.active .contact-accordion-icon {
  transform: rotate(180deg);
}

.contact-accordion-content {
  padding: 0 1.5rem;
  max-height: 0;
  overflow: hidden;
  transition: max-height 0.2s ease;
  background-color: var(--contact-white);
}

.contact-accordion.active .contact-accordion-content {
  max-height: 500px;
  padding: 0 1.5rem 1.5rem;
}

/* Success Modal */
.contact-modal {
  position: fixed;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  background-color: rgba(0, 0, 0, 0.5);
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 100;
  opacity: 0;
  visibility: hidden;
  transition: var(--contact-transition);
}

.contact-modal.show {
  opacity: 1;
  visibility: visible;
}

.contact-modal-content {
  background-color: var(--contact-white);
  border-radius: var(--contact-radius-md);
  box-shadow: var(--contact-shadow-md);
  width: 100%;
  max-width: 500px;
  padding: 2rem;
  margin: 1rem;
  position: relative;
}

.contact-modal-close {
  position: absolute;
  top: 1rem;
  right: 1rem;
  background: none;
  border: none;
  color: var(--contact-gray-500);
  cursor: pointer;
  font-size: 1.5rem;
  line-height: 1;
}

.contact-modal-icon {
  width: 72px;
  height: 72px;
  border-radius: 50%;
  background-color: rgba(22, 163, 74, 0.1);
  color: var(--contact-success);
  display: flex;
  align-items: center;
  justify-content: center;
  margin: 0 auto 1.5rem;
  font-size: 2rem;
}

.contact-modal-title {
  font-size: 1.5rem;
  font-weight: 700;
  text-align: center;
  margin-bottom: 1rem;
  color: var(--contact-gray-900);
}

.contact-modal-text {
  text-align: center;
  color: var(--contact-gray-600);
  margin-bottom: 2rem;
}

.contact-modal-actions {
  display: flex;
  justify-content: center;
}

/* Utility Classes */
.contact-text-center {
  text-align: center;
}

.contact-mt-1 { margin-top: 0.25rem; }
.contact-mt-2 { margin-top: 0.5rem; }
.contact-mt-3 { margin-top: 0.75rem; }
.contact-mt-4 { margin-top: 1rem; }
.contact-mt-6 { margin-top: 1.5rem; }
.contact-mt-8 { margin-top: 2rem; }

@media (prefers-reduced-motion: reduce) {
  .contact-page * {
    animation: none !important;
    transition: none !important;
  }
}
</style>
</head>

<body>
    <header>
        <div class="header-left">
            <img src="../Image/Logo.png" alt="Logo" class="logo">
            <div class="header-left">
            <div class="search-container">
                <form action="search.php" method="get">
                    <input type="text" name="q" placeholder="What are you looking for?">
                    <button type="submit"><i class="fa-solid fa-magnifying-glass"></i></button>
                </form>
            </div>
        </div>
        </div>

        <div class="header-right">
            <?php if (isset($_SESSION['user_id']) && !empty($user)): ?>
                <div class="user-dropdown">
                    <a href="../Page/account.php" class="user-account">
                        <i class="fa-solid fa-user"></i>
                        <?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?>
                        <i class="fa-solid fa-caret-down"></i>
                    </a>
                    <div class="dropdown-content">
                        <a href="../Page/account.php">My Account</a>
                        <a href="../Page/order_details.php">Order History</a>
                        <a href="../logout.php">
                            <i class="bi bi-box-arrow-right"></i> Logout
                        </a>
                    </div>
                </div>
            <?php else: ?>
                <a href="../Page/login.php">
                    <i class="fa-solid fa-user"></i>Log in / Sign up
                </a>
            <?php endif; ?>
            <a href="cart.php" class="cart-link">
                <i class="fa-solid fa-cart-shopping"></i> Cart
                <span id="cart-count" class="cart-count">
                    <?php echo isset($cartItems) && count($cartItems) > 0 ? count($cartItems) : ''; ?>
                </span>
            </a>
        </div>
    </header>

<div class="contact-page">
  <!-- Hero Section -->
  <section class="contact-hero">
    <div class="contact-container">
      <h1 class="contact-hero-title">Contact Our Team</h1>
      <p class="contact-hero-lead">Get in touch with our support team or sales representatives. We're here to help you with any questions or inquiries.</p>
      <div class="contact-chips">
        <span class="contact-chip"><i class="fas fa-clock"></i> 24/7 Support</span>
        <span class="contact-chip"><i class="fas fa-check-circle"></i> Fast Response</span>
        <span class="contact-chip"><i class="fas fa-headset"></i> Expert Help</span>
      </div>
    </div>
  </section>

  <!-- Contact Section -->
  <section class="contact-section">
     <div class="contact-container content-view luxury-breadcrumbs">
            <a href="../Page/Webpage.php">Home</a>
            <a href="../Page/show_product.php">Collections</a>
             <a href="contact_us.php">Contact Us</a>
     </div>
    <div class="contact-container contact-grid-2">
     
      <!-- Contact Form -->
      <div class="contact-form-section">
        <h2 class="contact-form-title">Send us a message</h2>
        <form id="contactForm" method="POST">
          <!-- Honeypot field -->
          <input type="text" name="website" style="display: none;">
          
          <div class="contact-form-group" id="name-group">
            <label for="name" class="contact-form-label">Full Name *</label>
            <input type="text" id="name" name="name" class="contact-form-control" placeholder="Your name" required value="<?php echo $prefill_name; ?>">
            <div class="contact-form-error">Please enter your full name</div>
          </div>
          
          <div class="contact-form-group" id="email-group">
            <label for="email" class="contact-form-label">Email Address *</label>
            <input type="email" id="email" name="email" class="contact-form-control" placeholder="your.email@example.com" required value="<?php echo $prefill_email; ?>">
            <div class="contact-form-error">Please enter a valid email address</div>
          </div>
          
          <div class="contact-form-group" id="subject-group">
            <label for="subject" class="contact-form-label">Subject *</label>
            <select id="subject" name="subject" class="contact-form-control" required>
              <option value="">Select a subject</option>
              <option value="Product Inquiry">Product Inquiry</option>
              <option value="Order Support">Order Support</option>
              <option value="Shipping Question">Shipping Question</option>
              <option value="Return/Exchange">Return/Exchange</option>
              <option value="Complaint">Complaint</option>
              <option value="Partnership">Partnership</option>
              <option value="Other">Other</option>
            </select>
            <div class="contact-form-error">Please select a subject</div>
          </div>
          
          <div class="contact-form-group" id="message-group">
            <label for="message" class="contact-form-label">Message *</label>
            <textarea id="message" name="message" class="contact-form-control" placeholder="How can we help you?" required></textarea>
            <div class="contact-form-help">Be as detailed as possible so we can help you better</div>
            <div class="contact-form-error">Please enter your message</div>
          </div>
          
          <div class="contact-btn-group contact-mt-4">
            <button type="submit" class="contact-btn" id="submitButton">
              <i class="fas fa-paper-plane"></i> Send Message
            </button>
            <button type="reset" class="contact-btn contact-btn-secondary">
              <i class="fas fa-undo"></i> Reset
            </button>
          </div>
        </form>
      </div>
      
      <!-- Contact Info -->
      <div class="contact-info-section">
        <h2 class="contact-info-title">Contact Information</h2>
        
        <div class="contact-info-list">
          <div class="contact-info-item">
            <div class="contact-info-icon">
              <i class="fas fa-map-marker-alt"></i>
            </div>
            <div class="contact-info-content">
              <h3>Headquarters</h3>
              <p>123 Business Park Ave, Suite 500<br>San Francisco, CA 94107</p>
            </div>
          </div>
          
          <div class="contact-info-item">
            <div class="contact-info-icon">
              <i class="fas fa-phone-alt"></i>
            </div>
            <div class="contact-info-content">
              <h3>Phone</h3>
              <p>
                <a href="tel:+18005551234">+1 (800) 555-1234</a> (Sales)<br>
                <a href="tel:+18005554321">+1 (800) 555-4321</a> (Support)
              </p>
            </div>
          </div>
          
          <div class="contact-info-item">
            <div class="contact-info-icon">
              <i class="fas fa-envelope"></i>
            </div>
            <div class="contact-info-content">
              <h3>Email</h3>
              <p>
                <a href="mailto:sales@nexaconnect.com">sales@nexaconnect.com</a><br>
                <a href="mailto:support@nexaconnect.com">support@nexaconnect.com</a>
              </p>
            </div>
          </div>
          
          <div class="contact-info-item">
            <div class="contact-info-icon">
              <i class="fas fa-clock"></i>
            </div>
            <div class="contact-info-content">
              <h3>Business Hours</h3>
              <p>Monday - Friday: 8:00 AM - 6:00 PM<br>Saturday: 9:00 AM - 2:00 PM</p>
            </div>
          </div>
        </div>
        
        <div class="contact-social-links">
          <a href="#" class="contact-social-link" aria-label="Twitter">
            <i class="fab fa-twitter"></i>
          </a>
          <a href="#" class="contact-social-link" aria-label="LinkedIn">
            <i class="fab fa-linkedin-in"></i>
          </a>
          <a href="#" class="contact-social-link" aria-label="Facebook">
            <i class="fab fa-facebook-f"></i>
          </a>
          <a href="#" class="contact-social-link" aria-label="Instagram">
            <i class="fab fa-instagram"></i>
          </a>
        </div>
      </div>
    </div>
  </section>
  
  <!-- Map Section -->
  <section class="contact-section">
    <div class="contact-container">
      <div class="contact-map-container">
        <h2 class="contact-map-title">Our Location</h2>
        <div class="contact-map">
          <iframe 
            src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3153.158573129317!2d-122.398535!3d37.791257!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x80858062b6f4f5a5%3A0x6c5c6b9a5a0f2e1e!2sSalesforce%20Tower!5e0!3m2!1sen!2sus!4v1689876543210!5m2!1sen!2sus" 
            allowfullscreen="" 
            loading="lazy" 
            referrerpolicy="no-referrer-when-downgrade">
          </iframe>
        </div>
      </div>
    </div>
  </section>
  
  <!-- FAQ Section -->
  <section class="contact-section">
    <div class="contact-container">
      <div class="contact-faq-section">
        <h2 class="contact-faq-title">Frequently Asked Questions</h2>
        
        <div class="contact-accordion">
          <button class="contact-accordion-header">
            <span>How quickly can I expect a response?</span>
            <i class="fas fa-chevron-down contact-accordion-icon"></i>
          </button>
          <div class="contact-accordion-content">
            <p>Our standard response time is within 24 hours for general inquiries. For urgent matters, please call our support line for immediate assistance.</p>
          </div>
        </div>
        
        <div class="contact-accordion">
          <button class="contact-accordion-header">
            <span>What information should I include in my message?</span>
            <i class="fas fa-chevron-down contact-accordion-icon"></i>
          </button>
          <div class="contact-accordion-content">
            <p>Please include as much detail as possible about your inquiry, including any relevant account information, error messages you're seeing, and what you've already tried to resolve the issue.</p>
          </div>
        </div>
        
        <div class="contact-accordion">
          <button class="contact-accordion-header">
            <span>Do you offer enterprise support plans?</span>
            <i class="fas fa-chevron-down contact-accordion-icon"></i>
          </button>
          <div class="contact-accordion-content">
            <p>Yes, we offer several enterprise support options with guaranteed response times, dedicated account managers, and 24/7 emergency support. Contact our sales team for details.</p>
          </div>
        </div>
        
        <div class="contact-accordion">
          <button class="contact-accordion-header">
            <span>Can I schedule a call or demo?</span>
            <i class="fas fa-chevron-down contact-accordion-icon"></i>
          </button>
          <div class="contact-accordion-content">
            <p>Absolutely! After submitting your contact information, our team will reach out to schedule a call or demo at your convenience.</p>
          </div>
        </div>
      </div>
    </div>
  </section>
</div>

 <!-- **Footer ** -->
    <footer>
        <div class="container">
            <div class="footer-grid">
                <div class="footer-col">
                    <h3>LUXORA</h3>
                    <p>Crafting timeless furniture for modern homes since 2010.</p>
                    <div class="social-links">
                        <a href="#"><i class="fab fa-facebook-f"></i></a>
                        <a href="#"><i class="fab fa-instagram"></i></a>
                        <a href="#"><i class="fab fa-pinterest-p"></i></a>
                        <a href="#"><i class="fab fa-twitter"></i></a>
                    </div>
                </div>
                <div class="footer-col">
                    <h3>Shop</h3>
                    <ul class="footer-links">
                        <li><a href="#">Living Room</a></li>
                        <li><a href="#">Bedroom</a></li>
                        <li><a href="#">Dining Room</a></li>
                        <li><a href="#">Office</a></li>
                        <li><a href="#">Outdoor</a></li>
                    </ul>
                </div>
                <div class="footer-col">
                    <h3>Company</h3>
                    <ul class="footer-links">
                        <li><a href="#">About Us</a></li>
                        <li><a href="#">Our Story</a></li>
                        <li><a href="#">Sustainability</a></li>
                        <li><a href="#">Careers</a></li>
                        <li><a href="#">Press</a></li>
                    </ul>
                </div>
                <div class="footer-col">
                    <h3>Support</h3>
                    <ul class="footer-links">
                        <li><a href="#">Contact Us</a></li>
                        <li><a href="#">FAQs</a></li>
                        <li><a href="#">Shipping</a></li>
                        <li><a href="#">Returns</a></li>
                        <li><a href="#">Care Guide</a></li>
                    </ul>
                </div>
            </div>
            <div class="copyright">
                &copy; 2023 LUXORA Furniture. All rights reserved.
            </div>
        </div>
    </footer>

<!-- Success Modal -->
<div class="contact-modal" id="successModal">
  <div class="contact-modal-content">
    <button class="contact-modal-close" id="modalClose">&times;</button>
    <div class="contact-modal-icon">
      <i class="fas fa-check"></i>
    </div>
    <h3 class="contact-modal-title">Message Sent Successfully</h3>
    <p class="contact-modal-text" id="modalMessage">Thank you for contacting us! We've received your message and will respond within 24 hours.</p>
    <div class="contact-modal-actions">
      <button class="contact-btn" id="modalOk">OK</button>
    </div>
  </div>
</div>

<!-- Error Modal -->
<div class="contact-modal" id="errorModal">
  <div class="contact-modal-content">
    <button class="contact-modal-close" id="errorModalClose">&times;</button>
    <div class="contact-modal-icon" style="background-color: rgba(220, 38, 38, 0.1); color: #dc2626;">
      <i class="fas fa-exclamation-circle"></i>
    </div>
    <h3 class="contact-modal-title">Submission Error</h3>
    <p class="contact-modal-text" id="errorModalMessage">There was an error submitting your form. Please try again.</p>
    <div class="contact-modal-actions">
      <button class="contact-btn" id="errorModalOk">OK</button>
    </div>
  </div>
</div>

<script>
// Utility functions
const contact$ = (selector, parent = document) => parent.querySelector(selector);
const contact$$ = (selector, parent = document) => Array.from(parent.querySelectorAll(selector));

// Mobile navigation toggle
const contactNavToggle = contact$('.contact-nav-toggle');
const contactNav = contact$('.contact-nav');

if (contactNavToggle && contactNav) {
  contactNavToggle.addEventListener('click', () => {
    contactNav.classList.toggle('open');
    const isOpen = contactNav.classList.contains('open');
    contactNavToggle.setAttribute('aria-expanded', isOpen);
    contactNavToggle.innerHTML = isOpen ? '<i class="fas fa-times"></i>' : '<i class="fas fa-bars"></i>';
  });
}

// Form validation
const contactForm = contact$('#contactForm');
const contactNameGroup = contact$('#name-group');
const contactEmailGroup = contact$('#email-group');
const contactSubjectGroup = contact$('#subject-group');
const contactMessageGroup = contact$('#message-group');
const submitButton = contact$('#submitButton');

const contactValidateField = (field, group, validationFn) => {
  const isValid = validationFn(field.value.trim());
  group.classList.toggle('contact-is-invalid', !isValid);
  return isValid;
};

const contactValidateName = (value) => value.length >= 2;
const contactValidateEmail = (value) => /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value);
const contactValidateSubject = (value) => value.length >= 1 && value !== "";
const contactValidateMessage = (value) => value.length >= 10;

// Real-time validation
if (contact$('#name')) {
  contact$('#name').addEventListener('input', (e) => {
    contactValidateField(e.target, contactNameGroup, contactValidateName);
  });
}

if (contact$('#email')) {
  contact$('#email').addEventListener('input', (e) => {
    contactValidateField(e.target, contactEmailGroup, contactValidateEmail);
  });
}

if (contact$('#subject')) {
  contact$('#subject').addEventListener('change', (e) => {
    contactValidateField(e.target, contactSubjectGroup, contactValidateSubject);
  });
}

if (contact$('#message')) {
  contact$('#message').addEventListener('input', (e) => {
    contactValidateField(e.target, contactMessageGroup, contactValidateMessage);
  });
}

// Form submission
if (contactForm) {
  contactForm.addEventListener('submit', async (e) => {
    e.preventDefault();
    
    // Honeypot check
    if (contact$('[name="website"]').value) return;
    
    // Validate all fields
    const isNameValid = contactValidateField(contact$('#name'), contactNameGroup, contactValidateName);
    const isEmailValid = contactValidateField(contact$('#email'), contactEmailGroup, contactValidateEmail);
    const isSubjectValid = contactValidateField(contact$('#subject'), contactSubjectGroup, contactValidateSubject);
    const isMessageValid = contactValidateField(contact$('#message'), contactMessageGroup, contactValidateMessage);
    
    if (!isNameValid || !isEmailValid || !isSubjectValid || !isMessageValid) {
      return;
    }
    
    // Disable submit button to prevent multiple submissions
    submitButton.disabled = true;
    submitButton.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Sending...';
    
    // Prepare form data
    const formData = new FormData();
    formData.append('name', contact$('#name').value.trim());
    formData.append('email', contact$('#email').value.trim());
    formData.append('subject', contact$('#subject').value.trim());
    formData.append('message', contact$('#message').value.trim());
    formData.append('website', contact$('[name="website"]').value); // Honeypot
    
    try {
      // Send to server
      const response = await fetch('../process_contact.php', {
        method: 'POST',
        body: formData
      });
      
      const data = await response.json();
      
      if (data.success) {
        // Show success message
        contact$('#modalMessage').textContent = data.message;
        contact$('#successModal').classList.add('show');
        
        // Reset form
        contactForm.reset();
      } else {
        // Show validation errors
        if (data.errors) {
          Object.keys(data.errors).forEach(field => {
            const group = contact$(`#${field}-group`);
            if (group) {
              group.classList.add('contact-is-invalid');
              const errorElement = contact$('.contact-form-error', group);
              if (errorElement) {
                errorElement.textContent = data.errors[field];
                errorElement.style.display = 'block';
              }
            }
          });
        } else {
          // Show generic error message
          contact$('#errorModalMessage').textContent = data.message || 'There was an error submitting your form.';
          contact$('#errorModal').classList.add('show');
        }
      }
    } catch (error) {
      console.error('Error submitting form:', error);
      contact$('#errorModalMessage').textContent = 'There was an error submitting your form. Please try again.';
      contact$('#errorModal').classList.add('show');
    } finally {
      // Re-enable submit button
      submitButton.disabled = false;
      submitButton.innerHTML = '<i class="fas fa-paper-plane"></i> Send Message';
    }
  });
}

// Modal handling
if (contact$('#modalClose')) {
  contact$('#modalClose').addEventListener('click', () => {
    contact$('#successModal').classList.remove('show');
  });
}

if (contact$('#modalOk')) {
  contact$('#modalOk').addEventListener('click', () => {
    contact$('#successModal').classList.remove('show');
  });
}

if (contact$('#errorModalClose')) {
  contact$('#errorModalClose').addEventListener('click', () => {
    contact$('#errorModal').classList.remove('show');
  });
}

if (contact$('#errorModalOk')) {
  contact$('#errorModalOk').addEventListener('click', () => {
    contact$('#errorModal').classList.remove('show');
  });
}

// Accordion functionality
contact$$('.contact-accordion').forEach(accordion => {
  const header = contact$('.contact-accordion-header', accordion);
  const content = contact$('.contact-accordion-content', accordion);
  
  header.addEventListener('click', () => {
    const isOpen = accordion.classList.toggle('active');
    header.setAttribute('aria-expanded', isOpen);
  });
  
  // Keyboard accessibility
  header.addEventListener('keydown', (e) => {
    if (e.key === 'Enter' || e.key === ' ') {
      e.preventDefault();
      header.click();
    }
  });
});

// Close modal when clicking outside
window.addEventListener('click', (e) => {
  if (e.target === contact$('#successModal')) {
    contact$('#successModal').classList.remove('show');
  }
  if (e.target === contact$('#errorModal')) {
    contact$('#errorModal').classList.remove('show');
  }
});

// Initialize cart count
async function updateCartCount() {
  try {
    const response = await fetch('get_cart_count.php');
    const data = await response.json();

    if (data.success) {
      const cartCountElements = document.querySelectorAll('.cart-count');
      cartCountElements.forEach(el => {
        if (data.count > 0) {
          el.textContent = data.count;
          el.style.display = 'inline';
        } else {
          el.textContent = '';
          el.style.display = 'none';
        }
      });
    }
  } catch (error) {
    console.error('Error updating cart count:', error);
  }
}

// Initialize cart count on page load
document.addEventListener('DOMContentLoaded', updateCartCount);
</script>
</body>
</html>