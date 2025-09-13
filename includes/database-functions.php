<?php
// includes/database-functions.php
require_once 'dbh.inc.php';

class DatabaseFunctions {
    private $conn;

    public function __construct($conn) {
        $this->conn = $conn;
    }

    // Participant Functions
    public function getParticipant($id) {
        $sql = "SELECT * FROM participants WHERE participant_id = ?";
        $stmt = mysqli_stmt_init($this->conn);
        if (!mysqli_stmt_prepare($stmt, $sql)) {
            return ['error' => 'SQL preparation failed'];
        }
        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        return mysqli_fetch_assoc($result);
    }

    public function updateParticipant($id, $data) {
        $sql = "UPDATE participants SET 
                name = ?, 
                email = ?, 
                organization = ?,
                qr_code = ?,
                session_registered = ? 
                WHERE participant_id = ?";
                
        $stmt = mysqli_stmt_init($this->conn);
        if (!mysqli_stmt_prepare($stmt, $sql)) {
            return ['success' => false, 'error' => 'SQL preparation failed'];
        }
        
        mysqli_stmt_bind_param($stmt, "sssssi", 
            $data['name'],
            $data['email'],
            $data['organization'],
            $data['qr_code'],
            $data['session_registered'],
            $id
        );
        
        if (mysqli_stmt_execute($stmt)) {
            return ['success' => true];
        }
        return ['success' => false, 'error' => mysqli_stmt_error($stmt)];
    }

    public function deleteParticipant($id) {
        $sql = "DELETE FROM participants WHERE participant_id = ?";
        $stmt = mysqli_stmt_init($this->conn);
        if (!mysqli_stmt_prepare($stmt, $sql)) {
            return ['success' => false, 'error' => 'SQL preparation failed'];
        }
        mysqli_stmt_bind_param($stmt, "i", $id);
        return ['success' => mysqli_stmt_execute($stmt)];
    }

    // Session Functions
    public function getSession($id) {
        $sql = "SELECT s.*, t.title as track_title 
                FROM sessions s 
                JOIN tracks t ON s.track_id = t.track_id 
                WHERE s.session_id = ?";
        $stmt = mysqli_stmt_init($this->conn);
        if (!mysqli_stmt_prepare($stmt, $sql)) {
            return ['error' => 'SQL preparation failed'];
        }
        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        return mysqli_fetch_assoc($result);
    }

    public function updateSession($id, $data) {
        $sql = "UPDATE sessions SET 
                track_id = ?,
                title = ?,
                speaker = ?,
                time = ?,
                venue = ?,
                capacity = ?
                WHERE session_id = ?";
                
        $stmt = mysqli_stmt_init($this->conn);
        if (!mysqli_stmt_prepare($stmt, $sql)) {
            return ['success' => false, 'error' => 'SQL preparation failed'];
        }
        
        mysqli_stmt_bind_param($stmt, "issssis", 
            $data['track_id'],
            $data['title'],
            $data['speaker'],
            $data['time'],
            $data['venue'],
            $data['capacity'],
            $id
        );
        
        if (mysqli_stmt_execute($stmt)) {
            return ['success' => true];
        }
        return ['success' => false, 'error' => mysqli_stmt_error($stmt)];
    }

    public function deleteSession($id) {
        // First check if there are any participants registered for this session
        $sql = "SELECT COUNT(*) as count FROM participants WHERE session_registered LIKE ?";
        $stmt = mysqli_stmt_init($this->conn);
        if (!mysqli_stmt_prepare($stmt, $sql)) {
            return ['success' => false, 'error' => 'SQL preparation failed'];
        }
        
        $sessionPattern = "%$id%";
        mysqli_stmt_bind_param($stmt, "s", $sessionPattern);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $row = mysqli_fetch_assoc($result);
        
        if ($row['count'] > 0) {
            return ['success' => false, 'error' => 'Cannot delete session with registered participants'];
        }
        
        // If no participants are registered, proceed with deletion
        $sql = "DELETE FROM sessions WHERE session_id = ?";
        $stmt = mysqli_stmt_init($this->conn);
        if (!mysqli_stmt_prepare($stmt, $sql)) {
            return ['success' => false, 'error' => 'SQL preparation failed'];
        }
        mysqli_stmt_bind_param($stmt, "i", $id);
        return ['success' => mysqli_stmt_execute($stmt)];
    }
}