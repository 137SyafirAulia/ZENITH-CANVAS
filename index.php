<?php
require_once 'config.php';

// Redirect to dashboard if logged in
if (is_logged_in()) {
    header('Location: dashboard.php');
    exit();
}

$page_title = "Welcome to Zenith Canvas";
?>
<?php include 'header.php'; ?>

<div class="landing-page">
    <div class="landing-container">
        <div class="landing-header">
            <div class="landing-logo">
                <h1>Zenith Canvas</h1>
            </div>
            <p class="landing-subtitle">Your personal online diary with intelligent insights</p>
        </div>
        
        <div class="landing-hero">
            <div class="hero-content">
                <h2>Capture Your Thoughts,<br>Organize Your Life</h2>
                <p>Zenith Canvas is more than just a diary. It's an intelligent platform that helps you understand your thoughts through sentiment analysis, color-coded organization, and powerful search capabilities.</p>
                
                <div class="hero-features">
                    <div class="feature">
                        <i class="fas fa-palette"></i>
                        <h4>Color Coding</h4>
                        <p>Organize entries by mood with visual color tags</p>
                    </div>
                    <div class="feature">
                        <i class="fas fa-brain"></i>
                        <h4>AI Insights</h4>
                        <p>Sentiment analysis powered by Python AI</p>
                    </div>
                    <div class="feature">
                        <i class="fas fa-shield-alt"></i>
                        <h4>Privacy First</h4>
                        <p>Your thoughts are safe with encrypted storage</p>
                    </div>
                </div>
            </div>
            
            <div class="hero-actions">
                <div class="action-card">
                    <h3>Start Your Journey</h3>
                    <p>Join thousands who have found clarity through journaling</p>
                    
                    <div class="action-buttons">
                        <a href="register.php" class="btn btn-primary btn-lg">
                            <i class="fas fa-user-plus"></i> Create Account
                        </a>
                        <a href="login.php" class="btn btn-secondary btn-lg">
                            <i class="fas fa-sign-in-alt"></i> Sign In
                        </a>
                    </div>
                    
                    <div class="demo-info">
                        <p><strong>Demo Account:</strong> demo / zenith123</p>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="landing-stats">
            <div class="stat">
                <h3>10,000+</h3>
                <p>Entries Written</p>
            </div>
            <div class="stat">
                <h3>99.9%</h3>
                <p>Uptime</p>
            </div>
            <div class="stat">
                <h3>256-bit</h3>
                <p>Encryption</p>
            </div>
            <div class="stat">
                <h3>24/7</h3>
                <p>Access Anywhere</p>
            </div>
        </div>
    </div>
</div>
<style>
/* Import font dari Google Fonts */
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
    
    --gradient-1: linear-gradient(135deg, #60a5fa 0%, #93c5fd 100%);
    --gradient-2: linear-gradient(135deg, #dbeafe 0%, #bfdbfe 100%);
    --gradient-3: linear-gradient(135deg, #93c5fd 0%, #60a5fa 100%);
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

/* Typography */
h1, h2, h3, h4, h5, h6 {
    font-family: 'Playfair Display', serif;
    font-weight: 600;
}

/* Buttons */
.btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 0.5rem;
    padding: 0.875rem 1.5rem;
    border-radius: 10px;
    font-weight: 600;
    text-decoration: none;
    border: none;
    cursor: pointer;
    transition: all 0.3s ease;
    font-size: 1rem;
    font-family: 'Poppins', sans-serif;
    box-shadow: var(--shadow);
}

.btn:hover {
    transform: translateY(-2px);
    box-shadow: var(--shadow-hover);
}

.btn-primary {
    background: linear-gradient(135deg, var(--primary-blue) 0%, var(--secondary-blue) 100%);
    color: white;
    position: relative;
    overflow: hidden;
}

.btn-primary::before {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.3), transparent);
    transition: left 0.5s ease;
}

.btn-primary:hover::before {
    left: 100%;
}

.btn-primary:hover {
    background: linear-gradient(135deg, var(--secondary-blue) 0%, var(--dark-blue) 100%);
}

.btn-secondary {
    background: linear-gradient(135deg, var(--light-blue) 0%, var(--primary-blue) 100%);
    color: var(--text-primary);
    border: 1px solid var(--primary-blue);
}

.btn-secondary:hover {
    background: linear-gradient(135deg, var(--primary-blue) 0%, var(--secondary-blue) 100%);
    color: white;
}

.btn-lg {
    padding: 1rem 2rem;
    font-size: 1.1rem;
    border-radius: 12px;
}

/* Landing Page */
.landing-page {
    min-height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 2rem;
    background: var(--bg-primary);
    position: relative;
    overflow: hidden;
}

