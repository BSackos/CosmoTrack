<?php
/*
Brockton Sackos
Professor Cirillo
CIS 4498
12/13/2026
*/
session_start();

// Redirect user to login page if not logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: userLogin.php");
    exit;
}

// ----------- API URL -----------
$apiUrl = "https://ll.thespacedevs.com/2.2.0/launch/upcoming/?limit=5";

// Initialize cURL session
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $apiUrl);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
// Bypass XAMPP restrictions
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
// Compliance with API request
curl_setopt($ch, CURLOPT_USERAGENT, 'CosmoTrackApp/1.0');

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

// json decode
$launchData = json_decode($response, true);
$launches = $launchData['results'] ?? [];

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>CosmoTrack | Upcoming Rocket Launches</title>
    <style>
        body { 
            /*font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; margin: 40px; background: #f9f9fb; color: #333; */
        font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            margin: 40px;
            color: #1f2328;
            min-height: 100vh;
            background:
                linear-gradient(rgba(18, 14, 12, 0.62), rgba(18, 14, 12, 0.72)),
                url('assets/backgrounds/LaunchLib_Background.jpeg') center / cover no-repeat fixed;
        }
        .telemetry-card { background: #ffffff; border: 1px solid #e1e4e8; border-radius: 8px; padding: 24px; max-width: 950px; box-shadow: 0 4px 6px rgba(0,0,0,0.02); margin-bottom: 30px; }
        h2 { margin-top: 0; color: #1a1a2e; }
        .meta { font-size: 14px; color: #586069; margin-bottom: 20px; }
        table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        th, td { border: 1px solid #e1e4e8; padding: 12px 14px; text-align: left; font-size: 14px; }
        th { background: #f4f4f6; color: #24292e; }
        tr:hover { background: #f8f9fa; }
        .nav-back { display: inline-block; text-decoration: none; color: #0366d6; font-weight: 500; margin-top: 15px; }
        .nav-back:hover { text-decoration: underline; }
    </style>
</head>
<body>

<div class="telemetry-card">
    <!-- Design the main telemetry card -->
    <h2>Upcoming Rocket Launches (Launch Library 2)</h2>
    <div class="meta">
        <strong>Data Source:</strong> The Space Devs LL2 API <br>
        <strong>HTTP Status:</strong> <?= htmlspecialchars($httpCode) ?> | <strong>Total Tracked Upcoming:</strong> <?= htmlspecialchars($launchData['count'] ?? 'N/A') ?>
    </div>
    <!-- Display the returned results -->
    <?php if ($httpCode === 200 && !empty($launches)): ?>
        <table>
            <tr>
                <th>Mission Name</th>
                <th>Rocket / Config</th>
                <th>Launch Provider</th>
                <th>Target Date (UTC)</th>
                <th>Launch Location</th>
            </tr>
            <?php foreach ($launches as $launch): ?>
                <tr>
                    <td><strong><?= htmlspecialchars($launch['name'] ?? 'Unknown Mission') ?></strong></td>
                    <td><?= htmlspecialchars($launch['rocket']['configuration']['name'] ?? 'N/A') ?></td>
                    <td><?= htmlspecialchars($launch['launch_service_provider']['name'] ?? 'N/A') ?></td>
                    <td><?= htmlspecialchars($launch['net'] ?? 'TBD') ?></td>
                    <td><?= htmlspecialchars($launch['pad']['location']['name'] ?? 'N/A') ?></td>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php else: ?>
        <p style="color: #d73a49;">Unable to retrieve launch schedules from the API at this moment. Please verify your connection.</p>
    <?php endif; ?>

    <br>
    <!-- Hyperlink to dashboard page -->
    <a href="dashboard.php" class="nav-back">&larr; Return to Dashboard</a>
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