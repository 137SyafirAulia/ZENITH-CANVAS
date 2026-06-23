<?php
require_once 'config.php';
require_login();

$page_title = "All Entries";
$user_id = $_SESSION['user_id'];

// Pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 12;
$offset = ($page - 1) * $limit;

// Filters
$filters = [];
$params = [];
$types = "";

if (isset($_GET['color']) && !empty($_GET['color'])) {
    $filters[] = "color_tag = ?";
    $params[] = $_GET['color'];
    $types .= "s";
}

if (isset($_GET['mood']) && !empty($_GET['mood'])) {
    $filters[] = "mood = ?";
    $params[] = $_GET['mood'];
    $types .= "s";
}

if (isset($_GET['start_date']) && !empty($_GET['start_date'])) {
    $filters[] = "DATE(created_at) >= ?";
    $params[] = $_GET['start_date'];
    $types .= "s";
}

if (isset($_GET['end_date']) && !empty($_GET['end_date'])) {
    $filters[] = "DATE(created_at) <= ?";
    $params[] = $_GET['end_date'];
    $types .= "s";
}

// Build query
$where_clause = "WHERE user_id = ?";
$params = array_merge([$user_id], $params);
$types = "i" . $types;

if (!empty($filters)) {
    $where_clause .= " AND " . implode(" AND ", $filters);
}

// Get total count
$count_query = "SELECT COUNT(*) as total FROM diary_entries $where_clause";
$stmt = $conn->prepare($count_query);
if ($types) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$count_result = $stmt->get_result();
$total_entries = $count_result->fetch_assoc()['total'];
$total_pages = ceil($total_entries / $limit);

// Get entries
$entries_query = "SELECT * FROM diary_entries $where_clause ORDER BY created_at DESC LIMIT ? OFFSET ?";
$params[] = $limit;
$params[] = $offset;
$types .= "ii";

$stmt = $conn->prepare($entries_query);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$entries_result = $stmt->get_result();

