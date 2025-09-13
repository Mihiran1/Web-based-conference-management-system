<?php
session_start();
require_once 'dbh.inc.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    try {
        $name = trim($_POST["name"]);
        $email = trim($_POST["email"]);
        $organization = trim($_POST["organization"]);
        $sessions = array_map('intval', $_POST["sessions"]);

        // Validate email
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new Exception("Invalid email format.");
        }

        // Generate a unique QR code
        $qr_code = 'CONF_' . bin2hex(random_bytes(8));

        // Begin transaction
        mysqli_begin_transaction($conn);

        // Insert participant details
        $participantStmt = $conn->prepare("INSERT INTO participants (name, email, organization, qr_code) VALUES (?, ?, ?, ?)");
        $participantStmt->bind_param("ssss", $name, $email, $organization, $qr_code);
        $participantStmt->execute();
        $participant_id = $conn->insert_id;

        // Insert session registrations
        $sessionStmt = $conn->prepare("INSERT INTO session_registrations (participant_id, session_id) VALUES (?, ?)");
        foreach ($sessions as $session_id) {
            $sessionStmt->bind_param("ii", $participant_id, $session_id);
            $sessionStmt->execute();
        }

        mysqli_commit($conn);
        $_SESSION['success'] = "Participant added successfully.";
        header("Location: ../admin-dashboard.php");
    } catch (Exception $e) {
        mysqli_rollback($conn);
        error_log("Error: " . $e->getMessage());
        $_SESSION['errors'] = ["An error occurred: " . $e->getMessage()];
        header("Location: ../add-participant.php");
    }
}
?>
