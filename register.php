<?php
require_once 'config.php';

// Redirect if already logged in
if (is_logged_in()) {
    header('Location: dashboard.php');
    exit();
}

$page_title = "Create Account";
$error_message = '';

// Handle registration form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once 'auth.php';
    
    $auth = new Auth($conn);
    $result = $auth->register(
        $_POST['username'],
        $_POST['email'],
        $_POST['password'],
        $_POST['full_name']
    );
    
    if ($result['success']) {
        header('Location: dashboard.php');
        exit();
    } else {
        $error_message = $result['message'];
    }
}
?>
<?php include 'header.php'; ?>

<div class="auth-container">
    <div class="auth-wrapper">
        <div class="auth-card">
            <div class="auth-header">
                <div class="auth-logo">
                    <h1>Zenith Canvas</h1>
                </div>
                <p class="auth-subtitle">Create your personal diary account</p>
            </div>
            
            <form method="POST" action="" class="auth-form">
                <?php if ($error_message): ?>
                    <div class="alert alert-error">
                        <i class="fas fa-exclamation-circle"></i>
                        <?php echo htmlspecialchars($error_message); ?>
                    </div>
                <?php endif; ?>
                
                <div class="form-group">
                    <label for="full_name">Full Name</label>
                    <input type="text" id="full_name" name="full_name" class="form-control" required 
                           value="<?php echo $_POST['full_name'] ?? ''; ?>">
                </div>
                
                <div class="form-group">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" class="form-control" required 
                           value="<?php echo $_POST['username'] ?? ''; ?>">
                    <small class="form-text">Choose a unique username for your account</small>
                </div>
                
                <div class="form-group">
                    <label for="email">Email Address</label>
                    <input type="email" id="email" name="email" class="form-control" required 
                           value="<?php echo $_POST['email'] ?? ''; ?>">
                    <small class="form-text">We'll never share your email with anyone else</small>
                </div>
                
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" class="form-control" required 
                           data-min-length="8">
                    <small class="form-text">Minimum 8 characters with letters and numbers</small>
                </div>
                
                <div class="form-group">
                    <label for="confirm_password">Confirm Password</label>
                    <input type="password" id="confirm_password" name="confirm_password" class="form-control" required>
                </div>
                
                <div class="form-options">
                    <label class="checkbox">
                        <input type="checkbox" name="terms" required>
                        <span>I agree to the <a href="#">Terms of Service</a> and <a href="#">Privacy Policy</a></span>
                    </label>
                </div>
                
                <button type="submit" class="btn">
                    <i class="fas fa-user-plus"></i> Create Account
                </button>
                
                <div class="auth-divider">
                    <span>Already have an account?</span>
                </div>
                
                <a href="login.php" class="btn btn-secondary">
                    <i class="fas fa-sign-in-alt"></i> Sign In Instead
                </a>
            </form>
            
            <div class="demo-download">
                <p><a href="index.php"><i class="fas fa-arrow-left"></i> Back to Home</a></p>
            </div>
        </div>
        
        <div class="auth-features">
            <div class="feature-highlight">
                <i class="fas fa-star"></i>
                <h3>Why Join Zenith Canvas?</h3>
                <p>Experience the future of digital journaling with AI-powered insights and beautiful organization tools.</p>
            </div>
            
            <div class="benefits-list">
                <div class="benefit">
                    <i class="fas fa-check-circle"></i>
                    <span>Unlimited diary entries</span>
                </div>
                <div class="benefit">
                    <i class="fas fa-check-circle"></i>
                    <span>AI sentiment analysis</span>
                </div>
                <div class="benefit">
                    <i class="fas fa-check-circle"></i>
                    <span>Color-coded organization</span>
                </div>
                <div class="benefit">
                    <i class="fas fa-check-circle"></i>
                    <span>Advanced search capabilities</span>
                </div>
                <div class="benefit">
                    <i class="fas fa-check-circle"></i>
                    <span>Data export options</span>
                </div>
                <div class="benefit">
                    <i class="fas fa-check-circle"></i>
                    <span>24/7 access from any device</span>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
/* Import font Poppins dan Playfair Display dari Google Fonts */
@import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap');
@import url('https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;500;600;700&display=swap');