// Get available colors and moods for filters
$colors_query = "SELECT DISTINCT color_tag FROM diary_entries WHERE user_id = ? ORDER BY color_tag";
$stmt = $conn->prepare($colors_query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$colors_result = $stmt->get_result();

$moods_query = "SELECT DISTINCT mood FROM diary_entries WHERE user_id = ? AND mood IS NOT NULL ORDER BY mood";
$stmt = $conn->prepare($moods_query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$moods_result = $stmt->get_result();
?>
<?php include 'header.php'; ?>

<div class="entries-container">
    <div class="entries-header">
        <h1>All Entries</h1>
    </div>
    
    <div class="entries-filters">
        <form method="GET" action="" class="filter-form">
            <div class="filter-row">
                <div class="filter-group">
                    <label for="color">Color Tag</label>
                    <select id="color" name="color" class="form-control">
                        <option value="">All Colors</option>
                        <?php while ($color = $colors_result->fetch_assoc()): ?>
                            <option value="<?php echo $color['color_tag']; ?>" 
                                    <?php echo isset($_GET['color']) && $_GET['color'] == $color['color_tag'] ? 'selected' : ''; ?>>
                                <?php echo get_color_name($color['color_tag']); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                
                <div class="filter-group">
                    <label for="mood">Mood</label>
                    <select id="mood" name="mood" class="form-control">
                        <option value="">All Moods</option>
                        <?php while ($mood = $moods_result->fetch_assoc()): ?>
                            <option value="<?php echo $mood['mood']; ?>" 
                                    <?php echo isset($_GET['mood']) && $_GET['mood'] == $mood['mood'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($mood['mood']); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                
                <div class="filter-group">
                    <label for="start_date">From Date</label>
                    <input type="date" id="start_date" name="start_date" class="form-control" 
                           value="<?php echo $_GET['start_date'] ?? ''; ?>">
                </div>
                
                <div class="filter-group">
                    <label for="end_date">To Date</label>
                    <input type="date" id="end_date" name="end_date" class="form-control" 
                           value="<?php echo $_GET['end_date'] ?? ''; ?>">
                </div>
                
                <div class="filter-group">
                    <label>&nbsp;</label>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-filter"></i> Apply Filters
                    </button>
                    <a href="entries.php" class="btn btn-outline">Clear</a>
                </div>
            </div>
        </form>
    </div>
    
    <div class="entries-grid">
        <?php if ($entries_result->num_rows > 0): ?>
            <?php while ($entry = $entries_result->fetch_assoc()): ?>
                <div class="entry-grid-card" style="--color-tag: <?php echo $entry['color_tag']; ?>">
                    <div class="entry-grid-header">
                        <h3><?php echo htmlspecialchars($entry['title']); ?></h3>
                        <div class="color-badge" style="background: <?php echo $entry['color_tag']; ?>"></div>
                    </div>
                    
                    <div class="entry-grid-content">
                        <?php echo nl2br(htmlspecialchars(substr($entry['content'], 0, 200))); ?>
                        <?php if (strlen($entry['content']) > 200): ?>...<?php endif; ?>
                    </div>
                    
                    <div class="entry-grid-footer">
                        <div class="entry-meta">
                            <span class="entry-date"><?php echo date('M d, Y', strtotime($entry['created_at'])); ?></span>
                            <?php if ($entry['mood']): ?>
                                <span class="mood-badge"><?php echo htmlspecialchars($entry['mood']); ?></span>
                            <?php endif; ?>
                        </div>
                        
                        <div class="entry-grid-actions">
                            <a href="view_entry.php?id=<?php echo $entry['id']; ?>" class="btn btn-sm btn-secondary" 
                               title="View">
                                <i class="fas fa-eye"></i>
                            </a>
                            <a href="edit_entry.php?id=<?php echo $entry['id']; ?>" class="btn btn-sm btn-outline" 
                               title="Edit">
                                <i class="fas fa-edit"></i>
                            </a>
                            <button class="btn btn-sm btn-danger delete-entry" 
                                    data-entry-id="<?php echo $entry['id']; ?>"
                                    data-entry-title="<?php echo htmlspecialchars($entry['title']); ?>"
                                    title="Delete">
                                <i class="fas fa-trash"></i>
                            </button>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="empty-state">
                <i class="fas fa-book-open"></i>
                <h3>No entries found</h3>
                <p>Try adjusting your filters or create a new entry</p>
                <a href="add_entry.php" class="btn btn-primary">Create New Entry</a>
            </div>
        <?php endif; ?>
    </div>
    
    <?php if ($total_pages > 1): ?>
        <div class="pagination">
            <?php if ($page > 1): ?>
                <a href="?page=<?php echo $page - 1; ?><?php echo isset($_GET['color']) ? '&color=' . $_GET['color'] : ''; ?><?php echo isset($_GET['mood']) ? '&mood=' . $_GET['mood'] : ''; ?>" class="pagination-link">
                    <i class="fas fa-chevron-left"></i> Previous
                </a>
            <?php endif; ?>
            
            <span class="pagination-info">
                Page <?php echo $page; ?> of <?php echo $total_pages; ?>
            </span>
            
            <?php if ($page < $total_pages): ?>
                <a href="?page=<?php echo $page + 1; ?><?php echo isset($_GET['color']) ? '&color=' . $_GET['color'] : ''; ?><?php echo isset($_GET['mood']) ? '&mood=' . $_GET['mood'] : ''; ?>" class="pagination-link">
                    Next <i class="fas fa-chevron-right"></i>
                </a>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Delete confirmation
    document.querySelectorAll('.delete-entry').forEach(button => {
        button.addEventListener('click', function() {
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
                        location.reload();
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
});
</script>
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
    
    --danger: #ef4444;
    --danger-light: #f87171;
    --danger-dark: #dc2626;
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

/* Entries Container dengan Dominan Biru */
.entries-container {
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

.entries-header {
    margin-bottom: 2.5rem;
    position: relative;
    padding-bottom: 1.5rem;
}

.entries-header h1 {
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

.entries-header h1::after {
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

.entries-header p {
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

/* Filters dengan Dominan Biru */
.entries-filters {
    background: linear-gradient(135deg, #ffffff 0%, #f8fafc 100%);
    border-radius: 20px;
    padding: 2rem;
    margin-bottom: 2.5rem;
    border: 2px solid var(--primary-blue);
    box-shadow: var(--shadow-lg);
    position: relative;
    overflow: hidden;
}

.entries-filters::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 6px;
    background: linear-gradient(90deg, var(--primary-blue) 0%, var(--secondary-blue) 100%);
    box-shadow: 0 4px 12px rgba(96, 165, 250, 0.4);
}

.filter-form {
    width: 100%;
}

.filter-row {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 1.5rem;
    align-items: end;
}

.filter-group {
    display: flex;
    flex-direction: column;
    gap: 0.75rem;
}

.filter-group label {
    color: var(--text-primary);
    font-weight: 600;
    font-size: 0.95rem;
    font-family: 'Poppins', sans-serif;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.filter-group label::before {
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

select.form-control {
    appearance: none;
    background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='20' height='20' fill='%2360a5fa' viewBox='0 0 16 16'%3E%3Cpath d='M7.247 11.14 2.451 5.658C1.885 5.013 2.345 4 3.204 4h9.592a1 1 0 0 1 .753 1.659l-4.796 5.48a1 1 0 0 1-1.506 0z'/%3E%3C/svg%3E");
    background-repeat: no-repeat;
    background-position: right 1.25rem center;
    background-size: 18px;
    padding-right: 3rem;
    cursor: pointer;
}

input[type="date"].form-control {
    padding-right: 1.25rem;
    cursor: pointer;
}

.filter-group .btn-container {
    display: flex;
    gap: 0.75rem;
    margin-top: 0.5rem;
}

/* Buttons dengan Dominan Biru */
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

.btn-sm {
    padding: 0.75rem 1rem;
    font-size: 0.9rem;
    border-radius: 8px;
}

.btn-sm i {
    font-size: 0.9rem;
}

/* Entries Grid dengan Lebar Card Bertambah */
.entries-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(380px, 1fr)); /* Dari 320px ke 380px */
    gap: 1.5rem;
    margin-bottom: 2.5rem;
}

.entry-grid-card {
    background: linear-gradient(135deg, #ffffff 0%, #f8fafc 100%);
    border-radius: 20px;
    padding: 2rem;
    border: 2px solid var(--primary-blue);
    transition: all 0.3s ease;
    position: relative;
    overflow: hidden;
    box-shadow: var(--shadow-lg);
    height: auto; /* Mengubah dari fixed height ke auto */
    min-height: 280px; /* Minimum height yang konsisten */
}

.entry-grid-content {
    color: var(--text-secondary);
    margin-bottom: 1.5rem; /* Kurangi margin bawah */
    line-height: 1.7;
    max-height: 180px; /* Tingkatkan dari 120px ke 180px */
    overflow: hidden;
    position: relative;
    font-weight: 400;
    font-family: 'Poppins', sans-serif;
    padding: 0.5rem 0;
    flex-grow: 1; /* Biarkan konten mengisi ruang */
}

/* Hapus atau kurangi gradient overlay agar teks lebih terbaca */
.entry-grid-content::after {
    content: '';
    position: absolute;
    bottom: 0;
    left: 0;
    right: 0;
    height: 30px; /* Kurangi dari 60px ke 30px */
    background: linear-gradient(to top, rgba(255, 255, 255, 0.9), transparent);
    pointer-events: none; /* Agar link masih bisa diklik */
}

/* Untuk entry yang memiliki konten panjang, tambahkan hover effect */
.entry-grid-card:hover .entry-grid-content {
    max-height: none; /* Tampilkan semua teks saat hover */
    overflow: visible;
}

.entry-grid-card:hover .entry-grid-content::after {
    display: none; /* Hilangkan gradient saat hover */
}

/* Perbaiki layout footer */
.entry-grid-footer {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding-top: 1.25rem;
    border-top: 2px solid rgba(96, 165, 250, 0.2);
    margin-top: auto; /* Dorong footer ke bawah */
}

/* Tambahkan flex container untuk card */
.entry-grid-card {
    display: flex;
    flex-direction: column;
    background: linear-gradient(135deg, #ffffff 0%, #f8fafc 100%);
    border-radius: 20px;
    padding: 2rem;
    border: 2px solid var(--primary-blue);
    transition: all 0.3s ease;
    position: relative;
    overflow: hidden;
    box-shadow: var(--shadow-lg);
}

/* Responsive untuk tablet */
@media (max-width: 1024px) {
    .entries-grid {
        grid-template-columns: repeat(auto-fill, minmax(340px, 1fr)); /* 340px untuk tablet */
    }
    
    .entry-grid-content {
        max-height: 160px; /* Sedikit lebih kecil di tablet */
    }
}

/* Responsive untuk mobile */
@media (max-width: 768px) {
    .entries-grid {
        grid-template-columns: 1fr; /* Satu kolom di mobile */
        gap: 1.25rem;
    }
    
    .entry-grid-content {
        max-height: 140px; /* Lebih kecil di mobile */
    }
    
    .entry-grid-card {
        padding: 1.5rem; /* Kurangi padding di mobile */
        min-height: 250px;
    }
}

/* Opsi alternatif: Card dengan height auto penuh */
.entry-grid-card.full-content {
    height: auto;
    min-height: auto;
}

.entry-grid-card.full-content .entry-grid-content {
    max-height: none;
    overflow: visible;
}

.entry-grid-card.full-content .entry-grid-content::after {
    display: none;
}

/* Empty State dengan Dominan Biru */
.empty-state {
    grid-column: 1 / -1;
    text-align: center;
    padding: 4rem 2rem;
    color: var(--text-primary);
    background: linear-gradient(135deg, rgba(96, 165, 250, 0.1) 0%, rgba(147, 197, 253, 0.05) 100%);
    border-radius: 24px;
    border: 2px dashed var(--primary-blue);
    position: relative;
    overflow: hidden;
}

.empty-state::before {
    content: '';
    position: absolute;
    top: -50%;
    right: -50%;
    width: 200px;
    height: 200px;
    background: radial-gradient(circle, rgba(96, 165, 250, 0.15) 0%, transparent 70%);
    border-radius: 50%;
}

.empty-state i {
    font-size: 4.5rem;
    margin-bottom: 1.5rem;
    background: linear-gradient(135deg, var(--primary-blue) 0%, var(--secondary-blue) 100%);
    -webkit-background-clip: text;
    background-clip: text;
    -webkit-text-fill-color: transparent;
    position: relative;
    z-index: 2;
}

.empty-state h3 {
    color: var(--dark-blue);
    margin-bottom: 1rem;
    font-size: 2rem;
    font-weight: 700;
    font-family: 'Playfair Display', serif;
    position: relative;
    z-index: 2;
}

.empty-state p {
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

/* Pagination dengan Dominan Biru */
.pagination {
    display: flex;
    justify-content: center;
    align-items: center;
    gap: 3rem;
    margin-top: 3rem;
    padding-top: 2.5rem;
    border-top: 2px solid rgba(96, 165, 250, 0.2);
    position: relative;
}

.pagination::before {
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

.pagination-link {
    color: var(--primary-blue);
    text-decoration: none;
    font-weight: 700;
    font-size: 1.1rem;
    display: flex;
    align-items: center;
    gap: 0.75rem;
    transition: all 0.3s ease;
    font-family: 'Poppins', sans-serif;
    padding: 0.75rem 1.5rem;
    background: rgba(96, 165, 250, 0.1);
    border-radius: 12px;
    border: 1px solid rgba(96, 165, 250, 0.2);
}

.pagination-link:hover {
    color: white;
    background: linear-gradient(135deg, var(--primary-blue) 0%, var(--secondary-blue) 100%);
    transform: translateY(-2px);
    box-shadow: 0 8px 20px rgba(96, 165, 250, 0.3);
}

.pagination-link i {
    font-size: 1rem;
}

.pagination-info {
    color: var(--dark-blue);
    font-size: 1.1rem;
    font-weight: 700;
    font-family: 'Playfair Display', serif;
    background: white;
    padding: 0.75rem 1.5rem;
    border-radius: 12px;
    border: 2px solid var(--primary-blue);
    box-shadow: var(--shadow);
}

/* Responsive Design */
@media (max-width: 1200px) {
    .entries-grid {
        grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
    }
}

@media (max-width: 1024px) {
    .main-content {
        margin-left: 0;
        padding: 1.5rem;
    }
    
    .filter-row {
        grid-template-columns: repeat(2, 1fr);
    }
    
    .entries-grid {
        grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
    }
}

@media (max-width: 768px) {
    .entries-container {
        padding: 0.5rem;
    }
    
    .entries-header h1 {
        font-size: 2.2rem;
    }
    
    .entries-header p {
        font-size: 1.1rem;
        padding: 0.875rem 1.25rem;
    }
    
    .entries-filters {
        padding: 1.75rem;
    }
    
    .filter-row {
        grid-template-columns: 1fr;
    }
    
    .filter-group .btn-container {
        flex-direction: column;
    }
    
    .entries-grid {
        grid-template-columns: 1fr;
        gap: 1.25rem;
    }
    
    .pagination {
        flex-direction: column;
        gap: 1.5rem;
        text-align: center;
    }
}

@media (max-width: 480px) {
    .entry-grid-header {
        flex-direction: column;
        gap: 1rem;
        align-items: flex-start;
    }
    
    .color-badge {
        margin-left: 0;
        align-self: flex-start;
    }
    
    .entry-grid-footer {
        flex-direction: column;
        gap: 1.5rem;
        align-items: flex-start;
    }
    
    .entry-meta {
        flex-direction: column;
        align-items: flex-start;
        gap: 0.75rem;
    }
    
    .entry-grid-actions {
        width: 100%;
        justify-content: flex-start;
    }
    
    .empty-state {
        padding: 3rem 1.5rem;
    }
    
    .empty-state h3 {
        font-size: 1.8rem;
    }
    
    .empty-state p {
        font-size: 1.1rem;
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
    .entries-container,
    .entry-grid-card,
    .btn,
    .form-control,
    .pagination-link,
    .entry-grid-actions .btn-sm {
        animation: none !important;
        transition: none !important;
    }
    
    .entry-grid-card:hover,
    .btn:hover,
    .form-control:focus,
    .pagination-link:hover,
    .entry-grid-actions .btn-sm:hover {
        transform: none !important;
    }
}
</style>