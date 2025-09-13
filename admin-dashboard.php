<?php
session_start();
// Check if user is logged in and is a admin
if (!isset($_SESSION["userid"]) || $_SESSION["usertype"] !== "Admin") {
    header("location: login.html");
    exit();
}
require_once 'includes/dbh.inc.php';

// Fetch user details
$userId = $_SESSION["userid"];
$sql = "SELECT * FROM users WHERE id = ?";
$stmt = mysqli_stmt_init($conn);
mysqli_stmt_prepare($stmt, $sql);
mysqli_stmt_bind_param($stmt, "i", $userId);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$userDetails = mysqli_fetch_assoc($result);

// Fetch dashboard stats
$statsQuery = "SELECT 
    (SELECT COUNT(*) FROM participants) as total_participants,
    (SELECT COUNT(*) FROM sessions WHERE DATE(time) = CURDATE()) as active_sessions,
    (SELECT COUNT(*) FROM tracks) as total_tracks,
    (SELECT COUNT(*) FROM attendance WHERE DATE(check_in_time) = CURDATE()) as today_checkins";
$statsResult = mysqli_query($conn, $statsQuery);
$stats = mysqli_fetch_assoc($statsResult);

// Fetch recent participants

$participantsQuery = "
    SELECT 
        p.*,
        p.qr_code,
        GROUP_CONCAT(DISTINCT s.title) as registered_sessions
    FROM participants p
    LEFT JOIN session_registrations sr ON p.participant_id = sr.participant_id
    LEFT JOIN sessions s ON sr.session_id = s.session_id
    GROUP BY p.participant_id
    ORDER BY p.participant_id DESC 
    LIMIT 5";
$participantsResult = mysqli_query($conn, $participantsQuery);
// Fetch upcoming sessions
$sessionsQuery = "SELECT s.*, t.title as track_title 
                 FROM sessions s 
                 JOIN tracks t ON s.track_id = t.track_id 
                 WHERE s.time >= NOW() 
                 ORDER BY s.time 
                 LIMIT 5";
$sessionsResult = mysqli_query($conn, $sessionsQuery);

// Update the tracks query to include venue and capacity
$tracksQuery = "SELECT t.*, 
                (SELECT COUNT(*) FROM sessions WHERE track_id = t.track_id) as session_count,
                GROUP_CONCAT(DISTINCT s.venue) as venues,
                MAX(s.capacity) as max_capacity
                FROM tracks t
                LEFT JOIN sessions s ON t.track_id = s.track_id
                GROUP BY t.track_id
                ORDER BY t.track_id DESC 
                LIMIT 5";
$tracksResult = mysqli_query($conn, $tracksQuery);

// Add this to your existing queries at the top of admin-dashboard.php
$sessionsQuery = "SELECT s.*, t.title as track_title, 
    (SELECT COUNT(*) FROM session_registrations WHERE session_id = s.session_id) as registered_count 
    FROM sessions s 
    JOIN tracks t ON s.track_id = t.track_id 
    ORDER BY s.time DESC 
    LIMIT 5";
$sessionsResult = mysqli_query($conn, $sessionsQuery);
?>



