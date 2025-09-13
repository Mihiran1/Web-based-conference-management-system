<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="loginstyles.css">
    <title>Login</title>
</head>
<body>
    <div class="container">
        <div class="description">
            <h1>Welcome to ConferencePro</h1>
            <p>
                Manage your conferences and events effortlessly with our intuitive platform. Keep track of schedules, speakers, and attendees all in one place.
            </p><br>
            <h3>Key Features</h3><br>
            <div class="feature">
                <p> Simplify attendee onboarding with an easy-to-use, secure registration process.</p>
                <p>Enable participants to access real-time conference schedules and updates.</p>
                <p>Streamline session planning and attendee participation for various conference tracks.</p>
                <p>Facilitate quick and seamless in-session attendance registration.</p>
            </div>
            <br>
            <a href="index.html" class="btn">Back to Home</a>
        </div>
        <div class="login-container"> 
            <h1>Login</h1>
            <form action="includes/login.inc.php" method="post" id="loginForm"> <!-- Form starts here -->
                <div class="gender-options">
                    <input type="radio" id="Admin" name="user" value="Admin">
                    <label for="Admin">Admin</label>
                    
                    <input type="radio" id="Participant" name="user" value="Participant">
                    <label for="Participant">Participant</label>
                </div>
                <div id="error-message" class="error"></div>
                <div class="form-group">
                    <label for="email">Email Address</label>
                    <input type="email" id="email" name="uid" placeholder="Enter your email" required>
                </div>
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="pwd" placeholder="Enter your password" required>
                </div>
                <button type="submit" name="submit" class="btn">Login</button>
            </form> <!-- Form ends here -->
            <div class="login-footer">
                <p>Forgot your password? <a href="#">Click here</a></p>
                <p>Don't have an account? <a href="#">Sign up</a></p>
            </div>
        </div>
    <script src="loginValidation.js"></script>
</body>
</html>