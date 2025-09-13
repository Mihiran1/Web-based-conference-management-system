<?php
session_start();
if (!isset($_SESSION["userid"]) || $_SESSION["usertype"] !== "Admin") {
    header("location: login.html");
    exit();
}
require_once 'includes/dbh.inc.php';

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Participant</title>
    <style>
        /* General Styling */
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 0;
            background-color: #f4f4f9;
        }

        h2 {
            text-align: center;
            margin-top: 20px;
            color: #333;
        }

        /* Form Container */
        form {
            max-width: 500px;
            margin: 20px auto;
            background: #ffffff;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
        }

        /* Labels and Inputs */
        label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
            color: #555;
        }

        input, select {
            width: 100%;
            padding: 10px;
            margin-bottom: 15px;
            border: 1px solid #ddd;
            border-radius: 5px;
            box-sizing: border-box;
        }

        /* Error and Success Messages */
        ul {
            list-style-type: none;
            padding: 0;
            color: red;
        }

        p {
            color: green;
            text-align: center;
        }

        /* Submit Button */
        button {
            display: inline-block;
            background-color: #4CAF50;
            color: white;
            border: none;
            padding: 10px 20px;
            font-size: 16px;
            border-radius: 5px;
            cursor: pointer;
        }

        button:hover {
            background-color: #45a049;
        }

        /* Responsive Design */
        @media (max-width: 600px) {
            form {
                padding: 15px;
            }
        }
    </style>
</head>
<body>
    <h2>Add New Participant</h2>
    <?php
    if (isset($_SESSION['errors'])) {
        echo "<ul>";
        foreach ($_SESSION['errors'] as $error) {
            echo "<li style='color: red;'>$error</li>";
        }
        echo "</ul>";
        unset($_SESSION['errors']);
    }
    if (isset($_SESSION['success'])) {
        echo "<p style='color: green;'>" . $_SESSION['success'] . "</p>";
        unset($_SESSION['success']);
    }
    ?>
    <form action="includes/process-participant.php" method="POST">
        <label for="name">Full Name:</label>
        <input type="text" id="name" name="name" required>
        <br>
        <label for="email">Email:</label>
        <input type="email" id="email" name="email" required>
        <br>
        <label for="organization">Organization:</label>
        <input type="text" id="organization" name="organization" required>
        <br>
        <label for="sessions">Select Sessions:</label>
        <select id="sessions" name="sessions[]" multiple required>
            <?php
            $sessionQuery = "SELECT session_id, title FROM sessions";
            $sessionResult = mysqli_query($conn, $sessionQuery);
            while ($session = mysqli_fetch_assoc($sessionResult)) {
                echo "<option value='" . $session['session_id'] . "'>" . htmlspecialchars($session['title']) . "</option>";
            }
            ?>
        </select>
        <br><br>
        <button type="submit">Add Participant</button>
        <button type="submit" onclick="window.location.href='admin-dashboard.php'" class="submit-btn" style="background: #666;">Cancel</button>
    </form>
</body>
</html>
