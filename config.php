<?php
// Fix session path untuk XAMPP
$sessionPath = dirname(__FILE__) . '/sessions';

// Buat folder sessions jika belum ada
if (!is_dir($sessionPath)) {
    mkdir($sessionPath, 0777, true);
}

// Set session save path
ini_set('session.save_path', $sessionPath);
ini_set('session.gc_probability', 1);
ini_set('session.gc_divisor', 100);
ini_set('session.gc_maxlifetime', 1440);

// Start session
session_start();

// Database configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'zenith_canvas');

// Create connection
try {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    
    // Check connection
    if ($conn->connect_error) {
        throw new Exception("Connection failed: " . $conn->connect_error);
    }
    
    // Set charset to UTF-8
    $conn->set_charset("utf8mb4");
    
} catch (Exception $e) {
    die("Database connection error: " . $e->getMessage());
}

// Function to call Python for sentiment analysis
function analyze_sentiment($text) {
    $text = escapeshellarg($text);
    $command = "python api.py analyze " . $text;
    
    try {
        $output = shell_exec($command);
        
        if ($output) {
            $result = json_decode($output, true);
            if ($result && isset($result['sentiment_score'])) {
                return $result;
            }
        }
    } catch (Exception $e) {
        error_log("Python analysis error: " . $e->getMessage());
    }
    
    // Default fallback
    return [
        'sentiment_score' => 0.5,
        'mood' => 'neutral',
        'keywords' => [],
        'word_count' => str_word_count($text),
        'reading_time_minutes' => max(1, str_word_count($text) / 200)
    ];
}

// Function to check if user is logged in
function is_logged_in() {
    return isset($_SESSION['user_id']);
}

// Redirect if not logged in
function require_login() {
    if (!is_logged_in()) {
        header('Location: login.php');
        exit();
    }
}

// Sanitize input
function sanitize_input($data) {
    if (is_array($data)) {
        return array_map('sanitize_input', $data);
    }
    
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}

// Get color name
function get_color_name($hex_color) {
    global $conn;
    
    $color_names = [
        '#4f46e5' => 'Indigo',
        '#10b981' => 'Emerald',
        '#f59e0b' => 'Amber',
        '#ef4444' => 'Red',
        '#3b82f6' => 'Blue',
        '#8b5cf6' => 'Violet',
        '#ec4899' => 'Pink',
        '#14b8a6' => 'Teal'
    ];
    
    return $color_names[$hex_color] ?? 'Custom';
}
?>