<?php
require_once 'config.php';
require_login();

$page_title = "Statistics";
$user_id = $_SESSION['user_id'];

// Get basic statistics
$stats_query = "SELECT 
    COUNT(*) as total_entries,
    AVG(sentiment_score) as avg_sentiment,
    MIN(sentiment_score) as min_sentiment,
    MAX(sentiment_score) as max_sentiment,
    COUNT(DISTINCT DATE(created_at)) as active_days,
    SUM(LENGTH(content)) as total_chars,
    MIN(created_at) as first_entry,
    MAX(created_at) as last_entry
FROM diary_entries 
WHERE user_id = ?";

$stmt = $conn->prepare($stats_query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$stats_result = $stmt->get_result();
$stats = $stats_result->fetch_assoc();

// Get monthly distribution
$monthly_query = "SELECT 
    DATE_FORMAT(created_at, '%Y-%m') as month,
    COUNT(*) as entry_count,
    AVG(sentiment_score) as avg_mood
FROM diary_entries 
WHERE user_id = ?
GROUP BY DATE_FORMAT(created_at, '%Y-%m')
ORDER BY month DESC
LIMIT 12";

$stmt = $conn->prepare($monthly_query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$monthly_result = $stmt->get_result();

// Get color distribution
$color_query = "SELECT 
    color_tag,
    COUNT(*) as count,
    ROUND((COUNT(*) * 100.0 / (SELECT COUNT(*) FROM diary_entries WHERE user_id = ?)), 1) as percentage
FROM diary_entries 
WHERE user_id = ?
GROUP BY color_tag
ORDER BY count DESC";

$stmt = $conn->prepare($color_query);
$stmt->bind_param("ii", $user_id, $user_id);
$stmt->execute();
$color_result = $stmt->get_result();

// Get mood distribution
$mood_query = "SELECT 
    mood,
    COUNT(*) as count,
    AVG(sentiment_score) as avg_score
FROM diary_entries 
WHERE user_id = ? AND mood IS NOT NULL
GROUP BY mood
ORDER BY count DESC
LIMIT 10";

$stmt = $conn->prepare($mood_query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$mood_result = $stmt->get_result();

// Get Python advanced stats
$python_stats = [];
$python_output = shell_exec("python api.py stats $user_id");
if ($python_output) {
    $python_stats = json_decode($python_output, true);
}
?>
<?php include 'header.php'; ?>

<div class="stats-container">
    <div class="stats-header">
        <h1><i class="fas fa-chart-bar"></i> Your Diary Statistics</h1>
    </div>
    
    <div class="stats-overview">
        <div class="overview-card">
            <div class="overview-icon" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                <i class="fas fa-book"></i>
            </div>
            <div class="overview-content">
                <h3><?php echo $stats['total_entries'] ?? 0; ?></h3>
                <p>Total Entries</p>
            </div>
        </div>
        
        <div class="overview-card">
            <div class="overview-icon" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);">
                <i class="fas fa-calendar-check"></i>
            </div>
            <div class="overview-content">
                <h3><?php echo $stats['active_days'] ?? 0; ?></h3>
                <p>Active Days</p>
            </div>
        </div>
        
        <div class="overview-card">
            <div class="overview-icon" style="background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);">
                <i class="fas fa-chart-line"></i>
            </div>
            <div class="overview-content">
                <h3><?php echo number_format($stats['avg_sentiment'] ?? 0, 2); ?></h3>
                <p>Avg. Sentiment</p>
            </div>
        </div>
        
        <div class="overview-card">
            <div class="overview-icon" style="background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);">
                <i class="fas fa-keyboard"></i>
            </div>
            <div class="overview-content">
                <h3><?php echo number_format(($stats['total_chars'] ?? 0) / 1000, 1); ?>k</h3>
                <p>Characters Written</p>
            </div>
        </div>
    </div>
    
    <div class="stats-grid">
        <div class="stat-chart">
            <h3><i class="fas fa-palette"></i> Color Distribution</h3>
            <div class="chart-container">
                <?php if ($color_result->num_rows > 0): ?>
                    <div class="color-distribution">
                        <?php while ($color = $color_result->fetch_assoc()): ?>
                            <div class="color-item">
                                <div class="color-info">
                                    <div class="color-sample" style="background: <?php echo $color['color_tag']; ?>"></div>
                                    <span class="color-name"><?php echo get_color_name($color['color_tag']); ?></span>
                                </div>
                                <div class="color-stats">
                                    <div class="color-bar">
                                        <div class="color-fill" style="width: <?php echo $color['percentage']; ?>%; 
                                                                 background: <?php echo $color['color_tag']; ?>"></div>
                                    </div>
                                    <span class="color-percentage"><?php echo $color['percentage']; ?>%</span>
                                    <span class="color-count">(<?php echo $color['count']; ?>)</span>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    </div>
                <?php else: ?>
                    <div class="no-data">
                        <i class="fas fa-palette"></i>
                        <p>No color data available</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="stat-chart">
            <h3><i class="fas fa-smile"></i> Mood Analysis</h3>
            <div class="chart-container">
                <?php if ($mood_result->num_rows > 0): ?>
                    <div class="mood-distribution">
                        <?php while ($mood = $mood_result->fetch_assoc()): 
                            $sentiment_color = $mood['avg_score'] >= 0.7 ? '#10b981' : 
                                             ($mood['avg_score'] >= 0.4 ? '#f59e0b' : '#ef4444');
                        ?>
                            <div class="mood-item">
                                <div class="mood-info">
                                    <span class="mood-name"><?php echo htmlspecialchars($mood['mood']); ?></span>
                                    <span class="mood-score" style="color: <?php echo $sentiment_color; ?>">
                                        <?php echo number_format($mood['avg_score'] * 100, 0); ?>%
                                    </span>
                                </div>
                                <div class="mood-bar">
                                    <div class="mood-fill" style="width: <?php echo ($mood['count'] / $stats['total_entries']) * 100; ?>%; 
                                                              background: <?php echo $sentiment_color; ?>"></div>
                                </div>
                                <span class="mood-count"><?php echo $mood['count']; ?> entries</span>
                            </div>
                        <?php endwhile; ?>
                    </div>
                <?php else: ?>
                    <div class="no-data">
                        <i class="fas fa-smile"></i>
                        <p>No mood data available</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
<div class="stat-chart">
    <h3><i class="fas fa-calendar-alt"></i> Monthly Activity</h3>
    <div class="chart-container">
        <?php if ($monthly_result->num_rows > 0): 
            // Store all rows in an array first
            $monthly_result->data_seek(0); // Reset pointer
            $all_months = $monthly_result->fetch_all(MYSQLI_ASSOC);
            $max_entry_count = max(array_column($all_months, 'entry_count'));
        ?>
            <div class="monthly-activity">
                <?php foreach ($all_months as $month): 
                    $height = $max_entry_count > 0 ? min(100, ($month['entry_count'] / $max_entry_count) * 100) : 0;
                ?>
                    <div class="month-bar">
                        <div class="bar" style="height: <?php echo $height; ?>%; 
                                                background: linear-gradient(to top, #4f46e5, #8b5cf6);"></div>
                        <span class="month-label"><?php echo date('M Y', strtotime($month['month'] . '-01')); ?></span>
                        <span class="month-count"><?php echo $month['entry_count']; ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="no-data">
                <i class="fas fa-calendar-alt"></i>
                <p>No monthly data available</p>
            </div>
        <?php endif; ?>
    </div>
</div>
        
        <?php if (!empty($python_stats) && !isset($python_stats['error'])): ?>
        <div class="stat-chart">
            <h3><i class="fas fa-brain"></i> Python Analysis</h3>
            <div class="chart-container">
                <div class="python-stats">
                    <?php if (isset($python_stats['writing_streak'])): ?>
                        <div class="python-stat">
                            <div class="stat-label">Writing Streak</div>
                            <div class="stat-value"><?php echo $python_stats['writing_streak']; ?> days</div>
                        </div>
                    <?php endif; ?>
                    
                    <?php if (isset($python_stats['basic_stats'])): ?>
                        <div class="python-stat">
                            <div class="stat-label">Best Sentiment</div>
                            <div class="stat-value"><?php echo number_format($python_stats['basic_stats']['max_sentiment'] * 100, 1); ?>%</div>
                        </div>
                        <div class="python-stat">
                            <div class="stat-label">Lowest Sentiment</div>
                            <div class="stat-value"><?php echo number_format($python_stats['basic_stats']['min_sentiment'] * 100, 1); ?>%</div>
                        </div>
                    <?php endif; ?>
                    
                    <?php if (isset($python_stats['mood_frequency'])): 
                        $top_mood = array_key_first($python_stats['mood_frequency']);
                    ?>
                        <div class="python-stat">
                            <div class="stat-label">Most Common Mood</div>
                            <div class="stat-value"><?php echo $top_mood ?? 'N/A'; ?></div>
                        </div>
                    <?php endif; ?>
                    
                    <?php if (isset($python_stats['monthly_distribution'])): ?>
                        <div class="python-stat">
                            <div class="stat-label">Most Active Month</div>
                            <div class="stat-value">
                                <?php 
                                $most_active = max(array_column($python_stats['monthly_distribution'], 'entry_count'));
                                $month_index = array_search($most_active, array_column($python_stats['monthly_distribution'], 'entry_count'));
                                echo $python_stats['monthly_distribution'][$month_index]['month'] ?? 'N/A';
                                ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="python-info">
                    <small>Processed by Python AI at <?php echo date('g:i A', strtotime($python_stats['processed_at'])); ?></small>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>
    
    <div class="stats-summary">
        <h3><i class="fas fa-chart-pie"></i> Summary</h3>
        <div class="summary-content">
            <?php if ($stats['first_entry']): ?>
                <p>You started journaling on <strong><?php echo date('F j, Y', strtotime($stats['first_entry'])); ?></strong> 
                and have written <strong><?php echo $stats['total_entries']; ?> entries</strong> over 
                <strong><?php echo $stats['active_days']; ?> days</strong>.</p>
                
                <?php 
                $days_since_start = round((time() - strtotime($stats['first_entry'])) / (60 * 60 * 24));
                $frequency = $days_since_start > 0 ? round($stats['total_entries'] / $days_since_start, 2) : 0;
                ?>
                
                <p>You write approximately <strong><?php echo $frequency; ?> entries per day</strong> 
                with an average sentiment of <strong><?php echo number_format($stats['avg_sentiment'] * 100, 1); ?>%</strong>.</p>
                
                <?php if ($stats['total_chars']): ?>
                    <?php $avg_chars = round($stats['total_chars'] / $stats['total_entries']); ?>
                    <p>Your average entry contains <strong><?php echo number_format($avg_chars); ?> characters</strong>, 
                    totaling <strong><?php echo number_format($stats['total_chars']); ?> characters</strong> overall.</p>
                <?php endif; ?>
            <?php else: ?>
                <p>You haven't written any entries yet. Start your journaling journey today!</p>
            <?php endif; ?>
        </div>
    </div>
</div>
<script>
// Script untuk menambahkan interaktivitas pada chart
document.addEventListener('DOMContentLoaded', function() {
    // Animasi untuk overview cards
    const overviewCards = document.querySelectorAll('.overview-card');
    overviewCards.forEach((card, index) => {
        card.style.animationDelay = `${index * 0.1}s`;
        card.classList.add('animate-in');
    });
    
    // Animasi untuk stat charts
    const statCharts = document.querySelectorAll('.stat-chart');
    statCharts.forEach((chart, index) => {
        chart.style.animationDelay = `${0.4 + (index * 0.1)}s`;
        chart.classList.add('animate-in');
    });
    
    // Animasi untuk progress bars
    const progressBars = document.querySelectorAll('.color-fill, .mood-fill');
    progressBars.forEach((bar, index) => {
        const currentWidth = bar.style.width;
        bar.style.width = '0%';
        
        setTimeout(() => {
            bar.style.transition = 'width 1s ease-out';
            bar.style.width = currentWidth;
        }, 500 + (index * 100));
    });
    
    // Animasi untuk bar chart
    const bars = document.querySelectorAll('.monthly-activity .bar');
    bars.forEach((bar, index) => {
        const currentHeight = bar.style.height;
        bar.style.height = '0%';
        
        setTimeout(() => {
            bar.style.transition = 'height 1s ease-out';
            bar.style.height = currentHeight;
        }, 800 + (index * 100));
    });
    
    // Hover effects untuk summary items
    const summaryParagraphs = document.querySelectorAll('.summary-content p');
    summaryParagraphs.forEach(paragraph => {
        paragraph.addEventListener('mouseenter', function() {
            this.style.transform = 'translateX(8px)';
        });
        
        paragraph.addEventListener('mouseleave', function() {
            this.style.transform = 'translateX(0)';
        });
    });
    
    // Click untuk memperbesar chart
    statCharts.forEach(chart => {
        chart.addEventListener('click', function() {
            this.classList.toggle('expanded');
        });
    });
});
</script>

<style>
/* Import font dari Google Fonts */
@import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap');
@import url('https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;500;600;700&display=swap');

/* Variabel warna biru pastel yang dominan dan lembut - SAMA SEPERTI entries.php */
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
    
    --success: #10b981;
    --warning: #f59e0b;
    --danger: #ef4444;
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
    margin-left: 280px;
    background: var(--bg-primary);
}

/* Stats Container */
.stats-container {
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

/* Stats Header */
.stats-header {
    margin-bottom: 2.5rem;
    position: relative;
    padding-bottom: 1.5rem;
}

.stats-header h1 {
    font-family: 'Playfair Display', serif;
    font-size: 2.8rem;
    margin-bottom: 0.75rem;
    background: linear-gradient(135deg, var(--primary-blue) 0%, var(--secondary-blue) 100%);
    -webkit-background-clip: text;
    background-clip: text;
    -webkit-text-fill-color: transparent;
    font-weight: 700;
    position: relative;
    display: inline-flex;
    align-items: center;
    gap: 0.75rem;
}

.stats-header h1::after {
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

.stats-header p {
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

/* Stats Overview */
.stats-overview {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
    gap: 1.75rem;
    margin-bottom: 2.5rem;
}

.overview-card {
    background: linear-gradient(135deg, #ffffff 0%, #f8fafc 100%);
    border-radius: 20px;
    padding: 2rem;
    border: 2px solid var(--primary-blue);
    transition: all 0.3s ease;
    position: relative;
    overflow: hidden;
    box-shadow: var(--shadow-lg);
    display: flex;
    align-items: center;
    gap: 1.75rem;
    opacity: 0;
    transform: translateY(20px);
    animation: slideUp 0.6s ease-out forwards;
}

@keyframes slideUp {
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.overview-card:nth-child(1) {
    animation-delay: 0.1s;
    background: linear-gradient(135deg, var(--primary-blue) 0%, var(--secondary-blue) 100%);
    color: white;
}

.overview-card:nth-child(2) {
    animation-delay: 0.2s;
    background: linear-gradient(135deg, var(--light-blue) 0%, var(--accent-blue) 100%);
    color: var(--text-primary);
}

.overview-card:nth-child(3) {
    animation-delay: 0.3s;
    background: linear-gradient(135deg, var(--secondary-blue) 0%, var(--primary-blue) 100%);
    color: white;
}

.overview-card:nth-child(4) {
    animation-delay: 0.4s;
    background: linear-gradient(135deg, var(--accent-blue) 0%, var(--light-blue) 100%);
    color: var(--text-primary);
}

.overview-card:hover {
    transform: translateY(-8px) scale(1.02);
    box-shadow: 0 20px 40px rgba(96, 165, 250, 0.3);
}

.overview-card::before {
    content: '';
    position: absolute;
    left: 0;
    top: 0;
    bottom: 0;
    width: 6px;
    background: linear-gradient(to bottom, 
        rgba(255, 255, 255, 0.8) 0%,
        rgba(255, 255, 255, 0.3) 100%);
}

.overview-icon {
    width: 72px;
    height: 72px;
    background: rgba(255, 255, 255, 0.25);
    border-radius: 16px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    border: 2px solid rgba(255, 255, 255, 0.3);
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
}

.overview-icon i {
    font-size: 2rem;
    color: white;
}

.overview-card:nth-child(2) .overview-icon i,
.overview-card:nth-child(4) .overview-icon i {
    background: linear-gradient(135deg, var(--primary-blue) 0%, var(--secondary-blue) 100%);
    -webkit-background-clip: text;
    background-clip: text;
    -webkit-text-fill-color: transparent;
}

.overview-content h3 {
    font-size: 2.2rem;
    margin-bottom: 0.5rem;
    font-weight: 700;
    font-family: 'Playfair Display', serif;
}

.overview-content p {
    font-size: 1rem;
    font-weight: 600;
    font-family: 'Poppins', sans-serif;
    opacity: 0.9;
}

/* Stats Grid */
.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(380px, 1fr));
    gap: 1.75rem;
    margin-bottom: 2.5rem;
}

/* Stat Chart */
.stat-chart {
    background: linear-gradient(135deg, #ffffff 0%, #f8fafc 100%);
    border-radius: 20px;
    padding: 2rem;
    border: 2px solid var(--primary-blue);
    transition: all 0.3s ease;
    position: relative;
    overflow: hidden;
    box-shadow: var(--shadow-lg);
    opacity: 0;
    transform: translateY(20px);
    animation: slideUp 0.6s ease-out forwards;
    animation-delay: 0.5s;
}

.stat-chart.animate-in {
    animation: slideUp 0.6s ease-out forwards;
}

.stat-chart:hover {
    transform: translateY(-8px) scale(1.02);
    box-shadow: 0 20px 40px rgba(96, 165, 250, 0.3);
}

.stat-chart::before {
    content: '';
    position: absolute;
    left: 0;
    top: 0;
    bottom: 0;
    width: 6px;
    background: linear-gradient(to bottom, var(--primary-blue) 0%, var(--secondary-blue) 100%);
}

.stat-chart h3 {
    font-size: 1.4rem;
    color: var(--text-primary);
    margin-bottom: 1.75rem;
    display: flex;
    align-items: center;
    gap: 0.75rem;
    font-weight: 700;
    font-family: 'Poppins', sans-serif;
    line-height: 1.4;
    padding-bottom: 1.25rem;
    border-bottom: 2px solid rgba(96, 165, 250, 0.2);
}

.stat-chart h3 i {
    background: linear-gradient(135deg, var(--primary-blue) 0%, var(--secondary-blue) 100%);
    -webkit-background-clip: text;
    background-clip: text;
    -webkit-text-fill-color: transparent;
    font-size: 1.4rem;
}

.chart-container {
    min-height: 220px;
    padding: 0.5rem 0;
}

/* Color Distribution */
.color-distribution {
    display: flex;
    flex-direction: column;
    gap: 1.25rem;
}

.color-item {
    display: flex;
    align-items: center;
    gap: 1.25rem;
    padding: 1.25rem;
    background: rgba(96, 165, 250, 0.08);
    border-radius: 16px;
    border: 2px solid rgba(96, 165, 250, 0.2);
    transition: all 0.3s ease;
    position: relative;
    overflow: hidden;
}

.color-item:hover {
    background: rgba(96, 165, 250, 0.12);
    transform: translateX(8px);
    border-color: var(--primary-blue);
    box-shadow: 0 8px 20px rgba(96, 165, 250, 0.15);
}

.color-item::before {
    content: '';
    position: absolute;
    left: 0;
    top: 0;
    bottom: 0;
    width: 6px;
    background: linear-gradient(to bottom, 
        var(--color-tag, var(--primary-blue)) 0%,
        color-mix(in srgb, var(--color-tag, var(--primary-blue)), white 30%) 100%);
}

.color-info {
    display: flex;
    align-items: center;
    gap: 1rem;
    min-width: 160px;
}

.color-sample {
    width: 28px;
    height: 28px;
    border-radius: 8px;
    border: 3px solid white;
    box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
    flex-shrink: 0;
}

.color-name {
    color: var(--text-primary);
    font-size: 1rem;
    font-weight: 600;
    font-family: 'Poppins', sans-serif;
}

.color-stats {
    flex: 1;
    display: flex;
    align-items: center;
    gap: 1.25rem;
}

.color-bar {
    flex: 1;
    height: 10px;
    background: rgba(96, 165, 250, 0.1);
    border-radius: 5px;
    overflow: hidden;
    box-shadow: inset 0 2px 4px rgba(0, 0, 0, 0.1);
}

.color-fill {
    height: 100%;
    border-radius: 5px;
    transition: width 1s ease-out;
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.2);
}

.color-percentage {
    color: var(--primary-blue);
    font-weight: 700;
    min-width: 55px;
    font-size: 1.1rem;
    font-family: 'Poppins', sans-serif;
}

.color-count {
    color: var(--text-muted);
    font-size: 0.95rem;
    min-width: 55px;
    font-family: 'Poppins', sans-serif;
    font-weight: 500;
}

/* Mood Distribution */
.mood-distribution {
    display: flex;
    flex-direction: column;
    gap: 1.25rem;
}

.mood-item {
    padding: 1.25rem;
    background: rgba(96, 165, 250, 0.08);
    border-radius: 16px;
    border: 2px solid rgba(96, 165, 250, 0.2);
    transition: all 0.3s ease;
    position: relative;
    overflow: hidden;
}

.mood-item:hover {
    background: rgba(96, 165, 250, 0.12);
    transform: translateX(8px);
    border-color: var(--primary-blue);
    box-shadow: 0 8px 20px rgba(96, 165, 250, 0.15);
}

.mood-info {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 1rem;
}

.mood-name {
    color: var(--text-primary);
    font-size: 1rem;
    font-weight: 600;
    font-family: 'Poppins', sans-serif;
}

.mood-score {
    font-weight: 700;
    font-size: 1.1rem;
    font-family: 'Poppins', sans-serif;
}

.mood-bar {
    height: 10px;
    background: rgba(96, 165, 250, 0.1);
    border-radius: 5px;
    overflow: hidden;
    margin-bottom: 0.75rem;
    box-shadow: inset 0 2px 4px rgba(0, 0, 0, 0.1);
}

.mood-fill {
    height: 100%;
    border-radius: 5px;
    transition: width 1s ease-out;
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.2);
}

.mood-count {
    color: var(--text-muted);
    font-size: 0.95rem;
    text-align: right;
    font-family: 'Poppins', sans-serif;
    font-weight: 500;
}

/* Monthly Activity */
.monthly-activity {
    display: flex;
    align-items: flex-end;
    justify-content: space-between;
    gap: 0.75rem;
    height: 200px;
    padding: 1.5rem 0;
    border-bottom: 2px solid rgba(96, 165, 250, 0.2);
    margin-bottom: 1.25rem;
}

.month-bar {
    flex: 1;
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 1rem;
    height: 100%;
}

.bar {
    width: 32px;
    border-radius: 8px 8px 0 0;
    min-height: 10px;
    background: linear-gradient(to top, var(--primary-blue) 0%, var(--secondary-blue) 100%);
    transition: height 1s ease-out;
    box-shadow: 0 4px 8px rgba(96, 165, 250, 0.3);
}

.month-label {
    color: var(--text-secondary);
    font-size: 0.9rem;
    writing-mode: vertical-rl;
    transform: rotate(180deg);
    text-align: center;
    font-family: 'Poppins', sans-serif;
    font-weight: 500;
    letter-spacing: 0.5px;
}

.month-count {
    color: var(--primary-blue);
    font-size: 1rem;
    font-weight: 700;
    font-family: 'Poppins', sans-serif;
}

/* Python Stats */
.python-stats {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 1.25rem;
}

.python-stat {
    background: rgba(96, 165, 250, 0.08);
    padding: 1.5rem;
    border-radius: 16px;
    border: 2px solid rgba(96, 165, 250, 0.2);
    transition: all 0.3s ease;
    position: relative;
    overflow: hidden;
}

.python-stat:hover {
    background: rgba(96, 165, 250, 0.12);
    transform: translateY(-5px);
    border-color: var(--primary-blue);
    box-shadow: 0 8px 20px rgba(96, 165, 250, 0.15);
}

.python-stat::before {
    content: '';
    position: absolute;
    left: 0;
    top: 0;
    bottom: 0;
    width: 6px;
    background: linear-gradient(to bottom, var(--primary-blue) 0%, var(--secondary-blue) 100%);
}

.stat-label {
    color: var(--text-secondary);
    font-size: 0.95rem;
    margin-bottom: 0.75rem;
    font-family: 'Poppins', sans-serif;
    font-weight: 600;
}

.stat-value {
    color: var(--primary-blue);
    font-size: 1.4rem;
    font-weight: 700;
    font-family: 'Playfair Display', serif;
}

.python-info {
    margin-top: 1.5rem;
    padding-top: 1.5rem;
    border-top: 2px solid rgba(96, 165, 250, 0.2);
    text-align: center;
    color: var(--text-muted);
    font-size: 0.9rem;
    font-family: 'Poppins', sans-serif;
    font-weight: 500;
}

/* No Data State */
.no-data {
    text-align: center;
    padding: 3rem 2rem;
    color: var(--text-muted);
}

.no-data i {
    font-size: 3rem;
    margin-bottom: 1.5rem;
    color: var(--primary-blue);
    opacity: 0.5;
}

.no-data p {
    font-size: 1.1rem;
    font-weight: 500;
    font-family: 'Poppins', sans-serif;
}

/* Stats Summary */
.stats-summary {
    background: linear-gradient(135deg, rgba(96, 165, 250, 0.1) 0%, rgba(147, 197, 253, 0.05) 100%);
    border-radius: 24px;
    padding: 3rem;
    border: 2px solid var(--primary-blue);
    box-shadow: var(--shadow-lg);
    position: relative;
    overflow: hidden;
    margin-top: 2.5rem;
    animation: slideUp 0.6s ease-out 0.8s forwards;
    opacity: 0;
    transform: translateY(20px);
}

.stats-summary::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 6px;
    background: linear-gradient(90deg, var(--primary-blue) 0%, var(--secondary-blue) 100%);
    box-shadow: 0 4px 12px rgba(96, 165, 250, 0.4);
}

.stats-summary::after {
    content: '';
    position: absolute;
    top: -50%;
    right: -50%;
    width: 250px;
    height: 250px;
    background: radial-gradient(circle, rgba(96, 165, 250, 0.15) 0%, transparent 70%);
    border-radius: 50%;
}

.stats-summary h3 {
    color: var(--dark-blue);
    margin-bottom: 2.5rem;
    display: flex;
    align-items: center;
    gap: 1.25rem;
    font-family: 'Playfair Display', serif;
    font-weight: 700;
    font-size: 2rem;
    padding: 1.75rem;
    background: white;
    border-radius: 20px;
    border: 2px solid rgba(96, 165, 250, 0.3);
    box-shadow: 0 8px 25px rgba(96, 165, 250, 0.2);
    position: relative;
    z-index: 2;
}

.stats-summary h3 i {
    width: 60px;
    height: 60px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: linear-gradient(135deg, var(--primary-blue) 0%, var(--secondary-blue) 100%);
    border-radius: 16px;
    color: white;
    font-size: 1.8rem;
    box-shadow: 0 8px 20px rgba(96, 165, 250, 0.4);
}

.summary-content {
    color: var(--text-primary);
    line-height: 1.8;
    font-family: 'Poppins', sans-serif;
    font-weight: 500;
    font-size: 1.2rem;
    position: relative;
    z-index: 2;
    padding: 2.5rem;
    background: rgba(255, 255, 255, 0.95);
    border-radius: 20px;
    border: 2px solid rgba(96, 165, 250, 0.2);
    box-shadow: 0 6px 20px rgba(96, 165, 250, 0.15);
}

.summary-content p {
    margin-bottom: 2rem;
    padding: 1.5rem 2rem;
    background: linear-gradient(135deg, rgba(96, 165, 250, 0.08) 0%, rgba(147, 197, 253, 0.05) 100%);
    border-radius: 16px;
    border-left: 6px solid var(--primary-blue);
    transition: all 0.3s ease;
    position: relative;
}

.summary-content p:hover {
    background: linear-gradient(135deg, rgba(96, 165, 250, 0.12) 0%, rgba(147, 197, 253, 0.08) 100%);
    transform: translateX(8px);
    box-shadow: 0 10px 25px rgba(96, 165, 250, 0.2);
}

.summary-content p::before {
    content: '';
    position: absolute;
    left: 0;
    top: 0;
    bottom: 0;
    width: 6px;
    background: linear-gradient(to bottom, var(--primary-blue) 0%, var(--secondary-blue) 100%);
    border-radius: 6px 0 0 6px;
}

.summary-content p:last-child {
    margin-bottom: 0;
}

.summary-content strong {
    color: var(--dark-blue);
    font-weight: 700;
    background: linear-gradient(135deg, var(--primary-blue) 0%, var(--secondary-blue) 100%);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
    padding: 0 4px;
    position: relative;
    transition: all 0.3s ease;
}

.summary-content strong:hover {
    background: linear-gradient(135deg, var(--secondary-blue) 0%, var(--dark-blue) 100%);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
}

.summary-content strong::after {
    content: '';
    position: absolute;
    bottom: -2px;
    left: 4px;
    right: 4px;
    height: 3px;
    background: linear-gradient(90deg, var(--primary-blue) 0%, var(--secondary-blue) 100%);
    border-radius: 2px;
    opacity: 0.7;
}

/* Responsive Design */
@media (max-width: 1200px) {
    .stats-grid {
        grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
    }
}

@media (max-width: 1024px) {
    .main-content {
        margin-left: 0;
        padding: 1.5rem;
    }
    
    .stats-overview {
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 1.25rem;
    }
    
    .overview-card {
        padding: 1.75rem;
    }
    
    .overview-icon {
        width: 60px;
        height: 60px;
    }
    
    .overview-icon i {
        font-size: 1.5rem;
    }
    
    .overview-content h3 {
        font-size: 1.8rem;
    }
}

@media (max-width: 768px) {
    .stats-container {
        padding: 0.5rem;
    }
    
    .stats-header h1 {
        font-size: 2.2rem;
    }
    
    .stats-header p {
        font-size: 1.1rem;
        padding: 0.875rem 1.25rem;
    }
    
    .stats-overview {
        grid-template-columns: 1fr;
    }
    
    .stats-grid {
        grid-template-columns: 1fr;
        gap: 1.25rem;
    }
    
    .stat-chart {
        padding: 1.75rem;
    }
    
    .python-stats {
        grid-template-columns: 1fr;
    }
    
    .stats-summary {
        padding: 2rem 1.75rem;
        margin-top: 1.5rem;
    }
    
    .stats-summary h3 {
        font-size: 1.6rem;
        padding: 1.25rem;
    }
    
    .stats-summary h3 i {
        width: 50px;
        height: 50px;
        font-size: 1.4rem;
    }
    
    .summary-content {
        padding: 1.75rem;
        font-size: 1.1rem;
    }
    
    .summary-content p {
        padding: 1.25rem;
    }
}

@media (max-width: 480px) {
    .overview-card {
        flex-direction: column;
        text-align: center;
        gap: 1rem;
    }
    
    .color-item {
        flex-direction: column;
        text-align: left;
        align-items: flex-start;
        gap: 0.75rem;
    }
    
    .color-stats {
        width: 100%;
    }
    
    .month-label {
        font-size: 0.8rem;
    }
    
    .stats-summary {
        padding: 1.75rem 1.25rem;
    }
    
    .stats-summary h3 {
        font-size: 1.4rem;
        padding: 1rem;
        flex-direction: column;
        text-align: center;
        gap: 0.75rem;
    }
    
    .stats-summary h3 i {
        width: 45px;
        height: 45px;
        font-size: 1.2rem;
    }
    
    .summary-content {
        padding: 1.25rem;
        font-size: 1rem;
    }
    
    .summary-content p {
        padding: 1rem;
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
    .stats-container,
    .overview-card,
    .stat-chart,
    .color-item,
    .mood-item,
    .python-stat,
    .stats-summary,
    .summary-content p {
        animation: none !important;
        transition: none !important;
    }
    
    .overview-card:hover,
    .stat-chart:hover,
    .color-item:hover,
    .mood-item:hover,
    .python-stat:hover,
    .summary-content p:hover {
        transform: none !important;
    }
}
</style>