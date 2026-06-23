<?php
if (!is_logged_in()) {
    return;
}

$user_id = $_SESSION['user_id'] ?? 0;

// Get user stats
$query = "SELECT COUNT(*) as entry_count FROM diary_entries WHERE user_id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$data = $result->fetch_assoc();
$entry_count = $data['entry_count'] ?? 0;
?>

<nav class="sidebar">
    <div class="sidebar-header">
        <div class="logo">
            <div class="logo-icon">
            </div>
            <div class="logo-text">
                <h1>Zenith Canvas</h1>
            </div>
        </div>
    </div>
    
    <div class="sidebar-profile">
        <div class="profile-avatar">
            <?php 
            $initials = strtoupper(substr($_SESSION['full_name'] ?? 'U', 0, 1));
            echo $initials;
            ?>
        </div>
        <div class="profile-info">
            <h3><?php echo htmlspecialchars($_SESSION['full_name'] ?? 'User'); ?></h3>
            <p>@<?php echo htmlspecialchars($_SESSION['username'] ?? 'username'); ?></p>
        </div>
    </div>
    
    <ul class="sidebar-menu">
        <li>
            <a href="dashboard.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : ''; ?>">
                <i class="fas fa-home"></i>
                <span>Dashboard</span>
            </a>
        </li>
        <li>
            <a href="entries.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'entries.php' ? 'active' : ''; ?>">
                <i class="fas fa-book"></i>
                <span>All Entries</span>
            </a>
        </li>
        <li>
            <a href="add_entry.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'add_entry.php' ? 'active' : ''; ?>">
                <i class="fas fa-plus-circle"></i>
                <span>New Entry</span>
            </a>
        </li>
        <li>
            <a href="search.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'search.php' ? 'active' : ''; ?>">
                <i class="fas fa-search"></i>
                <span>Search</span>
            </a>
        </li>
        <li>
            <a href="stats.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'stats.php' ? 'active' : ''; ?>">
                <i class="fas fa-chart-bar"></i>
                <span>Statistics</span>
            </a>
        </li>
        <li>
            <a href="colors.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'colors.php' ? 'active' : ''; ?>">
                <i class="fas fa-palette"></i>
                <span>Color Tags</span>
            </a>
        </li>
    </ul>
    
    <div class="sidebar-footer">
        <div class="user-stats">
            <div class="stat-item">
                <i class="fas fa-pen"></i>
                <span><?php echo $entry_count; ?> Entries</span>
            </div>
        </div>
        <a href="logout.php" class="logout-btn">
            <i class="fas fa-sign-out-alt"></i>
            <span>Logout</span>
        </a>
    </div>
</nav>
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
    
    --bg-primary: #eff6ff;
    --bg-secondary: #dbeafe;
    --bg-card: #ffffff;
    
    --text-primary: #374151;
    --text-secondary: #6b7280;
    --text-muted: #9ca3af;
    
    --border-color: #e5e7eb;
    --shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
    --shadow-hover: 0 10px 15px -3px rgba(0, 0, 0, 0.05);
    --shadow-lg: 0 20px 25px -5px rgba(0, 0, 0, 0.1);
    
    --sidebar-width: 280px;
}

/* Sidebar dengan Highlight */
.sidebar {
    width: var(--sidebar-width);
    background: linear-gradient(135deg, var(--bg-secondary) 0%, var(--light-blue) 100%);
    position: fixed;
    left: 0;
    top: 0;
    bottom: 0;
    border-right: 2px solid var(--primary-blue);
    display: flex;
    flex-direction: column;
    z-index: 1000;
    box-shadow: var(--shadow-lg);
    overflow: hidden;
}

/* Sidebar Header dengan Highlight */
.sidebar-header {
    padding: 1.5rem 1rem;
    background: linear-gradient(135deg, var(--primary-blue) 0%, var(--secondary-blue) 100%);
    position: relative;
    overflow: hidden;
    flex-shrink: 0;
    min-height: 100px;
    display: flex;
    align-items: center;
    justify-content: center;
}

.sidebar-header::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: linear-gradient(90deg, transparent, white, transparent);
}

.logo {
    display: flex;
    align-items: center;
    justify-content: center;
    position: relative;
    z-index: 2;
    padding: 0.5rem;
    width: 100%;
}

