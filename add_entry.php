<?php
require_once 'config.php';
require_login();

$page_title = "New Diary Entry";
$success_message = '';
$error_message = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = sanitize_input($_POST['title'] ?? '');
    $content = sanitize_input($_POST['content'] ?? '');
    $color_tag = sanitize_input($_POST['color_tag'] ?? '#60a5fa'); // Default ke biru pastel
    $mood = sanitize_input($_POST['mood'] ?? '');
    $is_private = isset($_POST['is_private']) ? 1 : 0;
    
    if (empty($title) || empty($content)) {
        $error_message = 'Title and content are required';
    } else {
        // Analyze sentiment using Python API
        $sentiment_data = analyze_sentiment($content);
        $sentiment_score = $sentiment_data['sentiment_score'];
        $mood = $mood ?: ($sentiment_data['mood'] ?? 'neutral');
        
        // Use stored procedure to add entry
        $stmt = $conn->prepare("CALL add_diary_entry(?, ?, ?, ?, ?, ?)");
        $user_id = $_SESSION['user_id'];
        $stmt->bind_param("issssi", $user_id, $title, $content, $color_tag, $mood, $is_private);
        
        if ($stmt->execute()) {
            $result = $stmt->get_result();
            $new_entry = $result->fetch_assoc();
            
            header('Location: view_entry.php?id=' . $new_entry['new_entry_id']);
            exit();
        } else {
            $error_message = 'Failed to create entry';
        }
    }
}
?>
<?php include 'header.php'; ?>

