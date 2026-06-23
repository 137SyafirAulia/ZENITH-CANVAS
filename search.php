<?php
require_once 'config.php';
require_login();

$page_title = "Search Entries";
$user_id = $_SESSION['user_id'];

$results = [];
$search_term = '';
$search_type = 'all';

// Handle search
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['q'])) {
    $search_term = sanitize_input($_GET['q']);
    $search_type = $_GET['type'] ?? 'all';
    
    if (!empty($search_term)) {
        $query = "SELECT * FROM diary_entries WHERE user_id = ? AND (";
        $params = [$user_id];
        $types = "i";
        
        if ($search_type === 'all' || $search_type === 'title') {
            $query .= "title LIKE ? OR ";
            $params[] = "%$search_term%";
            $types .= "s";
        }
        
        if ($search_type === 'all' || $search_type === 'content') {
            $query .= "content LIKE ? OR ";
            $params[] = "%$search_term%";
            $types .= "s";
        }
        
        if ($search_type === 'color') {
            $query .= "color_tag = ? OR ";
            $params[] = $search_term;
            $types .= "s";
        }
        
        if ($search_type === 'mood') {
            $query .= "mood LIKE ? OR ";
            $params[] = "%$search_term%";
            $types .= "s";
        }
        
        // Remove trailing "OR "
        $query = rtrim($query, " OR ");
        $query .= ") ORDER BY created_at DESC";
        
        $stmt = $conn->prepare($query);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $results = $stmt->get_result();
    }
}

