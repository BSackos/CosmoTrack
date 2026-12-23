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

require_once __DIR__ . '/includes/db.php';

// Track who is logged in and what tab is open
$userId = (int)$_SESSION['user_id'];
$activeTab = (isset($_GET['tab']) && $_GET['tab'] === 'saved') ? 'saved' : 'search';
$locationMessage = '';
$locationError = '';

// Handle saving a new observing location
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_location'])) {
    $activeTab = 'saved';
    $locationName = trim((string)($_POST['location_name'] ?? ''));
    $latitude = filter_input(INPUT_POST, 'latitude', FILTER_VALIDATE_FLOAT);
    $longitude = filter_input(INPUT_POST, 'longitude', FILTER_VALIDATE_FLOAT);

    // Valid lat and long check
    $validLat = $latitude !== false && $latitude >= -90.0 && $latitude <= 90.0;
    $validLon = $longitude !== false && $longitude >= -180.0 && $longitude <= 180.0;

    // Try saving a location, lat, and long to user saved favorites
    if ($locationName === '' || !$validLat || !$validLon) {
        $locationError = 'Enter a location name, latitude (-90 to 90), and longitude (-180 to 180).';
    } else {
        try {
            $stmt = $pdo->prepare(
                'INSERT INTO user_saved_locations
                    (user_id, location_name, latitude, longitude)
                 VALUES
                    (:user_id, :location_name, :latitude, :longitude)'
            );
            $stmt->execute([
                ':user_id'       => $userId,
                ':location_name' => $locationName,
                ':latitude'      => $latitude,
                ':longitude'     => $longitude,
            ]);
            $locationMessage = 'Saved location "' . $locationName . '".';
        } catch (\PDOException $e) {
            error_log('Save location error: ' . $e->getMessage());
            $locationError = 'Could not save location.';
        }
    }
}

// Handle deleting a saved location owned by this user
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_location_id'])) {
    $activeTab = 'saved';
    $deleteId = (int)$_POST['delete_location_id'];

    // Delete statement
    $delStmt = $pdo->prepare(
        'DELETE FROM user_saved_locations
         WHERE location_id = :location_id
           AND user_id = :user_id'
    );
    // Execute statement
    $delStmt->execute([
        ':location_id' => $deleteId,
        ':user_id'     => $userId,
    ]);
    $locationMessage = 'Removed saved location.';
}

// Load current user's saved locations
$locStmt = $pdo->prepare(
    'SELECT location_id, location_name, latitude, longitude
     FROM user_saved_locations
     WHERE user_id = :user_id
     ORDER BY location_id DESC'
);
$locStmt->execute([':user_id' => $userId]);
$savedLocations = $locStmt->fetchAll(\PDO::FETCH_ASSOC);

// ----------- Optional preset location list (May change later) -----------
$quickPicks = [
    "Planets & Major Moons" => [
        '399' => 'Earth',
        '301' => 'Earth: Moon',
        '499' => 'Mars',
        '599' => 'Jupiter',
        '502' => 'Jupiter: Europa',
        '699' => 'Saturn',
        '606' => 'Saturn: Titan'
    ],
    "Notable Comets, Asteroids & Spacecraft" => [
        '1P'        => '1P/Halley (Comet)',
        'Ceres'     => '1 Ceres (Dwarf Planet)',
        'Apophis'   => '99942 Apophis (Asteroid)',
        'Voyager 1' => 'Voyager 1 (Spacecraft)',
        'JWST'      => 'James Webb Space Telescope'
    ]
];

// Examine user input: prioritize typed search query, then preset dropdown. Mars is default
$rawQuery = '';
if (isset($_GET['search']) && trim($_GET['search']) !== '') {
    $rawQuery = trim($_GET['search']);
} elseif (isset($_GET['preset']) && trim($_GET['preset']) !== '') {
    $rawQuery = trim($_GET['preset']);
} else {
    $rawQuery = '499';
}

// Allow letters, numbers, spaces, hyphens, slashes, and dots; strip quotes/control chars
$cleanQuery = preg_replace('/[^\p{L}\p{N}\s\-\/\.]/u', '', $rawQuery);
$cleanQuery = trim(preg_replace('/\s+/', ' ', $cleanQuery));
if ($cleanQuery === '') {
    $cleanQuery = '499';
}

// Puts string in single quotes for proper JPL query formatting
$commandParam = "'" . str_replace("'", "", $cleanQuery) . "'";

$queryParams = http_build_query([
    'format'     => 'json',
    'COMMAND'    => $commandParam,
    'EPHEM_TYPE' => 'OBSERVER',
    'CENTER'     => '500@399',
    'START_TIME' => date('Y-m-d'),
    'STOP_TIME'  => date('Y-m-d', strtotime('+1 day')),
    'STEP_SIZE'  => '1 d',
    'QUANTITIES' => '1'
]);