.landing-page::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: 
        radial-gradient(circle at 20% 80%, rgba(96, 165, 250, 0.08) 0%, transparent 50%),
        radial-gradient(circle at 80% 20%, rgba(147, 197, 253, 0.06) 0%, transparent 50%);
}

.landing-container {
    max-width: 1200px;
    width: 100%;
    position: relative;
    z-index: 1;
}

/* Landing Header dengan Highlight */
.landing-header {
    text-align: center;
    margin-bottom: 4rem;
    position: relative;
}

.landing-logo {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 1rem;
    margin-bottom: 1.5rem;
    position: relative;
}

/* Logo Icon tanpa animasi */
.landing-logo i {
    font-size: 3.5rem;
    color: var(--primary-blue);
    background: linear-gradient(135deg, var(--primary-blue) 0%, var(--secondary-blue) 100%);
    -webkit-background-clip: text;
    background-clip: text;
    -webkit-text-fill-color: transparent;
    position: relative;
    display: inline-block;
}

/* Highlight effect untuk logo icon */
.landing-logo i::after {
    content: '';
    position: absolute;
    bottom: -5px;
    left: 10%;
    width: 80%;
    height: 4px;
    background: linear-gradient(90deg, var(--primary-blue) 0%, var(--secondary-blue) 100%);
    border-radius: 2px;
    transform: scaleX(0);
    transition: transform 0.3s ease;
}

.landing-logo:hover i::after {
    transform: scaleX(1);
}

.landing-logo h1 {
    font-family: 'Playfair Display', serif;
    font-size: 3.5rem;
    font-weight: 700;
    background: linear-gradient(135deg, var(--primary-blue) 0%, var(--secondary-blue) 100%);
    -webkit-background-clip: text;
    background-clip: text;
    -webkit-text-fill-color: transparent;
    position: relative;
    display: inline-block;
}

/* Underline highlight untuk judul */
.landing-logo h1::after {
    content: '';
    position: absolute;
    bottom: -10px;
    left: 0;
    width: 100%;
    height: 3px;
    background: linear-gradient(90deg, var(--primary-blue) 0%, var(--secondary-blue) 50%, var(--primary-blue) 100%);
    border-radius: 2px;
    box-shadow: 0 2px 8px rgba(96, 165, 250, 0.4);
}

.landing-subtitle {
    font-size: 1.3rem;
    color: var(--text-secondary);
    max-width: 600px;
    margin: 2rem auto 0;
    font-weight: 400;
    font-family: 'Poppins', sans-serif;
    padding: 1rem 2rem;
    background: linear-gradient(135deg, rgba(96, 165, 250, 0.1) 0%, rgba(147, 197, 253, 0.05) 100%);
    border-radius: 12px;
    border: 1px solid rgba(96, 165, 250, 0.2);
    box-shadow: var(--shadow);
    position: relative;
}

.landing-subtitle::before {
    content: '';
    position: absolute;
    left: 0;
    top: 0;
    bottom: 0;
    width: 4px;
    background: linear-gradient(to bottom, var(--primary-blue) 0%, var(--secondary-blue) 100%);
    border-radius: 4px 0 0 4px;
}

/* Hero Section */
.landing-hero {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 4rem;
    margin-bottom: 4rem;
}

.hero-content h2 {
    font-size: 2.8rem;
    margin-bottom: 1.5rem;
    line-height: 1.2;
    color: var(--text-primary);
    position: relative;
    display: inline-block;
}

.hero-content h2::after {
    content: '';
    position: absolute;
    bottom: -8px;
    left: 0;
    width: 60%;
    height: 4px;
    background: linear-gradient(90deg, var(--primary-blue) 0%, var(--secondary-blue) 100%);
    border-radius: 2px;
    box-shadow: 0 2px 8px rgba(96, 165, 250, 0.3);
}

.hero-content p {
    color: var(--text-secondary);
    margin-bottom: 2rem;
    font-size: 1.2rem;
    line-height: 1.7;
    font-weight: 400;
    font-family: 'Poppins', sans-serif;
    padding: 1.5rem;
    background: rgba(255, 255, 255, 0.9);
    border-radius: 12px;
    border: 1px solid rgba(96, 165, 250, 0.15);
    box-shadow: var(--shadow);
}

/* Hero Features dengan Highlight */
.hero-features {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 1.5rem;
    margin-top: 2rem;
}

.feature {
    background: var(--bg-card);
    padding: 2rem;
    border-radius: 16px;
    border: 1px solid rgba(96, 165, 250, 0.15);
    transition: all 0.3s ease;
    box-shadow: var(--shadow);
    text-align: center;
    position: relative;
    overflow: hidden;
}

