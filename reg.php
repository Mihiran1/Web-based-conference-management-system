<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registration</title>
    <link rel="stylesheet" href="regstyles.css">
</head>
<body>
    <div class="registration-container">
        <h1>Conference Registration</h1><br>
        <form action="includes/sign-up.inc.php" id="registrationForm">
            <!-- Grid Layout -->
            <div class="form-grid">
                <div class="form-group">
                    <label for="firstName">First Name</label>
                    <input type="text" id="firstName" name="firstName" placeholder="Enter your first name" required>
                    <span id="firstNameError" class="error-message"></span>
                </div>
                <div class="form-group">
                    <label for="lastName">Last Name</label>
                    <input type="text" id="lastName" name="lastName" placeholder="Enter your last name" required>
                    <span id="lastNameError" class="error-message"></span>
                </div>
                <div class="form-group">
                    <label for="email">Email Address</label>
                    <input type="email" id="email" name="email" placeholder="Enter your email" required>
                    <span id="emailError" class="error-message"></span>
                </div>
                <div class="form-group">
                    <label for="contact">Contact Number</label>
                    <input type="tel" id="contact" name="contact" placeholder="Enter your contact number" required>
                    <span id="contactError" class="error-message"></span>
                </div>
                <div class="form-group">
                    <label for="NIC">NIC</label>
                    <input type="text" id="NIC" name="NIC" placeholder="Enter your NIC number" required>
                    <span id="NICError" class="error-message"></span>
                </div>
                <div class="form-group">
                    <label for="country">Country</label>
                    <input type="text" id="country" name="country" placeholder="Enter your country" required>
                    <span id="countryError" class="error-message"></span>
                </div>
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" placeholder="Enter password" required>
                    <span id="passwordError" class="error-message"></span>
                </div>
                <div class="form-group">
                    <label for="confirmPassword">Confirm Password</label>
                    <input type="password" id="confirmPassword" name="confirmPassword" placeholder="Confirm password" required>
                    <span id="confirmPasswordError" class="error-message"></span>
                </div>
                <div class="form-group">
                    <label>Gender</label>
                    <div class="gender-options">
                        <input type="radio" id="female" name="genderF" value="Female" required>
                        <label for="female">Female</label>
                        <input type="radio" id="male" name="genderM" value="Male">
                        <label for="male">Male</label>
                    </div>
                    <span id="genderError" class="error-message"></span> 
                </div>
            </div>
            <button name="submit" type="submit" class="btn">Register</button>
        </form>
        <a href="login.html" class="btn0">Already have an account?</a>
        </div>
        <script src="regValidation.js"></script>
</body>
</html>