<div class="form-container">
    <div class="form-header">
        <h1><i class="fas fa-plus-circle"></i> New Diary Entry</h1>
        <p>Capture your thoughts, feelings, and experiences</p>
    </div>
    
    <?php if ($error_message): ?>
        <div class="alert alert-danger">
            <i class="fas fa-exclamation-circle"></i> <?php echo $error_message; ?>
        </div>
    <?php endif; ?>
    
    <form method="POST" action="" id="entryForm">
        <div class="form-group">
            <label for="entryTitle">Title</label>
            <input type="text" id="entryTitle" name="title" class="form-control" 
                   placeholder="What's on your mind today?" required 
                   value="<?php echo $_POST['title'] ?? ''; ?>">
        </div>
        
        <div class="form-group">
            <label for="entryContent">Your Entry</label>
            <textarea id="entryContent" name="content" class="form-control" 
                      placeholder="Write your thoughts here..." rows="15" required><?php echo $_POST['content'] ?? ''; ?></textarea>
            <div class="form-hint">
                <i class="fas fa-lightbulb"></i> Write freely. Your entry will be analyzed for sentiment and keywords.
            </div>
        </div>
        
        <div class="form-row">
            <div class="form-group">
                <label>Color Tag</label>
                <div class="color-picker">
                    <div class="color-option <?php echo ($_POST['color_tag'] ?? '#60a5fa') == '#60a5fa' ? 'active' : ''; ?>" 
                         data-color="#60a5fa" style="background: #60a5fa;" title="Blue - Neutral/Calm"></div>
                    <div class="color-option <?php echo ($_POST['color_tag'] ?? '') == '#93c5fd' ? 'active' : ''; ?>" 
                         data-color="#93c5fd" style="background: #93c5fd;" title="Light Blue - Peaceful/Serene"></div>
                    <div class="color-option <?php echo ($_POST['color_tag'] ?? '') == '#2563eb' ? 'active' : ''; ?>" 
                         data-color="#2563eb" style="background: #2563eb;" title="Dark Blue - Focused/Serious"></div>
                    <div class="color-option <?php echo ($_POST['color_tag'] ?? '') == '#10b981' ? 'active' : ''; ?>" 
                         data-color="#10b981" style="background: #10b981;" title="Emerald - Positive/Happy"></div>
                    <div class="color-option <?php echo ($_POST['color_tag'] ?? '') == '#f59e0b' ? 'active' : ''; ?>" 
                         data-color="#f59e0b" style="background: #f59e0b;" title="Amber - Reflective/Thoughtful"></div>
                    <div class="color-option <?php echo ($_POST['color_tag'] ?? '') == '#ef4444' ? 'active' : ''; ?>" 
                         data-color="#ef4444" style="background: #ef4444;" title="Red - Passionate/Urgent"></div>
                    <div class="color-option <?php echo ($_POST['color_tag'] ?? '') == '#8b5cf6' ? 'active' : ''; ?>" 
                         data-color="#8b5cf6" style="background: #8b5cf6;" title="Violet - Creative/Spiritual"></div>
                    <div class="color-option <?php echo ($_POST['color_tag'] ?? '') == '#14b8a6' ? 'active' : ''; ?>" 
                         data-color="#14b8a6" style="background: #14b8a6;" title="Teal - Analytical/Detailed"></div>
                </div>
                <input type="hidden" name="color_tag" id="colorTag" value="<?php echo $_POST['color_tag'] ?? '#60a5fa'; ?>">
                <div class="form-hint">
                    Choose a color that represents the mood or category of this entry
                </div>
            </div>
            
            <div class="form-group">
                <label for="entryMood">Mood</label>
                <input type="text" id="entryMood" name="mood" class="form-control" 
                       placeholder="How are you feeling?" value="<?php echo $_POST['mood'] ?? ''; ?>">
                <div class="form-hint">
                    Leave blank for auto-detection based on your writing
                </div>
            </div>
        </div>
        
        <div class="form-group">
            <label class="checkbox">
                <input type="checkbox" name="is_private" checked>
                <span>Keep this entry private</span>
            </label>
        </div>
        
        <div id="analysisResults"></div>
        
        <div class="form-actions">
            <button type="submit" class="btn btn-primary btn-lg">
                <i class="fas fa-save"></i> Save Entry
            </button>
            <button type="button" id="analyzeBtn" class="btn btn-secondary">
                <i class="fas fa-brain"></i> Analyze Now
            </button>
            <a href="entries.php" class="btn btn-outline">Cancel</a>
        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Color picker
    document.querySelectorAll('.color-option').forEach(option => {
        option.addEventListener('click', function() {
            document.querySelectorAll('.color-option').forEach(opt => {
                opt.classList.remove('active');
            });
            this.classList.add('active');
            document.getElementById('colorTag').value = this.getAttribute('data-color');
        });
    });
    
    // Real-time analysis
    const contentTextarea = document.getElementById('entryContent');
    let analysisTimeout;
    
    contentTextarea.addEventListener('input', () => {
        clearTimeout(analysisTimeout);
        
        // Only analyze if there's enough text
        if (contentTextarea.value.trim().length < 10) return;
        
        analysisTimeout = setTimeout(() => {
            analyzeContent(contentTextarea.value);
        }, 1000);
    });
    
    // Manual analysis button
    document.getElementById('analyzeBtn').addEventListener('click', () => {
        const content = contentTextarea.value;
        if (content.trim().length < 10) {
            alert('Please write at least 10 characters to analyze');
            return;
        }
        analyzeContent(content);
    });
    
    function analyzeContent(content) {
        // Show loading
        const resultsDiv = document.getElementById('analysisResults');
        resultsDiv.innerHTML = `
            <div class="analysis-loading">
                <i class="fas fa-spinner fa-spin"></i>
                <span>Analyzing your writing...</span>
            </div>
        `;
        
        // Send to PHP for Python processing
        fetch('process_entry.php?action=analyze', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'text=' + encodeURIComponent(content)
        })
        .then(response => response.json())
        .then(data => {
            updateAnalysisDisplay(data);
            
            // Auto-suggest color based on sentiment
            suggestColor(data.sentiment_score);
            
            // Update mood field if empty
            const moodField = document.getElementById('entryMood');
            if (moodField && !moodField.value.trim()) {
                moodField.value = data.mood;
            }
        })
        .catch(error => {
            console.error('Analysis error:', error);
            resultsDiv.innerHTML = `
                <div class="analysis-error">
                    <i class="fas fa-exclamation-triangle"></i>
                    <span>Analysis failed. Please try again.</span>
                </div>
            `;
        });
    }
    
    function updateAnalysisDisplay(analysis) {
        const resultsDiv = document.getElementById('analysisResults');
        
        // Determine sentiment color
        let sentimentColor = '#10b981'; // Default green
        if (analysis.sentiment_score < 0.4) sentimentColor = '#ef4444'; // Red
        else if (analysis.sentiment_score < 0.6) sentimentColor = '#f59e0b'; // Amber
        else if (analysis.sentiment_score < 0.7) sentimentColor = '#60a5fa'; // Blue
        
        resultsDiv.innerHTML = `
            <div class="analysis-card">
                <h4><i class="fas fa-brain"></i> Real-time Analysis</h4>
                <div class="analysis-grid">
                    <div class="analysis-item">
                        <span class="analysis-label">Sentiment</span>
                        <div class="sentiment-bar">
                            <div class="sentiment-fill" style="width: ${analysis.sentiment_score * 100}%; background: ${sentimentColor}"></div>
                        </div>
                        <span class="analysis-value">${(analysis.sentiment_score * 100).toFixed(1)}%</span>
                    </div>
                    <div class="analysis-item">
                        <span class="analysis-label">Mood</span>
                        <span class="analysis-value mood-badge" style="background: ${sentimentColor}20; color: ${sentimentColor}">
                            ${analysis.mood}
                        </span>
                    </div>
                    <div class="analysis-item">
                        <span class="analysis-label">Words</span>
                        <span class="analysis-value">${analysis.word_count}</span>
                    </div>
                    <div class="analysis-item">
                        <span class="analysis-label">Reading Time</span>
                        <span class="analysis-value">${analysis.reading_time_minutes} min</span>
                    </div>
                </div>
                ${analysis.keywords && analysis.keywords.length > 0 ? `
                    <div class="keywords">
                        <span class="analysis-label">Keywords:</span>
                        ${analysis.keywords.map(keyword => 
                            `<span class="keyword">${keyword}</span>`
                        ).join('')}
                    </div>
                ` : ''}
            </div>
        `;
    }
    
    function suggestColor(sentimentScore) {
        // Map sentiment to blue pastel colors
        let suggestedColor;
        if (sentimentScore >= 0.7) suggestedColor = '#10b981'; // Emerald for very positive
        else if (sentimentScore >= 0.6) suggestedColor = '#60a5fa'; // Primary blue for positive
        else if (sentimentScore >= 0.5) suggestedColor = '#93c5fd'; // Secondary blue for neutral-positive
        else if (sentimentScore >= 0.4) suggestedColor = '#2563eb'; // Dark blue for neutral
        else if (sentimentScore >= 0.3) suggestedColor = '#f59e0b'; // Amber for slightly negative
        else suggestedColor = '#ef4444'; // Red for negative
        
        // Find and highlight suggested color
        const colorOptions = document.querySelectorAll('.color-option');
        colorOptions.forEach(option => {
            option.classList.remove('suggested');
            if (option.getAttribute('data-color') === suggestedColor) {
                option.classList.add('suggested');
                option.title = 'Suggested based on sentiment';
            }
        });
    }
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

