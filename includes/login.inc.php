<?php
// includes/login.inc.php

if (isset($_POST["submit"])) {
    
    $email = $_POST["uid"];
    $password = $_POST["pwd"];
    $userType = $_POST["user"];
    
    require_once 'dbh.inc.php';
    
    // Check if user exists and verify password
    $sql = "SELECT * FROM users WHERE email = ? AND user_type = ?";
    $stmt = mysqli_stmt_init($conn);
    if (!mysqli_stmt_prepare($stmt, $sql)) {
        header("location: ../login.html?error=stmtfailed");
        exit();
    }
    
    mysqli_stmt_bind_param($stmt, "ss", $email, $userType);
    mysqli_stmt_execute($stmt);
    
    $resultData = mysqli_stmt_get_result($stmt);
    if ($row = mysqli_fetch_assoc($resultData)) {
        $pwdHashed = $row["password"];
        $checkPwd = password_verify($password, $pwdHashed);
        
        if ($checkPwd === false) {
            header("location: ../login.html?error=wrongpassword");
            exit();
        }
        else if ($checkPwd === true) {
            session_start();
            $_SESSION["userid"] = $row["id"];
            $_SESSION["useremail"] = $row["email"];
            $_SESSION["usertype"] = $row["user_type"];
            
            // Redirect based on user type
            if ($row["user_type"] === "Admin") {
                header("location: ../admin-dashboard.php");
            } else {
                header("location: ../participant-dashboard.php");
            }
            exit();
        }
    }
    else {
        header("location: ../login.html?error=wrongemail");
        exit();
    }
    
    mysqli_stmt_close($stmt);
}
else {
    header("location: ../login.html");
    exit();
}
