<?php
// download-file.php
session_start();
require_once 'includes/dbh.inc.php';

/*if (!isset($_SESSION["userid"]) || $_SESSION["usertype"] !== "Admin") {
    header("HTTP/1.1 403 Forbidden");
    exit('Unauthorized access');
}*/

if (isset($_GET['id'])) {
    $fileId = $_GET['id'];
    
    $sql = "SELECT * FROM uploaded_files WHERE file_id = ?";
    $stmt = mysqli_stmt_init($conn);
    
    if (mysqli_stmt_prepare($stmt, $sql)) {
        mysqli_stmt_bind_param($stmt, "i", $fileId);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        
        if ($file = mysqli_fetch_assoc($result)) {
            $filepath = $file['file_path'];
            
            if (file_exists($filepath)) {
                header('Content-Type: ' . $file['file_type']);
                header('Content-Disposition: attachment; filename="' . $file['original_name'] . '"');
                header('Content-Length: ' . $file['file_size']);
                readfile($filepath);
                exit();
            }
        }
    }
}

header("HTTP/1.1 404 Not Found");
exit('File not found');
?>

<?php
// delete-file.php
session_start();
require_once 'includes/dbh.inc.php';

if (!isset($_SESSION["userid"]) || $_SESSION["usertype"] !== "Admin") {
    header("HTTP/1.1 403 Forbidden");
    exit('Unauthorized access');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['file_id'])) {
    $fileId = $_POST['file_id'];
    
    // Get file information
    $sql = "SELECT file_path FROM uploaded_files WHERE file_id = ?";
    $stmt = mysqli_stmt_init($conn);
    
    if (mysqli_stmt_prepare($stmt, $sql)) {
        mysqli_stmt_bind_param($stmt, "i", $fileId);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        
        if ($file = mysqli_fetch_assoc($result)) {
            // Delete file from filesystem
            if (file_exists($file['file_path'])) {
                unlink($file['file_path']);
            }
            
            // Delete database record
            $deleteSql = "DELETE FROM uploaded_files WHERE file_id = ?";
            $deleteStmt = mysqli_stmt_init($conn);
            
            if (mysqli_stmt_prepare($deleteStmt, $deleteSql)) {
                mysqli_stmt_bind_param($deleteStmt, "i", $fileId);
                if (mysqli_stmt_execute($deleteStmt)) {
                    echo json_encode(['success' => true, 'message' => 'File deleted successfully']);
                    exit();
                }
            }
        }
    }
}

echo json_encode(['success' => false, 'message' => 'Failed to delete file']);
?>