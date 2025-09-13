<?php
session_start();
if (!isset($_SESSION["userid"]) || $_SESSION["usertype"] !== "Admin") {
    header("location: login.html");
    exit();
}
require_once 'includes/dbh.inc.php';

// Fetch tracks for dropdown
$tracksQuery = "SELECT * FROM tracks ORDER BY title";
$tracksResult = mysqli_query($conn, $tracksQuery);
$trackCount = mysqli_num_rows($tracksResult);
?>


<!-- Error/Success Messages -->
<?php if (isset($_SESSION['errors'])): ?>
    <div class="error-container" style="background: #ffebee; color: #c62828; padding: 10px; margin: 10px 0; border-radius: 4px;">
        <?php foreach($_SESSION['errors'] as $error): ?>
            <p style="margin: 5px 0;"><?php echo htmlspecialchars($error); ?></p>
        <?php endforeach; ?>
    </div>
    <?php unset($_SESSION['errors']); ?>
<?php endif; ?>

<?php if (isset($_SESSION['success'])): ?>
    <div class="success-container" style="background: #e8f5e9; color: #2e7d32; padding: 10px; margin: 10px 0; border-radius: 4px;">
        <?php echo htmlspecialchars($_SESSION['success']); ?>
    </div>
    <?php unset($_SESSION['success']); ?>
<?php endif; ?>



<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add/Edit Session - ConferencePro</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="admin.css" rel="stylesheet">
    <style>
        .form-container {
            max-width: 800px;
            margin: 20px auto;
            padding: 20px;
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .form-group {
            margin-bottom: 15px;
        }
        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
        }
        .form-group input, .form-group select, .form-group textarea {
            width: 100%;
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 4px;
        }
        .form-group textarea {
            height: 100px;
            resize: vertical;
        }
        .button-group {
            margin-top: 20px;
        }
        .submit-btn {
            background: #4CAF50;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
        }
        .submit-btn:hover {
            background: #45a049;
        }
    </style>
</head>
<body>
    <div class="form-container">
        <h2>Add New Session</h2>
        <form id="sessionForm" action="includes/process-session.php" method="POST">
            <div class="form-group">
                <label for="title">Session Title</label>
                <input type="text" id="title" name="title" required>
            </div>
            
            <div class="form-group">
                <label for="track">Track</label>
                <?php if ($trackCount == 0): ?>
                    <div style="background: #fff3cd; border: 1px solid #ffeaa7; padding: 10px; border-radius: 4px; margin-bottom: 10px;">
                        <p><strong>No tracks available!</strong> You need to create tracks first before adding sessions.</p>
                        <a href="add-track.php" style="color: #856404; text-decoration: underline;">Click here to add a track</a>
                    </div>
                    <select id="track" name="track_id" required disabled>
                        <option value="">No tracks available - Please add tracks first</option>
                    </select>
                <?php else: ?>
                    <select id="track" name="track_id" required>
                        <option value="">Select a track</option>
                        <?php while($track = mysqli_fetch_assoc($tracksResult)): ?>
                            <option value="<?php echo $track['track_id']; ?>">
                                <?php echo htmlspecialchars($track['title']); ?> 
                                (Capacity: <?php echo $track['capacity']; ?> - <?php echo htmlspecialchars($track['venue']); ?>)
                            </option>
                        <?php endwhile; ?>
                    </select>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label for="speaker">Speaker Name</label>
                <input type="text" id="speaker" name="speaker" required>
            </div>

            

            <div class="form-group">
                <label for="date">Date</label>
                <input type="date" id="date" name="date" required>
            </div>

            <div class="form-group">
                <label for="time">Time</label>
                <input type="time" id="time" name="time" required>
            </div>

            <div class="form-group">
                <label for="duration">Duration (minutes)</label>
                <input type="number" id="duration" name="duration" min="15" step="15" required>
            </div>

            <div class="form-group">
                <label for="venue">Venue</label>
                <input type="text" id="venue" name="venue" required>
            </div>

            <div class="form-group">
                <label for="capacity">Maximum Capacity</label>
                <input type="number" id="capacity" name="capacity" min="1" required>
            </div>

            <div class="form-group">
                <label for="registered_count">Session registered_count</label>
                <input  id="registered_count" name="registered_count" required></input >
            </div>

            <div class="button-group">
                <?php if ($trackCount == 0): ?>
                    <button type="button" class="submit-btn" style="background: #ccc; cursor: not-allowed;" disabled>
                        Add Tracks First
                    </button>
                    <a href="add-track.php" class="submit-btn" style="background: #007bff; text-decoration: none; display: inline-block;">
                        Add Track
                    </a>
                <?php else: ?>
                    <button type="submit" class="submit-btn">Add Session</button>
                <?php endif; ?>
                <button type="button" onclick="window.location.href='admin-dashboard.php'" class="submit-btn" style="background: #666;">Cancel</button>
            </div>
        </form>
    </div>

    <script>
        // Add form validation
        document.getElementById('sessionForm').addEventListener('submit', function(event) {
            const date = new Date(document.getElementById('date').value);
            if (date < new Date()) {
                alert('Please select a future date');
                event.preventDefault();
            }
        });
    </script>
</body>
</html>
<?php if (isset($_GET['error'])): ?>
    <div style="color: red; margin-bottom: 10px;">
        Error saving session. Please try again.
    </div>
<?php endif; ?>