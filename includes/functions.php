<?php
function isAdminLoggedIn() {
    return isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true;
}

function isStudentLoggedIn() {
    return isset($_SESSION['student_id']);
}

function redirect($url) {
    header("Location: $url");
    exit;
}

function sanitizeInput($data) {
    global $database;
    return $database->cleanInput($data);
}

function generateCSRFToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function validateCSRFToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

function logAction($action, $details = '') {
    $db = (new Database())->getConnection();
    $query = "INSERT INTO activity_logs (user_type, user_id, action, details, ip_address) 
              VALUES (:user_type, :user_id, :action, :details, :ip)";
    $stmt = $db->prepare($query);
    
    $user_type = isAdminLoggedIn() ? 'admin' : (isStudentLoggedIn() ? 'student' : 'guest');
    $user_id = isAdminLoggedIn() ? $_SESSION['admin_id'] : (isStudentLoggedIn() ? $_SESSION['student_id'] : 0);
    
    $stmt->execute([
        ':user_type' => $user_type,
        ':user_id' => $user_id,
        ':action' => $action,
        ':details' => $details,
        ':ip' => $_SERVER['REMOTE_ADDR']
    ]);
}
?>