/* Variabel warna biru pastel yang dominan dan lembut */
:root {
    --primary-blue: #60a5fa;
    --secondary-blue: #93c5fd;
    --light-blue: #dbeafe;
    --dark-blue: #2563eb;
    --accent-blue: #bfdbfe;
    --bg-primary: linear-gradient(135deg, #eff6ff 0%, #dbeafe 100%);
    --bg-card: linear-gradient(135deg, #ffffff 0%, #f0f9ff 100%);
    --text-primary: #374151;
    --text-secondary: #6b7280;
    --text-muted: #9ca3af;
    --border-color: #e5e7eb;
    --shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
    --shadow-hover: 0 10px 15px -3px rgba(0, 0, 0, 0.05);
    --shadow-lg: 0 20px 25px -5px rgba(0, 0, 0, 0.1);
}

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: 'Poppins', sans-serif;
    background: var(--bg-primary);
    color: var(--text-primary);
    line-height: 1.6;
    min-height: 100vh;
    font-weight: 400;
}

/* Auth Container dengan Background Dinamis */
.auth-container {
    min-height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 2rem;
    background: var(--bg-primary);
    position: relative;
    overflow: hidden;
}

.auth-container::before {
    content: '';
    position: absolute;
    top: -50%;
    right: -50%;
    width: 200px;
    height: 200px;
    background: radial-gradient(circle, rgba(96, 165, 250, 0.15) 0%, transparent 70%);
    border-radius: 50%;
}

.auth-container::after {
    content: '';
    position: absolute;
    bottom: -30%;
    left: -30%;
    width: 150px;
    height: 150px;
    background: radial-gradient(circle, rgba(147, 197, 253, 0.1) 0%, transparent 70%);
    border-radius: 50%;
}

.auth-wrapper {
    display: flex;
    flex-direction: row;
    align-items: center;
    gap: 4rem;
    max-width: 1000px;
    width: 100%;
    z-index: 2;
    position: relative;
}

/* Auth Card dengan Highlight */
.auth-card {
    background: var(--bg-card);
    border-radius: 24px;
    padding: 3rem;
    width: 100%;
    max-width: 450px;
    border: 2px solid var(--primary-blue);
    box-shadow: var(--shadow-lg);
    position: relative;
    overflow: hidden;
}

.auth-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 6px;
    background: linear-gradient(90deg, var(--primary-blue) 0%, var(--secondary-blue) 50%, var(--primary-blue) 100%);
    box-shadow: 0 4px 12px rgba(96, 165, 250, 0.4);
}

.auth-header {
    text-align: center;
    margin-bottom: 2.5rem;
    position: relative;
}

.auth-logo {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0.5rem;
    margin-bottom: 1.5rem;
    position: relative;
}

/* Logo Text dengan Highlight Gradient */
.auth-logo h1 {
    font-family: 'Playfair Display', serif;
    font-size: 3rem;
    font-weight: 700;
    background: linear-gradient(135deg, var(--primary-blue) 0%, var(--secondary-blue) 50%, var(--dark-blue) 100%);
    -webkit-background-clip: text;
    background-clip: text;
    -webkit-text-fill-color: transparent;
    position: relative;
    display: inline-block;
    text-shadow: 0 2px 4px rgba(96, 165, 250, 0.1);
}

/* Highlight Underline Effect */
.auth-logo h1::after {
    content: '';
    position: absolute;
    bottom: -10px;
    left: 0;
    width: 100%;
    height: 4px;
    background: linear-gradient(90deg, 
        transparent, 
        var(--primary-blue) 20%, 
        var(--secondary-blue) 50%, 
        var(--primary-blue) 80%, 
        transparent
    );
    border-radius: 2px;
    box-shadow: 0 4px 12px rgba(96, 165, 250, 0.3);
    transform: scaleX(0.8);
    transition: transform 0.3s ease;
}

.auth-logo:hover h1::after {
    transform: scaleX(1);
}

.auth-subtitle {
    color: var(--text-secondary);
    font-size: 1.2rem;
    font-weight: 400;
    font-family: 'Poppins', sans-serif;
    padding: 1rem 2rem;
    background: rgba(96, 165, 250, 0.08);
    border-radius: 16px;
    border: 1px solid rgba(96, 165, 250, 0.2);
    display: inline-block;
    position: relative;
    box-shadow: var(--shadow);
}

.auth-subtitle::before {
    content: '';
    position: absolute;
    left: 0;
    top: 0;
    bottom: 0;
    width: 4px;
    background: linear-gradient(to bottom, var(--primary-blue) 0%, var(--secondary-blue) 100%);
    border-radius: 4px 0 0 4px;
}

/* Form Styling dengan Highlight */
.auth-form {
    position: relative;
    z-index: 2;
}

