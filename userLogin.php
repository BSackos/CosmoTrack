<?php
/*
Brockton Sackos
Professor Cirillo
CIS 4498
12/13/2026
*/

session_start();
// Directly point to the db.php file within the project folder
require_once __DIR__ . '/includes/db.php';

$error = '';
// Checks that the user submits the form when fetching form data
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Obtains user entered data and trims any whitespace if necessary
    $username = trim($_POST['username']);
    $password = $_POST['user_password'];

    // Makes sure none of the fields are empty
    if (!empty($username) && !empty($password)) {
        // Check username data from users table
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
        $stmt->execute([$username]);
        $user = $stmt->fetch(\PDO::FETCH_ASSOC);

        // Check against password saved in users table
        if ($user && password_verify($password, $user['user_password'])) {
            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['username'] = $user['username'];
            
            // Redirect to the dashboard page and exit login page
            header("Location: dashboard.php");
            exit;
        } 
        // Return error messages
        else {
            $error = "Invalid username or password.";
        }
    } else {
        $error = "Please fill in all fields.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CosmoTrack | Login</title>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            margin: 40px;
            color: #1f2328;
            min-height: 100vh;
            background:
                linear-gradient(rgba(8, 13, 24, 0.65), rgba(8, 13, 24, 0.75)),
                url('Assets/Backgrounds/Dashboard_Background.jpg') center / cover no-repeat fixed;
        }

        .auth-card {
            max-width: 420px;
            margin: 48px auto;
            background: rgba(255, 255, 255, 0.94);
            backdrop-filter: blur(6px);
            border: 1px solid rgba(255, 255, 255, 0.35);
            border-radius: 10px;
            padding: 28px;
            box-shadow: 0 12px 32px rgba(0, 0, 0, 0.35);
        }

        .auth-card h2 {
            margin: 0 0 6px;
            color: #1a1a2e;
        }

        .auth-subtitle {
            margin: 0 0 20px;
            color: #586069;
            font-size: 14px;
        }

        .form-group {
            margin-bottom: 16px;
        }

        label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            color: #24292e;
            margin-bottom: 6px;
        }

        input[type="text"],
        input[type="password"] {
            width: 100%;
            box-sizing: border-box;
            padding: 10px 12px;
            font-size: 14px;
            border-radius: 6px;
            border: 1px solid #d0d7de;
            background: #ffffff;
            color: #1f2328;
        }

        input[type="text"]:focus,
        input[type="password"]:focus {
            outline: none;
            border-color: #0366d6;
            box-shadow: 0 0 0 3px rgba(3, 102, 214, 0.15);
        }

        button {
            width: 100%;
            padding: 10px 16px;
            font-size: 14px;
            border-radius: 6px;
            border: none;
            background: #0366d6;
            color: #ffffff;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.15s ease;
        }

        button:hover {
            background: #0056b3;
        }

        .error-msg {
            color: #cf222e;
            background: #ffebe9;
            border: 1px solid rgba(207, 34, 46, 0.3);
            padding: 10px 12px;
            border-radius: 6px;
            font-size: 13px;
            margin-bottom: 16px;
        }

        .auth-footer {
            margin-top: 18px;
            font-size: 13px;
            color: #586069;
            text-align: center;
        }

        .auth-footer a {
            color: #0366d6;
            text-decoration: none;
            font-weight: 500;
        }

        .auth-footer a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="auth-card">
        <h2>Log In to CosmoTrack</h2>
        <p class="auth-subtitle">Sign in to access live space object trackers and launch schedules.</p>

        <?php if (!empty($error)): ?>
            <p class="error-msg"><?= htmlspecialchars($error) ?></p>
        <?php endif; ?>

        <form action="userLogin.php" method="POST">
            <div class="form-group">
                <label for="username">Username</label>
                <input id="username" type="text" name="username" required>
            </div>

            <div class="form-group">
                <label for="user_password">Password</label>
                <input id="user_password" type="password" name="user_password" required>
            </div>

            <button type="submit">Log In</button>
        </form>
        <!-- Includes hyperlink to registration page -->
        <p class="auth-footer">Need an account? <a href="userRegistration.php">Register here</a></p>
    </div>
</body>
</html>
<!--
Although this code is primarily my own work, I did use a few sources to help 
guide me through certain functions that I was less familiar with. Below 
are the resources I used.

CelesTrak. (n.d.). A new way to obtain GP data (aka TLEs). CelesTrak. https://celestrak.org/NORAD/documentation/gp-data-formats.php
GeeksforGeeks. (n.d.). PHP preg_replace() function. GeeksforGeeks. https://www.geeksforgeeks.org/php/php-preg_replace-function/
Home and Learn. (n.d.). Check if a user is logged in, logout. Home and Learn. https://www.homeandlearn.co.uk/php/php14p5.html
MDN Web Docs. (n.d.). URLSearchParams. Mozilla. https://developer.mozilla.org/en-US/docs/Web/API/URLSearchParams
NASA Jet Propulsion Laboratory. (n.d.). Horizons API documentation. Solar System Dynamics. https://ssd-api.jpl.nasa.gov/doc/horizons.html
PHP Group. (n.d.). Basic curl examples. PHP Manual. https://www.php.net/manual/en/curl.examples-basic.php
PHP Group. (n.d.). Connections and connection management. PHP Manual. https://www.php.net/manual/en/pdo.connections.php
PHP Group. (n.d.). cURL. PHP Manual. https://www.php.net/manual/en/book.curl.php
PHP Group. (n.d.). htmlspecialchars. PHP Manual. https://www.php.net/manual/en/function.htmlspecialchars.php
PHP Group. (n.d.). http_build_query. PHP Manual. https://www.php.net/manual/en/function.http-build-query.php
PHP Group. (n.d.). password_hash. PHP Manual. https://www.php.net/manual/en/function.password-hash.php
PHP Group. (n.d.). preg_replace. PHP Manual. https://www.php.net/manual/en/function.preg-replace.php
PHP Group. (n.d.). Prepared statements and stored procedures. PHP Manual. https://www.php.net/manual/en/pdo.prepared-statements.php
Stack Overflow. (n.d.). How to pass user input to an API endpoint using PHP cURL [Online forum post]. Stack Overflow. https://stackoverflow.com/questions/73599637/how-to-pass-user-input-to-an-api-endpoint-using-php-curl
W3Schools. (n.d.). JavaScript HTML DOM elements. W3Schools. https://www.w3schools.com/js/js_htmldom_elements.asp
W3Schools. (n.d.). PHP MySQL prepared statements. W3Schools. https://www.w3schools.com/php/php_mysql_prepared_statements.asp
W3Schools. (n.d.). W3.CSS cards. W3Schools. https://www.w3schools.com/w3css/w3css_cards.asp


-->