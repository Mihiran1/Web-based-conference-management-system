<?php
// includes/cancel_registration.inc.php

session_start();
require_once 'dbh.inc.php';

header('Content-Type: application/json');

if (!isset($_SESSION["userid"]) || $_SESSION["usertype"] !== "Participant") {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit();
}

if (!isset($_POST['session_id'])) {
    echo json_encode(['success' => false, 'message' => 'Session ID is required']);
    exit();
}

$sessionId = $_POST['session_id'];
$participantId = $_SESSION["userid"];

// Begin transaction
mysqli_begin_transaction($conn);

try {
    // Delete the registration
    $deleteQuery = "DELETE FROM session_registrations 
                   WHERE session_id = ? AND participant_id = ?";
    $stmt = mysqli_prepare($conn, $deleteQuery);
    mysqli_stmt_bind_param($stmt, "ii", $sessionId, $participantId);
    
    if (!mysqli_stmt_execute($stmt)) {
        throw new Exception("Failed to cancel registration");
    }

    // Update the registered_count in sessions table
    $updateQuery = "UPDATE sessions 
                   SET registered_count = registered_count - 1 
                   WHERE session_id = ?";
    $stmt = mysqli_prepare($conn, $updateQuery);
    mysqli_stmt_bind_param($stmt, "i", $sessionId);
    
    if (!mysqli_stmt_execute($stmt)) {
        throw new Exception("Failed to update session count");
    }

    mysqli_commit($conn);
    echo json_encode(['success' => true, 'message' => 'Registration cancelled successfully']);

} catch (Exception $e) {
    mysqli_rollback($conn);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

mysqli_close($conn);
?>