.logo-text {
    text-align: center;
    width: 100%;
}

/* Tulisan Zenith Canvas di tengah */
.logo-text h1 {
    font-family: 'Playfair Display', serif;
    font-size: 2rem;
    color: white;
    margin: 0;
    line-height: 1.1;
    font-weight: 700;
    letter-spacing: 0.5px;
    text-shadow: 0 2px 4px rgba(0, 0, 0, 0.2);
    text-align: center;
    width: 100%;
    padding: 0;
}

.logo-text p {
    font-size: 0.9rem;
    color: rgba(255, 255, 255, 0.9);
    font-family: 'Poppins', sans-serif;
    font-weight: 400;
    margin: 0.5rem 0 0;
    letter-spacing: 2px;
    text-transform: uppercase;
    font-weight: 300;
    text-align: center;
    width: 100%;
}

/* Sidebar Profile dengan Highlight */
.sidebar-profile {
    padding: 1.25rem 1rem;
    display: flex;
    align-items: center;
    gap: 1rem;
    background: rgba(255, 255, 255, 0.9);
    margin: 0.75rem;
    border-radius: 16px;
    border: 2px solid var(--primary-blue);
    box-shadow: var(--shadow);
    position: relative;
    overflow: hidden;
    flex-shrink: 0;
}

.sidebar-profile::before {
    content: '';
    position: absolute;
    left: 0;
    top: 0;
    bottom: 0;
    width: 4px;
    background: linear-gradient(to bottom, var(--primary-blue) 0%, var(--secondary-blue) 100%);
}

.profile-avatar {
    width: 45px;
    height: 45px;
    background: linear-gradient(135deg, var(--primary-blue) 0%, var(--secondary-blue) 100%);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-weight: 700;
    font-size: 1.2rem;
    font-family: 'Playfair Display', serif;
    box-shadow: 0 4px 8px rgba(96, 165, 250, 0.3);
    border: 3px solid white;
    flex-shrink: 0;
}

.profile-info {
    flex: 1;
    min-width: 0;
}

