<?php
require_once 'config.php';
require_login();

$page_title = "Color Tags";
$user_id = $_SESSION['user_id'];

// Get color statistics
$color_stats_query = "SELECT 
    color_tag,
    COUNT(*) as entry_count,
    ROUND(AVG(sentiment_score) * 100, 1) as avg_sentiment,
    MIN(created_at) as first_used,
    MAX(created_at) as last_used,
    GROUP_CONCAT(DISTINCT mood ORDER BY mood SEPARATOR ', ') as common_moods
FROM diary_entries 
WHERE user_id = ?
GROUP BY color_tag
ORDER BY entry_count DESC";

$stmt = $conn->prepare($color_stats_query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$color_stats_result = $stmt->get_result();

// Color descriptions
$color_descriptions = [
    '#4f46e5' => [
        'name' => 'Indigo',
        'mood' => 'Professional, Focused, Serious',
        'description' => 'Used for work-related thoughts, deep thinking, and focused planning.'
    ],
    '#10b981' => [
        'name' => 'Emerald',
        'mood' => 'Positive, Happy, Productive',
        'description' => 'Perfect for joyful moments, accomplishments, and positive reflections.'
    ],
    '#f59e0b' => [
        'name' => 'Amber',
        'mood' => 'Reflective, Thoughtful, Contemplative',
        'description' => 'Ideal for introspection, personal growth, and thoughtful analysis.'
    ],
    '#ef4444' => [
        'name' => 'Red',
        'mood' => 'Passionate, Urgent, Emotional',
        'description' => 'Used for intense emotions, important decisions, and urgent matters.'
    ],
    '#3b82f6' => [
        'name' => 'Blue',
        'mood' => 'Calm, Peaceful, Relaxed',
        'description' => 'Perfect for peaceful moments, relaxation, and calm reflections.'
    ],
    '#8b5cf6' => [
        'name' => 'Violet',
        'mood' => 'Creative, Spiritual, Imaginative',
        'description' => 'Ideal for creative ideas, spiritual thoughts, and imaginative writing.'
    ],
    '#ec4899' => [
        'name' => 'Pink',
        'mood' => 'Emotional, Loving, Sensitive',
        'description' => 'Used for personal relationships, emotional moments, and loving thoughts.'
    ],
    '#14b8a6' => [
        'name' => 'Teal',
        'mood' => 'Analytical, Detailed, Organized',
        'description' => 'Perfect for detailed planning, analytical thinking, and organized notes.'
    ]
];
?>
<?php include 'header.php'; ?>

<div class="colors-container">
    <div class="colors-header">
        <h1><i class="fas fa-palette"></i> Color Tags Guide</h1>
    </div>
    
    <div class="colors-guide">
        <div class="guide-intro">
            <p>Color tags help you visually organize your entries by mood or category. Each color represents different emotional states or types of entries.</p>
        </div>
        
        <div class="color-palette">
            <?php foreach ($color_descriptions as $hex => $info): 
                $stats = [];
                while ($row = $color_stats_result->fetch_assoc()) {
                    if ($row['color_tag'] == $hex) {
                        $stats = $row;
                        break;
                    }
                }
                // Reset pointer for next iteration
                $color_stats_result->data_seek(0);
            ?>
                <div class="color-card" style="border-left: 6px solid <?php echo $hex; ?>">
                    <div class="color-header">
                        <div class="color-sample-lg" style="background: <?php echo $hex; ?>"></div>
                        <div class="color-info">
                            <h3><?php echo $info['name']; ?></h3>
                            <span class="color-hex"><?php echo $hex; ?></span>
                        </div>
                    </div>
                    
                    <div class="color-content">
                        <div class="color-meta">
                            <div class="meta-item">
                                <i class="fas fa-smile"></i>
                                <span><?php echo $info['mood']; ?></span>
                            </div>
                        </div>
                        
                        <p class="color-desc"><?php echo $info['description']; ?></p>
                        
                        <?php if (!empty($stats)): ?>
                            <div class="color-stats">
                                <div class="stat">
                                    <span class="stat-label">Entries</span>
                                    <span class="stat-value"><?php echo $stats['entry_count']; ?></span>
                                </div>
                                <div class="stat">
                                    <span class="stat-label">Avg. Sentiment</span>
                                    <span class="stat-value"><?php echo $stats['avg_sentiment']; ?>%</span>
                                </div>
                                <?php if ($stats['common_moods']): ?>
                                    <div class="stat full-width">
                                        <span class="stat-label">Common Moods</span>
                                        <span class="stat-value"><?php echo htmlspecialchars($stats['common_moods']); ?></span>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php else: ?>
                            <div class="color-stats empty">
                                <p><i class="fas fa-info-circle"></i> Not used yet</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    
    <div class="colors-usage">
        <h2><i class="fas fa-chart-pie"></i> Your Color Usage</h2>
        
        <div class="usage-stats">
            <?php 
            // Get total entries for percentage calculation
            $total_query = "SELECT COUNT(*) as total FROM diary_entries WHERE user_id = ?";
            $stmt = $conn->prepare($total_query);
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            $total_result = $stmt->get_result();
            $total_entries = $total_result->fetch_assoc()['total'];
            
            // Reset pointer
            $color_stats_result->data_seek(0);
            
            if ($total_entries > 0): 
            ?>
                <div class="usage-chart">
                    <?php while ($stats = $color_stats_result->fetch_assoc()): 
                        $percentage = round(($stats['entry_count'] / $total_entries) * 100);
                        $color_info = $color_descriptions[$stats['color_tag']] ?? ['name' => 'Unknown'];
                    ?>
                        <div class="chart-item">
                            <div class="chart-color" style="background: <?php echo $stats['color_tag']; ?>"></div>
                            <div class="chart-info">
                                <span class="chart-name"><?php echo $color_info['name']; ?></span>
                                <span class="chart-percentage"><?php echo $percentage; ?>%</span>
                            </div>
                            <div class="chart-bar">
                                <div class="chart-fill" style="width: <?php echo $percentage; ?>%; 
                                                              background: <?php echo $stats['color_tag']; ?>"></div>
                            </div>
                            <span class="chart-count"><?php echo $stats['entry_count']; ?> entries</span>
                        </div>
                    <?php endwhile; ?>
                </div>
                
                <div class="usage-tips">
                    <h3><i class="fas fa-lightbulb"></i> Tips for Using Colors</h3>
                    <ul>
                        <li><strong>Be consistent:</strong> Try to use the same colors for similar moods or topics</li>
                        <li><strong>Use colors intuitively:</strong> Choose colors that feel right for your mood</li>
                        <li><strong>Mix and match:</strong> Don't be afraid to use multiple colors in an entry</li>
                        <li><strong>Review patterns:</strong> Check your color usage to understand emotional patterns</li>
                        <li><strong>Let Zenith suggest:</strong> Use the auto-suggest feature when writing</li>
                    </ul>
                </div>
            <?php else: ?>
                <div class="usage-empty">
                    <i class="fas fa-palette"></i>
                    <h3>No color usage data yet</h3>
                    <p>Start writing entries and using color tags to see your usage patterns here.</p>
                    <a href="add_entry.php" class="btn btn-primary">Write Your First Entry</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Animasi untuk color cards
    const colorCards = document.querySelectorAll('.color-card');
    colorCards.forEach((card, index) => {
        card.style.animationDelay = `${index * 0.1}s`;
        card.classList.add('animate-in');
    });
    
    // Animasi untuk progress bars
    const progressBars = document.querySelectorAll('.chart-fill');
    progressBars.forEach((bar, index) => {
        const currentWidth = bar.style.width;
        bar.style.width = '0%';
        
        setTimeout(() => {
            bar.style.transition = 'width 1s ease-out';
            bar.style.width = currentWidth;
        }, 500 + (index * 100));
    });
    
    // Interaksi hover untuk chart items
    const chartItems = document.querySelectorAll('.chart-item');
    chartItems.forEach(item => {
        item.addEventListener('mouseenter', function() {
            const fill = this.querySelector('.chart-fill');
            fill.style.transform = 'scaleY(1.2)';
        });
        
        item.addEventListener('mouseleave', function() {
            const fill = this.querySelector('.chart-fill');
            fill.style.transform = 'scaleY(1)';
        });
    });
    
    // Color card click untuk memperbesar
    colorCards.forEach(card => {
        card.addEventListener('click', function() {
            this.classList.toggle('expanded');
            
            if (this.classList.contains('expanded')) {
                const content = this.querySelector('.color-content');
                content.style.maxHeight = content.scrollHeight + 'px';
            } else {
                this.querySelector('.color-content').style.maxHeight = null;
            }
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

/* Colors Container */
.colors-container {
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

/* Colors Header */
.colors-header {
    margin-bottom: 2.5rem;
    position: relative;
    padding-bottom: 1.5rem;
}

.colors-header h1 {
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

.colors-header h1::after {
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

.colors-header p {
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

/* Colors Guide */
.colors-guide {
    background: linear-gradient(135deg, #ffffff 0%, #f8fafc 100%);
    border-radius: 20px;
    padding: 2.5rem;
    border: 2px solid var(--primary-blue);
    box-shadow: var(--shadow-lg);
    margin-bottom: 2.5rem;
    position: relative;
    overflow: hidden;
}

.colors-guide::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 6px;
    background: linear-gradient(90deg, var(--primary-blue) 0%, var(--secondary-blue) 100%);
    box-shadow: 0 4px 12px rgba(96, 165, 250, 0.4);
}

.guide-intro {
    color: var(--text-secondary);
    margin-bottom: 2rem;
    padding-bottom: 1.5rem;
    border-bottom: 2px solid rgba(96, 165, 250, 0.2);
    font-size: 1.2rem;
    line-height: 1.7;
    font-weight: 400;
    font-family: 'Poppins', sans-serif;
    padding: 1.5rem;
    background: rgba(96, 165, 250, 0.05);
    border-radius: 16px;
    border: 2px solid rgba(96, 165, 250, 0.1);
    box-shadow: var(--shadow);
}

/* Color Palette */
.color-palette {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
    gap: 1.75rem;
}

/* Color Card */
.color-card {
    background: linear-gradient(135deg, #ffffff 0%, #f8fafc 100%);
    border-radius: 20px;
    padding: 0;
    border: 2px solid var(--primary-blue);
    transition: all 0.3s ease;
    position: relative;
    overflow: hidden;
    box-shadow: var(--shadow-lg);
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

.color-card.animate-in {
    animation: slideUp 0.6s ease-out forwards;
}

.color-card:hover {
    transform: translateY(-8px) scale(1.02);
    box-shadow: 0 20px 40px rgba(96, 165, 250, 0.3);
    border-color: color-mix(in srgb, var(--color-tag, var(--primary-blue)), white 20%);
}

.color-card::before {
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

.color-header {
    display: flex;
    align-items: center;
    gap: 1.25rem;
    padding: 2rem;
    border-bottom: 2px solid rgba(96, 165, 250, 0.2);
    background: rgba(96, 165, 250, 0.05);
}

.color-sample-lg {
    width: 60px;
    height: 60px;
    border-radius: 16px;
    border: 4px solid white;
    box-shadow: 0 6px 15px rgba(0, 0, 0, 0.15);
    transition: all 0.3s ease;
    flex-shrink: 0;
}

.color-card:hover .color-sample-lg {
    transform: scale(1.15) rotate(5deg);
    box-shadow: 0 10px 25px rgba(0, 0, 0, 0.25);
}

.color-info h3 {
    font-size: 1.6rem;
    color: var(--text-primary);
    margin-bottom: 0.5rem;
    font-weight: 700;
    font-family: 'Playfair Display', serif;
    line-height: 1.3;
}

.color-hex {
    color: var(--text-muted);
    font-size: 1rem;
    font-family: monospace;
    font-weight: 500;
    background: rgba(96, 165, 250, 0.1);
    padding: 0.25rem 0.75rem;
    border-radius: 20px;
    border: 1px solid rgba(96, 165, 250, 0.2);
}

.color-content {
    padding: 2rem;
}

.color-meta {
    margin-bottom: 1.5rem;
}

.meta-item {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    color: var(--text-primary);
    font-size: 1rem;
    font-weight: 600;
    font-family: 'Poppins', sans-serif;
    padding: 1rem 1.25rem;
    background: rgba(96, 165, 250, 0.1);
    border-radius: 12px;
    border: 2px solid rgba(96, 165, 250, 0.2);
    transition: all 0.3s ease;
}

.meta-item:hover {
    background: rgba(96, 165, 250, 0.15);
    transform: translateX(5px);
    border-color: var(--primary-blue);
}

.meta-item i {
    color: var(--primary-blue);
    font-size: 1.2rem;
}

.color-desc {
    color: var(--text-secondary);
    line-height: 1.7;
    margin-bottom: 1.75rem;
    font-size: 1.05rem;
    font-weight: 400;
    font-family: 'Poppins', sans-serif;
    padding: 1.25rem;
    background: rgba(96, 165, 250, 0.05);
    border-radius: 16px;
    border-left: 6px solid var(--color-tag, var(--primary-blue));
    box-shadow: var(--shadow);
}

/* Color Stats */
.color-stats {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 1rem;
    padding-top: 1.75rem;
    border-top: 2px solid rgba(96, 165, 250, 0.2);
}

.color-stats.empty {
    grid-template-columns: 1fr;
    text-align: center;
    padding: 2.5rem;
    background: linear-gradient(135deg, rgba(96, 165, 250, 0.08) 0%, rgba(147, 197, 253, 0.04) 100%);
    border-radius: 16px;
    border: 2px dashed rgba(96, 165, 250, 0.3);
    box-shadow: var(--shadow);
}

.color-stats.empty p {
    color: var(--text-muted);
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0.75rem;
    font-weight: 500;
    font-family: 'Poppins', sans-serif;
    font-size: 1.1rem;
}

.color-stats.empty i {
    color: var(--primary-blue);
    font-size: 1.4rem;
}

.stat {
    display: flex;
    flex-direction: column;
    gap: 0.5rem;
    padding: 1.25rem;
    background: rgba(96, 165, 250, 0.08);
    border-radius: 12px;
    border: 2px solid rgba(96, 165, 250, 0.15);
    transition: all 0.3s ease;
    position: relative;
    overflow: hidden;
}

.stat:hover {
    background: rgba(96, 165, 250, 0.12);
    transform: translateY(-5px);
    border-color: var(--primary-blue);
    box-shadow: 0 8px 20px rgba(96, 165, 250, 0.15);
}

.stat::before {
    content: '';
    position: absolute;
    left: 0;
    top: 0;
    bottom: 0;
    width: 6px;
    background: linear-gradient(to bottom, var(--color-tag, var(--primary-blue)) 0%, color-mix(in srgb, var(--color-tag, var(--primary-blue)), white 30%) 100%);
}

.stat.full-width {
    grid-column: 1 / -1;
}

.stat-label {
    color: var(--text-secondary);
    font-size: 0.95rem;
    font-weight: 600;
    font-family: 'Poppins', sans-serif;
}

.stat-value {
    color: var(--primary-blue);
    font-weight: 700;
    font-size: 1.4rem;
    font-family: 'Playfair Display', serif;
}

.stat.full-width .stat-value {
    font-size: 1.1rem;
    font-weight: 500;
    font-family: 'Poppins', sans-serif;
    color: var(--text-primary);
    background: rgba(96, 165, 250, 0.1);
    padding: 0.5rem 1rem;
    border-radius: 8px;
    border: 1px solid rgba(96, 165, 250, 0.2);
}

/* Colors Usage */
.colors-usage {
    background: linear-gradient(135deg, rgba(96, 165, 250, 0.1) 0%, rgba(147, 197, 253, 0.05) 100%);
    border-radius: 24px;
    padding: 3rem;
    border: 2px solid var(--primary-blue);
    box-shadow: var(--shadow-lg);
    position: relative;
    overflow: hidden;
}

.colors-usage::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 6px;
    background: linear-gradient(90deg, var(--primary-blue) 0%, var(--secondary-blue) 100%);
    box-shadow: 0 4px 12px rgba(96, 165, 250, 0.4);
}

.colors-usage h2 {
    color: var(--dark-blue);
    margin-bottom: 2.5rem;
    display: flex;
    align-items: center;
    gap: 1.25rem;
    font-family: 'Playfair Display', serif;
    font-weight: 700;
    font-size: 2.2rem;
    padding: 2rem;
    background: white;
    border-radius: 20px;
    border: 2px solid rgba(96, 165, 250, 0.3);
    box-shadow: 0 10px 30px rgba(96, 165, 250, 0.2);
    position: relative;
    z-index: 2;
}

.colors-usage h2 i {
    width: 70px;
    height: 70px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: linear-gradient(135deg, var(--primary-blue) 0%, var(--secondary-blue) 100%);
    border-radius: 20px;
    color: white;
    font-size: 2rem;
    box-shadow: 0 10px 25px rgba(96, 165, 250, 0.4);
}

/* Usage Chart */
.usage-chart {
    display: flex;
    flex-direction: column;
    gap: 1rem;
    margin-bottom: 2.5rem;
}

.chart-item {
    display: grid;
    grid-template-columns: auto 1fr auto;
    align-items: center;
    gap: 1.25rem;
    padding: 1.5rem 2rem;
    background: white;
    border-radius: 20px;
    border: 2px solid var(--primary-blue);
    box-shadow: var(--shadow);
    transition: all 0.3s ease;
    position: relative;
    overflow: hidden;
    animation: slideUp 0.6s ease-out forwards;
    opacity: 0;
    transform: translateY(20px);
}

.chart-item:hover {
    background: linear-gradient(135deg, #ffffff 0%, #f0f9ff 100%);
    transform: translateY(-8px) scale(1.02);
    border-color: color-mix(in srgb, var(--color-tag, var(--primary-blue)), white 20%);
    box-shadow: 0 20px 40px rgba(96, 165, 250, 0.3);
}

.chart-item::before {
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

.chart-color {
    width: 32px;
    height: 32px;
    border-radius: 10px;
    border: 4px solid white;
    box-shadow: 0 6px 15px rgba(0, 0, 0, 0.15);
    transition: all 0.3s ease;
    position: relative;
    z-index: 2;
    flex-shrink: 0;
}

.chart-item:hover .chart-color {
    transform: scale(1.2) rotate(10deg);
    box-shadow: 0 10px 25px rgba(0, 0, 0, 0.25);
}

.chart-info {
    display: flex;
    align-items: center;
    gap: 1.25rem;
    min-width: 180px;
}

.chart-name {
    color: var(--text-primary);
    font-weight: 700;
    font-size: 1.1rem;
    font-family: 'Poppins', sans-serif;
    background: rgba(96, 165, 250, 0.15);
    padding: 0.5rem 1rem;
    border-radius: 20px;
    border: 2px solid rgba(96, 165, 250, 0.3);
    box-shadow: 0 4px 12px rgba(96, 165, 250, 0.2);
}

.chart-percentage {
    color: var(--dark-blue);
    font-size: 1.1rem;
    font-family: 'Poppins', sans-serif;
    font-weight: 700;
    background: white;
    padding: 0.5rem 1rem;
    border-radius: 20px;
    border: 2px solid var(--primary-blue);
    min-width: 70px;
    text-align: center;
    box-shadow: 0 4px 12px rgba(96, 165, 250, 0.2);
}

.chart-bar {
    flex: 1;
    height: 16px;
    background: rgba(96, 165, 250, 0.2);
    border-radius: 8px;
    overflow: hidden;
    border: 2px solid rgba(96, 165, 250, 0.3);
    box-shadow: inset 0 4px 8px rgba(0, 0, 0, 0.1);
}

.chart-fill {
    height: 100%;
    border-radius: 8px;
    transition: all 0.6s ease;
    background: linear-gradient(90deg, 
        var(--color-tag, var(--primary-blue)) 0%, 
        color-mix(in srgb, var(--color-tag, var(--primary-blue)), white 40%) 100%);
    box-shadow: inset 0 4px 12px rgba(255, 255, 255, 0.6);
    position: relative;
    overflow: hidden;
}

.chart-fill::after {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.5), transparent);
    animation: shimmer 2s infinite;
}

@keyframes shimmer {
    0% {
        transform: translateX(-100%);
    }
    100% {
        transform: translateX(100%);
    }
}

.chart-count {
    color: var(--text-primary);
    font-size: 1rem;
    min-width: 100px;
    text-align: right;
    font-family: 'Poppins', sans-serif;
    font-weight: 700;
    background: linear-gradient(135deg, var(--primary-blue) 0%, var(--secondary-blue) 100%);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
    padding: 0.5rem 1rem;
    border-radius: 12px;
    border: 2px solid rgba(96, 165, 250, 0.3);
    box-shadow: 0 4px 12px rgba(96, 165, 250, 0.2);
}

/* Usage Tips */
.usage-tips {
    background: linear-gradient(135deg, rgba(96, 165, 250, 0.12) 0%, rgba(147, 197, 253, 0.06) 100%);
    border-radius: 20px;
    padding: 2.5rem;
    border: 2px solid var(--primary-blue);
    box-shadow: 0 10px 30px rgba(96, 165, 250, 0.2);
    position: relative;
    overflow: hidden;
}

.usage-tips::before {
    content: '';
    position: absolute;
    left: 0;
    top: 0;
    bottom: 0;
    width: 6px;
    background: linear-gradient(to bottom, var(--primary-blue) 0%, var(--secondary-blue) 100%);
    box-shadow: 0 4px 12px rgba(96, 165, 250, 0.3);
}

.usage-tips::after {
    content: '';
    position: absolute;
    top: -50%;
    right: -50%;
    width: 250px;
    height: 250px;
    background: radial-gradient(circle, rgba(96, 165, 250, 0.15) 0%, transparent 70%);
    border-radius: 50%;
    z-index: 1;
}

.usage-tips h3 {
    color: var(--dark-blue);
    margin-bottom: 2rem;
    display: flex;
    align-items: center;
    gap: 1rem;
    font-size: 1.8rem;
    font-family: 'Playfair Display', serif;
    font-weight: 700;
    position: relative;
    z-index: 2;
    background: white;
    padding: 1.5rem;
    border-radius: 20px;
    border: 2px solid rgba(96, 165, 250, 0.3);
    box-shadow: 0 10px 30px rgba(96, 165, 250, 0.15);
}

.usage-tips h3 i {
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

.usage-tips ul {
    list-style: none;
    padding: 0;
    display: flex;
    flex-direction: column;
    gap: 1.25rem;
    position: relative;
    z-index: 2;
}

.usage-tips li {
    color: var(--text-primary);
    padding: 1.5rem 2rem 1.5rem 4rem;
    position: relative;
    line-height: 1.7;
    font-weight: 500;
    font-family: 'Poppins', sans-serif;
    background: white;
    border-radius: 16px;
    border: 2px solid rgba(96, 165, 250, 0.2);
    box-shadow: var(--shadow);
    transition: all 0.3s ease;
}

.usage-tips li:hover {
    background: var(--light-blue);
    transform: translateX(8px);
    border-color: var(--primary-blue);
    box-shadow: 0 10px 25px rgba(96, 165, 250, 0.25);
}

.usage-tips li:before {
    content: '💡';
    position: absolute;
    left: 1.5rem;
    top: 50%;
    transform: translateY(-50%);
    font-size: 1.5rem;
    width: 40px;
    height: 40px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: linear-gradient(135deg, var(--primary-blue) 0%, var(--secondary-blue) 100%);
    color: white;
    border-radius: 50%;
    box-shadow: 0 6px 15px rgba(96, 165, 250, 0.4);
}

.usage-tips strong {
    color: var(--dark-blue);
    font-weight: 700;
    background: linear-gradient(135deg, var(--primary-blue) 0%, var(--secondary-blue) 100%);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
    padding: 0 3px;
}

/* Empty State */
.usage-empty {
    text-align: center;
    padding: 5rem 2rem;
    color: var(--text-primary);
    background: linear-gradient(135deg, rgba(96, 165, 250, 0.12) 0%, rgba(147, 197, 253, 0.06) 100%);
    border-radius: 24px;
    border: 2px dashed var(--primary-blue);
    margin-bottom: 1rem;
    position: relative;
    overflow: hidden;
}

.usage-empty::before {
    content: '';
    position: absolute;
    top: -50%;
    right: -50%;
    width: 300px;
    height: 300px;
    background: radial-gradient(circle, rgba(96, 165, 250, 0.2) 0%, transparent 70%);
    border-radius: 50%;
}

.usage-empty i {
    font-size: 5rem;
    margin-bottom: 2rem;
    color: var(--primary-blue);
    position: relative;
    z-index: 2;
    background: white;
    width: 120px;
    height: 120px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 50%;
    margin-left: auto;
    margin-right: auto;
    box-shadow: 0 10px 30px rgba(96, 165, 250, 0.4);
    border: 4px solid var(--primary-blue);
    animation: pulse 2s infinite;
}

@keyframes pulse {
    0% {
        box-shadow: 0 10px 30px rgba(96, 165, 250, 0.4);
    }
    50% {
        box-shadow: 0 15px 40px rgba(96, 165, 250, 0.6);
    }
    100% {
        box-shadow: 0 10px 30px rgba(96, 165, 250, 0.4);
    }
}

.usage-empty h3 {
    color: var(--dark-blue);
    margin-bottom: 1rem;
    font-size: 2rem;
    font-family: 'Playfair Display', serif;
    font-weight: 700;
    position: relative;
    z-index: 2;
    background: white;
    padding: 1rem 2rem;
    border-radius: 24px;
    display: inline-block;
    border: 2px solid rgba(96, 165, 250, 0.3);
    box-shadow: 0 8px 25px rgba(96, 165, 250, 0.2);
}

.usage-empty p {
    margin-bottom: 2.5rem;
    font-size: 1.3rem;
    font-weight: 500;
    font-family: 'Poppins', sans-serif;
    max-width: 600px;
    margin-left: auto;
    margin-right: auto;
    color: var(--text-primary);
    position: relative;
    z-index: 2;
    background: white;
    padding: 1.5rem;
    border-radius: 16px;
    border: 2px solid rgba(96, 165, 250, 0.2);
    box-shadow: 0 8px 25px rgba(96, 165, 250, 0.15);
    line-height: 1.7;
}

/* Buttons - SAMA SEPERTI entries.php */
.btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 0.75rem;
    padding: 1.25rem 2.5rem;
    border-radius: 16px;
    font-weight: 700;
    text-decoration: none;
    border: none;
    cursor: pointer;
    transition: all 0.3s ease;
    font-size: 1.1rem;
    font-family: 'Poppins', sans-serif;
    box-shadow: var(--shadow-lg);
    position: relative;
    z-index: 2;
}

.btn:hover {
    transform: translateY(-5px) scale(1.05);
    box-shadow: 0 20px 40px rgba(96, 165, 250, 0.4);
}

.btn-primary {
    background: linear-gradient(135deg, var(--primary-blue) 0%, var(--secondary-blue) 100%);
    color: white;
    border: 2px solid var(--primary-blue);
}

.btn-primary:hover {
    background: linear-gradient(135deg, var(--secondary-blue) 0%, var(--dark-blue) 100%);
}

/* Responsive Design */
@media (max-width: 1200px) {
    .color-palette {
        grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
    }
}

@media (max-width: 1024px) {
    .main-content {
        margin-left: 0;
        padding: 1.5rem;
    }
    
    .colors-guide,
    .colors-usage {
        padding: 2rem;
    }
    
    .color-palette {
        grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
        gap: 1.5rem;
    }
    
    .chart-item {
        grid-template-columns: 1fr;
        gap: 1rem;
    }
    
    .chart-info {
        min-width: auto;
        justify-content: space-between;
        flex-wrap: wrap;
    }
    
    .chart-bar {
        order: 3;
        width: 100%;
    }
    
    .chart-count {
        text-align: left;
        min-width: auto;
    }
}

@media (max-width: 768px) {
    .colors-container {
        padding: 0.5rem;
    }
    
    .colors-header h1 {
        font-size: 2.2rem;
    }
    
    .colors-header p {
        font-size: 1.1rem;
        padding: 0.875rem 1.25rem;
    }
    
    .color-palette {
        grid-template-columns: 1fr;
        gap: 1.25rem;
    }
    
    .color-stats {
        grid-template-columns: 1fr;
    }
    
    .stat.full-width {
        grid-column: 1;
    }
    
    .colors-usage,
    .usage-tips {
        padding: 1.75rem;
    }
    
    .colors-usage h2 {
        font-size: 1.8rem;
        padding: 1.5rem;
    }
    
    .colors-usage h2 i {
        width: 60px;
        height: 60px;
        font-size: 1.6rem;
    }
    
    .usage-tips li {
        padding: 1.25rem 1.5rem 1.25rem 3.5rem;
        font-size: 1rem;
    }
    
    .usage-tips li:before {
        left: 1.25rem;
        width: 35px;
        height: 35px;
        font-size: 1.3rem;
    }
    
    .usage-empty {
        padding: 3rem 1.5rem;
    }
    
    .usage-empty i {
        width: 100px;
        height: 100px;
        font-size: 4rem;
    }
    
    .usage-empty h3 {
        font-size: 1.6rem;
        padding: 0.875rem 1.5rem;
    }
    
    .usage-empty p {
        font-size: 1.1rem;
        padding: 1.25rem;
    }
}

@media (max-width: 480px) {
    .color-header {
        flex-direction: column;
        text-align: center;
        gap: 1.25rem;
    }
    
    .color-sample-lg {
        width: 80px;
        height: 80px;
        border-radius: 20px;
    }
    
    .btn {
        width: 100%;
        padding: 1rem 1.5rem;
        font-size: 1rem;
    }
    
    .usage-empty {
        padding: 2.5rem 1.25rem;
    }
    
    .usage-empty i {
        width: 80px;
        height: 80px;
        font-size: 3rem;
    }
    
    .usage-empty h3 {
        font-size: 1.4rem;
        padding: 0.75rem 1.25rem;
    }
    
    .usage-empty p {
        font-size: 1rem;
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
    .colors-container,
    .color-card,
    .chart-item,
    .btn,
    .stat,
    .chart-fill,
    .color-sample-lg,
    .meta-item,
    .usage-tips li,
    .usage-empty i {
        animation: none !important;
        transition: none !important;
    }
    
    .color-card:hover,
    .chart-item:hover,
    .btn:hover,
    .stat:hover,
    .meta-item:hover,
    .usage-tips li:hover {
        transform: none !important;
    }
}
</style>