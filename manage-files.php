<?php
// manage-files.php
session_start();
require_once 'includes/dbh.inc.php';

// Check if user is logged in and is admin
if (!isset($_SESSION["userid"]) || $_SESSION["usertype"] !== "Admin") {
    header("location: login.html");
    exit();
}

// Fetch user details for sidebar
$userId = $_SESSION["userid"];
$userSql = "SELECT * FROM users WHERE id = ?";
$userStmt = mysqli_stmt_init($conn);
mysqli_stmt_prepare($userStmt, $userSql);
mysqli_stmt_bind_param($userStmt, "i", $userId);
mysqli_stmt_execute($userStmt);
$userResult = mysqli_stmt_get_result($userStmt);
$userDetails = mysqli_fetch_assoc($userResult);

// Fetch all uploaded files
$sql = "SELECT f.*, u.firstName, u.lastName 
        FROM uploaded_files f 
        JOIN users u ON f.uploaded_by = u.id 
        ORDER BY f.upload_date DESC";
$result = mysqli_query($conn, $sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>File Management - ConferencePro</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="admin.css" rel="stylesheet">
    <style>
        .main-content {
            margin-top: 20px;
        }
        
        .file-upload-container {
            padding: 20px;
            background: white;
            border-radius: 8px;
            margin-bottom: 20px;
            margin-top: 40px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }

        .file-list {
            margin-top: 20px;
            background: white;
            border-radius: 8px;
            padding: 20px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }

        .file-item {
            display: flex;
            align-items: center;
            padding: 10px;
            border-bottom: 1px solid #ddd;
        }

        .file-info {
            flex-grow: 1;
        }

        .file-actions {
            display: flex;
            gap: 10px;
        }

        .upload-form {
            display: flex;
            flex-direction: column;
            gap: 15px;
            max-width: 500px;
        }

        .upload-form label {
            font-weight: bold;
            color: #333;
        }

        .upload-form input, .upload-form textarea {
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 14px;
        }

        .progress-bar {
            width: 100%;
            height: 20px;
            background-color: #f0f0f0;
            border-radius: 10px;
            overflow: hidden;
            display: none;
        }

        .progress {
            width: 0%;
            height: 100%;
            background-color: #4CAF50;
            transition: width 0.3s ease;
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }

        .data-table th {
            background-color: #f8f9fa;
            padding: 12px;
            text-align: left;
            border-bottom: 2px solid #dee2e6;
            font-weight: 600;
        }

        .data-table td {
            padding: 12px;
            border-bottom: 1px solid #dee2e6;
        }

        .data-table tr:hover {
            background-color: #f8f9fa;
        }

        .action-button.delete {
            background-color: #dc3545;
            color: white;
            border: none;
            padding: 6px 12px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 12px;
        }

        .action-button.delete:hover {
            background-color: #c82333;
        }

        .action-button.primary {
            background-color: #007bff;
            color: white;
            text-decoration: none;
            padding: 6px 12px;
            border-radius: 4px;
            font-size: 12px;
            display: inline-block;
        }

        .action-button.primary:hover {
            background-color: #0056b3;
            text-decoration: none;
            color: white;
        }

        .action-button.success {
            background-color: #28a745;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 14px;
        }

        .action-button.success:hover {
            background-color: #218838;
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <!-- Sidebar -->
        <div class="sidebar">
            <div class="sidebar-header">
                <h2>ConferencePro</h2>
                <p>Welcome, <?php echo htmlspecialchars($userDetails['firstName']); ?></p>
            </div>
            <div class="sidebar-menu">
                <div class="menu-item" onclick="window.location.href='admin-dashboard.php'">
                    <i class="fas fa-home"></i>
                    <span>Dashboard</span>
                </div>
                <div class="menu-item" onclick="window.location.href='admin-dashboard.php#sessions'">
                    <i class="fas fa-calendar"></i>
                    <span>Sessions</span>
                </div>
                <div class="menu-item" onclick="window.location.href='admin-dashboard.php#participants'">
                    <i class="fas fa-user-friends"></i>
                    <span>Participants</span>
                </div>
                <div class="menu-item" onclick="window.location.href='admin-dashboard.php#tracks'">
                    <i class="fas fa-certificate"></i>
                    <span>Tracks</span>
                </div>
                <div class="menu-item active">
                    <i class="fas fa-file"></i>
                    <span>File Management</span>
                </div>
                <div class="menu-item" onclick="window.location.href='add-session.php'">
                    <i class="fas fa-plus"></i>
                    <span>Add Session</span>
                </div>
                <div class="menu-item" onclick="window.location.href='add-track.php'">
                    <i class="fas fa-plus-circle"></i>
                    <span>Add Track</span>
                </div>
                <div class="menu-item">
                    <i class="fas fa-cog"></i>
                    <span>Settings</span>
                </div>
            </div>
            <div class="logout">
                <div class="menu-item" onclick="window.location.href='includes/logout.inc.php'">
                    <i class="fas fa-sign-out-alt"></i>
                    <span>Logout</span>
                </div>
            </div>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <header>
                <div class="header">
                    <h1>File Management</h1>
                    <div class="user-info">
                        <i class="fas fa-user-circle fa-2x"></i>
                        <span><?php echo htmlspecialchars($userDetails['firstName'] . ' ' . $userDetails['lastName']); ?></span>
                    </div>
                </div>
            </header>
            <br><br>

            <div class="file-upload-container">
                <h2>Upload New File</h2>
                <form id="uploadForm" class="upload-form">
                    <div>
                        <label for="file">Select File:</label>
                        <input type="file" id="file" name="file" required>
                    </div>
                    <div>
                        <label for="description">Description:</label>
                        <textarea id="description" name="description" rows="3"></textarea>
                    </div>
                    <div class="progress-bar">
                        <div class="progress"></div>
                    </div>
                    <button type="submit" class="action-button success">
                        <i class="fas fa-upload"></i> Upload File
                    </button>
                </form>
            </div>

            <div class="file-list">
                <h2>Uploaded Files</h2>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>File Name</th>
                            <th>Type</th>
                            <th>Size</th>
                            <th>Uploaded By</th>
                            <th>Upload Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($file = mysqli_fetch_assoc($result)): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($file['original_name']); ?></td>
                                <td><?php echo htmlspecialchars($file['file_type']); ?></td>
                                <td><?php echo number_format($file['file_size'] / 1024, 2) . ' KB'; ?></td>
                                <td><?php echo htmlspecialchars($file['firstName'] . ' ' . $file['lastName']); ?></td>
                                <td><?php echo date('M d, Y H:i', strtotime($file['upload_date'])); ?></td>
                                <td class="file-actions">
                                    <a href="download-file.php?id=<?php echo $file['file_id']; ?>" 
                                       class="action-button primary">
                                        <i class="fas fa-download"></i>
                                    </a>
                                    <button onclick="deleteFile(<?php echo $file['file_id']; ?>)" 
                                            class="action-button delete">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script>
        document.getElementById('uploadForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            const progressBar = document.querySelector('.progress-bar');
            const progress = document.querySelector('.progress');
            
            progressBar.style.display = 'block';
            
            fetch('upload-file.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                alert(data.message);
                if (data.success) {
                    location.reload();
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('An error occurred while uploading the file.');
            })
            .finally(() => {
                progressBar.style.display = 'none';
                progress.style.width = '0%';
            });
        });

        function deleteFile(fileId) {
            if (confirm('Are you sure you want to delete this file?')) {
                fetch('delete-file.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: `file_id=${fileId}`
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        location.reload();
                    } else {
                        alert(data.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('An error occurred while deleting the file.');
                });
            }
        }
    </script>
</body>
</html>