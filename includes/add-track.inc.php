<?php
if (isset($_POST["submit"])) {
    require_once 'dbh.inc.php';
    
    $title = $_POST["title"];
    $description = $_POST["description"];
    $capacity = $_POST["capacity"];
    $venue = $_POST["venue"];
    
    $sql = "INSERT INTO tracks (title, description, capacity, venue) VALUES (?, ?, ?, ?)";
    $stmt = mysqli_stmt_init($conn);
    
    if (!mysqli_stmt_prepare($stmt, $sql)) {
        header("location: ../add-track.php?error=stmtfailed");
        exit();
    }
    
    mysqli_stmt_bind_param($stmt, "ssis", $title, $description, $capacity, $venue);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    
    header("location: ../admin-dashboard.php?success=trackadded");
    exit();
}
else {
    header("location: ../admin-dashboard.php");
    exit();
}