// Get all colors for filter
$colors_query = "SELECT DISTINCT color_tag FROM diary_entries WHERE user_id = ? ORDER BY color_tag";
$stmt = $conn->prepare($colors_query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$colors_result = $stmt->get_result();
?>
<?php include 'header.php'; ?>

<div class="search-container">
    <div class="search-header">
        <h1><i class="fas fa-search"></i> Search Entries</h1>
    </div>
    
    <div class="search-box">
        <form method="GET" action="" class="search-form">
            <div class="search-input-group">
                <div class="search-field">
                    <input type="text" name="q" class="form-control search-input" 
                           placeholder="Search your entries..." 
                           value="<?php echo htmlspecialchars($search_term); ?>">
                    <button type="submit" class="btn btn-primary search-btn">
                        <i class="fas fa-search"></i> Search
                    </button>
                </div>
                
                <div class="search-options">
                    <div class="search-type">
                        <label>Search in:</label>
                        <div class="type-options">
                            <label class="radio">
                                <input type="radio" name="type" value="all" 
                                       <?php echo $search_type === 'all' ? 'checked' : ''; ?>>
                                <span>All Fields</span>
                            </label>
                            <label class="radio">
                                <input type="radio" name="type" value="title" 
                                       <?php echo $search_type === 'title' ? 'checked' : ''; ?>>
                                <span>Titles Only</span>
                            </label>
                            <label class="radio">
                                <input type="radio" name="type" value="content" 
                                       <?php echo $search_type === 'content' ? 'checked' : ''; ?>>
                                <span>Content Only</span>
                            </label>
                            <label class="radio">
                                <input type="radio" name="type" value="color" 
                                       <?php echo $search_type === 'color' ? 'checked' : ''; ?>>
                                <span>Color Tag</span>
                            </label>
                            <label class="radio">
                                <input type="radio" name="type" value="mood" 
                                       <?php echo $search_type === 'mood' ? 'checked' : ''; ?>>
                                <span>Mood</span>
                            </label>
                        </div>
                    </div>
                    
                    <?php if ($search_type === 'color'): ?>
                    <div class="color-options">
                        <label>Quick Color Select:</label>
                        <div class="color-picker-sm">
                            <?php while ($color = $colors_result->fetch_assoc()): ?>
                                <div class="color-option-sm <?php echo $search_term === $color['color_tag'] ? 'active' : ''; ?>" 
                                     style="background: <?php echo $color['color_tag']; ?>"
                                     data-color="<?php echo $color['color_tag']; ?>"
                                     title="<?php echo get_color_name($color['color_tag']); ?>">
                                </div>
                            <?php endwhile; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </form>
    </div>
    
    <div class="search-results">
        <?php if (isset($_GET['q']) && empty($search_term)): ?>
            <div class="search-empty">
                <i class="fas fa-search"></i>
                <h3>Enter a search term to begin</h3>
                <p>Try searching by title, content, color, or mood</p>
            </div>
        <?php elseif (isset($_GET['q'])): ?>
            <div class="results-header">
                <h2>Search Results for "<?php echo htmlspecialchars($search_term); ?>"</h2>
                <p><?php echo is_object($results) ? $results->num_rows : 0; ?> entries found</p>
            </div>
            
            <?php if (is_object($results) && $results->num_rows > 0): ?>
                <div class="results-grid">
                    <?php while ($entry = $results->fetch_assoc()): ?>
                        <div class="result-card" style="border-left: 4px solid <?php echo $entry['color_tag']; ?>">
                            <div class="result-header">
                                <h3><?php echo htmlspecialchars($entry['title']); ?></h3>
                                <div class="result-meta">
                                    <span class="result-date"><?php echo date('M d, Y', strtotime($entry['created_at'])); ?></span>
                                    <?php if ($entry['mood']): ?>
                                        <span class="result-mood"><?php echo htmlspecialchars($entry['mood']); ?></span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <div class="result-content">
                                <?php 
                                $content = htmlspecialchars($entry['content']);
                                if ($search_type === 'all' || $search_type === 'content') {
                                    // Highlight search term in content
                                    $highlighted = preg_replace(
                                        "/(" . preg_quote($search_term, '/') . ")/i", 
                                        '<mark>$1</mark>', 
                                        substr($content, 0, 300)
                                    );
                                    echo nl2br($highlighted);
                                } else {
                                    echo nl2br(substr($content, 0, 300));
                                }
                                ?>
                                <?php if (strlen($entry['content']) > 300): ?>...<?php endif; ?>
                            </div>
                            
                            <div class="result-actions">
                                <a href="view_entry.php?id=<?php echo $entry['id']; ?>" class="btn btn-sm btn-secondary">
                                    <i class="fas fa-eye"></i> View
                                </a>
                                <a href="edit_entry.php?id=<?php echo $entry['id']; ?>" class="btn btn-sm btn-outline">
                                    <i class="fas fa-edit"></i> Edit
                                </a>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <div class="search-empty">
                    <i class="fas fa-search-minus"></i>
                    <h3>No results found</h3>
                    <p>Try different search terms or check your spelling</p>
                </div>
            <?php endif; ?>
        <?php else: ?>
            <div class="search-empty">
                <i class="fas fa-search"></i>
                <h3>Search Your Diary</h3>
                <p>Use the search box above to find specific entries</p>
                <div class="search-tips">
                    <h4>Search Tips:</h4>
                    <ul>
                        <li>Search by title to find specific entries</li>
                        <li>Search by content to find entries containing certain words</li>
                        <li>Search by color to find entries with specific color tags</li>
                        <li>Search by mood to find entries with specific moods</li>
                    </ul>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Color picker for search
    document.querySelectorAll('.color-option-sm').forEach(option => {
        option.addEventListener('click', function() {
            const color = this.getAttribute('data-color');
            document.querySelector('input[name="q"]').value = color;
            document.querySelector('input[name="type"][value="color"]').checked = true;
            document.querySelector('.search-form').submit();
        });
    });
    
    // Highlight search term in titles
    const searchTerm = "<?php echo addslashes($search_term); ?>";
    if (searchTerm && ("<?php echo $search_type; ?>" === 'all' || "<?php echo $search_type; ?>" === 'title')) {
        document.querySelectorAll('.result-card h3').forEach(title => {
            const html = title.innerHTML;
            const highlighted = html.replace(
                new RegExp(`(${searchTerm})`, 'gi'),
                '<mark>$1</mark>'
            );
            title.innerHTML = highlighted;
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

/* Search Container */
.search-container {
    max-width: 1200px;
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

/* Search Header */
.search-header {
    margin-bottom: 2.5rem;
    position: relative;
    padding-bottom: 1.5rem;
}

.search-header h1 {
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

.search-header h1::after {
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

.search-header p {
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

/* Search Box */
.search-box {
    background: linear-gradient(135deg, #ffffff 0%, #f8fafc 100%);
    border-radius: 20px;
    padding: 2rem;
    margin-bottom: 2.5rem;
    border: 2px solid var(--primary-blue);
    box-shadow: var(--shadow-lg);
    position: relative;
    overflow: hidden;
}

.search-box::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 6px;
    background: linear-gradient(90deg, var(--primary-blue) 0%, var(--secondary-blue) 100%);
    box-shadow: 0 4px 12px rgba(96, 165, 250, 0.4);
}

.search-form {
    width: 100%;
}

.search-input-group {
    display: flex;
    flex-direction: column;
    gap: 1.75rem;
}

.search-field {
    display: flex;
    gap: 1rem;
}

.search-input {
    flex: 1;
    padding: 1rem 1.25rem;
    background: #ffffff;
    border: 2px solid var(--border-color);
    border-radius: 12px;
    color: var(--text-primary);
    font-size: 1.1rem;
    font-family: 'Poppins', sans-serif;
    transition: all 0.3s ease;
    box-shadow: var(--shadow);
}

.search-input:focus {
    outline: none;
    border-color: var(--primary-blue);
    box-shadow: 0 0 0 4px rgba(96, 165, 250, 0.15);
    background: #ffffff;
    transform: translateY(-2px);
}

.search-input:hover {
    border-color: var(--secondary-blue);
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
    padding: 0.75rem 1rem;
    font-size: 0.9rem;
    border-radius: 8px;
}

.btn-sm i {
    font-size: 0.9rem;
}

.search-btn {
    padding: 0 2rem;
    white-space: nowrap;
}

/* Search Options */
.search-options {
    padding-top: 1.75rem;
    border-top: 2px solid rgba(96, 165, 250, 0.2);
}

.search-type label {
    display: block;
    color: var(--text-primary);
    margin-bottom: 1rem;
    font-weight: 600;
    font-size: 1rem;
    font-family: 'Poppins', sans-serif;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.search-type label::before {
    content: '•';
    color: var(--primary-blue);
    font-weight: bold;
    font-size: 1.2rem;
}

.type-options {
    display: flex;
    flex-wrap: wrap;
    gap: 1.5rem;
}

.radio {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    cursor: pointer;
    color: var(--text-primary);
    font-family: 'Poppins', sans-serif;
    font-size: 1rem;
    font-weight: 500;
    padding: 0.75rem 1rem;
    background: rgba(96, 165, 250, 0.05);
    border-radius: 12px;
    border: 2px solid transparent;
    transition: all 0.3s ease;
}

.radio:hover {
    background: rgba(96, 165, 250, 0.1);
    border-color: rgba(96, 165, 250, 0.2);
}

.radio input {
    margin: 0;
    accent-color: var(--primary-blue);
    width: 18px;
    height: 18px;
    cursor: pointer;
}

.radio span {
    font-size: 0.95rem;
    font-weight: 500;
}

.color-options {
    margin-top: 1.75rem;
    padding-top: 1.75rem;
    border-top: 2px solid rgba(96, 165, 250, 0.2);
}

.color-options label {
    display: block;
    color: var(--text-primary);
    margin-bottom: 1rem;
    font-weight: 600;
    font-size: 1rem;
    font-family: 'Poppins', sans-serif;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.color-options label::before {
    content: '•';
    color: var(--primary-blue);
    font-weight: bold;
    font-size: 1.2rem;
}

.color-picker-sm {
    display: flex;
    gap: 0.75rem;
    flex-wrap: wrap;
}

.color-option-sm {
    width: 36px;
    height: 36px;
    border-radius: 10px;
    cursor: pointer;
    border: 3px solid white;
    transition: all 0.3s ease;
    box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
}

.color-option-sm:hover {
    transform: scale(1.15);
    box-shadow: 0 6px 12px rgba(0, 0, 0, 0.15);
    border-color: var(--primary-blue);
}

.color-option-sm.active {
    border-color: var(--primary-blue);
    transform: scale(1.1);
    box-shadow: 0 0 0 3px white, 0 0 0 6px var(--primary-blue);
}

/* Search Results */
.search-results {
    background: linear-gradient(135deg, #ffffff 0%, #f8fafc 100%);
    border-radius: 20px;
    padding: 2.5rem;
    border: 2px solid var(--primary-blue);
    box-shadow: var(--shadow-lg);
    position: relative;
    overflow: hidden;
    min-height: 400px;
}

.search-results::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 6px;
    background: linear-gradient(90deg, var(--primary-blue) 0%, var(--secondary-blue) 100%);
    box-shadow: 0 4px 12px rgba(96, 165, 250, 0.4);
}

.results-header {
    margin-bottom: 2.5rem;
    padding-bottom: 1.5rem;
    border-bottom: 2px solid rgba(96, 165, 250, 0.2);
}

.results-header h2 {
    color: var(--text-primary);
    margin-bottom: 0.75rem;
    font-size: 1.8rem;
    font-family: 'Playfair Display', serif;
    font-weight: 700;
    background: linear-gradient(135deg, var(--primary-blue) 0%, var(--secondary-blue) 100%);
    -webkit-background-clip: text;
    background-clip: text;
    -webkit-text-fill-color: transparent;
}

.results-header p {
    color: var(--text-secondary);
    font-size: 1.1rem;
    font-family: 'Poppins', sans-serif;
    font-weight: 500;
    padding: 0.75rem 1.25rem;
    background: rgba(96, 165, 250, 0.08);
    border-radius: 12px;
    border: 1px solid rgba(96, 165, 250, 0.2);
    display: inline-block;
}

.results-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
    gap: 1.75rem;
}

.result-card {
    background: linear-gradient(135deg, #ffffff 0%, #f8fafc 100%);
    border-radius: 16px;
    padding: 1.75rem;
    transition: all 0.3s ease;
    border: 2px solid var(--primary-blue);
    position: relative;
    overflow: hidden;
    box-shadow: var(--shadow);
}

.result-card:hover {
    background: linear-gradient(135deg, #ffffff 0%, #f0f9ff 100%);
    transform: translateY(-8px) scale(1.02);
    box-shadow: 0 20px 40px rgba(96, 165, 250, 0.3);
    border-color: var(--secondary-blue);
}

.result-card::before {
    content: '';
    position: absolute;
    left: 0;
    top: 0;
    bottom: 0;
    width: 6px;
    background: linear-gradient(to bottom, 
        color-mix(in srgb, var(--color-tag, var(--primary-blue)), white 30%) 0%,
        var(--color-tag, var(--primary-blue)) 100%);
}

.result-header {
    margin-bottom: 1.25rem;
}

.result-header h3 {
    color: var(--text-primary);
    margin-bottom: 0.75rem;
    font-size: 1.4rem;
    font-weight: 700;
    font-family: 'Poppins', sans-serif;
    line-height: 1.4;
    padding-right: 1rem;
}

.result-meta {
    display: flex;
    align-items: center;
    gap: 1.25rem;
    font-size: 0.95rem;
    font-family: 'Poppins', sans-serif;
}

.result-date {
    color: var(--text-muted);
    font-weight: 500;
    background: rgba(96, 165, 250, 0.1);
    padding: 0.5rem 1rem;
    border-radius: 20px;
    border: 1px solid rgba(96, 165, 250, 0.2);
}

.result-mood {
    padding: 0.5rem 1rem;
    background: linear-gradient(135deg, var(--primary-blue) 0%, var(--secondary-blue) 100%);
    border-radius: 20px;
    font-size: 0.9rem;
    color: white;
    font-weight: 600;
    font-family: 'Poppins', sans-serif;
    box-shadow: 0 2px 4px rgba(96, 165, 250, 0.3);
}

.result-content {
    color: var(--text-secondary);
    line-height: 1.7;
    margin-bottom: 1.75rem;
    max-height: 140px;
    overflow: hidden;
    position: relative;
    font-weight: 400;
    font-family: 'Poppins', sans-serif;
    padding: 0.5rem 0;
}

.result-content::after {
    content: '';
    position: absolute;
    bottom: 0;
    left: 0;
    right: 0;
    height: 50px;
    background: linear-gradient(to top, var(--bg-card), transparent);
    pointer-events: none;
}

.result-actions {
    display: flex;
    gap: 0.75rem;
    padding-top: 1.25rem;
    border-top: 2px solid rgba(96, 165, 250, 0.2);
}

.result-actions .btn-sm {
    width: 42px;
    height: 42px;
    padding: 0;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border-radius: 10px;
    transition: all 0.3s ease;
}

.result-actions .btn-sm:hover {
    transform: translateY(-3px) rotate(5deg);
}

/* Empty State */
.search-empty {
    text-align: center;
    padding: 5rem 2rem;
    color: var(--text-primary);
    background: linear-gradient(135deg, rgba(96, 165, 250, 0.1) 0%, rgba(147, 197, 253, 0.05) 100%);
    border-radius: 24px;
    border: 2px dashed var(--primary-blue);
    position: relative;
    overflow: hidden;
}

.search-empty::before {
    content: '';
    position: absolute;
    top: -50%;
    right: -50%;
    width: 200px;
    height: 200px;
    background: radial-gradient(circle, rgba(96, 165, 250, 0.15) 0%, transparent 70%);
    border-radius: 50%;
}

.search-empty i {
    font-size: 4.5rem;
    margin-bottom: 1.5rem;
    background: linear-gradient(135deg, var(--primary-blue) 0%, var(--secondary-blue) 100%);
    -webkit-background-clip: text;
    background-clip: text;
    -webkit-text-fill-color: transparent;
    position: relative;
    z-index: 2;
}

.search-empty h3 {
    color: var(--dark-blue);
    margin-bottom: 1rem;
    font-size: 2rem;
    font-weight: 700;
    font-family: 'Playfair Display', serif;
    position: relative;
    z-index: 2;
}

.search-empty p {
    margin-bottom: 2rem;
    font-size: 1.2rem;
    font-weight: 400;
    font-family: 'Poppins', sans-serif;
    color: var(--text-secondary);
    position: relative;
    z-index: 2;
    max-width: 500px;
    margin-left: auto;
    margin-right: auto;
}

/* Search Tips */
.search-tips {
    max-width: 600px;
    margin: 2rem auto 0;
    text-align: left;
    background: rgba(96, 165, 250, 0.1);
    padding: 2rem;
    border-radius: 16px;
    border: 2px solid rgba(96, 165, 250, 0.2);
    box-shadow: var(--shadow);
    position: relative;
    z-index: 2;
}

.search-tips h4 {
    color: var(--dark-blue);
    margin-bottom: 1.25rem;
    font-family: 'Playfair Display', serif;
    font-weight: 700;
    font-size: 1.4rem;
    display: flex;
    align-items: center;
    gap: 0.75rem;
}

.search-tips h4::before {
    content: '💡';
    font-size: 1.2rem;
}

.search-tips ul {
    list-style: none;
    padding: 0;
    margin: 0;
}

.search-tips li {
    color: var(--text-secondary);
    margin-bottom: 0.75rem;
    padding-left: 2rem;
    position: relative;
    font-family: 'Poppins', sans-serif;
    font-weight: 400;
    line-height: 1.6;
    font-size: 1.05rem;
}

.search-tips li:before {
    content: '✓';
    position: absolute;
    left: 0;
    color: var(--primary-blue);
    font-weight: bold;
    font-size: 1.2rem;
    background: white;
    width: 24px;
    height: 24px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    box-shadow: 0 2px 4px rgba(96, 165, 250, 0.2);
}

/* Highlight search term */
mark {
    background: linear-gradient(135deg, rgba(250, 204, 21, 0.3) 0%, rgba(251, 191, 36, 0.3) 100%);
    color: var(--text-primary);
    padding: 0.15rem 0.4rem;
    border-radius: 4px;
    font-weight: 700;
    box-shadow: 0 2px 4px rgba(250, 204, 21, 0.2);
}

/* Responsive Design */
@media (max-width: 1200px) {
    .results-grid {
        grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
    }
}

@media (max-width: 1024px) {
    .main-content {
        margin-left: 0;
        padding: 1.5rem;
    }
    
    .search-field {
        flex-direction: column;
    }
    
    .search-btn {
        width: 100%;
    }
    
    .type-options {
        gap: 1rem;
    }
    
    .radio {
        padding: 0.5rem 0.75rem;
    }
}

@media (max-width: 768px) {
    .search-container {
        padding: 0.5rem;
    }
    
    .search-box,
    .search-results {
        padding: 1.75rem;
    }
    
    .search-header h1 {
        font-size: 2.2rem;
    }
    
    .search-header p {
        font-size: 1.1rem;
        padding: 0.875rem 1.25rem;
    }
    
    .type-options {
        grid-template-columns: 1fr;
        gap: 0.75rem;
    }
    
    .results-grid {
        grid-template-columns: 1fr;
        gap: 1.25rem;
    }
    
    .result-header {
        flex-direction: column;
        gap: 0.5rem;
    }
    
    .result-meta {
        flex-direction: column;
        align-items: flex-start;
        gap: 0.75rem;
    }
}

@media (max-width: 480px) {
    .search-header h1 {
        font-size: 1.8rem;
    }
    
    .search-field .search-input {
        padding: 0.875rem 1.25rem;
        font-size: 1rem;
    }
    
    .btn {
        padding: 0.875rem 1.5rem;
        font-size: 1rem;
    }
    
    .search-btn {
        padding: 0.875rem 1.5rem;
    }
    
    .result-actions {
        width: 100%;
        justify-content: flex-start;
    }
    
    .search-empty {
        padding: 3rem 1.5rem;
    }
    
    .search-empty h3 {
        font-size: 1.8rem;
    }
    
    .search-empty p {
        font-size: 1.1rem;
    }
    
    .search-tips {
        padding: 1.5rem;
    }
    
    .search-tips li {
        font-size: 1rem;
        padding-left: 1.75rem;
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
    .search-container,
    .btn,
    .result-card,
    .color-option-sm,
    .radio,
    .result-actions .btn-sm {
        animation: none !important;
        transition: none !important;
    }
    
    .btn:hover,
    .result-card:hover,
    .color-option-sm:hover,
    .radio:hover,
    .result-actions .btn-sm:hover {
        transform: none !important;
    }
}
</style>