.auth-form .alert {
    padding: 1.25rem 1.5rem;
    border-radius: 14px;
    margin-bottom: 2rem;
    display: flex;
    align-items: center;
    gap: 1rem;
    background: rgba(239, 68, 68, 0.08);
    border: 1px solid rgba(239, 68, 68, 0.2);
    border-left: 4px solid #ef4444;
    color: #dc2626;
    font-weight: 500;
    font-family: 'Poppins', sans-serif;
    position: relative;
    overflow: hidden;
}

.alert::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 2px;
    background: linear-gradient(90deg, transparent, #ef4444, transparent);
}

.alert i {
    font-size: 1.2rem;
}

.form-group {
    margin-bottom: 2rem;
    position: relative;
}

.form-group label {
    display: block;
    margin-bottom: 0.75rem;
    color: var(--text-primary);
    font-weight: 600;
    font-size: 1rem;
    font-family: 'Poppins', sans-serif;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.form-group label::before {
    content: '•';
    color: var(--primary-blue);
    font-weight: bold;
    font-size: 1.2rem;
}

.form-control {
    width: 100%;
    padding: 1rem 1.25rem;
    background: #ffffff;
    border: 2px solid var(--border-color);
    border-radius: 12px;
    color: var(--text-primary);
    font-size: 1rem;
    font-family: 'Poppins', sans-serif;
    font-weight: 400;
    transition: all 0.3s ease;
    box-shadow: var(--shadow);
}

.form-control:focus {
    outline: none;
    border-color: var(--primary-blue);
    box-shadow: 0 0 0 4px rgba(96, 165, 250, 0.15);
    background: #ffffff;
    transform: translateY(-2px);
}

.form-control:hover {
    border-color: var(--secondary-blue);
}

.form-text {
    display: block;
    margin-top: 0.75rem;
    color: var(--text-muted);
    font-size: 0.9rem;
    font-family: 'Poppins', sans-serif;
    padding: 0.5rem 0.75rem;
    background: rgba(96, 165, 250, 0.05);
    border-radius: 6px;
    border: 1px solid rgba(96, 165, 250, 0.1);
}

/* Form Options dengan Highlight */
.form-options {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 2.5rem;
    padding: 1rem 1.5rem;
    background: rgba(96, 165, 250, 0.05);
    border-radius: 12px;
    border: 1px solid rgba(96, 165, 250, 0.1);
}

.checkbox {
    display: flex;
    align-items: flex-start;
    gap: 0.75rem;
    cursor: pointer;
    color: var(--text-primary);
    font-size: 0.95rem;
    font-weight: 500;
    font-family: 'Poppins', sans-serif;
    line-height: 1.5;
}

.checkbox input {
    width: 18px;
    height: 18px;
    accent-color: var(--primary-blue);
    cursor: pointer;
    margin-top: 0.25rem;
    flex-shrink: 0;
}

.checkbox a {
    color: var(--primary-blue);
    text-decoration: none;
    font-weight: 600;
    position: relative;
    padding: 0 0.25rem;
    transition: all 0.3s ease;
}

.checkbox a::after {
    content: '';
    position: absolute;
    bottom: 0;
    left: 0.25rem;
    right: 0.25rem;
    height: 2px;
    background: linear-gradient(90deg, var(--primary-blue) 0%, var(--secondary-blue) 100%);
    transform: scaleX(0);
    transition: transform 0.3s ease;
    border-radius: 1px;
}

.checkbox a:hover {
    color: var(--dark-blue);
}

.checkbox a:hover::after {
    transform: scaleX(1);
}

/* Buttons dengan Highlight */
.btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 0.75rem;
    padding: 1rem 1.5rem;
    border-radius: 12px;
    font-weight: 700;
    text-decoration: none;
    border: none;
    cursor: pointer;
    transition: all 0.3s ease;
    font-size: 1.1rem;
    font-family: 'Poppins', sans-serif;
    box-shadow: var(--shadow);
    background: linear-gradient(135deg, var(--primary-blue) 0%, var(--secondary-blue) 100%);
    color: white;
    width: 100%;
    margin-bottom: 1.5rem;
    position: relative;
    overflow: hidden;
}

.btn:hover {
    transform: translateY(-3px);
    box-shadow: 0 15px 30px rgba(96, 165, 250, 0.4);
    background: linear-gradient(135deg, var(--secondary-blue) 0%, var(--dark-blue) 100%);
}

.btn i {
    font-size: 1.2rem;
}

.btn-secondary {
    background: linear-gradient(135deg, var(--light-blue) 0%, var(--accent-blue) 100%);
    color: var(--text-primary);
    border: 2px solid var(--primary-blue);
}

.btn-secondary:hover {
    background: linear-gradient(135deg, var(--primary-blue) 0%, var(--secondary-blue) 100%);
    color: white;
}

