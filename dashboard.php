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
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>CosmoTrack | Dashboard</title>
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
/* Format the page itself */
.dashboard-shell {
    max-width: 1020px;
    margin: 0 auto;
    background: rgba(255, 255, 255, 0.94);
    backdrop-filter: blur(6px);
    border: 1px solid rgba(255, 255, 255, 0.35);
    border-radius: 10px;
    padding: 28px;
    box-shadow: 0 12px 32px rgba(0, 0, 0, 0.35);
}

.dashboard-header {
    margin-bottom: 24px;
}

.dashboard-header h2 {
    margin: 0 0 6px;
    color: #1a1a2e;
}

.dashboard-subtitle {
    margin: 0;
    color: #586069;
    font-size: 14px;
}
/* Module cards, formatting, and hover */
.module-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
    gap: 18px;
    margin-top: 20px;
}

.module-card {
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    background: #ffffff;
    border: 1px solid #e1e4e8;
    border-radius: 8px;
    padding: 20px;
    text-decoration: none;
    color: #1f2328;
    box-shadow: 0 4px 10px rgba(0, 0, 0, 0.04);
    transition: transform 0.16s ease, box-shadow 0.16s ease, border-color 0.16s ease;
}

.module-card:hover {
    transform: translateY(-3px);
    border-color: #0366d6;
    box-shadow: 0 10px 22px rgba(3, 102, 214, 0.14);
}

.module-tag {
    display: inline-block;
    font-size: 11px;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.04em;
    color: #0366d6;
    background: #eef5fc;
    padding: 4px 8px;
    border-radius: 4px;
    margin-bottom: 12px;
    width: fit-content;
}

.module-card h3 {
    margin: 0 0 8px;
    font-size: 18px;
    color: #1a1a2e;
}

.module-card p {
    margin: 0 0 16px;
    font-size: 13px;
    line-height: 1.5;
    color: #586069;
}

.module-cta {
    font-size: 13px;
    font-weight: 600;
    color: #0366d6;
}
</style>
</head>
<body>
    <div class="dashboard-shell">
        <div class="dashboard-header">
            <h2>Welcome back, <?= htmlspecialchars((string)($_SESSION['username'] ?? 'Explorer')) ?>!</h2>
            <p class="dashboard-subtitle">You have successfully logged in. Select a telemetry module below to get started.</p>
        </div>
        <!-- Display module cards and text -->
        <div class="module-grid">
            <!-- Hyperlink for fetchJPLHorizonsAPI.php -->
            <a class="module-card" href="fetchJPLHorizonsAPI.php">
                <div>
                    <span class="module-tag">Planet &amp; Celestial Body Tracker</span>
                    <h3>JPL Horizons</h3>
                    <p>View JPL Horizons planetary telemetry and manage your saved viewing locations.</p>
                </div>
                <span class="module-cta">Open JPL Horizons &rarr;</span>
            </a>
            <!-- Hyperlink for fetchCelesTrakAPI.php -->
            <a class="module-card" href="fetchCelesTrakAPI.php">
                <div>
                    <span class="module-tag">Satellite Tracker</span>
                    <h3>CelesTrak</h3>
                    <p>View CelesTrak satellite telemetry and manage your saved objects.</p>
                </div>
                <span class="module-cta">Open CelesTrak &rarr;</span>
            </a>
            <!-- Hyperlink for fetchLaunchAPI.php -->
            <a class="module-card" href="fetchLaunchAPI.php">
                <div>
                    <span class="module-tag">Launch Schedule</span>
                    <h3>Launch Library 2</h3>
                    <p>View upcoming rocket launches, vehicles, and mission schedules.</p>
                </div>
                <span class="module-cta">Open Launch Library 2 &rarr;</span>
            </a>
        </div>

        <div style="margin-top: 24px;">
            <!-- Hyperlink for userLogout.php -->
            <a class="nav-back" href="userLogout.php" style="margin-top: 0;">Log Out</a>
        </div>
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