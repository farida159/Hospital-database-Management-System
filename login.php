<?php
// login.php
session_start();
require_once 'config.php';

// Initialize variables
$error = '';
$success = '';
$activeTab = 'login';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['login'])) {
        $email = trim($_POST['email']);
        $password = $_POST['password'];
        
        if (empty($email) || empty($password)) {
            $error = 'Please fill in all fields';
        } else {
            // Check if user exists and verify password
            $sql = "SELECT id, email, password, first_name, last_name, user_type, is_active FROM users WHERE email = :email";
            $stmt = $pdo->prepare($sql);
            $stmt->bindParam(':email', $email, PDO::PARAM_STR);
            $stmt->execute();
            
            if ($stmt->rowCount() == 1) {
                $user = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if (password_verify($password, $user['password'])) {
                    if ($user['is_active']) {
                        // Set session variables
                        $_SESSION['user_id'] = $user['id'];
                        $_SESSION['user_email'] = $user['email'];
                        $_SESSION['user_name'] = $user['first_name'] . ' ' . $user['last_name'];
                        $_SESSION['user_type'] = $user['user_type'];
                        
                        // Log login activity
                        logActivity($user['id'], 'login', 'User logged in successfully');
                        
                        // Redirect based on user type
                        switch ($user['user_type']) {
                            case 'admin':
                                header('Location: admin.php');
                                break;
                            case 'patient':
                                header('Location: patient.php');
                                break;
                            case 'doctor':
                                header('Location: doctor.php');
                                break;
                            default:
                                header('Location: patient.php');
                        }
                        exit();
                    } else {
                        $error = 'Your account has been deactivated. Please contact support.';
                    }
                } else {
                    $error = 'Invalid email or password';
                }
            } else {
                $error = 'Invalid email or password';
            }
        }
        $activeTab = 'login';
        
    } elseif (isset($_POST['register'])) {
        $firstName = trim($_POST['first_name']);
        $lastName = trim($_POST['last_name']);
        $email = trim($_POST['email']);
        $phone = trim($_POST['phone']);
        $password = $_POST['password'];
        $confirmPassword = $_POST['confirm_password'];
        $dateOfBirth = $_POST['date_of_birth'];
        $gender = $_POST['gender'];
        $address = trim($_POST['address'] ?? '');
        
        // Validation
        if (empty($firstName) || empty($lastName) || empty($email) || empty($phone) || 
            empty($password) || empty($confirmPassword) || empty($dateOfBirth) || empty($gender)) {
            $error = 'Please fill in all required fields';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email address';
        } elseif ($password !== $confirmPassword) {
            $error = 'Passwords do not match';
        } elseif (strlen($password) < 6) {
            $error = 'Password must be at least 6 characters long';
        } else {
            try {
                // Check if email already exists
                $checkSql = "SELECT id FROM users WHERE email = :email";
                $checkStmt = $pdo->prepare($checkSql);
                $checkStmt->bindParam(':email', $email, PDO::PARAM_STR);
                $checkStmt->execute();
                
                if ($checkStmt->rowCount() > 0) {
                    $error = 'Email already exists. Please use a different email.';
                } else {
                    // Insert new patient
                    $sql = "INSERT INTO users (email, password, first_name, last_name, phone, date_of_birth, gender, address, user_type) 
                            VALUES (:email, :password, :first_name, :last_name, :phone, :date_of_birth, :gender, :address, 'patient')";
                    
                    $stmt = $pdo->prepare($sql);
                    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                    
                    $stmt->bindParam(':email', $email, PDO::PARAM_STR);
                    $stmt->bindParam(':password', $hashedPassword, PDO::PARAM_STR);
                    $stmt->bindParam(':first_name', $firstName, PDO::PARAM_STR);
                    $stmt->bindParam(':last_name', $lastName, PDO::PARAM_STR);
                    $stmt->bindParam(':phone', $phone, PDO::PARAM_STR);
                    $stmt->bindParam(':date_of_birth', $dateOfBirth, PDO::PARAM_STR);
                    $stmt->bindParam(':gender', $gender, PDO::PARAM_STR);
                    $stmt->bindParam(':address', $address, PDO::PARAM_STR);
                    
                    if ($stmt->execute()) {
                        $userId = $pdo->lastInsertId();
                        
                        // Log registration activity
                        logActivity($userId, 'registration', 'New patient registered successfully');
                        
                        $success = 'Registration successful! You can now login with your credentials.';
                        $activeTab = 'login';
                        
                        // Clear form
                        $_POST = array();
                    } else {
                        $error = 'Registration failed. Please try again.';
                    }
                }
            } catch (PDOException $e) {
                $error = 'Registration failed: ' . $e->getMessage();
            }
        }
        $activeTab = 'register';
        
    } elseif (isset($_POST['forgot_password'])) {
        $email = trim($_POST['email']);
        
        if (empty($email)) {
            $error = 'Please enter your email address';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email address';
        } else {
            // Check if email exists
            $sql = "SELECT id, first_name FROM users WHERE email = :email";
            $stmt = $pdo->prepare($sql);
            $stmt->bindParam(':email', $email, PDO::PARAM_STR);
            $stmt->execute();
            
            if ($stmt->rowCount() == 1) {
                $user = $stmt->fetch(PDO::FETCH_ASSOC);
                
                // Generate reset token (in a real app, you'd store this in the database)
                $resetToken = bin2hex(random_bytes(32));
                
                // Log password reset request
                logActivity($user['id'], 'password_reset_request', 'Password reset requested');
                
                $success = 'Password reset instructions have been sent to your email.';
                
                // In a real application, you would:
                // 1. Store the reset token in the database with an expiration time
                // 2. Send an email with the reset link
                // 3. For now, we'll just show a success message
            } else {
                $error = 'No account found with that email address';
            }
        }
        $activeTab = 'forgot';
    }
}

