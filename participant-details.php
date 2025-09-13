<?php
// participant-details.php
session_start();
require_once 'includes/dbh.inc.php';

if (!isset($_GET['id'])) {
    header("Location: index.php");
    exit();
}

$participantId = $_GET['id'];

// Get participant details
$sql = "SELECT p.*, 
        GROUP_CONCAT(DISTINCT s.title) as registered_sessions,
        COUNT(DISTINCT a.attendance_id) as total_attendances
        FROM participants p 
        LEFT JOIN session_registrations sr ON p.participant_id = sr.participant_id
        LEFT JOIN sessions s ON sr.session_id = s.session_id
        LEFT JOIN attendance a ON p.participant_id = a.participant_id
        WHERE p.participant_id = ?
        GROUP BY p.participant_id";

$stmt = mysqli_stmt_init($conn);

if (!mysqli_stmt_prepare($stmt, $sql)) {
    die("SQL error");
}

mysqli_stmt_bind_param($stmt, "i", $participantId);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$participant = mysqli_fetch_assoc($result);

if (!$participant) {
    die("Participant not found");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Participant Details</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="admin.css" rel="stylesheet">
    <style>
        .participant-card {
            background: white;
            border-radius: 8px;
            padding: 20px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            max-width: 600px;
            margin: 20px auto;
        }
        .participant-header {
            display: flex;
            align-items: center;
            margin-bottom: 20px;
        }
        .participant-info {
            flex-grow: 1;
        }
        .qr-code {
            width: 150px;
            height: 150px;
            margin-left: 20px;
        }
        .info-section {
            margin-bottom: 15px;
        }
        .info-label {
            font-weight: bold;
            color: #666;
        }
        .sessions-list {
            margin-top: 10px;
            padding-left: 20px;
        }
    </style>
</head>
<body>
    <div class="participant-card">
        <div class="participant-header">
            <div class="participant-info">
                <h1><?php echo htmlspecialchars($participant['name']); ?></h1>
                <p class="info-label">Participant ID: <?php echo $participant['participant_id']; ?></p>
            </div>
            <?php if ($participant['qr_code']): ?>
                <img src="<?php echo htmlspecialchars($participant['qr_code']); ?>" class="qr-code" alt="Participant QR Code">
            <?php endif; ?>
        </div>

        <div class="info-section">
            <p><span class="info-label">Email:</span> <?php echo htmlspecialchars($participant['email']); ?></p>
            <p><span class="info-label">Organization:</span> <?php echo htmlspecialchars($participant['organization']); ?></p>
            <p><span class="info-label">Total Attendances:</span> <?php echo $participant['total_attendances']; ?></p>
        </div>

        <div class="info-section">
            <h2>Registered Sessions</h2>
            <?php if ($participant['registered_sessions']): ?>
                <ul class="sessions-list">
                    <?php foreach(explode(',', $participant['registered_sessions']) as $session): ?>
                        <li><?php echo htmlspecialchars($session); ?></li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <p>No sessions registered</p>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>