<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - ConferencePro</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="admin.css" rel="stylesheet">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">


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
                <div class="menu-item active">
                    <i class="fas fa-home"></i>
                    <span>Dashboard</span>
                </div>
                <div class="menu-item"  class="tab-button" onclick="showTab('sessions')">
                    <i class="fas fa-calendar"></i>
                    <span>Sessions</span>
                </div>
                <div class="menu-item" onclick="showTab('participants')">
                    <i class="fas fa-user-friends" ></i>
                    <span>Participants</span>
                </div>
                <div class="menu-item" onclick="showTab('tracks')">
                    <i class="fas fa-certificate"></i>
                    <span>Tracks</span>
                    </div>

                    <div class="menu-item" onclick="window.location.href='manage-files.php'">
                        <i class="fas fa-file"></i>
                        <span>File Management</span>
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
                <h1>Dashboard</h1>
                <div class="user-info">
                    <i class="fas fa-user-circle fa-2x"></i>
                    <span><?php echo htmlspecialchars($userDetails['firstName'] . ' ' . $userDetails['lastName']); ?></span>
                </div>
            </div>
            </header>
            <br><br>

            <!-- Stats Cards -->
            <div class="stats-container">
                <div class="stat-card">
                    <h3>Total Participants</h3>
                    <div class="number"><?php echo $stats['total_participants']; ?></div>
                </div>
                <div class="stat-card">
                    <h3>Active Sessions</h3>
                    <div class="number"><?php echo $stats['active_sessions']; ?></div>
                </div>
                <div class="stat-card">
                    <h3>Total Tracks</h3>
                    <div class="number"><?php echo $stats['total_tracks']; ?></div>
                </div>
                <div class="stat-card">
                    <h3>Today's Check-ins</h3>
                    <div class="number"><?php echo $stats['today_checkins']; ?></div>
                </div>
            </div>
            <br>

            <!-- Quick Actions -->
            <div class="quick-actions">
                <button class="action-button primary" onclick="openQRScanner()">
                    <i class="fas fa-qrcode"></i>
                    Open QR Scanner
                </button>
                <button class="action-button success" onclick="window.location.href='add-session.php'">
                    <i class="fas fa-plus"></i>
                    Add New Session
                </button>
                <button class="action-button warning" onclick="generateReport()">
                    <i class="fas fa-file-alt"></i>
                    Generate Reports
                </button>
            </div>
            <br>

            <!-- Tabs -->
            <div class="tabs">
                <div class="tab-buttons">
                    <button class="tab-button active" onclick="showTab('participants')">Participants</button>
                    <button class="tab-button" onclick="showTab('sessions')">Sessions</button>
                    <button class="tab-button" onclick="showTab('tracks')">Tracks</button>
                </div>

                <!-- Participants Tab -->
                <div id="participants-tab" class="tab-content active">
                    <h2>Recent Participants</h2>
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Organization</th>
                                <th>QR_code</th>
                                <th>Session_Registered</th>
                                <th>Action</th>

                            </tr>
                        </thead>
                        <tbody>
                            <?php while($participant = mysqli_fetch_assoc($participantsResult)): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($participant['name']); ?></td>
                                <td><?php echo htmlspecialchars($participant['email']); ?></td>
                                <td><?php echo htmlspecialchars($participant['organization']); ?></td>
                                <td>
                                    <button onclick="viewParticipant(<?php echo $participant['participant_id']; ?>)">
                                        View
                                    </button>
                                </td>
                                <td>
                <?php 
                if($participant['registered_sessions']) {
                    $sessions = explode(',', $participant['registered_sessions']);
                    echo '<ul style="list-style: none; padding: 0;">';
                    foreach($sessions as $session) {
                        echo '<li>' . htmlspecialchars(trim($session)) . '</li>';
                    }
                    echo '</ul>';
                } else {
                    echo '<span class="text-muted">No sessions registered</span>';
                }
                ?>
            </td>
            </td>
            <td class="action-buttons">
                <button class="action-button warning" onclick="viewParticipant(<?php echo $participant['participant_id']; ?>)">
                    <i class="fas fa-eye"></i>
                </button>
            </td>

                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                    <button class="action-button success" onclick="window.location.href='add-participant.php'">
                        <i class="fas fa-user-plus"></i>
                        Add New Participant
                    </button>
                    <!-- <button onclick="generateQR(<?php echo $participant['participant_id']; ?>)" class="action-button primary"> -->
                        <!-- <i class="fas fa-qrcode"></i> Generate QR -->
                    <!-- </button> -->
                                    </div>

                <div id="sessions-tab" class="tab-content">
                <h2>Sessions Overview</h2>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Title</th>
                            <th>Track</th>
                            <th>Speaker</th>
                            <th>Time</th>
                            <th>Venue</th>
                            <th>Capacity</th>
                            <th>Registered</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($session = mysqli_fetch_assoc($sessionsResult)): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($session['title']); ?></td>
                            <td><?php echo htmlspecialchars($session['track_title']); ?></td>
                            <td><?php echo htmlspecialchars($session['speaker']); ?></td>
                            <td><?php echo date('M d, Y H:i', strtotime($session['time'])); ?></td>
                            <td><?php echo htmlspecialchars($session['venue']); ?></td>
                            <td><?php echo htmlspecialchars($session['capacity']); ?></td>
                            <td><?php echo htmlspecialchars($session['registered_count']); ?></td>
                            <td class="actions">
                                <!-- <button class="action-button view" onclick="viewSession(<?php echo $session['session_id']; ?>)"> -->
                                    <!-- <i class="fas fa-eye"></i> -->
                                <!-- </button> -->
                                <button class="action-button edit" onclick="editSession(<?php echo $session['session_id']; ?>)">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <button class="action-button delete" onclick="deleteSession(<?php echo $session['session_id']; ?>)">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
                <div class="table-actions">
                    <button class="action-button success" onclick="window.location.href='add-session.php'">
                        <i class="fas fa-plus"></i> Add New Session
                    </button>
                    <button class="action-button" onclick="exportSessions()">
                        <i class="fas fa-download"></i> Export
                    </button>
                </div>
                </div><br><br>

     <!-- Track Tab -->
        <div id="tracks-tab" class="tab-content active">
            <h2>Recent Tracks</h2><br><br>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Title</th>
                        <th>Description</th>
                        <th>Venues</th>
                        <th>Maximum Capacity</th>
                        <th>Number of Sessions</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($track = mysqli_fetch_assoc($tracksResult)): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($track['title']); ?></td>
                        <td><?php echo htmlspecialchars($track['description']); ?></td>
                        <td><?php 
                            $venues = $track['venues'] ? htmlspecialchars($track['venues']) : 'Not assigned';
                            echo str_replace(',', ', ', $venues); 
                        ?></td>
                        <td><?php echo $track['max_capacity'] ? htmlspecialchars($track['max_capacity']) : 'N/A'; ?></td>
                        <td><?php echo htmlspecialchars($track['session_count']); ?></td>
                        <td class="action-buttons">
                            <button class="action-button warning" onclick="viewParticipant(<?php echo $participant['participant_id']; ?>)">
                                <i class="fas fa-eye"></i>
                            </button>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
            <button class="action-button success" onclick="window.location.href='add-track.php'">
                                <i class="fas fa-user-plus"></i>
                                Add New Track
            </button>
        </div>
            
        </div>
    </div>
   

    
    <script>
        // Tab functionality
        function showTab(tabName) {
            // Hide all tabs
           document.querySelectorAll('.tab-content').forEach(tab => {
                tab.classList.remove('active');
            });
            document.querySelectorAll('.tab-button').forEach(button => {
                button.classList.remove('active');
            });

            // Show selected tab
            document.getElementById(tabName + '-tab').classList.add('active');
            event.currentTarget.classList.add('active');
        }

        // Quick Actions
        function openQRScanner() {
            // Implement QR scanner functionality
            alert('Opening QR Scanner...');
        }

        function openNewSessionForm() {
            // Implement new session form
            window.location.href = 'session.php';
        }

        function generateReport() {
    // Create and show modal
    const modal = document.createElement('div');
    modal.className = 'modal';
    modal.innerHTML = `
        <div class="modal-content">
            <span class="close">&times;</span>
            <h2>Upload Report</h2>
            <form id="reportUploadForm" enctype="multipart/form-data">
                <div class="form-group">
                    <label for="reportTitle">Report Title:</label>
                    <input type="text" id="reportTitle" name="reportTitle" required>
                </div>
                <div class="form-group">
                    <label for="reportFile">Select File:</label>
                    <input type="file" id="reportFile" name="reportFile" required>
                    <small>Allowed files: PDF, DOC, DOCX, XLS, XLSX (Max size: 10MB)</small>
                </div>
                <button type="submit" class="action-button success">Upload Report</button>
            </form>
        </div>
    `;
    document.body.appendChild(modal);

    // Close button functionality
    const closeBtn = modal.querySelector('.close');
    closeBtn.onclick = function() {
        modal.remove();
    }

    // Handle form submission
    const form = modal.querySelector('#reportUploadForm');
    form.onsubmit = function(e) {
        e.preventDefault();
        const formData = new FormData(form);
        
        fetch('upload-report.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            alert(data.message);
            if (data.success) {
                modal.remove();
                // Optionally refresh the page or update the UI
                location.reload();
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('An error occurred while uploading the report.');
        });
    };
}

        // Participant Actions
        function viewParticipant(id) {
            window.location.href = `view-participant.php?id=${id}`;
        }

        // Session Actions
        function editSession(id) {
            window.location.href = `edit-session.php?id=${id}`;
        }

        function deleteSession(id) {
            if(confirm('Are you sure you want to delete this session?')) {
                fetch('includes/delete-session.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: `session_id=${id}`
                })
                .then(response => response.json())
                .then(data => {
                    if(data.success) {
                        location.reload();
                    } else {
                        alert('Error deleting session');
                    }
                });
            }
        }
        function viewTrack(id) {
            window.location.href = `view-track.php?id=${id}`;
        }

        function deleteTrack(id) {
            if(confirm('Are you sure you want to delete this track?')) {
                fetch('includes/delete-track.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: `track_id=${id}`
                })
                .then(response => response.json())
                .then(data => {
                    if(data.success) {
                        location.reload();
                    } else {
                        alert('Error deleting track');
                    }
                });
            }
        }
        function generateQR(participantId) {
    fetch(`generate-qr.php?participant_id=${participantId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert('QR Code generated successfully!');
                location.reload();
            } else {
                alert('Failed to generate QR code');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('An error occurred while generating QR code');
        });
}
    </script>
</body>
</html>