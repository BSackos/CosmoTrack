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
// Database connection
require_once __DIR__ . '/includes/db.php';

// Track who is logged in and what tab is open
$userId = (int)$_SESSION['user_id'];
$activeTab = (isset($_GET['tab']) && $_GET['tab'] === 'saved') ? 'saved' : 'search';
$favMessage = '';
$favError = '';

// Save a satellite/object to user_favorites
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_favorite'])) {
    $objectId = trim((string)($_POST['object_id'] ?? ''));
    $objectName = trim((string)($_POST['object_name'] ?? ''));
    $objectClass = trim((string)($_POST['object_class'] ?? 'Satellite'));
    // If not empty, prepare and execute a favorite object
    if ($objectId !== '' && $objectName !== '') {
        try {
            $checkFav = $pdo->prepare(
                'SELECT favorite_id
                 FROM user_favorites
                 WHERE user_id = :user_id
                   AND object_id = :object_id
                   AND object_class = :object_class
                 LIMIT 1'
            );
            $checkFav->execute([
                ':user_id'      => $userId,
                ':object_id'    => $objectId,
                ':object_class' => $objectClass,
            ]);
            // Check if already in favorites
            if ($checkFav->fetch()) {
                $favMessage = '"' . $objectName . '" is already in your Saved Objects.';
            } else {
                $insFav = $pdo->prepare(
                    'INSERT INTO user_favorites
                        (user_id, object_id, object_name, object_class)
                     VALUES
                        (:user_id, :object_id, :object_name, :object_class)'
                );
                $insFav->execute([
                    ':user_id'      => $userId,
                    ':object_id'    => $objectId,
                    ':object_name'  => $objectName,
                    ':object_class' => $objectClass,
                ]);
                $favMessage = 'Saved "' . $objectName . '" to Saved Objects.';
            }
        } catch (\PDOException $e) {
            error_log('Save favorite error: ' . $e->getMessage());
            $favError = 'Could not save object.';
        }
    }
}

// Delete a saved object owned by this user
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_favorite_id'])) {
    $activeTab = 'saved';
    $deleteFavId = (int)$_POST['delete_favorite_id'];

    $delFav = $pdo->prepare(
        'DELETE FROM user_favorites
         WHERE favorite_id = :favorite_id
           AND user_id = :user_id'
    );
    $delFav->execute([
        ':favorite_id' => $deleteFavId,
        ':user_id'     => $userId,
    ]);
    $favMessage = 'Removed object from Saved Objects.';
}

// Load current user's saved objects
$favStmt = $pdo->prepare(
    'SELECT favorite_id, object_id, object_name, object_class
     FROM user_favorites
     WHERE user_id = :user_id
     ORDER BY favorite_id DESC'
);
$favStmt->execute([':user_id' => $userId]);
$savedObjects = $favStmt->fetchAll(\PDO::FETCH_ASSOC);

// ----------- Preset object list -----------
$quickPresets = [
    "Notable Spacecraft & Stations" => [
        '25544' => 'ISS (ZARYA) — NORAD 25544',
        '20580' => 'Hubble Space Telescope — NORAD 20580',
        '48274' => 'Tiangong Space Station — NORAD 48274',
        '33591' => 'NOAA 19 (Weather) — NORAD 33591'
    ],
    "Name Search Examples" => [
        'STARLINK' => 'Search: STARLINK',
        'IRIDIUM'  => 'Search: IRIDIUM',
        'COSMOS'   => 'Search: COSMOS'
    ]
];

// Clean the preset queries
$rawQuery = '25544';
if (isset($_GET['preset']) && trim((string)$_GET['preset']) !== '') {
    $rawQuery = trim((string)$_GET['preset']);
} elseif (isset($_GET['search']) && trim((string)$_GET['search']) !== '') {
    $rawQuery = trim((string)$_GET['search']);
}

