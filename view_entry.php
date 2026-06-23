<?php
require_once 'config.php';
require_login();

$page_title = "View Entry";
$user_id = $_SESSION['user_id'];

// Get entry ID
$entry_id = $_GET['id'] ?? 0;
if (!$entry_id) {
    header('Location: entries.php');
    exit();
}

// Get entry with user check
$query = "SELECT de.*, u.username 
          FROM diary_entries de 
          JOIN users u ON de.user_id = u.id 
          WHERE de.id = ? AND (de.user_id = ? OR de.is_private = 0)";
$stmt = $conn->prepare($query);
$stmt->bind_param("ii", $entry_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();
$entry = $result->fetch_assoc();

if (!$entry) {
    header('Location: entries.php');
    exit();
}

// Get activity log for this entry
$activity_query = "SELECT * FROM activity_log WHERE entry_id = ? ORDER BY action_time DESC LIMIT 10";
$stmt = $conn->prepare($activity_query);
$stmt->bind_param("i", $entry_id);
$stmt->execute();
$activity_result = $stmt->get_result();
?>
<?php include 'header.php'; ?>

<div class="view-entry-container">
    <div class="entry-header-card" style="border-left: 6px solid <?php echo $entry['color_tag']; ?>">
        <div class="entry-header-content">
            <h1><?php echo htmlspecialchars($entry['title']); ?></h1>
            <div class="entry-meta">
                <div class="meta-item">
                    <i class="fas fa-user"></i>
                    <span><?php echo htmlspecialchars($entry['username']); ?></span>
                </div>
                <div class="meta-item">
                    <i class="fas fa-calendar"></i>
                    <span><?php echo date('F j, Y \a\t g:i A', strtotime($entry['created_at'])); ?></span>
                </div>
                <?php if ($entry['mood']): ?>
                <div class="meta-item">
                    <i class="fas fa-smile"></i>
                    <span><?php echo htmlspecialchars($entry['mood']); ?></span>
                </div>
                <?php endif; ?>
                <div class="meta-item">
                    <i class="fas fa-palette"></i>
                    <span><?php echo get_color_name($entry['color_tag']); ?></span>
                </div>
                <div class="meta-item">
                    <i class="fas fa-lock"></i>
                    <span><?php echo $entry['is_private'] ? 'Private' : 'Public'; ?></span>
                </div>
            </div>
        </div>
        
        <div class="entry-actions">
            <a href="edit_entry.php?id=<?php echo $entry['id']; ?>" class="btn btn-primary">
                <i class="fas fa-edit"></i> Edit
            </a>
            <button class="btn btn-danger delete-entry" 
                    data-entry-id="<?php echo $entry['id']; ?>"
                    data-entry-title="<?php echo htmlspecialchars($entry['title']); ?>">
                <i class="fas fa-trash"></i> Delete
            </button>
            <a href="entries.php" class="btn btn-outline">
                <i class="fas fa-arrow-left"></i> Back
            </a>
        </div>
    </div>
    
    <div class="entry-content">
        <div class="entry-text">
            <?php echo nl2br(htmlspecialchars($entry['content'])); ?>
        </div>
        
        <?php if ($entry['sentiment_score']): ?>
        <div class="entry-analysis">
            <h3><i class="fas fa-brain"></i> Entry Analysis</h3>
            <div class="analysis-grid">
                <div class="analysis-item">
                    <span class="analysis-label">Sentiment Score</span>
                    <div class="sentiment-indicator">
                        <div class="sentiment-bar">
                            <div class="sentiment-fill" 
                                 style="width: <?php echo $entry['sentiment_score'] * 100; ?>%; 
                                        background: <?php 
                                            echo $entry['sentiment_score'] >= 0.7 ? '#10b981' : 
                                                  ($entry['sentiment_score'] >= 0.4 ? '#f59e0b' : '#ef4444');
                                        ?>">
                            </div>
                        </div>
                        <span class="sentiment-value"><?php echo number_format($entry['sentiment_score'] * 100, 1); ?>%</span>
                    </div>
                </div>
                
                <div class="analysis-item">
                    <span class="analysis-label">Word Count</span>
                    <span class="analysis-value"><?php echo str_word_count($entry['content']); ?></span>
                </div>
                
                <div class="analysis-item">
                    <span class="analysis-label">Reading Time</span>
                    <span class="analysis-value"><?php echo ceil(str_word_count($entry['content']) / 200); ?> minutes</span>
                </div>
                
                <div class="analysis-item">
                    <span class="analysis-label">Last Updated</span>
                    <span class="analysis-value"><?php echo date('M j, Y', strtotime($entry['updated_at'])); ?></span>
                </div>
            </div>
        </div>
        <?php endif; ?>
        
        <?php if ($activity_result->num_rows > 0): ?>
        <div class="entry-activity">
            <h3><i class="fas fa-history"></i> Activity Log</h3>
            <div class="activity-list">
                <?php while ($activity = $activity_result->fetch_assoc()): ?>
                    <div class="activity-item">
                        <div class="activity-icon">
                            <?php if ($activity['action'] == 'UPDATE'): ?>
                                <i class="fas fa-edit"></i>
                            <?php elseif ($activity['action'] == 'DELETE'): ?>
                                <i class="fas fa-trash"></i>
                            <?php else: ?>
                                <i class="fas fa-history"></i>
                            <?php endif; ?>
                        </div>
                        <div class="activity-content">
                            <div class="activity-title">
                                Entry <?php echo $activity['action']; ?>D
                                <span class="activity-time">
                                    <?php echo date('M j, Y \a\t g:i A', strtotime($activity['action_time'])); ?>
                                </span>
                            </div>
                            <div class="activity-details">
                                <?php 
                                if ($activity['old_data']) {
                                    $old_data = json_decode($activity['old_data'], true);
                                    echo "Previous title: " . htmlspecialchars($old_data['title'] ?? 'N/A');
                                }
                                ?>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Delete confirmation
    document.querySelector('.delete-entry').addEventListener('click', function() {
        const entryId = this.getAttribute('data-entry-id');
        const entryTitle = this.getAttribute('data-entry-title');
        
        if (confirm(`Are you sure you want to delete "${entryTitle}"? This action cannot be undone.`)) {
            fetch('process_entry.php?action=delete&id=' + entryId, {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Entry deleted successfully');
                    window.location.href = 'entries.php';
                } else {
                    alert('Error: ' + data.message);
                }
            })
            .catch(error => {
                alert('An error occurred: ' + error);
            });
        }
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
    
    --danger: #ef4444;
    --danger-light: #f87171;
    --danger-dark: #dc2626;
    --success: #10b981;
    --warning: #f59e0b;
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

/* View Entry Container */
.view-entry-container {
    max-width: 1000px;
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

/* Entry Header Card */
.entry-header-card {
    background: linear-gradient(135deg, #ffffff 0%, #f8fafc 100%);
    border-radius: 20px;
    padding: 2.5rem;
    margin-bottom: 2.5rem;
    border: 2px solid var(--primary-blue);
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 2rem;
    box-shadow: var(--shadow-lg);
    position: relative;
    overflow: hidden;
}

.entry-header-card::before {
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

.entry-header-content {
    flex: 1;
}

.entry-header-content h1 {
    font-family: 'Playfair Display', serif;
    font-size: 2.8rem;
    margin-bottom: 1.25rem;
    color: var(--text-primary);
    line-height: 1.2;
    font-weight: 700;
    background: linear-gradient(135deg, var(--primary-blue) 0%, var(--secondary-blue) 100%);
    -webkit-background-clip: text;
    background-clip: text;
    -webkit-text-fill-color: transparent;
    position: relative;
    padding-bottom: 1rem;
}

.entry-header-content h1::after {
    content: '';
    position: absolute;
    bottom: 0;
    left: 0;
    width: 100px;
    height: 4px;
    background: linear-gradient(90deg, var(--color-tag, var(--primary-blue)) 0%, color-mix(in srgb, var(--color-tag, var(--primary-blue)), white 40%) 100%);
    border-radius: 2px;
    box-shadow: 0 4px 12px rgba(96, 165, 250, 0.3);
}

.entry-meta {
    display: flex;
    flex-wrap: wrap;
    gap: 1.5rem;
    margin-top: 1.75rem;
}

.meta-item {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    color: var(--text-primary);
    font-size: 1rem;
    font-weight: 500;
    font-family: 'Poppins', sans-serif;
    padding: 0.75rem 1.25rem;
    background: rgba(96, 165, 250, 0.1);
    border-radius: 12px;
    border: 2px solid rgba(96, 165, 250, 0.2);
    transition: all 0.3s ease;
}

.meta-item:hover {
    background: rgba(96, 165, 250, 0.15);
    transform: translateY(-3px);
    box-shadow: 0 8px 20px rgba(96, 165, 250, 0.15);
}

.meta-item i {
    color: var(--primary-blue);
    font-size: 1rem;
}

/* Entry Actions */
.entry-actions {
    display: flex;
    flex-direction: column;
    gap: 0.75rem;
    min-width: 160px;
}

/* Buttons - SAMA SEPERTI entries.php */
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
    font-size: 1rem;
    font-family: 'Poppins', sans-serif;
    box-shadow: var(--shadow);
}

.btn:hover {
    transform: translateY(-3px);
    box-shadow: 0 15px 30px rgba(96, 165, 250, 0.3);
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

.btn-danger {
    background: linear-gradient(135deg, var(--danger) 0%, var(--danger-dark) 100%);
    color: white;
    border: 2px solid var(--danger);
}

.btn-danger:hover {
    background: linear-gradient(135deg, var(--danger-dark) 0%, #b91c1c 100%);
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

/* Entry Content */
.entry-content {
    background: linear-gradient(135deg, #ffffff 0%, #f8fafc 100%);
    border-radius: 20px;
    padding: 2.5rem;
    border: 2px solid var(--primary-blue);
    box-shadow: var(--shadow-lg);
    position: relative;
    overflow: hidden;
}

.entry-content::before {
    content: '';
    position: absolute;
    left: 0;
    top: 0;
    bottom: 0;
    width: 6px;
    background: linear-gradient(to bottom, var(--primary-blue) 0%, var(--secondary-blue) 100%);
}

.entry-text {
    color: var(--text-primary);
    line-height: 1.8;
    font-size: 1.15rem;
    margin-bottom: 2.5rem;
    font-weight: 400;
    font-family: 'Poppins', sans-serif;
    white-space: pre-wrap;
    word-wrap: break-word;
    padding: 0.5rem 0;
    position: relative;
}

.entry-text::first-letter {
    font-size: 2.5rem;
    font-family: 'Playfair Display', serif;
    font-weight: 700;
    color: var(--primary-blue);
    float: left;
    line-height: 1;
    margin-right: 0.5rem;
    margin-top: 0.25rem;
    text-shadow: 0 4px 12px rgba(96, 165, 250, 0.3);
}

/* Entry Analysis */
.entry-analysis, .entry-activity {
    margin-top: 2.5rem;
    padding-top: 2.5rem;
    border-top: 2px solid rgba(96, 165, 250, 0.2);
}

.entry-analysis h3, .entry-activity h3 {
    color: var(--text-primary);
    margin-bottom: 1.75rem;
    display: flex;
    align-items: center;
    gap: 0.75rem;
    font-family: 'Playfair Display', serif;
    font-weight: 700;
    font-size: 1.6rem;
    padding-bottom: 1rem;
    border-bottom: 2px solid rgba(96, 165, 250, 0.2);
}

.entry-analysis h3 i, .entry-activity h3 i {
    background: linear-gradient(135deg, var(--primary-blue) 0%, var(--secondary-blue) 100%);
    -webkit-background-clip: text;
    background-clip: text;
    -webkit-text-fill-color: transparent;
    font-size: 1.6rem;
}

.analysis-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 1.75rem;
}

.analysis-item {
    background: rgba(96, 165, 250, 0.08);
    padding: 1.5rem;
    border-radius: 16px;
    border: 2px solid rgba(96, 165, 250, 0.15);
    transition: all 0.3s ease;
    position: relative;
    overflow: hidden;
}

.analysis-item:hover {
    background: rgba(96, 165, 250, 0.12);
    transform: translateY(-5px);
    border-color: var(--primary-blue);
    box-shadow: 0 10px 25px rgba(96, 165, 250, 0.15);
}

.analysis-item::before {
    content: '';
    position: absolute;
    left: 0;
    top: 0;
    bottom: 0;
    width: 6px;
    background: linear-gradient(to bottom, var(--primary-blue) 0%, var(--secondary-blue) 100%);
}

.analysis-label {
    display: block;
    color: var(--text-secondary);
    font-size: 0.95rem;
    margin-bottom: 0.75rem;
    font-weight: 600;
    font-family: 'Poppins', sans-serif;
}

.analysis-value {
    color: var(--text-primary);
    font-weight: 700;
    font-size: 1.4rem;
    font-family: 'Playfair Display', serif;
}

.sentiment-indicator {
    display: flex;
    align-items: center;
    gap: 1.25rem;
}

.sentiment-bar {
    flex: 1;
    height: 10px;
    background: rgba(96, 165, 250, 0.2);
    border-radius: 5px;
    overflow: hidden;
    border: 1px solid rgba(96, 165, 250, 0.3);
    box-shadow: inset 0 2px 4px rgba(0, 0, 0, 0.1);
}

.sentiment-fill {
    height: 100%;
    border-radius: 5px;
    transition: width 0.6s ease;
    position: relative;
    overflow: hidden;
}

.sentiment-fill::after {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.4), transparent);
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

.sentiment-value {
    color: var(--text-primary);
    font-weight: 700;
    min-width: 70px;
    text-align: right;
    font-family: 'Playfair Display', serif;
    background: linear-gradient(135deg, var(--primary-blue) 0%, var(--secondary-blue) 100%);
    -webkit-background-clip: text;
    background-clip: text;
    -webkit-text-fill-color: transparent;
}

/* Entry Activity */
.activity-list {
    display: flex;
    flex-direction: column;
    gap: 1rem;
}

.activity-item {
    display: flex;
    gap: 1.25rem;
    padding: 1.5rem;
    background: rgba(96, 165, 250, 0.08);
    border-radius: 16px;
    border: 2px solid rgba(96, 165, 250, 0.15);
    transition: all 0.3s ease;
    position: relative;
    overflow: hidden;
}

.activity-item:hover {
    background: rgba(96, 165, 250, 0.12);
    transform: translateX(8px);
    border-color: var(--primary-blue);
    box-shadow: 0 8px 20px rgba(96, 165, 250, 0.15);
}

.activity-item::before {
    content: '';
    position: absolute;
    left: 0;
    top: 0;
    bottom: 0;
    width: 6px;
    background: linear-gradient(to bottom, var(--primary-blue) 0%, var(--secondary-blue) 100%);
}

.activity-icon {
    width: 48px;
    height: 48px;
    background: rgba(96, 165, 250, 0.15);
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    border: 2px solid rgba(96, 165, 250, 0.3);
    box-shadow: 0 4px 12px rgba(96, 165, 250, 0.2);
    transition: all 0.3s ease;
}

.activity-item:hover .activity-icon {
    background: linear-gradient(135deg, var(--primary-blue) 0%, var(--secondary-blue) 100%);
    transform: rotate(10deg) scale(1.1);
    border-color: var(--primary-blue);
    box-shadow: 0 8px 20px rgba(96, 165, 250, 0.4);
}

.activity-icon i {
    color: var(--primary-blue);
    font-size: 1.2rem;
    transition: all 0.3s ease;
}

.activity-item:hover .activity-icon i {
    color: white;
}

.activity-content {
    flex: 1;
}

.activity-title {
    color: var(--text-primary);
    font-weight: 700;
    margin-bottom: 0.5rem;
    display: flex;
    justify-content: space-between;
    align-items: center;
    font-family: 'Poppins', sans-serif;
    font-size: 1.1rem;
    background: rgba(96, 165, 250, 0.1);
    padding: 0.5rem 1rem;
    border-radius: 12px;
    border: 1px solid rgba(96, 165, 250, 0.2);
}

.activity-time {
    color: var(--text-muted);
    font-weight: 600;
    font-size: 0.9rem;
    font-family: 'Poppins', sans-serif;
    background: white;
    padding: 0.25rem 0.75rem;
    border-radius: 20px;
    border: 1px solid rgba(96, 165, 250, 0.3);
}

.activity-details {
    color: var(--text-secondary);
    font-size: 0.95rem;
    font-weight: 500;
    font-family: 'Poppins', sans-serif;
    padding: 0.75rem;
    background: rgba(96, 165, 250, 0.05);
    border-radius: 8px;
    border: 1px solid rgba(96, 165, 250, 0.1);
}

/* Responsive Design */
@media (max-width: 1200px) {
    .analysis-grid {
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    }
}

@media (max-width: 1024px) {
    .main-content {
        margin-left: 0;
        padding: 1.5rem;
    }
    
    .entry-header-card {
        flex-direction: column;
        gap: 1.75rem;
    }
    
    .entry-actions {
        min-width: 100%;
        flex-direction: row;
        flex-wrap: wrap;
    }
    
    .btn {
        flex: 1;
        min-width: 150px;
    }
    
    .analysis-grid {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media (max-width: 768px) {
    .view-entry-container {
        padding: 0.5rem;
    }
    
    .entry-header-card,
    .entry-content {
        padding: 2rem;
    }
    
    .entry-header-content h1 {
        font-size: 2.2rem;
    }
    
    .entry-meta {
        gap: 1rem;
    }
    
    .analysis-grid {
        grid-template-columns: 1fr;
    }
    
    .activity-title {
        flex-direction: column;
        align-items: flex-start;
        gap: 0.5rem;
    }
    
    .activity-time {
        align-self: flex-end;
    }
    
    .entry-text {
        font-size: 1.1rem;
        line-height: 1.7;
    }
}

@media (max-width: 480px) {
    .entry-header-card,
    .entry-content {
        padding: 1.75rem;
    }
    
    .entry-header-content h1 {
        font-size: 1.8rem;
    }
    
    .meta-item {
        font-size: 0.95rem;
        padding: 0.5rem 1rem;
        width: 100%;
        justify-content: center;
    }
    
    .entry-meta {
        flex-direction: column;
    }
    
    .entry-text {
        font-size: 1.05rem;
        line-height: 1.6;
    }
    
    .activity-item {
        flex-direction: column;
        gap: 1rem;
    }
    
    .activity-icon {
        align-self: flex-start;
    }
    
    .btn {
        width: 100%;
    }
    
    .activity-title {
        font-size: 1rem;
    }
    
    .activity-time {
        font-size: 0.85rem;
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
    .view-entry-container,
    .analysis-item,
    .activity-item,
    .btn,
    .sentiment-fill,
    .meta-item,
    .activity-icon {
        animation: none !important;
        transition: none !important;
    }
    
    .btn:hover,
    .analysis-item:hover,
    .activity-item:hover,
    .meta-item:hover,
    .activity-item:hover .activity-icon {
        transform: none !important;
    }
}
</style>