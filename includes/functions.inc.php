<?php
// includes/functions.inc.php

function emptyInputSignup($firstName, $lastName, $email, $contact, $nic, $country, $pwd, $pwdConfirm, $gender, $userType) {
    return empty($firstName) || empty($lastName) || empty($email) || empty($contact) ||
           empty($nic) || empty($country) || empty($pwd) || empty($pwdConfirm) || empty($gender) || empty($userType);
}

function invalidEmail($email) {
    return !filter_var($email, FILTER_VALIDATE_EMAIL);
}

function pwdMatch($pwd, $pwdConfirm) {
    return $pwd !== $pwdConfirm;
}

function uidExists($conn, $email) {
    $sql = "SELECT * FROM users WHERE email = ?;";
    $stmt = mysqli_stmt_init($conn);
    if (!mysqli_stmt_prepare($stmt, $sql)) {
        header("Location: ../registration.html?error=stmtfailed");
        exit();
    }
    
    mysqli_stmt_bind_param($stmt, "s", $email);
    mysqli_stmt_execute($stmt);
    
    $resultData = mysqli_stmt_get_result($stmt);
    if ($row = mysqli_fetch_assoc($resultData)) {
        mysqli_stmt_close($stmt);
        return $row;
    }
    
    mysqli_stmt_close($stmt);
    return false;
}

function createUser($conn, $firstName, $lastName, $email, $contact, $nic, $country, $pwd, $gender, $userType) {
    $sql = "INSERT INTO users (firstName, lastName, email, contact, NIC, country, password, gender, user_type) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?);";
    $stmt = mysqli_stmt_init($conn);
    if (!mysqli_stmt_prepare($stmt, $sql)) {
        header("Location: ../registration.html?error=stmtfailed");
        exit();
    }
    
    $hashedPwd = password_hash($pwd, PASSWORD_DEFAULT);
    
    mysqli_stmt_bind_param($stmt, "sssssssss", $firstName, $lastName, $email, $contact, $nic, $country, $hashedPwd, $gender, $userType);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    
    header("Location: ../login.html?error=none");
    exit();
}