-- Create the conference_db database
CREATE DATABASE conference_db;

-- Use the conference_db database
USE conference_db;

-- Create the attendance table
CREATE TABLE attendance (
    attendance_id INT AUTO_INCREMENT PRIMARY KEY,
    participant_id INT,
    session_id INT,
    check_in_time DATETIME,
    FOREIGN KEY (participant_id) REFERENCES participants(participant_id),
    FOREIGN KEY (session_id) REFERENCES sessions(session_id)
);

-- Create the participants table
CREATE TABLE participants (
    participant_id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255),
    email VARCHAR(255) UNIQUE,
    organization VARCHAR(255),
    qr_code VARCHAR(255),
    sessions_registered TEXT
);

-- Create the sessions table
CREATE TABLE sessions (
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
);

-- Create the registrations table
CREATE TABLE registrations (
    registration_id INT AUTO_INCREMENT PRIMARY KEY,
    participant_id INT,
    session_id INT,
    qr_code VARCHAR(255),
    FOREIGN KEY (participant_id) REFERENCES participants(participant_id),
    FOREIGN KEY (session_id) REFERENCES sessions(session_id)
);

-- Create the session_registrations table (used by application code)
CREATE TABLE session_registrations (
    registration_id INT AUTO_INCREMENT PRIMARY KEY,
    participant_id INT,
    session_id INT,
    qr_code VARCHAR(255),
    registration_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (participant_id) REFERENCES participants(participant_id),
    FOREIGN KEY (session_id) REFERENCES sessions(session_id)
);

-- Create the tracks table
CREATE TABLE tracks (
    track_id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255),
    description TEXT,
    capacity INT,
    venue VARCHAR(255)
);

-- Create the files table
CREATE TABLE files (
    file_id INT AUTO_INCREMENT PRIMARY KEY,
    file_name VARCHAR(255),
    original_name VARCHAR(255),
    file_type VARCHAR(100),
    file_size INT,
    file_path VARCHAR(255),
    upload_date DATETIME,
    uploaded_by INT,  -- Assuming this refers to a participant or admin ID
    description TEXT
);

-- Create the uploaded_files table (used by application code)
CREATE TABLE uploaded_files (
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
);

-- Create the users table
CREATE TABLE users (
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
);