/* Form Container */
.form-container {
    max-width: 900px;
    margin: 0 auto;
    background: linear-gradient(135deg, #ffffff 0%, #f8fafc 100%);
    border-radius: 20px;
    padding: 2.5rem;
    border: 2px solid var(--primary-blue);
    box-shadow: var(--shadow-lg);
    position: relative;
    overflow: hidden;
    animation: fadeIn 0.5s ease-out;
}

.form-container::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 6px;
    background: linear-gradient(90deg, var(--primary-blue) 0%, var(--secondary-blue) 100%);
    box-shadow: 0 4px 12px rgba(96, 165, 250, 0.4);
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

/* Form Header */
.form-header {
    margin-bottom: 2.5rem;
    position: relative;
    padding-bottom: 1.5rem;
}

.form-header h1 {
    font-family: 'Playfair Display', serif;
    font-size: 2.5rem;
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

.form-header h1::after {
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

.form-header p {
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

/* Alert Messages */
.alert {
    padding: 1rem 1.5rem;
    border-radius: 12px;
    margin-bottom: 1.5rem;
    display: flex;
    align-items: center;
    gap: 0.75rem;
    font-family: 'Poppins', sans-serif;
    font-weight: 500;
}

.alert-danger {
    background: linear-gradient(135deg, #fee2e2 0%, #fecaca 100%);
    border: 2px solid #fca5a5;
    color: var(--danger-dark);
}

.alert-danger i {
    color: var(--danger);
}

/* Form Elements */
.form-group {
    margin-bottom: 1.75rem;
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

textarea.form-control {
    min-height: 280px;
    resize: vertical;
    line-height: 1.7;
    font-family: 'Poppins', sans-serif;
}

.form-hint {
    color: var(--text-muted);
    font-size: 0.9rem;
    margin-top: 0.5rem;
    display: flex;
    align-items: center;
    gap: 0.5rem;
    font-family: 'Poppins', sans-serif;
    padding: 0.75rem 1rem;
    background: rgba(96, 165, 250, 0.05);
    border-radius: 8px;
    border: 1px solid rgba(96, 165, 250, 0.1);
}

.form-hint i {
    color: var(--warning);
}

.form-row {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 1.75rem;
    margin-bottom: 1.5rem;
}

/* Color Picker */
.color-picker {
    display: flex;
    gap: 0.75rem;
    flex-wrap: wrap;
    margin-top: 0.75rem;
}

.color-option {
    width: 48px;
    height: 48px;
    border-radius: 12px;
    cursor: pointer;
    border: 3px solid white;
    transition: all 0.3s ease;
    position: relative;
    box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
}

.color-option:hover {
    transform: scale(1.15);
    box-shadow: 0 6px 12px rgba(0, 0, 0, 0.15);
}

.color-option.active {
    border-color: var(--primary-blue);
    transform: scale(1.1);
    box-shadow: 0 0 0 3px white, 0 0 0 6px var(--primary-blue);
}

.color-option.suggested {
    animation: pulse 2s infinite;
    box-shadow: 0 0 0 3px white, 0 0 0 6px var(--primary-blue);
}

@keyframes pulse {
    0% { transform: scale(1.1); }
    50% { transform: scale(1.2); }
    100% { transform: scale(1.1); }
}

/* Checkbox */
.checkbox {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    cursor: pointer;
    color: var(--text-primary);
    font-size: 1rem;
    font-weight: 500;
    font-family: 'Poppins', sans-serif;
    padding: 0.75rem 1rem;
    background: rgba(96, 165, 250, 0.05);
    border-radius: 12px;
    border: 2px solid var(--border-color);
    transition: all 0.3s ease;
}

.checkbox:hover {
    border-color: var(--primary-blue);
    background: rgba(96, 165, 250, 0.1);
}

.checkbox input {
    width: 20px;
    height: 20px;
    accent-color: var(--primary-blue);
    cursor: pointer;
}

/* Form Actions */
.form-actions {
    display: flex;
    gap: 1rem;
    margin-top: 2.5rem;
    flex-wrap: wrap;
    padding-top: 2rem;
    border-top: 2px solid rgba(96, 165, 250, 0.2);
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

.btn-lg {
    padding: 1.25rem 2rem;
    font-size: 1.1rem;
    font-weight: 700;
}

/* Analysis Card */
.analysis-card {
    background: linear-gradient(135deg, rgba(96, 165, 250, 0.1) 0%, rgba(147, 197, 253, 0.05) 100%);
    border-radius: 16px;
    padding: 1.75rem;
    margin: 1.75rem 0;
    border: 2px solid rgba(96, 165, 250, 0.2);
    box-shadow: var(--shadow);
}

.analysis-card h4 {
    margin-bottom: 1.25rem;
    color: var(--text-primary);
    display: flex;
    align-items: center;
    gap: 0.75rem;
    font-family: 'Playfair Display', serif;
    font-weight: 600;
    font-size: 1.5rem;
    background: linear-gradient(135deg, var(--primary-blue) 0%, var(--secondary-blue) 100%);
    -webkit-background-clip: text;
    background-clip: text;
    -webkit-text-fill-color: transparent;
}

.analysis-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 1.25rem;
    margin-bottom: 1.25rem;
}

.analysis-item {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 1rem;
    background: rgba(255, 255, 255, 0.9);
    border-radius: 12px;
    border: 1px solid rgba(96, 165, 250, 0.1);
}

.analysis-label {
    color: var(--text-secondary);
    font-size: 0.95rem;
    font-weight: 500;
    font-family: 'Poppins', sans-serif;
}

.analysis-value {
    color: var(--text-primary);
    font-weight: 600;
    font-family: 'Poppins', sans-serif;
    font-size: 1.1rem;
}

.sentiment-bar {
    flex: 1;
    height: 10px;
    background: rgba(96, 165, 250, 0.1);
    border-radius: 5px;
    margin: 0 1rem;
    overflow: hidden;
}

.sentiment-fill {
    height: 100%;
    border-radius: 5px;
    transition: width 0.6s ease;
}

.mood-badge {
    padding: 0.5rem 1rem;
    border-radius: 20px;
    font-size: 0.9rem;
    font-weight: 600;
    font-family: 'Poppins', sans-serif;
}

.keywords {
    display: flex;
    flex-wrap: wrap;
    gap: 0.5rem;
    margin-top: 1.25rem;
    padding-top: 1.25rem;
    border-top: 2px solid rgba(96, 165, 250, 0.1);
}

.keyword {
    background: rgba(96, 165, 250, 0.15);
    color: var(--dark-blue);
    padding: 0.5rem 1rem;
    border-radius: 20px;
    font-size: 0.9rem;
    font-weight: 600;
    font-family: 'Poppins', sans-serif;
    border: 1px solid rgba(96, 165, 250, 0.2);
    transition: all 0.3s ease;
}

.keyword:hover {
    background: rgba(96, 165, 250, 0.25);
    transform: translateY(-2px);
}

/* Loading and Error States */
.analysis-loading, .analysis-error {
    text-align: center;
    padding: 3rem 2rem;
    color: var(--text-secondary);
    font-family: 'Poppins', sans-serif;
    background: linear-gradient(135deg, rgba(96, 165, 250, 0.05) 0%, rgba(147, 197, 253, 0.02) 100%);
    border-radius: 16px;
    border: 2px dashed rgba(96, 165, 250, 0.3);
}

.analysis-loading i, .analysis-error i {
    font-size: 2.5rem;
    margin-bottom: 1.25rem;
}

.analysis-error i {
    color: var(--danger);
}

.analysis-loading i {
    color: var(--primary-blue);
    animation: spin 1s linear infinite;
}

@keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}

/* Responsive Design */
@media (max-width: 1024px) {
    .main-content {
        margin-left: 0;
        padding: 1.5rem;
    }
    
    .form-row {
        grid-template-columns: 1fr;
    }
    
    .analysis-grid {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media (max-width: 768px) {
    .form-container {
        padding: 1.75rem;
    }
    
    .form-header h1 {
        font-size: 2rem;
    }
    
    .form-header p {
        font-size: 1.1rem;
        padding: 0.875rem 1.25rem;
    }
    
    .form-actions {
        flex-direction: column;
    }
    
    .form-actions .btn {
        width: 100%;
    }
    
    .analysis-grid {
        grid-template-columns: 1fr;
    }
    
    .color-picker {
        justify-content: center;
    }
}

@media (max-width: 480px) {
    .form-container {
        padding: 1.5rem;
    }
    
    .form-header h1 {
        font-size: 1.8rem;
        flex-direction: column;
        gap: 0.5rem;
        text-align: center;
    }
    
    .color-option {
        width: 40px;
        height: 40px;
    }
    
    .btn-lg {
        padding: 1rem 1.5rem;
        font-size: 1rem;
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
    .form-container,
    .btn,
    .color-option,
    .sentiment-fill,
    .keyword,
    .analysis-loading i {
        animation: none !important;
        transition: none !important;
    }
    
    .color-option:hover,
    .btn:hover,
    .keyword:hover {
        transform: none;
    }
}
</style>