.feature::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: linear-gradient(90deg, var(--primary-blue) 0%, var(--secondary-blue) 100%);
}

.feature:hover {
    transform: translateY(-8px);
    border-color: var(--primary-blue);
    box-shadow: 0 20px 40px rgba(96, 165, 250, 0.2);
}

.feature i {
    font-size: 2.5rem;
    margin-bottom: 1.5rem;
    background: linear-gradient(135deg, var(--primary-blue) 0%, var(--secondary-blue) 100%);
    -webkit-background-clip: text;
    background-clip: text;
    -webkit-text-fill-color: transparent;
    display: block;
    transition: transform 0.3s ease;
}

.feature:hover i {
    transform: scale(1.1);
}

.feature h4 {
    font-size: 1.2rem;
    margin-bottom: 0.75rem;
    color: var(--text-primary);
    font-weight: 600;
    font-family: 'Poppins', sans-serif;
    position: relative;
    display: inline-block;
}

.feature h4::after {
    content: '';
    position: absolute;
    bottom: -4px;
    left: 25%;
    width: 50%;
    height: 2px;
    background: linear-gradient(90deg, transparent, var(--primary-blue), transparent);
    transition: width 0.3s ease;
}

.feature:hover h4::after {
    width: 100%;
    left: 0;
}

.feature p {
    font-size: 0.95rem;
    color: var(--text-secondary);
    margin: 0;
    line-height: 1.6;
    font-weight: 400;
    font-family: 'Poppins', sans-serif;
}

/* Hero Actions dengan Highlight */
.hero-actions {
    background: var(--bg-card);
    border-radius: 20px;
    padding: 2.5rem;
    border: 2px solid var(--primary-blue);
    box-shadow: 0 15px 35px rgba(96, 165, 250, 0.25);
    display: flex;
    align-items: center;
    justify-content: center;
    position: relative;
    overflow: hidden;
}

.hero-actions::before {
    content: '';
    position: absolute;
    top: -50%;
    right: -50%;
    width: 200px;
    height: 200px;
    background: radial-gradient(circle, rgba(96, 165, 250, 0.15) 0%, transparent 70%);
    border-radius: 50%;
}

.action-card {
    width: 100%;
    text-align: center;
    position: relative;
    z-index: 2;
}

.action-card h3 {
    font-size: 2rem;
    margin-bottom: 1rem;
    color: var(--dark-blue);
    font-weight: 700;
    font-family: 'Playfair Display', serif;
    background: linear-gradient(135deg, var(--primary-blue) 0%, var(--secondary-blue) 100%);
    -webkit-background-clip: text;
    background-clip: text;
    -webkit-text-fill-color: transparent;
}

.action-card p {
    color: var(--text-secondary);
    margin-bottom: 2rem;
    font-size: 1.1rem;
    font-weight: 400;
    font-family: 'Poppins', sans-serif;
    padding: 1rem;
    background: rgba(96, 165, 250, 0.05);
    border-radius: 10px;
    border: 1px solid rgba(96, 165, 250, 0.1);
}

.action-buttons {
    display: flex;
    flex-direction: column;
    gap: 1rem;
    margin-bottom: 2rem;
}

.demo-info {
    margin-top: 1.5rem;
    padding-top: 1.5rem;
    border-top: 2px solid rgba(96, 165, 250, 0.2);
    background: rgba(96, 165, 250, 0.05);
    padding: 1.5rem;
    border-radius: 12px;
}

.demo-info p {
    color: var(--text-primary);
    font-size: 1rem;
    font-weight: 500;
    font-family: 'Poppins', sans-serif;
    margin: 0;
}

.demo-info strong {
    color: var(--dark-blue);
    font-weight: 700;
    background: linear-gradient(135deg, var(--primary-blue) 0%, var(--secondary-blue) 100%);
    -webkit-background-clip: text;
    background-clip: text;
    -webkit-text-fill-color: transparent;
}

/* Landing Stats dengan Highlight */
.landing-stats {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 2rem;
    margin-top: 4rem;
    padding-top: 4rem;
    border-top: 2px solid rgba(96, 165, 250, 0.2);
    position: relative;
}

.landing-stats::before {
    content: '';
    position: absolute;
    top: 0;
    left: 50%;
    transform: translateX(-50%);
    width: 100px;
    height: 4px;
    background: linear-gradient(90deg, var(--primary-blue) 0%, var(--secondary-blue) 100%);
    border-radius: 2px;
}