$cleanQuery = preg_replace('/[^\p{L}\p{N}\s\-\/\(\)\.]/u', '', $rawQuery);
$cleanQuery = trim((string)preg_replace('/\s+/', ' ', (string)$cleanQuery));
if ($cleanQuery === '') {
    $cleanQuery = '25544';
}

$isNumericId = preg_match('/^[0-9]+$/', $cleanQuery) === 1;
$queryParamName = $isNumericId ? 'CATNR' : 'NAME';

// ----------- API URL -----------
$apiUrl = "https://celestrak.org/NORAD/elements/gp.php?" . http_build_query([
    $queryParamName => $cleanQuery,
    'FORMAT'        => 'json'
]);
/* Testing due to multiple errors */
error_log('CelesTrak URL: ' . $apiURL);

// cURL commands. initialize, transfer, encode, etc
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $apiUrl);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_ENCODING, '');
// Bypass
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
// Compliance
curl_setopt($ch, CURLOPT_USERAGENT, 'CosmoTrackApp/1.0');

// cURL reponse handling
$response = curl_exec($ch);
$httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curlError = curl_error($ch);
curl_close($ch);

// json decode
$decoded = is_string($response) ? json_decode($response, true) : null;
$satellites = is_array($decoded) ? $decoded : [];

// Establih 100 max result pages
$perPage = 100;
$totalMatches = count($satellites);
$totalPages = max(1, (int)ceil($totalMatches / $perPage));

$requestedPage = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$currentPage = max(1, min($requestedPage, $totalPages));

$offset = ($currentPage - 1) * $perPage;
$visibleSatellites = array_slice($satellites, $offset, $perPage);

$startResult = $totalMatches > 0 ? $offset + 1 : 0;
$endResult = min($offset + $perPage, $totalMatches);

// Generates new pagination links
function buildPageUrl(string $search, int $page): string
{
    return 'fetchCelesTrakAPI.php?' . http_build_query([
        'search' => $search,
        'page'   => $page
    ]);
}

