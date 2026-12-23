<?php
/*
Brockton Sackos
Professor Cirillo
CIS 4498
12/13/2026
*/

$host = '127.0.0.1';
$dbname = 'DB_CosmoTrack';
$username = 'root';
$password = '';

try {
    // Establish PDO database connection using host address
    $pdo = new \PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);
} catch (\PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}
?>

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