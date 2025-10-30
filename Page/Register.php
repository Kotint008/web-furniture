<?php
session_start();
$error = $_GET['error'] ?? '';
$success = $_GET['success'] ?? '';
$popupMessage = $_SESSION['popupMessage'] ?? '';
$popupColor = $_SESSION['popupColor'] ?? '';
unset($_SESSION['popupMessage'], $_SESSION['popupColor']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LUXORA FURNITURE | Register</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --wood-dark: #5a3921;
            --wood-light: #b38b6d;
            --gold-accent: #d4af37;
            --cream-bg: #f9f5f0;
            --dark-text: #333;
            --light-text: #fff;
            --transition: all 0.3s ease;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            background: var(--cream-bg);
            font-family: 'Poppins', sans-serif;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            overflow-x: hidden;
        }

        .luxora-container {
            display: flex;
            width: 90%;
            max-width: 1100px;
            min-height: 650px;
            background: white;
            border-radius: 15px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
            overflow: hidden;
            position: relative;
        }

        /* Brand Section */
        .brand-section {
            flex: 1;
            background: linear-gradient(rgba(0, 0, 0, 0.5), rgba(0, 0, 0, 0.5)), 
                        url('https://images.unsplash.com/photo-1555041469-a586c61ea9bc?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=1470&q=80');
            background-size: cover;
            background-position: center;
            color: var(--light-text);
            padding: 50px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            position: relative;
            z-index: 1;
        }

        .brand-section::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(to right, rgba(90, 57, 33, 0.8), transparent);
            z-index: -1;
        }

        .logo {
            font-family: 'Playfair Display', serif;
            font-size: 2.5rem;
            font-weight: 700;
            color: var(--gold-accent);
            margin-bottom: 20px;
            letter-spacing: 1px;
        }

        .brand-tagline {
            font-size: 1.5rem;
            line-height: 1.4;
            margin-bottom: 30px;
            max-width: 400px;
        }

        .furniture-stats {
            display: flex;
            gap: 30px;
            margin-top: 40px;
        }

        .stat-item {
            text-align: center;
        }

        .stat-number {
            font-size: 2rem;
            font-weight: 600;
            color: var(--gold-accent);
            margin-bottom: 5px;
        }

        .stat-label {
            font-size: 0.9rem;
            opacity: 0.9;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        /* Product Icons */
        .product-showcase {
            position: absolute;
            bottom: 30px;
            left: 0;
            width: 100%;
            display: flex;
            justify-content: space-around;
            align-items: center;
            padding: 0 40px;
        }

        .product-icon {
            font-size: 2rem;
            opacity: 0.8;
            transition: var(--transition);
            color: var(--gold-accent);
        }

        .product-icon:hover {
            transform: translateY(-5px);
            opacity: 1;
        }

        /* Login Section */
        .login-section {
            flex: 1;
            padding: 50px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            background: white;
        }

        .login-header {
            margin-bottom: 40px;
        }

        .login-title {
            font-size: 2rem;
            color: var(--wood-dark);
            margin-bottom: 10px;
            position: relative;
            display: inline-block;
            font-weight: 600;
        }

        .login-title::after {
            content: '';
            position: absolute;
            bottom: -8px;
            left: 0;
            width: 50px;
            height: 3px;
            background: var(--gold-accent);
        }

        .login-subtitle {
            color: #666;
            font-size: 0.9rem;
        }

        /* Form Styling */
        .form-group {
            margin-bottom: 25px;
            position: relative;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: var(--wood-dark);
            font-size: 0.9rem;
        }

        .form-control {
            width: 100%;
            padding: 15px 20px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 1rem;
            transition: var(--transition);
            background: #fafafa;
        }

        .form-control:focus {
            border-color: var(--wood-dark);
            outline: none;
            box-shadow: 0 0 0 3px rgba(90, 57, 33, 0.1);
            background: white;
        }

        /* Form Options */
        .form-options {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
        }

        .terms-checkbox {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .terms-checkbox input {
            accent-color: var(--wood-dark);
            width: 18px;
            height: 18px;
        }

        .terms-checkbox label {
            font-size: 0.85rem;
            color: #666;
        }

        /* Login Button */
        .login-btn {
            background: var(--wood-dark);
            color: white;
            border: none;
            border-radius: 8px;
            padding: 16px;
            width: 100%;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            margin-bottom: 20px;
        }

        .login-btn:hover {
            background: var(--gold-accent);
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(90, 57, 33, 0.2);
        }

        /* Register Link */
        .register-link {
            text-align: center;
            color: #666;
            font-size: 0.9rem;
        }

        .register-link a {
            color: var(--wood-dark);
            text-decoration: none;
            font-weight: 500;
            transition: var(--transition);
        }

        .register-link a:hover {
            color: var(--gold-accent);
            text-decoration: underline;
        }

        /* Popup Notification */
        .popup {
            position: fixed;
            bottom: 30px;
            left: 50%;
            transform: translateX(-50%);
            background: var(--wood-dark);
            color: white;
            padding: 15px 25px;
            border-radius: 8px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.2);
            z-index: 1000;
            display: flex;
            align-items: center;
            gap: 10px;
            opacity: 0;
            visibility: hidden;
            transition: all 0.4s ease;
        }

        .popup.show {
            opacity: 1;
            visibility: visible;
            transform: translateX(-50%) translateY(0);
        }

        .popup.hide {
            opacity: 0;
            visibility: hidden;
            transform: translateX(-50%) translateY(20px);
        }

        /* Responsive Adjustments */
        @media (max-width: 992px) {
            .luxora-container {
                flex-direction: column;
                min-height: auto;
            }
            
            .brand-section {
                padding: 40px;
                text-align: center;
            }
            
            .brand-tagline, .furniture-stats {
                margin-left: auto;
                margin-right: auto;
            }
            
            .login-section {
                padding: 40px;
            }
        }

        @media (max-width: 576px) {
            .luxora-container {
                width: 95%;
            }
            
            .brand-section, .login-section {
                padding: 30px;
            }
            
            .brand-tagline {
                font-size: 1.2rem;
            }
            
            .furniture-stats {
                flex-direction: column;
                gap: 15px;
            }
        }
    </style>
</head>
<body>
    <div class="luxora-container">
        <!-- Brand Section -->
        <div class="brand-section">
            <div>
                <div class="logo">LUXORA</div>
                <p class="brand-tagline">Crafting Timeless Furniture for Modern Homes</p>
                
                <div class="furniture-stats">
                    <div class="stat-item">
                        <div class="stat-number">10K+</div>
                        <div class="stat-label">Premium Pieces</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-number">400+</div>
                        <div class="stat-label">Designs</div>
                    </div>
                </div>
            </div>
            
            <!-- Furniture Icons -->
            <div class="product-showcase">
                <i class="fas fa-couch product-icon"></i>
                <i class="fas fa-chair product-icon"></i>
                <i class="fas fa-bed product-icon"></i>
                <i class="fas fa-lightbulb product-icon"></i>
            </div>
        </div>
        
        <!-- Login Section -->
        <div class="login-section">
            <div class="login-header">
                <h2 class="login-title">Create Account</h2>
                <p class="login-subtitle">Join our community to explore exclusive collections</p>
            </div>
            
            <?php if ($error === 'duplicate'): ?>
                <div class="popup show" style="background: #F44336; position: relative; margin-bottom: 20px;">
                    <i class="fas fa-exclamation-circle"></i>
                    <span>Username or email already exists</span>
                </div>
            <?php elseif ($error === 'empty'): ?>
                <div class="popup show" style="background: #F44336; position: relative; margin-bottom: 20px;">
                    <i class="fas fa-exclamation-circle"></i>
                    <span>Please fill all required fields</span>
                </div>
            <?php elseif ($error === 'failed'): ?>
                <div class="popup show" style="background: #F44336; position: relative; margin-bottom: 20px;">
                    <i class="fas fa-exclamation-circle"></i>
                    <span>Registration failed. Please try again</span>
                </div>
            <?php elseif ($success === 'registered'): ?>
                <div class="popup show" style="background: #4CAF50; position: relative; margin-bottom: 20px;">
                    <i class="fas fa-check-circle"></i>
                    <span>Registration successful! You can now login</span>
                </div>
            <?php endif; ?>
            
            <form action="../process_register.php" method="POST">
                <div class="form-group">
                    <label for="first_name">First Name</label>
                    <input 
                        type="text" 
                        id="first_name" 
                        name="first_name" 
                        class="form-control" 
                        placeholder="Enter your first name" 
                        required
                        value="<?php echo htmlspecialchars($_POST['first_name'] ?? ''); ?>"
                    >
                </div>
                
                <div class="form-group">
                    <label for="last_name">Last Name</label>
                    <input 
                        type="text" 
                        id="last_name" 
                        name="last_name" 
                        class="form-control" 
                        placeholder="Enter your last name" 
                        required
                        value="<?php echo htmlspecialchars($_POST['last_name'] ?? ''); ?>"
                    >
                </div>
                
                <div class="form-group">
                    <label for="email">Email</label>
                    <input 
                        type="email" 
                        id="email" 
                        name="email" 
                        class="form-control" 
                        placeholder="Enter your email" 
                        required
                        value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>"
                    >
                </div>
                
                <div class="form-group">
                    <label for="username">Username</label>
                    <input 
                        type="text" 
                        id="username" 
                        name="username" 
                        class="form-control" 
                        placeholder="Choose a username" 
                        required
                        value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>"
                    >
                </div>
                
                <div class="form-group">
                    <label for="password">Password</label>
                    <input 
                        type="password" 
                        id="password" 
                        name="password" 
                        class="form-control" 
                        placeholder="Create a password" 
                        required
                    >
                </div>
                
                <div class="form-options">
                    <div class="terms-checkbox">
                        <input type="checkbox" id="terms" name="terms" required>
                        <label for="terms">I agree to terms</label>
                    </div>
                </div>
                
                <button type="submit" class="login-btn">
                    <i class="fas fa-user-plus"></i> Register
                </button>
            </form>
            
            <p class="register-link">Already have an account? <a href="login.php">Sign in here</a></p>
        </div>
    </div>

    <!-- Popup Notification -->
    <div id="popup" class="popup">
        <i class="fas fa-info-circle"></i>
        <span id="popup-message"><?php echo $popupMessage; ?></span>
    </div>

    <script>
        // Popup Notification Handler
        const message = <?= json_encode($popupMessage) ?>;
        const color = <?= json_encode($popupColor) ?>;
        const popup = document.getElementById('popup');
        const popupMessage = document.getElementById('popup-message');

        if (message && color) {
            popupMessage.textContent = message;
            popup.style.background = color;
            
            if (color === '#4CAF50') {
                popup.innerHTML = '<i class="fas fa-check-circle"></i> ' + popup.innerHTML;
            } else if (color === '#F44336') {
                popup.innerHTML = '<i class="fas fa-exclamation-circle"></i> ' + popup.innerHTML;
            }
            
            popup.classList.add('show');
            
            setTimeout(() => {
                popup.classList.remove('show');
                popup.classList.add('hide');
                
                setTimeout(() => {
                    popup.classList.remove('hide');
                }, 400);
            }, 3000);
        }

        // Interactive Placeholder Effect
        document.querySelectorAll('.form-control').forEach(input => {
            input.addEventListener('focus', function() {
                this.parentNode.querySelector('label').style.color = 'var(--gold-accent)';
            });
            
            input.addEventListener('blur', function() {
                this.parentNode.querySelector('label').style.color = 'var(--wood-dark)';
            });
        });
    </script>
</body>
</html>