// Function to log activities
function logActivity($userId, $activityType, $description) {
    global $pdo;
    
    try {
        $sql = "INSERT INTO activity_logs (user_id, activity_type, description, ip_address) 
                VALUES (:user_id, :activity_type, :description, :ip_address)";
        
        $stmt = $pdo->prepare($sql);
        $stmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
        $stmt->bindParam(':activity_type', $activityType, PDO::PARAM_STR);
        $stmt->bindParam(':description', $description, PDO::PARAM_STR);
        $stmt->bindParam(':ip_address', $_SERVER['REMOTE_ADDR'], PDO::PARAM_STR);
        
        $stmt->execute();
    } catch (PDOException $e) {
        // Silently fail logging - don't break the main functionality
        error_log("Activity logging failed: " . $e->getMessage());
    }
}

// Set default values for form fields
$defaultFirstName = $_POST['first_name'] ?? '';
$defaultLastName = $_POST['last_name'] ?? '';
$defaultEmail = $_POST['email'] ?? '';
$defaultPhone = $_POST['phone'] ?? '';
$defaultGender = $_POST['gender'] ?? '';
$defaultAddress = $_POST['address'] ?? '';

// Set default date of birth (30 years ago)
$defaultDob = $_POST['date_of_birth'] ?? date('Y-m-d', strtotime('-30 years'));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MediCare Hospital | Patient Portal</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #1a73e8;
            --primary-dark: #0d47a1;
            --secondary: #34a853;
            --accent: #fbbc05;
            --danger: #ea4335;
            --light: #f8f9fa;
            --dark: #202124;
            --gray: #5f6368;
            --light-gray: #dadce0;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            color: var(--dark);
            line-height: 1.6;
            background-color: #f5f7fa;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        
        .auth-container {
            display: flex;
            width: 100%;
            max-width: 1000px;
            min-height: 600px;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
        }
        
        .auth-left {
            flex: 1;
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            color: white;
            padding: 40px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            position: relative;
            overflow: hidden;
        }
        
        .auth-left::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100" preserveAspectRatio="none"><path d="M0,0 L100,0 L100,100 Z" fill="rgba(255,255,255,0.1)"/></svg>');
            background-size: cover;
        }
        
        .auth-right {
            flex: 1;
            background: white;
            padding: 40px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }
        
        .auth-header {
            margin-bottom: 30px;
            text-align: center;
        }
        
        .auth-logo {
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 20px;
        }
        
        .auth-logo i {
            font-size: 2.5rem;
            margin-right: 10px;
        }
        
        .auth-logo h1 {
            font-size: 1.8rem;
        }
        
        .auth-title {
            font-size: 1.8rem;
            margin-bottom: 10px;
            color: var(--primary);
        }
        
        .auth-subtitle {
            color: var(--gray);
            margin-bottom: 30px;
        }
        
        .auth-form {
            width: 100%;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: var(--dark);
        }
        
        .form-control {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid var(--light-gray);
            border-radius: 8px;
            font-size: 1rem;
            transition: all 0.3s;
        }
        
        .form-control:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(26, 115, 232, 0.2);
        }
        
        .input-with-icon {
            position: relative;
        }
        
        .input-icon {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--gray);
        }
        
        .input-with-icon .form-control {
            padding-left: 45px;
        }
        
        .form-options {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        
        .remember-me {
            display: flex;
            align-items: center;
        }
        
        .remember-me input {
            margin-right: 8px;
        }
        
        .forgot-password {
            color: var(--primary);
            text-decoration: none;
            font-size: 0.9rem;
        }
        
        .forgot-password:hover {
            text-decoration: underline;
        }
        
        .btn {
            padding: 12px 20px;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-block;
            text-align: center;
            border: none;
            font-size: 1rem;
            width: 100%;
        }
        
        .btn-primary {
            background-color: var(--primary);
            color: white;
        }
        
        .btn-primary:hover {
            background-color: var(--primary-dark);
        }
        
        .btn-outline {
            background-color: transparent;
            color: var(--primary);
            border: 1px solid var(--primary);
        }
        
        .btn-outline:hover {
            background-color: var(--primary);
            color: white;
        }
        
        .auth-divider {
            display: flex;
            align-items: center;
            margin: 25px 0;
        }
        
        .auth-divider::before,
        .auth-divider::after {
            content: '';
            flex: 1;
            border-bottom: 1px solid var(--light-gray);
        }
        
        .auth-divider span {
            padding: 0 15px;
            color: var(--gray);
            font-size: 0.9rem;
        }
        
        .auth-footer {
            text-align: center;
            margin-top: 30px;
            color: var(--gray);
        }
        
        .auth-link {
            color: var(--primary);
            text-decoration: none;
            font-weight: 500;
        }
        
        .auth-link:hover {
            text-decoration: underline;
        }
        
        .auth-features {
            margin-top: 40px;
        }
        
        .feature-item {
            display: flex;
            align-items: flex-start;
            margin-bottom: 25px;
        }
        
        .feature-icon {
            background: rgba(255, 255, 255, 0.2);
            width: 50px;
            height: 50px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 15px;
            flex-shrink: 0;
        }
        
        .feature-content h3 {
            margin-bottom: 5px;
            font-size: 1.2rem;
        }
        
        .feature-content p {
            opacity: 0.9;
            font-size: 0.95rem;
        }
        
        .password-toggle {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: var(--gray);
            cursor: pointer;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }
        
        .notification {
            padding: 12px 15px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        
        .notification.success {
            background-color: #e8f5e9;
            color: #2e7d32;
            border: 1px solid #c8e6c9;
        }
        
        .notification.error {
            background-color: #ffebee;
            color: #c62828;
            border: 1px solid #ffcdd2;
        }
        
        .auth-tabs {
            display: flex;
            margin-bottom: 25px;
            border-bottom: 1px solid var(--light-gray);
        }
        
        .auth-tab {
            flex: 1;
            padding: 12px;
            text-align: center;
            cursor: pointer;
            font-weight: 500;
            border-bottom: 2px solid transparent;
            transition: all 0.3s;
        }
        
        .auth-tab.active {
            color: var(--primary);
            border-bottom-color: var(--primary);
        }
        
        .auth-content {
            display: none;
        }
        
        .auth-content.active {
            display: block;
        }
        
        /* Responsive Styles */
        @media (max-width: 768px) {
            .auth-container {
                flex-direction: column;
                max-width: 500px;
            }
            
            .auth-left {
                padding: 30px;
                border-radius: 15px 15px 0 0;
            }
            
            .auth-right {
                padding: 30px;
                border-radius: 0 0 15px 15px;
            }
            
            .form-row {
                grid-template-columns: 1fr;
            }
        }
        
        @media (max-width: 480px) {
            body {
                padding: 10px;
            }
            
            .auth-left, .auth-right {
                padding: 20px;
            }
            
            .auth-title {
                font-size: 1.5rem;
            }
        }
    </style>
</head>
<body>
    <div class="auth-container">
        <!-- Left Side - Branding & Features -->
        <div class="auth-left">
            <div class="auth-logo">
                <i class="fas fa-hospital"></i>
                <h1>MediCare Hospital</h1>
            </div>
            <h2 style="font-size: 2rem; margin-bottom: 15px;">Patient Portal</h2>
            <p style="margin-bottom: 30px; opacity: 0.9; font-size: 1.1rem;">
                Access your medical records, book appointments, and communicate with your healthcare providers.
            </p>
            
            <div class="auth-features">
                <div class="feature-item">
                    <div class="feature-icon">
                        <i class="fas fa-calendar-check"></i>
                    </div>
                    <div class="feature-content">
                        <h3>Book Appointments</h3>
                        <p>Schedule visits with specialists at your convenience</p>
                    </div>
                </div>
                
                <div class="feature-item">
                    <div class="feature-icon">
                        <i class="fas fa-file-medical"></i>
                    </div>
                    <div class="feature-content">
                        <h3>Access Medical Records</h3>
                        <p>View test results and medical history anytime</p>
                    </div>
                </div>
                
                <div class="feature-item">
                    <div class="feature-icon">
                        <i class="fas fa-comments"></i>
                    </div>
                    <div class="feature-content">
                        <h3>Secure Messaging</h3>
                        <p>Communicate directly with your healthcare team</p>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Right Side - Login/Register Forms -->
        <div class="auth-right">
            <div class="auth-header">
                <h2 class="auth-title" id="formTitle">
                    <?php echo $activeTab === 'login' ? 'Welcome Back' : ($activeTab === 'register' ? 'Create Account' : 'Reset Password'); ?>
                </h2>
                <p class="auth-subtitle" id="formSubtitle">
                    <?php echo $activeTab === 'login' ? 'Sign in to your account to continue' : ($activeTab === 'register' ? 'Sign up for a new patient account' : 'Enter your email to reset your password'); ?>
                </p>
            </div>
            
            <!-- Notification Area -->
            <?php if ($error): ?>
                <div class="notification error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="notification success"><?php echo htmlspecialchars($success); ?></div>
            <?php endif; ?>
            
            <!-- Tabs for Login/Register -->
            <div class="auth-tabs">
                <div class="auth-tab <?php echo $activeTab === 'login' ? 'active' : ''; ?>" id="loginTab">Login</div>
                <div class="auth-tab <?php echo $activeTab === 'register' ? 'active' : ''; ?>" id="registerTab">Register</div>
            </div>
            
            <!-- Login Form -->
            <form class="auth-form auth-content <?php echo $activeTab === 'login' ? 'active' : ''; ?>" id="loginForm" method="POST">
                <input type="hidden" name="login" value="1">
                <div class="form-group">
                    <label for="loginEmail" class="form-label">Email Address</label>
                    <div class="input-with-icon">
                        <i class="fas fa-envelope input-icon"></i>
                        <input type="email" id="loginEmail" name="email" class="form-control" placeholder="Enter your email" value="<?php echo htmlspecialchars($defaultEmail); ?>" required>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="loginPassword" class="form-label">Password</label>
                    <div class="input-with-icon">
                        <i class="fas fa-lock input-icon"></i>
                        <input type="password" id="loginPassword" name="password" class="form-control" placeholder="Enter your password" required>
                        <button type="button" class="password-toggle" id="loginPasswordToggle">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>
                
                <div class="form-options">
                    <div class="remember-me">
                        <input type="checkbox" id="rememberMe" name="remember_me">
                        <label for="rememberMe">Remember me</label>
                    </div>
                    <a href="#" class="forgot-password" id="forgotPassword">Forgot password?</a>
                </div>
                
                <button type="submit" class="btn btn-primary">Sign In</button>
                
                <div class="auth-divider">
                    <span>Or continue with</span>
                </div>
                
                <button type="button" class="btn btn-outline">
                    <i class="fab fa-google" style="margin-right: 8px;"></i> Google
                </button>
            </form>
            
            <!-- Register Form -->
            <form class="auth-form auth-content <?php echo $activeTab === 'register' ? 'active' : ''; ?>" id="registerForm" method="POST">
                <input type="hidden" name="register" value="1">
                <div class="form-row">
                    <div class="form-group">
                        <label for="firstName" class="form-label">First Name</label>
                        <input type="text" id="firstName" name="first_name" class="form-control" placeholder="First name" value="<?php echo htmlspecialchars($defaultFirstName); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="lastName" class="form-label">Last Name</label>
                        <input type="text" id="lastName" name="last_name" class="form-control" placeholder="Last name" value="<?php echo htmlspecialchars($defaultLastName); ?>" required>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="registerEmail" class="form-label">Email Address</label>
                    <div class="input-with-icon">
                        <i class="fas fa-envelope input-icon"></i>
                        <input type="email" id="registerEmail" name="email" class="form-control" placeholder="Enter your email" value="<?php echo htmlspecialchars($defaultEmail); ?>" required>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="phone" class="form-label">Phone Number</label>
                    <div class="input-with-icon">
                        <i class="fas fa-phone input-icon"></i>
                        <input type="tel" id="phone" name="phone" class="form-control" placeholder="Enter your phone number" value="<?php echo htmlspecialchars($defaultPhone); ?>" required>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="registerPassword" class="form-label">Password</label>
                    <div class="input-with-icon">
                        <i class="fas fa-lock input-icon"></i>
                        <input type="password" id="registerPassword" name="password" class="form-control" placeholder="Create a password" required>
                        <button type="button" class="password-toggle" id="registerPasswordToggle">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="confirmPassword" class="form-label">Confirm Password</label>
                    <div class="input-with-icon">
                        <i class="fas fa-lock input-icon"></i>
                        <input type="password" id="confirmPassword" name="confirm_password" class="form-control" placeholder="Confirm your password" required>
                        <button type="button" class="password-toggle" id="confirmPasswordToggle">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="dob" class="form-label">Date of Birth</label>
                    <input type="date" id="dob" name="date_of_birth" class="form-control" value="<?php echo htmlspecialchars($defaultDob); ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="gender" class="form-label">Gender</label>
                    <select id="gender" name="gender" class="form-control" required>
                        <option value="">Select gender</option>
                        <option value="male" <?php echo $defaultGender === 'male' ? 'selected' : ''; ?>>Male</option>
                        <option value="female" <?php echo $defaultGender === 'female' ? 'selected' : ''; ?>>Female</option>
                        <option value="other" <?php echo $defaultGender === 'other' ? 'selected' : ''; ?>>Other</option>
                        <option value="prefer-not-to-say" <?php echo $defaultGender === 'prefer-not-to-say' ? 'selected' : ''; ?>>Prefer not to say</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="address" class="form-label">Address (Optional)</label>
                    <textarea id="address" name="address" class="form-control" rows="3" placeholder="Enter your address"><?php echo htmlspecialchars($defaultAddress); ?></textarea>
                </div>
                
                <div class="form-group">
                    <input type="checkbox" id="agreeTerms" name="agree_terms" required>
                    <label for="agreeTerms">I agree to the <a href="#" class="auth-link">Terms of Service</a> and <a href="#" class="auth-link">Privacy Policy</a></label>
                </div>
                
                <button type="submit" class="btn btn-primary">Create Account</button>
            </form>
            
            <!-- Forgot Password Form -->
            <form class="auth-form auth-content <?php echo $activeTab === 'forgot' ? 'active' : ''; ?>" id="forgotPasswordForm" method="POST">
                <input type="hidden" name="forgot_password" value="1">
                <div class="form-group">
                    <label for="forgotEmail" class="form-label">Email Address</label>
                    <div class="input-with-icon">
                        <i class="fas fa-envelope input-icon"></i>
                        <input type="email" id="forgotEmail" name="email" class="form-control" placeholder="Enter your email" value="<?php echo htmlspecialchars($defaultEmail); ?>" required>
                    </div>
                </div>
                
                <p style="margin-bottom: 20px; color: var(--gray); font-size: 0.9rem;">
                    Enter your email address and we'll send you a link to reset your password.
                </p>
                
                <button type="submit" class="btn btn-primary">Send Reset Link</button>
                
                <div class="auth-footer">
                    <p>Remember your password? <a href="#" class="auth-link" id="backToLogin">Back to login</a></p>
                </div>
            </form>
            
            <!-- Footer Links -->
            <div class="auth-footer" id="authFooter" style="<?php echo $activeTab === 'forgot' ? 'display: none;' : ''; ?>">
                <p id="footerText">
                    <?php if ($activeTab === 'login'): ?>
                        Don't have an account? <a href="#" class="auth-link" id="toggleForm">Sign up</a>
                    <?php else: ?>
                        Already have an account? <a href="#" class="auth-link" id="toggleForm">Sign in</a>
                    <?php endif; ?>
                </p>
            </div>
        </div>
    </div>

    <script>
        // DOM Elements
        const loginTab = document.getElementById('loginTab');
        const registerTab = document.getElementById('registerTab');
        const loginForm = document.getElementById('loginForm');
        const registerForm = document.getElementById('registerForm');
        const forgotPasswordForm = document.getElementById('forgotPasswordForm');
        const formTitle = document.getElementById('formTitle');
        const formSubtitle = document.getElementById('formSubtitle');
        const toggleForm = document.getElementById('toggleForm');
        const footerText = document.getElementById('footerText');
        const authFooter = document.getElementById('authFooter');
        const forgotPasswordLink = document.getElementById('forgotPassword');
        const backToLogin = document.getElementById('backToLogin');
        
        // Password toggle functionality
        const setupPasswordToggle = (passwordFieldId, toggleButtonId) => {
            const passwordField = document.getElementById(passwordFieldId);
            const toggleButton = document.getElementById(toggleButtonId);
            
            if (passwordField && toggleButton) {
                toggleButton.addEventListener('click', () => {
                    const type = passwordField.getAttribute('type') === 'password' ? 'text' : 'password';
                    passwordField.setAttribute('type', type);
                    toggleButton.innerHTML = type === 'password' ? '<i class="fas fa-eye"></i>' : '<i class="fas fa-eye-slash"></i>';
                });
            }
        };
        
        // Initialize password toggles
        setupPasswordToggle('loginPassword', 'loginPasswordToggle');
        setupPasswordToggle('registerPassword', 'registerPasswordToggle');
        setupPasswordToggle('confirmPassword', 'confirmPasswordToggle');
        
        // Switch between login and register forms
        const showLoginForm = () => {
            loginTab.classList.add('active');
            registerTab.classList.remove('active');
            loginForm.classList.add('active');
            registerForm.classList.remove('active');
            forgotPasswordForm.classList.remove('active');
            formTitle.textContent = 'Welcome Back';
            formSubtitle.textContent = 'Sign in to your account to continue';
            footerText.innerHTML = 'Don\'t have an account? <a href="#" class="auth-link" id="toggleForm">Sign up</a>';
            authFooter.style.display = 'block';
            
            // Update URL without page reload
            history.replaceState(null, null, '?tab=login');
        };
        
        const showRegisterForm = () => {
            registerTab.classList.add('active');
            loginTab.classList.remove('active');
            registerForm.classList.add('active');
            loginForm.classList.remove('active');
            forgotPasswordForm.classList.remove('active');
            formTitle.textContent = 'Create Account';
            formSubtitle.textContent = 'Sign up for a new patient account';
            footerText.innerHTML = 'Already have an account? <a href="#" class="auth-link" id="toggleForm">Sign in</a>';
            authFooter.style.display = 'block';
            
            // Update URL without page reload
            history.replaceState(null, null, '?tab=register');
        };
        
        const showForgotPasswordForm = () => {
            loginTab.classList.remove('active');
            registerTab.classList.remove('active');
            loginForm.classList.remove('active');
            registerForm.classList.remove('active');
            forgotPasswordForm.classList.add('active');
            formTitle.textContent = 'Reset Password';
            formSubtitle.textContent = 'Enter your email to reset your password';
            authFooter.style.display = 'none';
            
            // Update URL without page reload
            history.replaceState(null, null, '?tab=forgot');
        };
        
        // Event listeners for tab switching
        loginTab.addEventListener('click', showLoginForm);
        registerTab.addEventListener('click', showRegisterForm);
        
        toggleForm.addEventListener('click', (e) => {
            e.preventDefault();
            if (loginForm.classList.contains('active')) {
                showRegisterForm();
            } else {
                showLoginForm();
            }
        });
        
        forgotPasswordLink.addEventListener('click', (e) => {
            e.preventDefault();
            showForgotPasswordForm();
        });
        
        backToLogin.addEventListener('click', (e) => {
            e.preventDefault();
            showLoginForm();
        });
        
        // Set minimum and maximum dates for date of birth
        const dobField = document.getElementById('dob');
        if (dobField) {
            const today = new Date();
            const minDate = new Date(today.getFullYear() - 100, today.getMonth(), today.getDate());
            const maxDate = new Date(today.getFullYear() - 18, today.getMonth(), today.getDate());
            
            dobField.setAttribute('min', minDate.toISOString().split('T')[0]);
            dobField.setAttribute('max', maxDate.toISOString().split('T')[0]);
        }
        
        // Auto-hide notifications after 5 seconds
        setTimeout(() => {
            const notifications = document.querySelectorAll('.notification');
            notifications.forEach(notification => {
                if (notification.style.display !== 'none') {
                    notification.style.opacity = '0';
                    setTimeout(() => {
                        notification.style.display = 'none';
                    }, 500);
                }
            });
        }, 5000);
        
        // Check URL parameters for active tab
        const urlParams = new URLSearchParams(window.location.search);
        const tabParam = urlParams.get('tab');
        if (tabParam === 'register') {
            showRegisterForm();
        } else if (tabParam === 'forgot') {
            showForgotPasswordForm();
        }
    </script>
</body>
</html>