// ----------- API URL -----------
$apiUrl = "https://ssd.jpl.nasa.gov/api/horizons.api?" . $queryParams;

// cURL commands
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $apiUrl);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
// Bypass
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
// Compliance
curl_setopt($ch, CURLOPT_USERAGENT, 'CosmoTrackApp/1.0');

// cURL reponse handling
$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curlError = curl_error($ch);
curl_close($ch);

// json decode
$horizonsData = json_decode($response, true);
$resultText = $horizonsData['result'] ?? null;
$apiErrorText = $horizonsData['error'] ?? null;

// save search history to user_search_history
if ($httpCode === 200 && isset($pdo) && ($pdo instanceof PDO)) {
    try {
        $insertHistory = $pdo->prepare(
            'INSERT INTO user_search_history
                (user_id, search_query, search_source, search_type, result_count)
             VALUES
                (:user_id, :search_query, :search_source, :search_type, :result_count)'
        );
        $insertHistory->execute([
            ':user_id'       => (int)$_SESSION['user_id'],
            ':search_query'  => $cleanQuery, 
            ':search_source' => 'JPLhorizons',
            ':search_type'   => $searchType ?? 'COMMAND',
            ':result_count'  => (int)($resultCount ?? 1),
        ]);
    } catch (\PDOException $e) {
        error_log('Horizons search history insert failed: ' . $e->getMessage());
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>CosmoTrack | JPL Horizons Explorer</title>
    <style>
        body { 
            /* May change */
            /*font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; margin: 40px; background: #f9f9fb; color: #333;*/
        
         font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
         margin: 40px;
            color: #1f2328;
            min-height: 100vh;
            background:
                linear-gradient(rgba(14, 10, 26, 0.62), rgba(14, 10, 26, 0.72)),
             url('Assets/Backgrounds/JPL_Background.jpg') center / cover no-repeat fixed;
        }

        .telemetry-card { background: #ffffff; border: 1px solid #e1e4e8; border-radius: 8px; padding: 24px; max-width: 960px; box-shadow: 0 4px 6px rgba(0,0,0,0.02); }
        h2 { margin-top: 0; color: #1a1a2e; }
        .search-bar { background: #f4f4f6; padding: 16px; border-radius: 6px; margin-bottom: 16px; display: flex; flex-wrap: wrap; gap: 10px; align-items: center; }
        input[type="text"], select { padding: 8px 12px; font-size: 14px; border-radius: 4px; border: 1px solid #ccc; }
        input[type="text"] { flex: 1; min-width: 220px; }
        button { padding: 8px 16px; font-size: 14px; border-radius: 4px; border: none; background: #0366d6; color: #fff; font-weight: 500; cursor: pointer; }
        button:hover { background: #0056b3; }
        .hint { font-size: 13px; color: #586069; margin-bottom: 18px; line-height: 1.5; }
        .meta { font-size: 14px; color: #444; margin-bottom: 16px; }
        pre { background: #0d1117; color: #c9d1d9; padding: 16px; border-radius: 6px; overflow-x: auto; font-size: 13px; line-height: 1.45; }
        .nav-back { display: inline-block; text-decoration: none; color: #0366d6; font-weight: 500; margin-top: 20px; }
        .nav-back:hover { text-decoration: underline; }

        th {
            color:grey;
        }

        .saved-search-value {
            color: #e3b341;
        }
    </style>
</head>
<div class="tab-bar" style="display:flex; gap:10px; margin-bottom:16px; border-bottom:1px solid #e1e4e8; padding-bottom:10px;">
    <!-- Search JPL -->
    <a href="fetchJPLHorizonsAPI.php?tab=search"
       style="padding:8px 14px; border-radius:4px; text-decoration:none; font-weight:600; <?= $activeTab === 'search' ? 'background:#0366d6; color:#fff;' : 'background:#f4f4f6; color:#24292e;' ?>">
        Horizons Search
    </a>
    <!-- Saved Locations -->
    <a href="fetchJPLHorizonsAPI.php?tab=saved"
       style="padding:8px 14px; border-radius:4px; text-decoration:none; font-weight:600; <?= $activeTab === 'saved' ? 'background:#0366d6; color:#fff;' : 'background:#f4f4f6; color:#24292e;' ?>">
        Saved Locations (<?= count($savedLocations) ?>)
    </a>
</div>
        <!-- Format saved search tab -->
<?php if ($activeTab === 'saved'): ?>
    <div class="saved-panel">
        <h3 style="color:grey;">Saved Observing Locations</h3>

        <?php if ($locationMessage !== ''): ?>
            <p style="color:#1a7f37; font-size:14px;"><?= htmlspecialchars($locationMessage) ?></p>
        <?php endif; ?>
        <?php if ($locationError !== ''): ?>
            <p style="color:#cf222e; font-size:14px;"><?= htmlspecialchars($locationError) ?></p>
        <?php endif; ?>

        <form method="POST" action="fetchJPLHorizonsAPI.php?tab=saved" style="display:flex; flex-wrap:wrap; gap:10px; margin-bottom:18px;">
            <input type="text" name="location_name" placeholder="Location name (e.g., Home Observatory)" required>
            <input type="number" step="0.000001" min="-90" max="90" name="latitude" placeholder="Latitude (e.g., 26.640628)" required>
            <input type="number" step="0.000001" min="-180" max="180" name="longitude" placeholder="Longitude (e.g., -81.872308)" required>
            <button type="submit" name="save_location" value="1">Save Location</button>
        </form>

        <?php if (empty($savedLocations)): ?>
            <p style="color:lightgrey;">No saved locations yet.</p>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>Location Name</th>
                        <th>Latitude</th>
                        <th>Longitude</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($savedLocations as $loc): ?>
                        <tr>
                            <td class="saved-search-value"><strong><?= htmlspecialchars((string)$loc['location_name']) ?></strong></td>
                            <td class="saved-search-value"><?= htmlspecialchars((string)$loc['latitude']) ?></td>
                            <td class="saved-search-value"><?= htmlspecialchars((string)$loc['longitude']) ?></td>
                            <td style="display:flex; gap:8px;">
                                <a href="fetchJPLHorizonsAPI.php?<?= htmlspecialchars(http_build_query([
                                    'tab'      => 'search',
                                    'lat'      => $loc['latitude'],
                                    'lon'      => $loc['longitude'],
                                    'loc_name' => $loc['location_name'],
                                ])) ?>">Use Coordinates</a>
                                <form method="POST" action="fetchJPLHorizonsAPI.php?tab=saved" style="display:inline;">
                                    <input type="hidden" name="delete_location_id" value="<?= (int)$loc['location_id'] ?>">
                                    <button type="submit" style="background:#cf222e; padding:5px 10px; font-size:12px;">Delete</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
<?php else: ?>
  
<?php endif; ?>
<body>
<!-- Formatting for the main page -->
<div class="telemetry-card">
    <h2>JPL Horizons Open Object Explorer</h2>

    <form method="GET" action="fetchJPLHorizonsAPI.php" class="search-bar">
        <input
            type="text"
            name="search"
            value="<?= htmlspecialchars($cleanQuery) ?>"
            placeholder="Search any planet, moon, asteroid, comet, or spacecraft (e.g., Apophis, Voyager 1, Ceres)..."
        >
        <!-- Formatting for the preset drop down list -->
        <select name="preset" aria-label="Quick presets">
            <option value="">Quick Presets</option>
            <?php foreach ($quickPicks as $groupLabel => $items): ?>
                <optgroup label="<?= htmlspecialchars($groupLabel) ?>">
                    <?php foreach ($items as $val => $label): ?>
                        <option value="<?= htmlspecialchars($val) ?>"><?= htmlspecialchars($label) ?></option>
                    <?php endforeach; ?>
                </optgroup>
            <?php endforeach; ?>
        </select>
        <button type="submit">Search Horizons</button>
    </form>
        <!-- Subtitles -->
    <div class="hint">
        <strong>Tip:</strong> Search by name, designation, or NAIF ID (for example: <code>499</code>, <code>Europa</code>, <code>Apophis</code>, <code>1P</code>, or <code>Juno</code>). If multiple objects match your query, read the object name, designation or alias to narrow down your search.
    </div>

    <div class="meta">
        <strong>Query:</strong> <?= htmlspecialchars($cleanQuery) ?> &nbsp;|&nbsp;
        <strong>HTTP Status:</strong> <?= htmlspecialchars((string)$httpCode) ?>
    </div>

    <?php if ($httpCode === 200 && $resultText !== null): ?>
        <h3>Horizons Output:</h3>
        <pre><?= htmlspecialchars($resultText) ?></pre>
    <?php elseif ($apiErrorText !== null): ?>
        <p style="color: #d73a49;"><strong>Horizons API Notice:</strong> <?= htmlspecialchars($apiErrorText) ?></p>
    <?php else: ?>
        <p style="color: #d73a49;">
            Unable to retrieve data from JPL Horizons.
            <?php if ($curlError !== ''): ?>
                (<?= htmlspecialchars($curlError) ?>)
            <?php endif; ?>
        </p>
    <?php endif; ?>
    <!-- Hyperlink for dashboard page -->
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