.auth-divider {
    text-align: center;
    margin: 2rem 0;
    position: relative;
}

.auth-divider::before {
    content: '';
    position: absolute;
    top: 50%;
    left: 0;
    right: 0;
    height: 1px;
    background: linear-gradient(90deg, transparent, var(--primary-blue), transparent);
}

.auth-divider span {
    background: var(--bg-card);
    padding: 0 1.5rem;
    color: var(--text-muted);
    position: relative;
    z-index: 1;
    font-size: 0.9rem;
    font-weight: 500;
    font-family: 'Poppins', sans-serif;
    text-transform: uppercase;
    letter-spacing: 1px;
}

/* Demo Info dengan Highlight */
.demo-download {
    margin-top: 2.5rem;
    padding-top: 1.5rem;
    border-top: 2px solid rgba(96, 165, 250, 0.2);
    text-align: center;
    color: var(--text-primary);
    font-size: 1rem;
    font-weight: 500;
    font-family: 'Poppins', sans-serif;
    background: rgba(96, 165, 250, 0.05);
    padding: 1.5rem;
    border-radius: 12px;
    border: 1px solid rgba(96, 165, 250, 0.1);
}

.demo-download p {
    margin-bottom: 0.75rem;
}

.demo-download a {
    color: var(--primary-blue);
    text-decoration: none;
    font-weight: 600;
    transition: all 0.3s ease;
    position: relative;
    padding: 0.25rem 0;
}

.demo-download a:hover {
    color: var(--dark-blue);
}

.demo-download a i {
    margin-right: 0.5rem;
    transition: transform 0.3s ease;
}

.demo-download a:hover i {
    transform: translateX(-3px);
}

/* Auth Features dengan Highlight */
.auth-features {
    max-width: 400px;
    width: 100%;
}

.feature-highlight {
    background: var(--bg-card);
    border-radius: 20px;
    padding: 2.5rem 2rem;
    margin-bottom: 2rem;
    border: 2px solid rgba(96, 165, 250, 0.15);
    box-shadow: var(--shadow-lg);
    transition: all 0.3s ease;
    position: relative;
    overflow: hidden;
}

.feature-highlight::before {
    content: '';
    position: absolute;
    left: 0;
    top: 0;
    bottom: 0;
    width: 6px;
    background: linear-gradient(to bottom, var(--primary-blue) 0%, var(--secondary-blue) 100%);
}

.feature-highlight:hover {
    transform: translateY(-5px);
    box-shadow: 0 20px 40px rgba(96, 165, 250, 0.25);
    border-color: var(--primary-blue);
}

.feature-highlight i {
    font-size: 2.5rem;
    margin-bottom: 1.5rem;
    background: linear-gradient(135deg, var(--primary-blue) 0%, var(--secondary-blue) 100%);
    -webkit-background-clip: text;
    background-clip: text;
    -webkit-text-fill-color: transparent;
    display: block;
}

.feature-highlight h3 {
    font-size: 1.4rem;
    margin-bottom: 1rem;
    color: var(--text-primary);
    font-weight: 700;
    font-family: 'Playfair Display', serif;
    position: relative;
    display: inline-block;
}

.feature-highlight h3::after {
    content: '';
    position: absolute;
    bottom: -6px;
    left: 0;
    width: 40px;
    height: 3px;
    background: linear-gradient(90deg, var(--primary-blue) 0%, var(--secondary-blue) 100%);
    border-radius: 2px;
    transition: width 0.3s ease;
}

.feature-highlight:hover h3::after {
    width: 100%;
}

.feature-highlight p {
    color: var(--text-secondary);
    font-size: 1.05rem;
    line-height: 1.7;
    font-weight: 400;
    font-family: 'Poppins', sans-serif;
    margin: 0;
}

/* Benefits List dengan Highlight */
.benefits-list {
    display: flex;
    flex-direction: column;
    gap: 0.75rem;
    margin-top: 1.5rem;
}

.benefit {
    display: flex;
    align-items: center;
    gap: 1rem;
    padding: 1rem 1.25rem;
    background: rgba(96, 165, 250, 0.05);
    border-radius: 12px;
    border: 1px solid rgba(96, 165, 250, 0.1);
    transition: all 0.3s ease;
    position: relative;
    overflow: hidden;
}

.benefit::before {
    content: '';
    position: absolute;
    left: 0;
    top: 0;
    bottom: 0;
    width: 4px;
    background: linear-gradient(to bottom, var(--primary-blue) 0%, var(--secondary-blue) 100%);
    transform: scaleY(0);
    transition: transform 0.3s ease;
}

