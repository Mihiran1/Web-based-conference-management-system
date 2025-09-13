<?php
session_start();
require_once 'dbh.inc.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    try {
        // Validate track_id exists
        $track_id = $_POST["track_id"];
        $track_check = $conn->prepare("SELECT track_id FROM tracks WHERE track_id = ?");
        $track_check->bind_param("i", $track_id);
        $track_check->execute();
        
        if (!$track_check->get_result()->fetch_assoc()) {
            $_SESSION['errors'] = ["Invalid track selected"];
            header("Location: ../add-session.php");
            exit();
        }

        $title = $_POST["title"];
        $speaker = $_POST["speaker"];
        $registered_count = $_POST["registered_count"];
        $datetime = $_POST["date"] . ' ' . $_POST["time"];
        $duration = $_POST["duration"];
        $venue = $_POST["venue"];
        $capacity = $_POST["capacity"];

        $stmt = $conn->prepare("INSERT INTO sessions (track_id, title, speaker, registered_count, time, duration, venue, capacity) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("issssssi", $track_id, $title, $speaker, $registered_count, $datetime, $duration, $venue, $capacity);
        
        if (!$stmt->execute()) {
            throw new Exception($stmt->error);
        }

        $_SESSION['success'] = "Session added successfully";
        header("Location: ../admin-dashboard.php");

    } catch (Exception $e) {
        $_SESSION['errors'] = ["Database error: " . $e->getMessage()];
        header("Location: ../add-session.php");
    }
}
?>