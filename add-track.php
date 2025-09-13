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
    <title>Add Track - ConferencePro</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="admin.css" rel="stylesheet">
    <style>
        .form-container {
    max-width: 800px;
    margin: 40px auto;
    padding: 30px;
    background: #fff;
    border-radius: 10px;
    box-shadow: 0 0 20px rgba(0, 0, 0, 0.1);
}

.form-container h2 {
    margin-bottom: 30px;
    color: #333;
    font-size: 24px;
    text-align: center;
}

.form-group {
    margin-bottom: 20px;
}

.form-group label {
    display: block;
    margin-bottom: 8px;
    color: #555;
    font-weight: 500;
}

.form-group input,
.form-group textarea {
    width: 100%;
    padding: 12px;
    border: 1px solid #ddd;
    border-radius: 5px;
    font-size: 16px;
    transition: border-color 0.3s;
}

.form-group textarea {
    height: 150px;
    resize: vertical;
}

.form-group input:focus,
.form-group textarea:focus {
    outline: none;
    border-color: #4a90e2;
}

.action-button {
    padding: 12px 24px;
    border: none;
    border-radius: 5px;
    font-size: 16px;
    cursor: pointer;
    transition: background-color 0.3s;
    margin-right: 10px;
}

.action-button.success {
    background-color: #28a745;
    color: white;
}

.action-button.success:hover {
    background-color: #218838;
}

.action-button:not(.success) {
    background-color: #6c757d;
    color: white;
}

.action-button:not(.success):hover {
    background-color: #5a6268;
}

@media (max-width: 768px) {
    .form-container {
        margin: 20px;
        padding: 20px;
    }
}
    </style>
</head>
<body>
    <div class="form-container">
        <h2>Add New Track</h2>
        <form action="includes/add-track.inc.php" method="POST">
            <div class="form-group">
                <label for="title">Track Title</label>
                <input type="text" id="title" name="title" required>
            </div>
            <div class="form-group">
                <label for="description">Description</label>
                <textarea id="description" name="description" required></textarea>
            </div>
            <div class="form-group">
                <label for="capacity">Capacity</label>
                <input type="number" id="capacity" name="capacity" required>
            </div>
            <div class="form-group">
                <label for="venue">Venue</label>
                <input type="text" id="venue" name="venue" required>
            </div>
            <button type="submit" name="submit" class="action-button success">Add Track</button>
            <button type="button" class="action-button" onclick="window.location.href='admin-dashboard.php'">Cancel</button>
        </form>
    </div>
</body>
</html>