.stat {
    text-align: center;
    padding: 2rem 1.5rem;
    background: rgba(255, 255, 255, 0.9);
    border-radius: 16px;
    border: 1px solid rgba(96, 165, 250, 0.15);
    transition: all 0.3s ease;
    position: relative;
    overflow: hidden;
}

.stat::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: linear-gradient(90deg, var(--primary-blue) 0%, var(--secondary-blue) 100%);
}

.stat:hover {
    transform: translateY(-5px);
    border-color: var(--primary-blue);
    box-shadow: 0 15px 30px rgba(96, 165, 250, 0.2);
}

.stat h3 {
    font-size: 2.8rem;
    color: var(--primary-blue);
    margin-bottom: 0.5rem;
    font-weight: 700;
    font-family: 'Playfair Display', serif;
    position: relative;
    display: inline-block;
}

.stat h3::after {
    content: '+';
    position: absolute;
    top: 0;
    right: -15px;
    font-size: 1.5rem;
    color: var(--secondary-blue);
    opacity: 0;
    transition: opacity 0.3s ease;
}

.stat:hover h3::after {
    opacity: 1;
}

.stat p {
    color: var(--text-secondary);
    font-size: 1rem;
    text-transform: uppercase;
    letter-spacing: 1px;
    font-weight: 600;
    font-family: 'Poppins', sans-serif;
    margin: 0;
}

/* Responsive Design */
@media (max-width: 1024px) {
    .landing-hero {
        grid-template-columns: 1fr;
        gap: 3rem;
    }
    
    .hero-features {
        grid-template-columns: repeat(3, 1fr);
    }
    
    .landing-stats {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media (max-width: 768px) {
    .landing-page {
        padding: 1.5rem;
    }
    
    .landing-logo h1 {
        font-size: 2.8rem;
    }
    
    .landing-logo i {
        font-size: 3rem;
    }
    
    .landing-subtitle {
        font-size: 1.1rem;
        padding: 0.875rem 1.5rem;
    }
    
    .hero-content h2 {
        font-size: 2.2rem;
    }
    
    .hero-content p {
        font-size: 1.1rem;
        padding: 1.25rem;
    }
    
    .hero-features {
        grid-template-columns: 1fr;
        gap: 1rem;
    }
    
    .feature {
        padding: 1.75rem;
    }
    
    .action-buttons {
        flex-direction: column;
    }
    
    .hero-actions {
        padding: 2rem 1.5rem;
    }
    
    .action-card h3 {
        font-size: 1.8rem;
    }
    
    .landing-stats {
        grid-template-columns: repeat(2, 1fr);
        gap: 1.5rem;
        padding-top: 3rem;
        margin-top: 3rem;
    }
    
    .stat {
        padding: 1.75rem 1rem;
    }
    
    .stat h3 {
        font-size: 2.2rem;
    }
}

@media (max-width: 480px) {
    .landing-page {
        padding: 1rem;
    }
    
    .landing-logo {
        flex-direction: column;
        gap: 0.5rem;
    }
    
    .landing-logo h1 {
        font-size: 2.2rem;
    }
    
    .landing-logo i {
        font-size: 2.5rem;
    }
    
    .landing-subtitle {
        font-size: 1rem;
        padding: 0.75rem 1rem;
    }
    
    .hero-content h2 {
        font-size: 1.8rem;
    }
    
    .hero-content p {
        font-size: 1rem;
        padding: 1rem;
    }
    
    .feature {
        padding: 1.5rem;
    }
    
    .feature i {
        font-size: 2rem;
    }
    
    .hero-actions {
        padding: 1.75rem 1.25rem;
    }
    
    .action-card h3 {
        font-size: 1.5rem;
    }
    
    .landing-stats {
        grid-template-columns: 1fr;
        gap: 1rem;
    }
    
    .stat {
        padding: 1.5rem 1rem;
    }
    
    .stat h3 {
        font-size: 2rem;
    }
}

/* Scrollbar Styling */
::-webkit-scrollbar {
    width: 10px;
}

::-webkit-scrollbar-track {
    background: var(--light-blue);
    border-radius: 5px;
}

::-webkit-scrollbar-thumb {
    background: linear-gradient(135deg, var(--primary-blue) 0%, var(--secondary-blue) 100%);
    border-radius: 5px;
}

::-webkit-scrollbar-thumb:hover {
    background: linear-gradient(135deg, var(--secondary-blue) 0%, var(--dark-blue) 100%);
}

/* Accessibility */
@media (prefers-reduced-motion: reduce) {
    .btn-primary::before,
    .feature,
    .stat {
        transition: none !important;
    }
    
    .btn:hover,
    .feature:hover,
    .stat:hover {
        transform: none !important;
    }
    
    .feature:hover i {
        transform: none !important;
    }
}
</style>