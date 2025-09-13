<?php
// Database connection settings
$servername = "localhost";
$username = "root";  // default in XAMPP
$password = "";      // default in XAMPP (no password)

// Create connection
$conn = new mysqli($servername, $username, $password);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Create database
$sql = "CREATE DATABASE IF NOT EXISTS conference_db";
if ($conn->query($sql) === TRUE) {
    echo "Database 'conference_db' created successfully.<br>";
} else {
    die("Error creating database: " . $conn->error);
}

// Select the database
$conn->select_db("conference_db");

// Create tables
$tables = [

    // Tracks table
    "CREATE TABLE IF NOT EXISTS tracks (
        track_id INT AUTO_INCREMENT PRIMARY KEY,
        title VARCHAR(255),
        description TEXT,
        capacity INT,
        venue VARCHAR(255)
    )",

    // Participants table
    "CREATE TABLE IF NOT EXISTS participants (
        participant_id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(255),
        email VARCHAR(255) UNIQUE,
        organization VARCHAR(255),
        qr_code VARCHAR(255),
        sessions_registered TEXT
    )",

    // Sessions table
    "CREATE TABLE IF NOT EXISTS sessions (
        session_id INT AUTO_INCREMENT PRIMARY KEY,
        track_id INT,
        title VARCHAR(255),
        speaker VARCHAR(255),
        time DATETIME,
        venue VARCHAR(255),
        capacity INT,
        registered_count INT DEFAULT 0,
        duration INT,
        FOREIGN KEY (track_id) REFERENCES tracks(track_id)
    )",

    // Attendance table
    "CREATE TABLE IF NOT EXISTS attendance (
        attendance_id INT AUTO_INCREMENT PRIMARY KEY,
        participant_id INT,
        session_id INT,
        check_in_time DATETIME,
        FOREIGN KEY (participant_id) REFERENCES participants(participant_id),
        FOREIGN KEY (session_id) REFERENCES sessions(session_id)
    )",

    // Registrations table
    "CREATE TABLE IF NOT EXISTS registrations (
        registration_id INT AUTO_INCREMENT PRIMARY KEY,
        participant_id INT,
        session_id INT,
        qr_code VARCHAR(255),
        FOREIGN KEY (participant_id) REFERENCES participants(participant_id),
        FOREIGN KEY (session_id) REFERENCES sessions(session_id)
    )",

    // Session registrations table (used by application code)
    "CREATE TABLE IF NOT EXISTS session_registrations (
        registration_id INT AUTO_INCREMENT PRIMARY KEY,
        participant_id INT,
        session_id INT,
        qr_code VARCHAR(255),
        registration_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (participant_id) REFERENCES participants(participant_id),
        FOREIGN KEY (session_id) REFERENCES sessions(session_id)
    )",

    // Files table
    "CREATE TABLE IF NOT EXISTS files (
        file_id INT AUTO_INCREMENT PRIMARY KEY,
        file_name VARCHAR(255),
        original_name VARCHAR(255),
        file_type VARCHAR(100),
        file_size INT,
        file_path VARCHAR(255),
        upload_date DATETIME,
        uploaded_by INT,
        description TEXT
    )",

    // Uploaded files table (used by application code)
    "CREATE TABLE IF NOT EXISTS uploaded_files (
        file_id INT AUTO_INCREMENT PRIMARY KEY,
        file_name VARCHAR(255),
        original_name VARCHAR(255),
        file_type VARCHAR(100),
        file_size INT,
        file_path VARCHAR(255),
        upload_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        uploaded_by INT,
        description TEXT,
        FOREIGN KEY (uploaded_by) REFERENCES users(id)
    )",

    // Users table
    "CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        firstName VARCHAR(255),
        lastName VARCHAR(255),
        email VARCHAR(255) UNIQUE,
        contact VARCHAR(20),
        NIC VARCHAR(20),
        country VARCHAR(100),
        password VARCHAR(255),
        gender VARCHAR(10),
        user_type VARCHAR(50),
        created_at DATETIME
    )"
];

foreach ($tables as $query) {
    if ($conn->query($query) === TRUE) {
        echo "Table created successfully.<br>";
    } else {
        echo "Error creating table: " . $conn->error . "<br>";
    }
}

$conn->close();
?>