// Search history database handling
$historyError = '';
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
            ':search_source' => 'celestrak',
            ':search_type'   => $queryParamName,
            ':result_count'  => (int)$totalMatches,
        ]);
    } catch (\PDOException $e) {
        error_log('user_search_history insert failed: ' . $e->getMessage());
        $historyError = $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>CosmoTrack | CelesTrak Explorer</title>
    <style>
        body { 
            /* Previous settings, may change back if new changes are undesirable */
            /* font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; margin: 40px; background: #f9f9fb; color: #333; */
        font-family: -apple-system, BlinkMacSystemFont,  "Segoe UI", Roboto, sans-serif;
        margin: 40px;
         color: #1f2328;
         min-height: 100vh;
         background:
            linear-gradient(rgba(7, 14, 28, 0.62), rgba(7, 14, 28, 0.72)),
            url('Assets/Backgrounds/Celestrak_Background.jpg') center / cover no-repeat fixed;
        }
        .telemetry-card { background: #ffffff; border: 1px solid #e1e4e8; border-radius: 8px; padding: 24px; max-width: 1020px; box-shadow: 0 4px 6px rgba(0,0,0,0.02); }
        h2 { margin-top: 0; color: #1a1a2e; }
        .search-bar { background: #f4f4f6; padding: 16px; border-radius: 6px; margin-bottom: 16px; display: flex; flex-wrap: wrap; gap: 10px; align-items: center; }
        input[type="text"], select { padding: 8px 12px; font-size: 14px; border-radius: 4px; border: 1px solid #ccc; }
        input[type="text"] { flex: 1; min-width: 220px; }
        button { padding: 8px 16px; font-size: 14px; border-radius: 4px; border: none; background: #0366d6; color: #fff; font-weight: 500; cursor: pointer; }
        button:hover { background: #0056b3; }
        .hint { font-size: 13px; color: #586069; margin-bottom: 18px; line-height: 1.5; }
        .meta { font-size: 14px; color: #444; margin-bottom: 16px; }
        .pagination { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; margin: 16px 0; padding: 12px 0; border-top: 1px solid #e1e4e8; border-bottom: 1px solid #e1e4e8; }
        .page-links { display: flex; gap: 10px; align-items: center; }
        .page-btn { display: inline-block; padding: 7px 14px; border-radius: 4px; border: 1px solid #d0d7de; background: #fff; color: #0366d6; text-decoration: none; font-size: 13px; font-weight: 500; }
        .page-btn:hover { background: #f3f4f6; }
        .page-btn.disabled { color: #8c959f; background: #f6f8fa; pointer-events: none; }
        table { width: 100%; border-collapse: collapse; margin-top: 12px; }
        th, td { border: 1px solid #e1e4e8; padding: 10px 12px; text-align: left; font-size: 13px; }
        th { background: #f4f4f6; color: #24292e; }
        pre { background: #0d1117; color: #c9d1d9; padding: 14px; border-radius: 6px; overflow-x: auto; font-size: 12px; line-height: 1.4; }
        .nav-back { display: inline-block; text-decoration: none; color: #0366d6; font-weight: 500; margin-top: 20px; }
        .nav-back:hover { text-decoration: underline; }
       
    </style>
</head>
<div class="tab-bar" style="display:flex; gap:10px; margin-bottom:16px; border-bottom:1px solid #e1e4e8; padding-bottom:10px;">
    <!-- Search CelesTrak -->
    <a href="fetchCelesTrakAPI.php?tab=search"
       style="padding:8px 14px; border-radius:4px; text-decoration:none; font-weight:600; <?= $activeTab === 'search' ? 'background:#0366d6; color:#fff;' : 'background:#f4f4f6; color:#24292e;' ?>">
        CelesTrak Search
    </a>
    <!-- Saved Objects -->
    <a href="fetchCelesTrakAPI.php?tab=saved"
       style="padding:8px 14px; border-radius:4px; text-decoration:none; font-weight:600; <?= $activeTab === 'saved' ? 'background:#0366d6; color:#fff;' : 'background:#f4f4f6; color:#24292e;' ?>">
        Saved Objects (<?= count($savedObjects) ?>)
    </a>
</div>

    <!-- Formatting, subtitling, and saved object handling -->
<?php if ($favMessage !== ''): ?>
    <p style="color:#1a7f37; font-size:14px;"><?= htmlspecialchars($favMessage) ?></p>
<?php endif; ?>
<?php if ($favError !== ''): ?>
    <p style="color:#cf222e; font-size:14px;"><?= htmlspecialchars($favError) ?></p>
<?php endif; ?>

<?php if ($activeTab === 'saved'): ?>
    <div class="saved-panel">
        <h3 style="color:grey;">Saved Satellites &amp; Objects</h3>

        <?php if (empty($savedObjects)): ?>
            <p style="color:#586069;">No saved objects yet. Search for a satellite and click <strong>Save</strong> to add it here.</p>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>Object Name</th>
                        <th>Object ID (NORAD)</th>
                        <th>Class</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($savedObjects as $obj): ?>
                        <tr>
                            <td><strong><?= htmlspecialchars((string)$obj['object_name']) ?></strong></td>
                            <td><?= htmlspecialchars((string)$obj['object_id']) ?></td>
                            <td><?= htmlspecialchars((string)$obj['object_class']) ?></td>
                            <td style="display:flex; gap:8px;">
                                <a href="fetchCelesTrakAPI.php?<?= htmlspecialchars(http_build_query([
                                    'tab'    => 'search',
                                    'search' => $obj['object_id'],
                                    'page'   => 1,
                                ])) ?>">Search Object</a>
                                <form method="POST" action="fetchCelesTrakAPI.php?tab=saved" style="display:inline;">
                                    <input type="hidden" name="delete_favorite_id" value="<?= (int)$obj['favorite_id'] ?>">
                                    <button type="submit" style="background:#cf222e; padding:5px 10px; font-size:12px;">Remove</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
<?php else: ?>
    <!-- Save column/cell: -->
    <!--
    <td>
        <form method="POST" style="display:inline;">
            <input type="hidden" name="object_id" value="<?= htmlspecialchars((string)($sat['NORAD_CAT_ID'] ?? '')) ?>">
            <input type="hidden" name="object_name" value="<?= htmlspecialchars((string)($sat['OBJECT_NAME'] ?? '')) ?>">
            <input type="hidden" name="object_class" value="Satellite">
            <button type="submit" name="save_favorite" value="1" style="padding:5px 10px; font-size:12px;">Save</button>
        </form>
    </td>
    -->
<?php endif; ?>
<body>
<!-- Telemetry card design -->
<div class="telemetry-card">
    <h2>CelesTrak Open Satellite Explorer</h2>
    <form id="celestrakForm" method="GET" action="fetchCelesTrakAPI.php" class="search-bar">
        <input type="hidden" id="pageInput" name="page" value="1">
        <input
            type="text"
            id="searchInput"
            name="search"
            value="<?= htmlspecialchars($cleanQuery) ?>"
            placeholder="Type a satellite name or NORAD ID (e.g., ISS, 25544, NOAA, STARLINK)..."
        >
        <select id="presetSelect" name="preset" aria-label="Quick presets">
            <option value="">Quick Presets</option>
            <?php foreach ($quickPresets as $groupLabel => $items): ?>
                <optgroup label="<?= htmlspecialchars($groupLabel) ?>">
                    <?php foreach ($items as $val => $label): ?>
                        <option value="<?= htmlspecialchars($val) ?>"><?= htmlspecialchars($label) ?></option>
                    <?php endforeach; ?>
                </optgroup>
            <?php endforeach; ?>
        </select>
        <button type="submit">Search CelesTrak</button>
    </form>

    <div class="hint">
        <strong>Tip:</strong> Type a numeric NORAD ID like <code>25544</code> for an exact satellite, or type a name keyword like <code>STARLINK</code> or <code>NOAA</code> for broader results. Results are paginated at 100 satellites per page so you can flip through large result sets smoothly.
    </div>

    <div class="meta">
        <strong>Query (<?= htmlspecialchars($queryParamName) ?>):</strong> <?= htmlspecialchars($cleanQuery) ?> &nbsp;|&nbsp;
        <strong>HTTP Status:</strong> <?= htmlspecialchars((string)$httpCode) ?> &nbsp;|&nbsp;
        <strong>Total Matches:</strong> <?= htmlspecialchars((string)$totalMatches) ?>
        <?php if ($totalMatches > 0): ?>
            &nbsp;|&nbsp; <strong>Showing:</strong> <?= $startResult ?>–<?= $endResult ?> (Page <?= $currentPage ?> of <?= $totalPages ?>)
        <?php endif; ?>
    </div>

    <?php if ($historyError !== ''): ?>
        <p style="font-size: 13px; color: #b54708;">History log notice: <?= htmlspecialchars($historyError) ?></p>
    <?php endif; ?>

    <?php if ($httpCode === 200 && !empty($visibleSatellites)): ?>
        <?php if ($totalPages > 1): ?>
            <div class="pagination">
                <div style="font-size: 13px; color: #586069;">
                    Showing results <strong><?= $startResult ?>–<?= $endResult ?></strong> of <strong><?= $totalMatches ?></strong>
                </div>
                <div class="page-links">
                    <a
                        class="page-btn <?= $currentPage <= 1 ? 'disabled' : '' ?>"
                        href="<?= htmlspecialchars(buildPageUrl($cleanQuery, max(1, $currentPage - 1))) ?>"
                    >&larr; Previous Page</a>

                    <span style="font-size: 13px; color: #444;">
                        Page <strong><?= $currentPage ?></strong> / <?= $totalPages ?>
                    </span>

                    <a
                        class="page-btn <?= $currentPage >= $totalPages ? 'disabled' : '' ?>"
                        href="<?= htmlspecialchars(buildPageUrl($cleanQuery, min($totalPages, $currentPage + 1))) ?>"
                    >Next Page &rarr;</a>
                </div>
            </div>
        <?php endif; ?>

        <table>
            <thead>
                <tr>
                    <th>Object Name</th>
                    <th>NORAD ID</th>
                    <th>Intl Designator</th>
                    <th>Epoch</th>
                    <th>Inclination (degrees)</th>
                    <th>Eccentricity</th>
                    <th>Mean Motion (rev/day)</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($visibleSatellites as $sat): ?>
                    <tr>
                        <td><strong><?= htmlspecialchars((string)($sat['OBJECT_NAME'] ?? 'N/A')) ?></strong></td>
                        <td><strong><?= htmlspecialchars((string)($sat['NORAD_CAT_ID'] ?? 'N/A')) ?></strong></td>
                        <td><?= htmlspecialchars((string)($sat['OBJECT_ID'] ?? 'N/A')) ?></td>
                        <td><?= htmlspecialchars((string)($sat['EPOCH'] ?? 'N/A')) ?></td>
                        <td><?= htmlspecialchars((string)($sat['INCLINATION'] ?? 'N/A')) ?></td>
                        <td><?= htmlspecialchars((string)($sat['ECCENTRICITY'] ?? 'N/A')) ?></td>
                        <td><?= htmlspecialchars((string)($sat['MEAN_MOTION'] ?? 'N/A')) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <?php if ($totalPages > 1): ?>
            <div class="pagination">
                <div style="font-size: 13px; color: #586069;">
                    Page <strong><?= $currentPage ?></strong> of <strong><?= $totalPages ?></strong>
                </div>
                <div class="page-links">
                    <a
                        class="page-btn <?= $currentPage <= 1 ? 'disabled' : '' ?>"
                        href="<?= htmlspecialchars(buildPageUrl($cleanQuery, max(1, $currentPage - 1))) ?>"
                    >&larr; Previous Page</a>

                    <a
                        class="page-btn <?= $currentPage >= $totalPages ? 'disabled' : '' ?>"
                        href="<?= htmlspecialchars(buildPageUrl($cleanQuery, min($totalPages, $currentPage + 1))) ?>"
                    >Next Page &rarr;</a>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($totalMatches === 1 && (!empty($visibleSatellites[0]['TLE_LINE1']) || !empty($visibleSatellites[0]['TLE_LINE2']))): ?>
            <h3>Two-Line Element (TLE) Set:</h3>
            <pre><?= htmlspecialchars((string)($visibleSatellites[0]['TLE_LINE1'] ?? '') . "\n" . (string)($visibleSatellites[0]['TLE_LINE2'] ?? '')) ?></pre>
        <?php endif; ?>
    <?php elseif ($httpCode === 200): ?>
        <p style="color: #586069;">No satellites matched "<?= htmlspecialchars($cleanQuery) ?>". Try another name or NORAD ID.</p>
    <?php else: ?>
        <p style="color: #d73a49;">
            Unable to retrieve data from CelesTrak.
            <?php if ($curlError !== ''): ?>
                (<?= htmlspecialchars($curlError) ?>)
            <?php endif; ?>
        </p>
    <?php endif; ?>

    <a href="dashboard.php" class="nav-back">&larr; Return to Dashboard</a>
</div>
    <!-- Refer to online resource for this: https://www.w3schools.com/js/js_htmldom_elements.asp -->
<script>
const presetSelect = document.getElementById('presetSelect');
const searchInput = document.getElementById('searchInput');
const pageInput = document.getElementById('pageInput');
const celestrakForm = document.getElementById('celestrakForm');

presetSelect.addEventListener('change', function () {
    if (this.value !== '') {
        searchInput.value = this.value;
        pageInput.value = '1';
        celestrakForm.submit();
    }
});

celestrakForm.addEventListener('submit', function () {
    pageInput.value = '1';
});
</script>

</body>
</html>
<!--
Although this code is primarily my own work, I did use several sources to help 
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