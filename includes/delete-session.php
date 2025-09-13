<?php
session_start();
require_once 'dbh.inc.php';

// Check if user is admin
if (!isset($_SESSION["userid"]) || $_SESSION["usertype"] !== "Admin") {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized access']);
    exit();
}

// Check if it's a POST request and session_id exists
if ($_SERVER["REQUEST_METHOD"] !== "POST" || !isset($_POST['session_id'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid request']);
    exit();
}

$session_id = intval($_POST['session_id']);

try {
    // Start transaction
    mysqli_begin_transaction($conn);

    // First check if session exists
    $check_sql = "SELECT session_id FROM sessions WHERE session_id = ?";
    $check_stmt = mysqli_prepare($conn, $check_sql);
    mysqli_stmt_bind_param($check_stmt, "i", $session_id);
    mysqli_stmt_execute($check_stmt);
    $result = mysqli_stmt_get_result($check_stmt);

    if (mysqli_num_rows($result) === 0) {
        throw new Exception('Session not found');
    }

    // Delete related attendance records first
    $attendance_sql = "DELETE FROM attendance WHERE session_id = ?";
    $attendance_stmt = mysqli_prepare($conn, $attendance_sql);
    mysqli_stmt_bind_param($attendance_stmt, "i", $session_id);
    
    if (!mysqli_stmt_execute($attendance_stmt)) {
        throw new Exception('Failed to delete attendance records');
    }

    // Delete the session
    $session_sql = "DELETE FROM sessions WHERE session_id = ?";
    $session_stmt = mysqli_prepare($conn, $session_sql);
    mysqli_stmt_bind_param($session_stmt, "i", $session_id);
    
    if (!mysqli_stmt_execute($session_stmt)) {
        throw new Exception('Failed to delete session');
    }

    // Commit transaction
    mysqli_commit($conn);

    echo json_encode([
        'success' => true,
        'message' => 'Session deleted successfully'
    ]);

} catch (Exception $e) {
    // Rollback on error
    mysqli_rollback($conn);
    
    http_response_code(500);
    echo json_encode([
        'error' => $e->getMessage()
    ]);
} finally {
    // Close statements
    if (isset($check_stmt)) mysqli_stmt_close($check_stmt);
    if (isset($attendance_stmt)) mysqli_stmt_close($attendance_stmt);
    if (isset($session_stmt)) mysqli_stmt_close($session_stmt);
    mysqli_close($conn);
}
?>