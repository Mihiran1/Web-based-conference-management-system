<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
require_once 'dbh.inc.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

if (!isset($_SESSION["userid"])) {
    echo json_encode(['success' => false, 'message' => 'User not logged in']);
    exit;
}

try {
    $participant_id = $_SESSION["userid"];
    $session_id = $_POST['session_id'];
    
    // Start transaction
    mysqli_begin_transaction($conn);
    
    // First, check if user exists in participants table
    $checkParticipantSql = "SELECT participant_id FROM participants WHERE participant_id = ?";
    $stmt = mysqli_stmt_init($conn);
    if (!mysqli_stmt_prepare($stmt, $checkParticipantSql)) {
        throw new Exception("Database error: Failed to prepare participant check statement");
    }
    mysqli_stmt_bind_param($stmt, "i", $participant_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    mysqli_stmt_close($stmt);
    
    if (mysqli_num_rows($result) == 0) {
        // User doesn't exist in participants table, fetch user details
        $userSql = "SELECT firstName, lastName, email FROM users WHERE id = ?";
        $stmt = mysqli_stmt_init($conn);
        if (!mysqli_stmt_prepare($stmt, $userSql)) {
            throw new Exception("Database error: Failed to prepare user fetch statement");
        }
        mysqli_stmt_bind_param($stmt, "i", $participant_id);
        mysqli_stmt_execute($stmt);
        $userResult = mysqli_stmt_get_result($stmt);
        $userDetails = mysqli_fetch_assoc($userResult);
        mysqli_stmt_close($stmt);
        
        if (!$userDetails) {
            throw new Exception("User details not found");
        }
        
        // Generate initial QR code for participant
        $participant_qr = 'PART-' . $participant_id . '-' . time();
        
        // Insert into participants table with all columns
        $insertParticipantSql = "INSERT INTO participants (participant_id, name, email, organization, QR_code, sessions_registered) VALUES (?, ?, ?, ?, ?, 0)";
        $stmt = mysqli_stmt_init($conn);
        if (!mysqli_stmt_prepare($stmt, $insertParticipantSql)) {
            throw new Exception("Database error: Failed to prepare participant insert statement");
        }
        $fullName = $userDetails['firstName'] . ' ' . $userDetails['lastName'];
        $organization = $_POST['organization'] ?? ''; // Get organization from form
        mysqli_stmt_bind_param($stmt, "issss", $participant_id, $fullName, $userDetails['email'], $organization, $participant_qr);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }
    
    // Check if already registered
    $checkSql = "SELECT * FROM session_registrations WHERE participant_id = ? AND session_id = ?";
    $stmt = mysqli_stmt_init($conn);
    if (!mysqli_stmt_prepare($stmt, $checkSql)) {
        throw new Exception("Database error: Failed to prepare registration check statement");
    }
    mysqli_stmt_bind_param($stmt, "ii", $participant_id, $session_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    mysqli_stmt_close($stmt);
    
    if (mysqli_num_rows($result) > 0) {
        throw new Exception("You are already registered for this session.");
    }
    
    // Check session capacity
    $capacitySql = "SELECT capacity, time FROM sessions WHERE session_id = ?";
    $stmt = mysqli_stmt_init($conn);
    if (!mysqli_stmt_prepare($stmt, $capacitySql)) {
        throw new Exception("Database error: Failed to prepare capacity check statement");
    }
    mysqli_stmt_bind_param($stmt, "i", $session_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $session = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);
    
    if (!$session) {
        throw new Exception("Session not found.");
    }
    
    if ($session['capacity'] <= 0) {
        throw new Exception("Session is full.");
    }
    
    // Generate QR code for session registration
    $session_qr_code = 'CONF-' . $participant_id . '-' . $session_id . '-' . time();
    
    // Register for session
    $registerSql = "INSERT INTO session_registrations (participant_id, session_id, qr_code) VALUES (?, ?, ?)";
    $stmt = mysqli_stmt_init($conn);
    if (!mysqli_stmt_prepare($stmt, $registerSql)) {
        throw new Exception("Database error: Failed to prepare registration insert statement");
    }
    mysqli_stmt_bind_param($stmt, "iis", $participant_id, $session_id, $session_qr_code);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    
    // Update session capacity
    $updateSql = "UPDATE sessions SET capacity = capacity - 1 WHERE session_id = ?";
    $stmt = mysqli_stmt_init($conn);
    if (!mysqli_stmt_prepare($stmt, $updateSql)) {
        throw new Exception("Database error: Failed to prepare capacity update statement");
    }
    mysqli_stmt_bind_param($stmt, "i", $session_id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    
    // Update participant's sessions_registered count
    $updateParticipantSql = "UPDATE participants SET sessions_registered = sessions_registered + 1 WHERE participant_id = ?";
    $stmt = mysqli_stmt_init($conn);
    if (!mysqli_stmt_prepare($stmt, $updateParticipantSql)) {
        throw new Exception("Database error: Failed to prepare participant update statement");
    }
    mysqli_stmt_bind_param($stmt, "i", $participant_id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    
    // Commit transaction
    mysqli_commit($conn);
    
    echo json_encode([
        'success' => true, 
        'message' => 'Registration successful! Your QR code: ' . $session_qr_code,
        'qr_code' => $session_qr_code
    ]);
    
} catch (Exception $e) {
    mysqli_rollback($conn);
    echo json_encode([
        'success' => false, 
        'message' => $e->getMessage()
    ]);
} finally {
    mysqli_close($conn);
}
?>
