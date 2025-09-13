<?php
// upload-file.php
session_start();
require_once 'includes/dbh.inc.php';

// Check if user is logged in and is admin
if (!isset($_SESSION["userid"]) || $_SESSION["usertype"] !== "Admin") {
    header("HTTP/1.1 403 Forbidden");
    exit('Unauthorized access');
}

function handleFileUpload() {
    global $conn;
    
    $response = array('success' => false, 'message' => '');
    
    // Check if file was uploaded
    if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
        return array('success' => false, 'message' => 'No file uploaded or upload error occurred.');
    }

    $file = $_FILES['file'];
    $description = $_POST['description'] ?? '';
    $uploadedBy = $_SESSION["userid"];
    
    // Validate file size (10MB limit)
    if ($file['size'] > 10 * 1024 * 1024) {
        return array('success' => false, 'message' => 'File size too large. Maximum size is 10MB.');
    }

    // Allowed file types
    $allowedTypes = array(
        'application/pdf',
        'application/msword',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'application/vnd.ms-excel',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'image/jpeg',
        'image/png',
        'text/plain'
    );

    // Validate file type
    if (!in_array($file['type'], $allowedTypes)) {
        return array('success' => false, 'message' => 'Invalid file type.');
    }

    // Create upload directory if it doesn't exist
    $uploadDir = 'uploads/files/';
    if (!file_exists($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }

    // Generate unique filename
    $fileExtension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $uniqueName = uniqid() . '_' . time() . '.' . $fileExtension;
    $targetPath = $uploadDir . $uniqueName;

    // Move uploaded file
    if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
        return array('success' => false, 'message' => 'Failed to save file.');
    }

    // Insert file information into database
    $sql = "INSERT INTO uploaded_files (file_name, original_name, file_type, file_size, file_path, uploaded_by, description) 
            VALUES (?, ?, ?, ?, ?, ?, ?)";
    
    $stmt = mysqli_stmt_init($conn);
    if (!mysqli_stmt_prepare($stmt, $sql)) {
        return array('success' => false, 'message' => 'Database error.');
    }

    mysqli_stmt_bind_param($stmt, "sssisss", 
        $uniqueName,
        $file['name'],
        $file['type'],
        $file['size'],
        $targetPath,
        $uploadedBy,
        $description
    );

    if (!mysqli_stmt_execute($stmt)) {
        // Delete uploaded file if database insert fails
        unlink($targetPath);
        return array('success' => false, 'message' => 'Failed to save file information.');
    }

    return array('success' => true, 'message' => 'File uploaded successfully!');
}

// Handle the upload
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $result = handleFileUpload();
    header('Content-Type: application/json');
    echo json_encode($result);
    exit();
}
?>