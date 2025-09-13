<?php
session_start();

// Check if user is logged in and is a participant
if (!isset($_SESSION["userid"]) || $_SESSION["usertype"] !== "Participant") {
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
$participantsQuery = "SELECT * FROM participants ORDER BY participant_id DESC LIMIT 5";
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

$registeredSessionsQuery = "
    SELECT s.*, t.title as track_title
    FROM sessions s 
    JOIN tracks t ON s.track_id = t.track_id 
    JOIN session_registrations r ON s.session_id = r.session_id 
    WHERE r.participant_id = ? 
    ORDER BY s.time";

$stmt = mysqli_stmt_init($conn);
mysqli_stmt_prepare($stmt, $registeredSessionsQuery);
mysqli_stmt_bind_param($stmt, "i", $_SESSION["userid"]);
mysqli_stmt_execute($stmt);
$registeredSessionsResult = mysqli_stmt_get_result($stmt);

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
    <title>Participant Dashboard - ConferencePro</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="participant.css">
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
                <div class="menu-item">
                    <i class="fas fa-calendar"></i>
                    <span>My Schedule</span>
                </div>
                <div class="menu-item" >
                    <i class="fas fa-user-friends"></i>
                    <span>Sessions</span>
                </div>
                <div class="menu-item">
                    <i class="fas fa-certificate"></i>
                    <span>Certificates</span>
                </div>
                <div class="menu-item">
                    <i class="fas fa-cog"></i>
                    <span>Settings</span>
                </div>
                <div class="menu-item" onclick="window.location.href='includes/logout.inc.php'">
                    <i class="fas fa-sign-out-alt"></i>
                    <span>Logout</span>
                </div>
            </div>
        </div>

        !-- Main Content -->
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

        <!-- Sessions Tab -->
        <div id="sessions-tab" class="tab-content">
            <h2>Upcoming Sessions</h2><br><br>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Title</th>
                        <th>Track</th>
                        <th>Speaker</th>
                        <th>Time</th>
                        <th>Venue</th>
                        <th>Capacity</th>
                        <th>Session_Register</th>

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
                <td>
                    <button class="register-btn" onclick="regSession(<?php echo $session['session_id']; ?>)">Register</button>
                </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
            </table>
        </div>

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
                        <td>
                            <button class="view-btn" onclick="viewTrack(<?php echo $track['track_id']; ?>, '<?php echo htmlspecialchars($track['title'], ENT_QUOTES); ?>', '<?php echo htmlspecialchars($track['description'], ENT_QUOTES); ?>', '<?php echo htmlspecialchars($track['venue']); ?>', '<?php echo $track['capacity']; ?>', '<?php echo $track['session_count']; ?>')">
                                View Details
                            </button>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>

        <!-- Modified Registered Sessions section -->
        <div id="registered-sessions-tab" class="tab-content">
            <h2>My Registered Sessions</h2><br><br>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Title</th>
                        <th>Track</th>
                        <th>Speaker</th>
                        <th>Time</th>
                        <th>Venue</th>
                        <th>Duration</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($regSession = mysqli_fetch_assoc($registeredSessionsResult)): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($regSession['title']); ?></td>
                        <td><?php echo htmlspecialchars($regSession['track_title']); ?></td>
                        <td><?php echo htmlspecialchars($regSession['speaker']); ?></td>
                        <td><?php echo date('M d, Y H:i', strtotime($regSession['time'])); ?></td>
                        <td><?php echo htmlspecialchars($regSession['venue']); ?></td>
                        <td><?php echo isset($regSession['duration']) && $regSession['duration'] ? htmlspecialchars($regSession['duration']) . ' minutes' : 'N/A'; ?></td>
                        <td>
                            <button class="cancel-btn" onclick="cancelRegistration(<?php echo $regSession['session_id']; ?>)">
                                Cancel Registration
                            </button>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>


<!-- Registration Modal - Fixed HTML structure -->
<div id="registrationModal" class="modal">
    <div class="modal-content">
        <span class="close">&times;</span>
        <h2>Session Registration</h2>
        <form id="registrationForm">
            <input type="hidden" id="session_id" name="session_id">
            <input type="hidden" name="participant_id" value="<?php echo htmlspecialchars($_SESSION["userid"]); ?>">
            
            <div class="form-group">
                <label for="name">Name:</label>
                <input type="text" id="name" name="name" 
                    value="<?php echo htmlspecialchars($userDetails['firstName'] . ' ' . $userDetails['lastName']); ?>" 
                    readonly>
            </div>
            
            <div class="form-group">
                <label for="email">Email:</label>
                <input type="email" id="email" name="email" 
                    value="<?php echo htmlspecialchars($userDetails['email']); ?>" 
                    readonly>
            </div>
            
            <div class="form-group">
                <label for="organization">Organization:</label>
                <input type="text" id="organization" name="organization" 
                    value="<?php echo isset($userDetails['organization']) ? htmlspecialchars($userDetails['organization']) : ''; ?>" 
                    require>
            </div>
            
            <button type="submit" class="register-btn">Confirm Registration</button>
        </form>
    </div>
</div>

<!-- Track Details Modal -->
<div id="trackModal" class="modal">
    <div class="modal-content track-modal">
        <span class="close-track">&times;</span>
        <div class="track-header">
            <h2 id="trackTitle">Track Details</h2>
            <div class="track-badge">
                <i class="fas fa-certificate"></i>
                <span id="trackSessionCount">0 Sessions</span>
            </div>
        </div>
        
        <div class="track-details">
            <div class="detail-row">
                <div class="detail-label">
                    <i class="fas fa-info-circle"></i>
                    Description
                </div>
                <div class="detail-value" id="trackDescription">
                    <!-- Description will be populated here -->
                </div>
            </div>
            
            <div class="detail-row">
                <div class="detail-label">
                    <i class="fas fa-map-marker-alt"></i>
                    Venue
                </div>
                <div class="detail-value" id="trackVenue">
                    <!-- Venue will be populated here -->
                </div>
            </div>
            
            <div class="detail-row">
                <div class="detail-label">
                    <i class="fas fa-users"></i>
                    Capacity
                </div>
                <div class="detail-value" id="trackCapacity">
                    <!-- Capacity will be populated here -->
                </div>
            </div>
            
            <div class="detail-row">
                <div class="detail-label">
                    <i class="fas fa-calendar-alt"></i>
                    Total Sessions
                </div>
                <div class="detail-value" id="trackTotalSessions">
                    <!-- Session count will be populated here -->
                </div>
            </div>
        </div>
        
        <div class="track-actions">
            <button class="btn-secondary" onclick="closeTrackModal()">
                <i class="fas fa-times"></i>
                Close
            </button>
            <button class="btn-primary" onclick="viewTrackSessions()">
                <i class="fas fa-eye"></i>
                View Sessions
            </button>
        </div>
    </div>
</div>
<br><br>

<div class="file-upload-container">
    <div class="file-list">
                <h2>Uploaded Files</h2><br><br>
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
                                   
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table><br><br>
            </div>
        </div>

<script>
let currentTrackId = null;

function regSession(sessionId) {
    document.getElementById('session_id').value = sessionId;
    document.getElementById('registrationModal').style.display = "block";
}

// Registration modal close functions
document.querySelector('.close').onclick = function() {
    document.getElementById('registrationModal').style.display = "none";
}

// Track modal functions
function viewTrack(trackId, title, description, venue, capacity, sessionCount) {
    currentTrackId = trackId;
    
    // Populate modal with track data
    document.getElementById('trackTitle').textContent = title;
    document.getElementById('trackDescription').textContent = description || 'No description available';
    document.getElementById('trackVenue').textContent = venue || 'Not assigned';
    document.getElementById('trackCapacity').textContent = capacity || 'N/A';
    document.getElementById('trackTotalSessions').textContent = sessionCount + (sessionCount == 1 ? ' Session' : ' Sessions');
    document.getElementById('trackSessionCount').textContent = sessionCount + (sessionCount == 1 ? ' Session' : ' Sessions');
    
    // Show modal
    document.getElementById('trackModal').style.display = "block";
}

function closeTrackModal() {
    document.getElementById('trackModal').style.display = "none";
    currentTrackId = null;
}

function viewTrackSessions() {
    if (currentTrackId) {
        // You can implement this to show sessions for this track
        alert('Feature coming soon: View all sessions in this track');
        // Future enhancement: Load sessions for this specific track
    }
}

// Track modal close functions
document.querySelector('.close-track').onclick = function() {
    closeTrackModal();
}

// Close modals when clicking outside
window.onclick = function(event) {
    if (event.target == document.getElementById('registrationModal')) {
        document.getElementById('registrationModal').style.display = "none";
    }
    if (event.target == document.getElementById('trackModal')) {
        closeTrackModal();
    }
}

function cancelRegistration(sessionId) {
        if (confirm('Are you sure you want to cancel this session registration?')) {
            fetch('includes/cancel_registration.inc.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'session_id=' + sessionId
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert(data.message);
                    location.reload();
                } else {
                    alert('Cancellation failed: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('An error occurred while canceling the registration.');
            });
        }
    }


// Updated form submission code
document.getElementById('registrationForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    
    fetch('includes/register_session.inc.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.text())  // Changed from response.json() to response.text()
    .then(text => {
        console.log('Raw response:', text);  // Log the raw response
        try {
            const data = JSON.parse(text);
            if (data.success) {
                alert(data.message);
                document.getElementById('registrationModal').style.display = "none";
                location.reload();
            } else {
                alert('Registration failed: ' + data.message);
            }
        } catch (e) {
            console.error('JSON parsing error:', e);
            alert('Server response error: ' + text);
        }
    })
    .catch(error => {
        console.error('Fetch error:', error);
        alert('An error occurred. Error details: ' + error.message);
    });
});


</script>
</body>
</html>

