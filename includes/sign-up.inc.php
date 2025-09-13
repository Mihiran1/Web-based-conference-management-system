<?php
// includes/sign-up.inc.php

if (isset($_POST["submit"])) {
    
    // Get form data
    $firstName = $_POST["firstName"];
    $lastName = $_POST["lastName"];
    $email = $_POST["email"];
    $contact = $_POST["contact"];
    $nic = $_POST["NIC"];
    $country = $_POST["country"];
    $password = $_POST["password"];
    $confirmPassword = $_POST["confirmPassword"];
    $gender = $_POST["gender"];
    $userType = $_POST["user"];
    
    // Include necessary files
    require_once 'dbh.inc.php';
    require_once 'functions.inc.php';
    
    // Error handling
    if (emptyInputSignup($firstName, $lastName, $email, $contact, $nic, $country, $password, $confirmPassword, $gender, $userType)) {
        header("Location: ../registration.html?error=emptyinput");
        exit();
    }
    
    if (invalidEmail($email)) {
        header("Location: ../registration.html?error=invalidemail");
        exit();
    }
    
    if (pwdMatch($password, $confirmPassword)) {
        header("Location: ../registration.html?error=passwordsdontmatch");
        exit();
    }
    
    if (uidExists($conn, $email)) {
        header("Location: ../registration.html?error=emailtaken");
        exit();
    }
    
    // Create user if all validations pass
    createUser($conn, $firstName, $lastName, $email, $contact, $nic, $country, $password, $gender, $userType);
    
} else {
    header("Location: ../registration.html");
    exit();
}