.profile-info h3 {
    font-size: 1rem;
    color: var(--text-primary);
    margin-bottom: 0.25rem;
    font-weight: 700;
    font-family: 'Poppins', sans-serif;
    background: linear-gradient(135deg, var(--primary-blue) 0%, var(--secondary-blue) 100%);
    -webkit-background-clip: text;
    background-clip: text;
    -webkit-text-fill-color: transparent;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.profile-info p {
    font-size: 0.85rem;
    color: var(--text-muted);
    font-weight: 500;
    font-family: 'Poppins', sans-serif;
    background: rgba(96, 165, 250, 0.1);
    padding: 0.2rem 0.5rem;
    border-radius: 12px;
    display: inline-block;
    border: 1px solid rgba(96, 165, 250, 0.2);
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    max-width: 100%;
}

/* Sidebar Menu Container dengan Scroll */
.sidebar-menu-container {
    flex: 1;
    overflow-y: auto;
    overflow-x: hidden;
    min-height: 0;
    padding: 0.5rem 0;
}

/* Scrollbar styling for sidebar menu */
.sidebar-menu-container::-webkit-scrollbar {
    width: 6px;
}

.sidebar-menu-container::-webkit-scrollbar-track {
    background: rgba(96, 165, 250, 0.1);
    border-radius: 3px;
}

.sidebar-menu-container::-webkit-scrollbar-thumb {
    background: linear-gradient(135deg, var(--primary-blue) 0%, var(--secondary-blue) 100%);
    border-radius: 3px;
}

.sidebar-menu-container::-webkit-scrollbar-thumb:hover {
    background: linear-gradient(135deg, var(--secondary-blue) 0%, var(--dark-blue) 100%);
}

/* Sidebar Menu dengan Highlight */
.sidebar-menu {
    list-style: none;
    padding: 0;
    margin: 0;
}

.sidebar-menu li {
    margin: 0.25rem 0;
    position: relative;
}

.sidebar-menu li a {
    display: flex;
    align-items: center;
    gap: 1rem;
    padding: 0.875rem 1rem;
    color: var(--text-secondary);
    text-decoration: none;
    transition: all 0.3s ease;
    border-left: 4px solid transparent;
    font-family: 'Poppins', sans-serif;
    font-weight: 500;
    font-size: 0.95rem;
    margin: 0 0.5rem;
    border-radius: 12px;
    background: rgba(255, 255, 255, 0.7);
    border: 1px solid rgba(96, 165, 250, 0.1);
    box-shadow: var(--shadow);
    position: relative;
    overflow: hidden;
    white-space: nowrap;
}

.sidebar-menu li a::before {
    content: '';
    position: absolute;
    left: 0;
    top: 0;
    bottom: 0;
    width: 4px;
    background: linear-gradient(to bottom, var(--primary-blue) 0%, var(--secondary-blue) 100%);
    transform: scaleY(0);
    transition: transform 0.3s ease;
    border-radius: 4px 0 0 4px;
}

.sidebar-menu li a:hover {
    background: rgba(96, 165, 250, 0.1);
    color: var(--text-primary);
    transform: translateX(5px);
    box-shadow: 0 8px 20px rgba(96, 165, 250, 0.15);
    border-color: var(--primary-blue);
}

.sidebar-menu li a:hover::before {
    transform: scaleY(1);
}

.sidebar-menu li a.active {
    background: linear-gradient(135deg, var(--primary-blue) 0%, var(--secondary-blue) 100%);
    color: white;
    border-left-color: white;
    box-shadow: 0 8px 20px rgba(96, 165, 250, 0.3);
    font-weight: 600;
}

.sidebar-menu li a.active::before {
    transform: scaleY(1);
    background: white;
}

.sidebar-menu li a i {
    width: 24px;
    text-align: center;
    font-size: 1.1rem;
    color: var(--primary-blue);
    transition: all 0.3s ease;
    flex-shrink: 0;
}

.sidebar-menu li a:hover i {
    color: var(--dark-blue);
    transform: scale(1.1);
}

.sidebar-menu li a.active i {
    color: white;
}

.sidebar-menu li a span {
    flex: 1;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

/* Sidebar Footer dengan Logout Button */
.sidebar-footer {
    padding: 1rem;
    background: rgba(255, 255, 255, 0.9);
    margin: 0.75rem;
    border-radius: 16px;
    border: 2px solid var(--primary-blue);
    box-shadow: var(--shadow);
    position: relative;
    overflow: hidden;
    flex-shrink: 0;
}

.sidebar-footer::before {
    content: '';
    position: absolute;
    left: 0;
    top: 0;
    bottom: 0;
    width: 4px;
    background: linear-gradient(to bottom, var(--primary-blue) 0%, var(--secondary-blue) 100%);
}

.user-stats {
    margin-bottom: 1rem;
    padding-bottom: 1rem;
    border-bottom: 1px solid rgba(96, 165, 250, 0.2);
}

.stat-item {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    padding: 0.625rem 0.875rem;
    background: rgba(96, 165, 250, 0.08);
    border-radius: 12px;
    border: 1px solid rgba(96, 165, 250, 0.15);
    transition: all 0.3s ease;
}

.stat-item:hover {
    background: rgba(96, 165, 250, 0.15);
    transform: translateX(3px);
    box-shadow: 0 4px 12px rgba(96, 165, 250, 0.2);
}

.stat-item i {
    color: var(--primary-blue);
    font-size: 0.95rem;
    background: white;
    width: 30px;
    height: 30px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 50%;
    box-shadow: 0 2px 4px rgba(96, 165, 250, 0.2);
    flex-shrink: 0;
}

.stat-item span {
    color: var(--text-primary);
    font-size: 0.95rem;
    font-family: 'Poppins', sans-serif;
    font-weight: 600;
    background: linear-gradient(135deg, var(--primary-blue) 0%, var(--secondary-blue) 100%);
    -webkit-background-clip: text;
    background-clip: text;
    -webkit-text-fill-color: transparent;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

/* Logout Button - TIDAK MERAH (saya ubah ke biru) */
.logout-btn {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0.75rem;
    padding: 0.875rem;
    background: linear-gradient(135deg, var(--primary-blue) 0%, var(--secondary-blue) 100%);
    color: white;
    border-radius: 12px;
    text-decoration: none;
    transition: all 0.3s ease;
    font-family: 'Poppins', sans-serif;
    font-weight: 600;
    font-size: 0.95rem;
    border: 2px solid var(--primary-blue);
    box-shadow: 0 4px 12px rgba(96, 165, 250, 0.2);
    width: 100%;
    position: relative;
    overflow: hidden;
    white-space: nowrap;
}

.logout-btn::before {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.3), transparent);
    transition: left 0.5s ease;
}

.logout-btn:hover {
    background: linear-gradient(135deg, var(--dark-blue) 0%, var(--primary-blue) 100%);
    transform: translateY(-2px);
    box-shadow: 0 8px 20px rgba(96, 165, 250, 0.3);
    border-color: var(--dark-blue);
}

.logout-btn:hover::before {
    left: 100%;
}

.logout-btn i {
    font-size: 1rem;
    color: white;
    flex-shrink: 0;
}

.logout-btn span {
    color: white;
    font-weight: 600;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

/* Sidebar Toggle Button untuk Mobile */
.sidebar-toggle {
    display: none;
    position: fixed;
    top: 1rem;
    left: 1rem;
    background: linear-gradient(135deg, var(--primary-blue) 0%, var(--secondary-blue) 100%);
    color: white;
    border: none;
    width: 44px;
    height: 44px;
    border-radius: 12px;
    cursor: pointer;
    z-index: 1001;
    box-shadow: 0 4px 12px rgba(96, 165, 250, 0.4);
    align-items: center;
    justify-content: center;
    font-size: 1.2rem;
    transition: all 0.3s ease;
}

.sidebar-toggle:hover {
    transform: scale(1.1);
    box-shadow: 0 6px 16px rgba(96, 165, 250, 0.5);
}

/* Responsive Design */
@media (max-width: 1024px) {
    .sidebar {
        transform: translateX(-100%);
        box-shadow: var(--shadow-lg);
        transition: transform 0.3s ease;
    }
    
    .sidebar.active {
        transform: translateX(0);
    }
    
    .sidebar-toggle {
        display: flex;
    }
    
    .main-content {
        margin-left: 0 !important;
        width: 100%;
    }
}

@media (max-width: 768px) {
    .sidebar {
        width: 260px;
    }
    
    .sidebar-header {
        padding: 1.25rem 0.75rem;
        min-height: 90px;
    }
    
    .logo-text h1 {
        font-size: 1.8rem;
    }
    
    .logo-text p {
        font-size: 0.85rem;
        letter-spacing: 1px;
    }
    
    .sidebar-profile {
        padding: 1rem;
        margin: 0.5rem;
    }
    
    .profile-avatar {
        width: 40px;
        height: 40px;
        font-size: 1.1rem;
    }
    
    .profile-info h3 {
        font-size: 0.95rem;
    }
    
    .profile-info p {
        font-size: 0.8rem;
        padding: 0.15rem 0.4rem;
    }
    
    .sidebar-menu li a {
        padding: 0.75rem 0.875rem;
        font-size: 0.9rem;
        margin: 0 0.25rem;
        gap: 0.75rem;
    }
    
    .sidebar-menu li a i {
        font-size: 1rem;
        width: 22px;
    }
    
    .sidebar-footer {
        padding: 0.875rem;
        margin: 0.5rem;
    }
    
    .stat-item {
        padding: 0.5rem 0.75rem;
        gap: 0.5rem;
    }
    
    .stat-item i {
        width: 28px;
        height: 28px;
        font-size: 0.9rem;
    }
    
    .stat-item span {
        font-size: 0.9rem;
    }
    
    .logout-btn {
        padding: 0.75rem;
        font-size: 0.9rem;
        gap: 0.5rem;
    }
    
    .logout-btn i {
        font-size: 0.95rem;
    }
}

@media (max-width: 480px) {
    .sidebar {
        width: 250px;
    }
    
    .sidebar-header {
        padding: 1rem 0.5rem;
        min-height: 85px;
    }
    
    .logo-text h1 {
        font-size: 1.6rem;
        letter-spacing: 0.25px;
    }
    
    .logo-text p {
        font-size: 0.8rem;
        letter-spacing: 0.5px;
        margin-top: 0.25rem;
    }
    
    .sidebar-profile {
        padding: 0.875rem;
        margin: 0.5rem;
    }
    
    .profile-avatar {
        width: 38px;
        height: 38px;
        font-size: 1rem;
        border-width: 2px;
    }
    
    .sidebar-menu li a {
        padding: 0.625rem 0.75rem;
        font-size: 0.85rem;
        margin: 0 0.25rem;
        gap: 0.5rem;
    }
    
    .sidebar-menu li a i {
        font-size: 0.95rem;
        width: 20px;
    }
}

/* Accessibility */
@media (prefers-reduced-motion: reduce) {
    .sidebar,
    .sidebar-menu li a,
    .stat-item,
    .logout-btn,
    .logout-btn::before,
    .sidebar-toggle {
        transition: none !important;
    }
    
    .sidebar-menu li a:hover,
    .stat-item:hover,
    .logout-btn:hover,
    .sidebar-toggle:hover {
        transform: none !important;
    }
    
    .sidebar-menu li a::before,
    .sidebar-menu li a.active::before {
        transform: none !important;
    }
    
    .logout-btn:hover::before {
        left: -100% !important;
    }
}
</style>

<script>
// Sidebar toggle for mobile
document.addEventListener('DOMContentLoaded', function() {
    // Create sidebar toggle button
    const sidebarToggle = document.createElement('button');
    sidebarToggle.id = 'sidebarToggle';
    sidebarToggle.className = 'sidebar-toggle';
    sidebarToggle.innerHTML = '<i class="fas fa-bars"></i>';
    sidebarToggle.setAttribute('aria-label', 'Toggle Sidebar');
    document.body.appendChild(sidebarToggle);
    
    // Show toggle button on mobile
    function checkScreenSize() {
        if (window.innerWidth <= 1024) {
            sidebarToggle.style.display = 'flex';
            // Close sidebar by default on mobile
            document.querySelector('.sidebar')?.classList.remove('active');
            if (sidebarToggle.querySelector('i')) {
                sidebarToggle.querySelector('i').className = 'fas fa-bars';
            }
        } else {
            sidebarToggle.style.display = 'none';
            // Open sidebar by default on desktop
            document.querySelector('.sidebar')?.classList.add('active');
        }
    }
    
    // Initial check
    checkScreenSize();
    window.addEventListener('resize', checkScreenSize);
    
    // Toggle sidebar
    sidebarToggle.addEventListener('click', function(e) {
        e.stopPropagation();
        const sidebar = document.querySelector('.sidebar');
        sidebar.classList.toggle('active');
        
        // Change icon
        const icon = this.querySelector('i');
        if (sidebar.classList.contains('active')) {
            icon.className = 'fas fa-times';
        } else {
            icon.className = 'fas fa-bars';
        }
    });
    
    // Close sidebar when clicking outside on mobile
    document.addEventListener('click', function(event) {
        const sidebar = document.querySelector('.sidebar');
        const toggleBtn = document.getElementById('sidebarToggle');
        
        if (window.innerWidth <= 1024 && 
            sidebar && 
            sidebar.classList.contains('active') &&
            !sidebar.contains(event.target) && 
            event.target !== toggleBtn && 
            !toggleBtn.contains(event.target)) {
            sidebar.classList.remove('active');
            toggleBtn.querySelector('i').className = 'fas fa-bars';
        }
    });
    
    // Add keyboard support for sidebar toggle
    document.addEventListener('keydown', function(event) {
        if (event.key === 'Escape' && window.innerWidth <= 1024) {
            const sidebar = document.querySelector('.sidebar');
            const toggleBtn = document.getElementById('sidebarToggle');
            
            if (sidebar && sidebar.classList.contains('active')) {
                sidebar.classList.remove('active');
                toggleBtn.querySelector('i').className = 'fas fa-bars';
            }
        }
    });
    
    // Prevent body scroll when sidebar is open on mobile
    function handleBodyScroll() {
        const sidebar = document.querySelector('.sidebar');
        if (window.innerWidth <= 1024 && sidebar && sidebar.classList.contains('active')) {
            document.body.style.overflow = 'hidden';
        } else {
            document.body.style.overflow = '';
        }
    }
    
    // Listen for sidebar changes
    const observer = new MutationObserver(handleBodyScroll);
    const sidebar = document.querySelector('.sidebar');
    if (sidebar) {
        observer.observe(sidebar, { attributes: true, attributeFilter: ['class'] });
    }
    handleBodyScroll();
});
</script>