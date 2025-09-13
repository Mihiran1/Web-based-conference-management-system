<?php
session_start();
require_once 'includes/dbh.inc.php';

// Check if user is logged in and is admin
if (!isset($_SESSION["userid"]) || $_SESSION["usertype"] !== "Admin") {
    die(json_encode(['success' => false, 'message' => 'Unauthorized access']));
}

if (!isset($_POST['participant_id'])) {
    die(json_encode(['success' => false, 'message' => 'Participant ID is required']));
}

$participantId = $_POST['participant_id'];

// Generate QR code (you'll need to include a QR code library like phpqrcode)
require_once 'phpqrcode/qrlib.php';

// Create QR code data (e.g., participant info or unique identifier)
$qrData = "PARTICIPANT:" . $participantId . ":" . time();

// Set path for QR code image
$qrPath = "qrcodes/participant_" . $participantId . ".png";

// Generate QR code
QRcode::png($qrData, $qrPath, 'L', 10, 2);

// Update database with QR code path
$sql = "UPDATE participants SET qr_code = ? WHERE participant_id = ?";
$stmt = mysqli_stmt_init($conn);
if (mysqli_stmt_prepare($stmt, $sql)) {
    mysqli_stmt_bind_param($stmt, "si", $qrPath, $participantId);
    mysqli_stmt_execute($stmt);
    
    if (mysqli_stmt_affected_rows($stmt) > 0) {
        echo json_encode(['success' => true, 'qr_code' => $qrPath]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to update database']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Database error']);
}