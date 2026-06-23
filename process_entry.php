<?php
require_once 'config.php';

// Handle AJAX requests
if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest') {
    header('Content-Type: application/json');
    
    $response = ['success' => false, 'message' => ''];
    
    if (!is_logged_in()) {
        $response['message'] = 'Not logged in';
        echo json_encode($response);
        exit();
    }
    
    $user_id = $_SESSION['user_id'];
    $action = $_GET['action'] ?? $_POST['action'] ?? '';
    
    try {
        switch ($action) {
            case 'create':
                $response = createEntry($conn, $user_id);
                break;
                
            case 'update':
                $response = updateEntry($conn, $user_id);
                break;
                
            case 'delete':
                $response = deleteEntry($conn, $user_id);
                break;
                
            case 'analyze':
                $response = analyzeText();
                break;
                
            case 'toggle_private':
                $response = togglePrivate($conn, $user_id);
                break;
                
            default:
                $response['message'] = 'Invalid action';
        }
    } catch (Exception $e) {
        $response['message'] = 'Server error: ' . $e->getMessage();
    }
    
    echo json_encode($response);
    exit();
}

// Handle regular form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_login();
    
    $user_id = $_SESSION['user_id'];
    $action = $_POST['action'] ?? '';
    
    switch ($action) {
        case 'create':
            handleCreateEntry($conn, $user_id);
            break;
            
        case 'update':
            handleUpdateEntry($conn, $user_id);
            break;
    }
}

// Redirect if accessed directly
header('Location: index.php');
exit();

// Functions
function createEntry($conn, $user_id) {
    $title = sanitize_input($_POST['title'] ?? '');
    $content = sanitize_input($_POST['content'] ?? '');
    $color_tag = sanitize_input($_POST['color_tag'] ?? '#4f46e5');
    $is_private = isset($_POST['is_private']) ? 1 : 0;
    
    if (empty($title) || empty($content)) {
        return ['success' => false, 'message' => 'Title and content are required'];
    }
    
    // Analyze sentiment
    $sentiment_data = analyze_sentiment($content);
    $sentiment_score = $sentiment_data['sentiment_score'];
    $mood = $sentiment_data['mood'] ?? 'neutral';
    
    // Use stored procedure
    $stmt = $conn->prepare("CALL add_diary_entry(?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("issssi", $user_id, $title, $content, $color_tag, $mood, $is_private);
    
    if ($stmt->execute()) {
        $result = $stmt->get_result();
        $new_entry = $result->fetch_assoc();
        
        return [
            'success' => true,
            'message' => 'Entry created successfully',
            'entry_id' => $new_entry['new_entry_id'],
            'sentiment_score' => $sentiment_score,
            'mood' => $mood
        ];
    }
    
    return ['success' => false, 'message' => 'Failed to create entry'];
}

function updateEntry($conn, $user_id) {
    $entry_id = $_POST['id'] ?? 0;
    $title = sanitize_input($_POST['title'] ?? '');
    $content = sanitize_input($_POST['content'] ?? '');
    $color_tag = sanitize_input($_POST['color_tag'] ?? '#4f46e5');
    $is_private = isset($_POST['is_private']) ? 1 : 0;
    $mood = sanitize_input($_POST['mood'] ?? '');
    
    if (empty($title) || empty($content)) {
        return ['success' => false, 'message' => 'Title and content are required'];
    }
    
    // Check ownership
    $check_stmt = $conn->prepare("SELECT id FROM diary_entries WHERE id = ? AND user_id = ?");
    $check_stmt->bind_param("ii", $entry_id, $user_id);
    $check_stmt->execute();
    
    if ($check_stmt->get_result()->num_rows === 0) {
        return ['success' => false, 'message' => 'Entry not found or access denied'];
    }
    
    // Analyze sentiment
    $sentiment_data = analyze_sentiment($content);
    $sentiment_score = $sentiment_data['sentiment_score'];
    $mood = $mood ?: ($sentiment_data['mood'] ?? 'neutral');
    
    // Update entry
    $stmt = $conn->prepare("
        UPDATE diary_entries 
        SET title = ?, content = ?, color_tag = ?, mood = ?, 
            sentiment_score = ?, is_private = ?, updated_at = NOW() 
        WHERE id = ? AND user_id = ?
    ");
    
    $stmt->bind_param("ssssdiii", $title, $content, $color_tag, $mood, 
                     $sentiment_score, $is_private, $entry_id, $user_id);
    
    if ($stmt->execute()) {
        return [
            'success' => true,
            'message' => 'Entry updated successfully',
            'sentiment_score' => $sentiment_score,
            'mood' => $mood
        ];
    }
    
    return ['success' => false, 'message' => 'Failed to update entry'];
}

function deleteEntry($conn, $user_id) {
    $entry_id = $_GET['id'] ?? $_POST['id'] ?? 0;
    
    // Check ownership
    $check_stmt = $conn->prepare("SELECT id FROM diary_entries WHERE id = ? AND user_id = ?");
    $check_stmt->bind_param("ii", $entry_id, $user_id);
    $check_stmt->execute();
    
    if ($check_stmt->get_result()->num_rows === 0) {
        return ['success' => false, 'message' => 'Entry not found or access denied'];
    }
    
    // Delete entry
    $stmt = $conn->prepare("DELETE FROM diary_entries WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $entry_id, $user_id);
    
    if ($stmt->execute()) {
        return ['success' => true, 'message' => 'Entry deleted successfully'];
    }
    
    return ['success' => false, 'message' => 'Failed to delete entry'];
}

function analyzeText() {
    $text = $_POST['text'] ?? '';
    
    if (empty($text)) {
        return ['success' => false, 'message' => 'No text provided'];
    }
    
    $analysis = analyze_sentiment($text);
    return array_merge(['success' => true], $analysis);
}

function togglePrivate($conn, $user_id) {
    $entry_id = $_GET['id'] ?? $_POST['id'] ?? 0;
    
    // Get current status
    $check_stmt = $conn->prepare("SELECT is_private FROM diary_entries WHERE id = ? AND user_id = ?");
    $check_stmt->bind_param("ii", $entry_id, $user_id);
    $check_stmt->execute();
    $result = $check_stmt->get_result();
    
    if ($result->num_rows === 0) {
        return ['success' => false, 'message' => 'Entry not found or access denied'];
    }
    
    $current = $result->fetch_assoc();
    $new_status = $current['is_private'] ? 0 : 1;
    
    // Update status
    $stmt = $conn->prepare("UPDATE diary_entries SET is_private = ? WHERE id = ? AND user_id = ?");
    $stmt->bind_param("iii", $new_status, $entry_id, $user_id);
    
    if ($stmt->execute()) {
        return [
            'success' => true,
            'message' => 'Privacy status updated',
            'is_private' => $new_status
        ];
    }
    
    return ['success' => false, 'message' => 'Failed to update privacy status'];
}

function handleCreateEntry($conn, $user_id) {
    $result = createEntry($conn, $user_id);
    
    if ($result['success']) {
        header('Location: view_entry.php?id=' . $result['entry_id']);
        exit();
    } else {
        $_SESSION['error_message'] = $result['message'];
        header('Location: add_entry.php');
        exit();
    }
}

function handleUpdateEntry($conn, $user_id) {
    $result = updateEntry($conn, $user_id);
    
    if ($result['success']) {
        header('Location: view_entry.php?id=' . $_POST['id']);
        exit();
    } else {
        $_SESSION['error_message'] = $result['message'];
        header('Location: edit_entry.php?id=' . $_POST['id']);
        exit();
    }
}
?>