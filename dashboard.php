<?php
require_once 'config.php';
require_login();

$page_title = "Dashboard";
$user_id = $_SESSION['user_id'];

// Get user statistics
$stats_query = "SELECT 
    COUNT(*) as total_entries,
    SUM(CASE WHEN DATE(created_at) = CURDATE() THEN 1 ELSE 0 END) as today_entries,
    AVG(sentiment_score) as avg_sentiment,
    GROUP_CONCAT(DISTINCT color_tag) as colors_used
FROM diary_entries 
WHERE user_id = ?";

$stmt = $conn->prepare($stats_query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$stats_result = $stmt->get_result();
$stats = $stats_result->fetch_assoc();

// Get recent entries
$recent_query = "SELECT id, title, content, color_tag, created_at, sentiment_score, mood 
                 FROM diary_entries 
                 WHERE user_id = ? 
                 ORDER BY created_at DESC 
                 LIMIT 5";
$stmt = $conn->prepare($recent_query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$recent_result = $stmt->get_result();

// Get mood distribution
$mood_query = "SELECT mood, COUNT(*) as count 
               FROM diary_entries 
               WHERE user_id = ? AND mood IS NOT NULL 
               GROUP BY mood 
               ORDER BY count DESC 
               LIMIT 5";
$stmt = $conn->prepare($mood_query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$mood_result = $stmt->get_result();
?>
<?php include 'header.php'; ?>

<div class="dashboard-container">
    <div class="dashboard-header">
        <h1>Welcome back, <?php echo htmlspecialchars($_SESSION['full_name']); ?>!</h1>
    </div>
    
    <div class="stats-grid">
        <div class="stat-card gradient-1">
            <div class="stat-icon">
                <i class="fas fa-book"></i>
            </div>
            <div class="stat-content">
                <h3><?php echo $stats['total_entries'] ?? 0; ?></h3>
                <p>Total Entries</p>
            </div>
        </div>
        
        <div class="stat-card gradient-2">
            <div class="stat-icon">
                <i class="fas fa-calendar-day"></i>
            </div>
            <div class="stat-content">
                <h3><?php echo $stats['today_entries'] ?? 0; ?></h3>
                <p>Today's Entries</p>
            </div>
        </div>
        
        <div class="stat-card gradient-3">
            <div class="stat-icon">
                <i class="fas fa-smile"></i>
            </div>
            <div class="stat-content">
                <h3><?php echo number_format($stats['avg_sentiment'] ?? 0.5, 2); ?></h3>
                <p>Avg. Sentiment</p>
            </div>
        </div>
        
        <div class="stat-card gradient-4">
            <div class="stat-icon">
                <i class="fas fa-palette"></i>
            </div>
            <div class="stat-content">
                <h3><?php echo $stats['colors_used'] ? substr_count($stats['colors_used'], ',') + 1 : 0; ?></h3>
                <p>Colors Used</p>
            </div>
        </div>
    </div>
    
    <div class="dashboard-content">
        <div class="recent-entries">
            <div class="section-header">
                <h2>Recent Entries</h2>
                <a href="entries.php" class="view-all">View All</a>
            </div>
            
            <div class="entries-list">
                <?php if ($recent_result->num_rows > 0): ?>
                    <?php while ($entry = $recent_result->fetch_assoc()): ?>
                        <div class="entry-card" style="border-left: 4px solid <?php echo $entry['color_tag']; ?>">
                            <div class="entry-header">
                                <h3><?php echo htmlspecialchars($entry['title']); ?></h3>
                                <span class="entry-date"><?php echo date('M d, Y', strtotime($entry['created_at'])); ?></span>
                            </div>
                            <p class="entry-preview"><?php echo substr(htmlspecialchars($entry['content']), 0, 150); ?>...</p>
                            <div class="entry-actions">
                                <a href="view_entry.php?id=<?php echo $entry['id']; ?>" class="btn btn-sm btn-secondary">Read</a>
                                <a href="edit_entry.php?id=<?php echo $entry['id']; ?>" class="btn btn-sm btn-outline">Edit</a>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-book-open"></i>
                        <h3>No entries yet</h3>
                        <p>Start your journaling journey by creating your first entry</p>
                        <a href="add_entry.php" class="btn btn-primary">Create First Entry</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="dashboard-sidebar">
            <div class="mood-distribution">
                <h3>Mood Distribution</h3>
                <div class="mood-chart">
                    <?php if ($mood_result->num_rows > 0): ?>
                        <?php while ($mood = $mood_result->fetch_assoc()): ?>
                            <div class="mood-item">
                                <span class="mood-label"><?php echo htmlspecialchars($mood['mood']); ?></span>
                                <div class="mood-bar">
                                    <div class="mood-fill" style="width: <?php echo ($mood['count'] / ($stats['total_entries'] ?? 1)) * 100; ?>%"></div>
                                </div>
                                <span class="mood-count"><?php echo $mood['count']; ?></span>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <p class="no-data">No mood data available yet</p>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="quick-actions">
                <h3>Quick Actions</h3>
                <div class="action-buttons">
                    <a href="add_entry.php" class="btn btn-primary btn-block">
                        <i class="fas fa-plus"></i> New Entry
                    </a>
                    <a href="search.php" class="btn btn-secondary btn-block">
                        <i class="fas fa-search"></i> Search Entries
                    </a>
                    <a href="stats.php" class="btn btn-outline btn-block">
                        <i class="fas fa-chart-bar"></i> View Statistics
                    </a>
                </div>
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
    
    --gradient-1: linear-gradient(135deg, #60a5fa 0%, #93c5fd 100%);
    --gradient-2: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
    --gradient-3: linear-gradient(135deg, #3b82f6 0%, #6366f1 100%);
    --gradient-4: linear-gradient(135deg, #1d4ed8 0%, #3b82f6 100%);
    
    --sidebar-width: 280px;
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
}

/* App Layout */
.app-container {
    display: flex;
    min-height: 100vh;
}

.main-content {
    flex: 1;
    padding: 2rem;
    margin-left: var(--sidebar-width);
    background: var(--bg-primary);
}

/* Dashboard dengan Dominan Biru */
.dashboard-container {
    max-width: 1400px;
    margin: 0 auto;
    animation: fadeIn 0.5s ease-out;
}

@keyframes fadeIn {
    from {
        opacity: 0;
        transform: translateY(20px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.dashboard-header {
    margin-bottom: 2rem;
    position: relative;
    padding-bottom: 1.5rem;
}

.dashboard-header h1 {
    font-family: 'Playfair Display', serif;
    font-size: 2.8rem;
    margin-bottom: 0.75rem;
    background: linear-gradient(135deg, var(--primary-blue) 0%, var(--secondary-blue) 100%);
    -webkit-background-clip: text;
    background-clip: text;
    -webkit-text-fill-color: transparent;
    font-weight: 700;
    position: relative;
    display: inline-block;
}

.dashboard-header h1::after {
    content: '';
    position: absolute;
    bottom: -8px;
    left: 0;
    width: 100%;
    height: 4px;
    background: linear-gradient(90deg, var(--primary-blue) 0%, var(--secondary-blue) 100%);
    border-radius: 2px;
    box-shadow: 0 4px 12px rgba(96, 165, 250, 0.3);
}

.dashboard-header p {
    color: var(--text-secondary);
    font-size: 1.2rem;
    font-weight: 400;
    font-family: 'Poppins', sans-serif;
    padding: 1rem 1.5rem;
    background: rgba(96, 165, 250, 0.08);
    border-radius: 12px;
    border: 1px solid rgba(96, 165, 250, 0.2);
    display: inline-block;
    box-shadow: var(--shadow);
}

/* Stats Grid dengan Gradien Biru */
.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 1.5rem;
    margin-bottom: 2rem;
}

.stat-card {
    background: linear-gradient(135deg, #ffffff 0%, #f8fafc 100%);
    border-radius: 20px;
    padding: 2rem;
    display: flex;
    align-items: center;
    gap: 1.5rem;
    border: 2px solid var(--primary-blue);
    transition: all 0.3s ease;
    box-shadow: var(--shadow-lg);
    position: relative;
    overflow: hidden;
}

.stat-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 6px;
    background: linear-gradient(90deg, var(--primary-blue) 0%, var(--secondary-blue) 100%);
    box-shadow: 0 4px 12px rgba(96, 165, 250, 0.4);
}

.stat-card:hover {
    transform: translateY(-8px);
    box-shadow: 0 20px 40px rgba(96, 165, 250, 0.3);
    border-color: var(--secondary-blue);
}

/* Gradien Biru untuk Setiap Card */
.stat-card.gradient-1 {
    background: var(--gradient-1);
}

.stat-card.gradient-2 {
    background: var(--gradient-2);
}

.stat-card.gradient-3 {
    background: var(--gradient-3);
}

.stat-card.gradient-4 {
    background: var(--gradient-4);
}

.stat-card.gradient-1,
.stat-card.gradient-2,
.stat-card.gradient-3,
.stat-card.gradient-4 {
    color: white;
}

.stat-card.gradient-1:hover,
.stat-card.gradient-2:hover,
.stat-card.gradient-3:hover,
.stat-card.gradient-4:hover {
    transform: translateY(-8px);
    box-shadow: 0 25px 50px rgba(96, 165, 250, 0.4);
}

.stat-icon {
    width: 70px;
    height: 70px;
    background: rgba(255, 255, 255, 0.25);
    border-radius: 16px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
    border: 2px solid rgba(255, 255, 255, 0.3);
    transition: all 0.3s ease;
}

.stat-card:hover .stat-icon {
    transform: scale(1.1);
    background: rgba(255, 255, 255, 0.35);
}

.stat-icon i {
    font-size: 1.8rem;
    color: white;
}

.stat-content h3 {
    font-size: 2.5rem;
    margin-bottom: 0.5rem;
    font-weight: 700;
    font-family: 'Playfair Display', serif;
    text-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
}

.stat-content p {
    font-size: 1rem;
    font-weight: 600;
    font-family: 'Poppins', sans-serif;
    opacity: 0.95;
}

/* Dashboard Content dengan Dominan Biru */
.dashboard-content {
    display: grid;
    grid-template-columns: 2fr 1fr;
    gap: 2rem;
}

.recent-entries,
.dashboard-sidebar {
    background: linear-gradient(135deg, #ffffff 0%, #f8fafc 100%);
    border-radius: 20px;
    padding: 2rem;
    border: 2px solid var(--primary-blue);
    box-shadow: var(--shadow-lg);
    position: relative;
    overflow: hidden;
}

.recent-entries::before,
.dashboard-sidebar::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 6px;
    background: linear-gradient(90deg, var(--primary-blue) 0%, var(--secondary-blue) 100%);
    box-shadow: 0 4px 12px rgba(96, 165, 250, 0.4);
}

.section-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 2rem;
    padding-bottom: 1.5rem;
    border-bottom: 2px solid rgba(96, 165, 250, 0.2);
}

.section-header h2 {
    font-size: 1.8rem;
    color: var(--dark-blue);
    font-weight: 700;
    font-family: 'Playfair Display', serif;
    background: linear-gradient(135deg, var(--primary-blue) 0%, var(--secondary-blue) 100%);
    -webkit-background-clip: text;
    background-clip: text;
    -webkit-text-fill-color: transparent;
    position: relative;
    display: inline-block;
}

.section-header h2::after {
    content: '';
    position: absolute;
    bottom: -10px;
    left: 0;
    width: 60%;
    height: 3px;
    background: linear-gradient(90deg, var(--primary-blue) 0%, var(--secondary-blue) 100%);
    border-radius: 2px;
}

.view-all {
    color: var(--primary-blue);
    text-decoration: none;
    font-weight: 600;
    font-size: 1rem;
    font-family: 'Poppins', sans-serif;
    transition: all 0.3s ease;
    display: flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.5rem 1rem;
    background: rgba(96, 165, 250, 0.1);
    border-radius: 8px;
    border: 1px solid rgba(96, 165, 250, 0.2);
}

.view-all:hover {
    color: white;
    background: var(--primary-blue);
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(96, 165, 250, 0.3);
}

.entries-list {
    display: flex;
    flex-direction: column;
    gap: 1rem;
}

/* Entry Card dengan Highlight Biru */
.entry-card {
    background: rgba(96, 165, 250, 0.08);
    border-radius: 16px;
    padding: 1.5rem;
    transition: all 0.3s ease;
    position: relative;
    overflow: hidden;
    border: 1px solid rgba(96, 165, 250, 0.15);
}

.entry-card::before {
    content: '';
    position: absolute;
    left: 0;
    top: 0;
    bottom: 0;
    width: 6px;
    background: inherit;
}

.entry-card:hover {
    background: rgba(96, 165, 250, 0.12);
    transform: translateX(8px);
    border-color: var(--primary-blue);
    box-shadow: 0 12px 24px rgba(96, 165, 250, 0.2);
}

.entry-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    margin-bottom: 1rem;
}

.entry-header h3 {
    font-size: 1.3rem;
    color: var(--text-primary);
    flex: 1;
    font-weight: 600;
    font-family: 'Poppins', sans-serif;
}

.entry-date {
    color: var(--text-muted);
    font-size: 0.9rem;
    font-weight: 500;
    font-family: 'Poppins', sans-serif;
    background: white;
    padding: 0.25rem 0.75rem;
    border-radius: 12px;
    border: 1px solid var(--border-color);
}

.entry-preview {
    color: var(--text-secondary);
    margin-bottom: 1.5rem;
    line-height: 1.6;
    font-weight: 400;
    font-family: 'Poppins', sans-serif;
    padding: 0.5rem 0;
}

.entry-actions {
    display: flex;
    gap: 0.75rem;
}

/* Buttons dengan Dominan Biru */
.btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 0.5rem;
    padding: 0.75rem 1.5rem;
    border-radius: 12px;
    font-weight: 600;
    text-decoration: none;
    border: none;
    cursor: pointer;
    transition: all 0.3s ease;
    font-size: 0.95rem;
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
    border: 2px solid var(--primary-blue);
}

.btn-primary:hover {
    background: linear-gradient(135deg, var(--secondary-blue) 0%, var(--dark-blue) 100%);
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

.btn-outline {
    background: transparent;
    border: 2px solid var(--border-color);
    color: var(--text-primary);
}

.btn-outline:hover {
    background: var(--primary-blue);
    border-color: var(--primary-blue);
    color: white;
}

.btn-sm {
    padding: 0.5rem 1rem;
    font-size: 0.9rem;
    border-radius: 8px;
}

.btn-block {
    width: 100%;
}

/* Empty State dengan Dominan Biru */
.empty-state {
    text-align: center;
    padding: 4rem 2rem;
    color: var(--text-primary);
    background: linear-gradient(135deg, rgba(96, 165, 250, 0.1) 0%, rgba(147, 197, 253, 0.05) 100%);
    border-radius: 20px;
    border: 2px dashed var(--primary-blue);
}

.empty-state i {
    font-size: 4rem;
    margin-bottom: 1.5rem;
    background: linear-gradient(135deg, var(--primary-blue) 0%, var(--secondary-blue) 100%);
    -webkit-background-clip: text;
    background-clip: text;
    -webkit-text-fill-color: transparent;
}

.empty-state h3 {
    color: var(--dark-blue);
    margin-bottom: 0.75rem;
    font-size: 1.8rem;
    font-weight: 700;
    font-family: 'Playfair Display', serif;
}

.empty-state p {
    margin-bottom: 2rem;
    font-size: 1.1rem;
    font-weight: 400;
    font-family: 'Poppins', sans-serif;
    color: var(--text-secondary);
}

/* Mood Distribution dengan Dominan Biru */
.mood-distribution h3,
.quick-actions h3 {
    font-size: 1.4rem;
    color: var(--dark-blue);
    margin-bottom: 1.5rem;
    font-weight: 700;
    font-family: 'Playfair Display', serif;
    background: linear-gradient(135deg, var(--primary-blue) 0%, var(--secondary-blue) 100%);
    -webkit-background-clip: text;
    background-clip: text;
    -webkit-text-fill-color: transparent;
}

.mood-chart {
    display: flex;
    flex-direction: column;
    gap: 1rem;
}

.mood-item {
    display: flex;
    align-items: center;
    gap: 1rem;
    padding: 0.75rem;
    background: rgba(96, 165, 250, 0.08);
    border-radius: 12px;
    border: 1px solid rgba(96, 165, 250, 0.15);
    transition: all 0.3s ease;
}

.mood-item:hover {
    background: rgba(96, 165, 250, 0.12);
    transform: translateX(5px);
    border-color: var(--primary-blue);
}

.mood-label {
    width: 80px;
    color: var(--text-primary);
    font-size: 0.95rem;
    font-weight: 600;
    font-family: 'Poppins', sans-serif;
    flex-shrink: 0;
}

.mood-bar {
    flex: 1;
    height: 10px;
    background: rgba(96, 165, 250, 0.15);
    border-radius: 5px;
    overflow: hidden;
    border: 1px solid rgba(96, 165, 250, 0.2);
}

.mood-fill {
    height: 100%;
    border-radius: 5px;
    transition: width 0.6s ease;
    background: linear-gradient(90deg, var(--primary-blue) 0%, var(--secondary-blue) 100%);
    box-shadow: inset 0 2px 4px rgba(255, 255, 255, 0.3);
}

.mood-count {
    width: 50px;
    text-align: right;
    color: var(--dark-blue);
    font-size: 0.95rem;
    font-weight: 700;
    font-family: 'Playfair Display', serif;
    flex-shrink: 0;
}

.no-data {
    color: var(--text-muted);
    text-align: center;
    padding: 3rem 2rem;
    font-style: italic;
    font-weight: 400;
    font-family: 'Poppins', sans-serif;
    background: rgba(96, 165, 250, 0.05);
    border-radius: 12px;
    border: 1px dashed rgba(96, 165, 250, 0.2);
}

.quick-actions {
    margin-top: 2rem;
}

.quick-actions .action-buttons {
    display: flex;
    flex-direction: column;
    gap: 1rem;
}

/* Responsive Design */
@media (max-width: 1024px) {
    .main-content {
        margin-left: 0;
        padding: 1.5rem;
    }
    
    .dashboard-content {
        grid-template-columns: 1fr;
    }
    
    .stats-grid {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media (max-width: 768px) {
    .stats-grid {
        grid-template-columns: 1fr;
    }
    
    .dashboard-header h1 {
        font-size: 2.2rem;
    }
    
    .dashboard-header p {
        font-size: 1.1rem;
        padding: 0.875rem 1.25rem;
    }
    
    .section-header {
        flex-direction: column;
        align-items: flex-start;
        gap: 1rem;
    }
    
    .entry-header {
        flex-direction: column;
        gap: 0.75rem;
    }
    
    .entry-actions {
        flex-wrap: wrap;
    }
    
    .stat-card {
        padding: 1.75rem;
    }
    
    .stat-icon {
        width: 60px;
        height: 60px;
    }
    
    .stat-content h3 {
        font-size: 2.2rem;
    }
}

@media (max-width: 480px) {
    .dashboard-container {
        padding: 0.5rem;
    }
    
    .main-content {
        padding: 1rem;
    }
    
    .recent-entries,
    .dashboard-sidebar {
        padding: 1.5rem;
    }
    
    .stat-card {
        flex-direction: column;
        text-align: center;
        gap: 1.25rem;
        padding: 1.5rem;
    }
    
    .btn {
        padding: 0.75rem 1.25rem;
        font-size: 0.9rem;
    }
    
    .empty-state {
        padding: 3rem 1.5rem;
    }
    
    .empty-state i {
        font-size: 3.5rem;
    }
}

/* Scrollbar styling */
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
    .dashboard-container,
    .stat-card,
    .entry-card,
    .btn,
    .mood-item,
    .mood-fill,
    .view-all {
        animation: none !important;
        transition: none !important;
    }
    
    .stat-card:hover,
    .entry-card:hover,
    .btn:hover,
    .mood-item:hover,
    .view-all:hover {
        transform: none !important;
    }
}
</style>