.benefit:hover {
    background: rgba(96, 165, 250, 0.1);
    transform: translateX(5px);
    box-shadow: 0 8px 20px rgba(96, 165, 250, 0.15);
}

.benefit:hover::before {
    transform: scaleY(1);
}

.benefit i {
    color: var(--primary-blue);
    font-size: 1.2rem;
    background: rgba(96, 165, 250, 0.1);
    width: 32px;
    height: 32px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 50%;
    flex-shrink: 0;
    transition: all 0.3s ease;
}

.benefit:hover i {
    background: linear-gradient(135deg, var(--primary-blue) 0%, var(--secondary-blue) 100%);
    color: white;
    transform: scale(1.1);
}

.benefit span {
    color: var(--text-primary);
    font-size: 1rem;
    font-weight: 500;
    font-family: 'Poppins', sans-serif;
    flex: 1;
}

/* Responsive Design */
@media (max-width: 1024px) {
    .auth-wrapper {
        gap: 3rem;
    }
    
    .auth-card {
        padding: 2.5rem;
    }
    
    .auth-logo h1 {
        font-size: 2.8rem;
    }
    
    .feature-highlight {
        padding: 2rem 1.5rem;
    }
}

@media (max-width: 768px) {
    .auth-container {
        padding: 1.5rem;
    }
    
    .auth-wrapper {
        flex-direction: column;
        gap: 3rem;
    }
    
    .auth-card {
        padding: 2rem;
        max-width: 100%;
    }
    
    .auth-features {
        max-width: 100%;
    }
    
    .auth-logo h1 {
        font-size: 2.4rem;
    }
    
    .auth-subtitle {
        font-size: 1.1rem;
        padding: 0.875rem 1.5rem;
    }
    
    .form-group {
        margin-bottom: 1.5rem;
    }
    
    .form-control {
        padding: 0.875rem 1rem;
    }
    
    .btn {
        padding: 0.875rem 1.25rem;
        font-size: 1rem;
    }
    
    .feature-highlight {
        padding: 1.75rem 1.5rem;
        margin-bottom: 1.5rem;
    }
    
    .feature-highlight i {
        font-size: 2rem;
    }
    
    .feature-highlight h3 {
        font-size: 1.2rem;
    }
    
    .benefit {
        padding: 0.875rem 1rem;
    }
}

@media (max-width: 480px) {
    .auth-container {
        padding: 1rem;
    }
    
    .auth-card {
        padding: 1.75rem;
        border-radius: 20px;
    }
    
    .auth-logo h1 {
        font-size: 2rem;
    }
    
    .auth-subtitle {
        font-size: 1rem;
        padding: 0.75rem 1rem;
    }
    
    .form-options {
        padding: 1rem;
    }
    
    .checkbox {
        align-items: flex-start;
    }
    
    .feature-highlight {
        padding: 1.5rem 1.25rem;
    }
    
    .benefit {
        padding: 0.75rem;
    }
    
    .benefit i {
        width: 28px;
        height: 28px;
        font-size: 1rem;
    }
}

/* Scrollbar Styling */
::-webkit-scrollbar {
    width: 8px;
}

::-webkit-scrollbar-track {
    background: var(--light-blue);
    border-radius: 4px;
}

::-webkit-scrollbar-thumb {
    background: linear-gradient(135deg, var(--primary-blue) 0%, var(--secondary-blue) 100%);
    border-radius: 4px;
}

::-webkit-scrollbar-thumb:hover {
    background: linear-gradient(135deg, var(--secondary-blue) 0%, var(--dark-blue) 100%);
}

/* Accessibility */
@media (prefers-reduced-motion: reduce) {
    .auth-logo h1::after,
    .feature-highlight,
    .form-control,
    .btn,
    .benefit,
    .checkbox a,
    .demo-download a i {
        transition: none !important;
    }
    
    .btn:hover,
    .feature-highlight:hover,
    .form-control:focus,
    .benefit:hover {
        transform: none !important;
    }
    
    .feature-highlight:hover h3::after {
        width: 40px !important;
    }
    
    .benefit:hover::before {
        transform: scaleY(0) !important;
    }
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const password = document.getElementById('password');
    const confirmPassword = document.getElementById('confirm_password');
    
    function validatePassword() {
        if (password.value !== confirmPassword.value) {
            confirmPassword.setCustomValidity("Passwords don't match");
        } else {
            confirmPassword.setCustomValidity('');
        }
    }
    
    password.addEventListener('change', validatePassword);
    confirmPassword.addEventListener('keyup', validatePassword);
});
</script>