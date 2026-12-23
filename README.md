# CosmoTrack
PHP and MySQL space and satellite tracking web application built for XAMPP. 

## Required Technology
## Required Technology & Software

* **Local Server Stack:** XAMPP (Apache Web Server + MySQL / MariaDB)
* **Backend:** PHP 8.x (with cURL and PDO/MySQLi extensions enabled)
* **Database:** MySQL (`DB_CosmoTrack`) & phpMyAdmin (for schema import/management)
* **Frontend:** HTML5, CSS3, JavaScript (ES6+)
* **External APIs:**
  * [CelesTrak GP Data API](https://celestrak.org/)
  * [NASA JPL Horizons API](https://ssd.jpl.nasa.gov/horizons/)
  * [Launch Library 2 API](https://thespacedevs.com/llapi) 
* **Browser:** Any modern web browser (Chrome, Safari, Firefox, or Edge) with internet access


## User Manual
**Prior to Using the App**

1. Start Apache and MySQL database server in XAMPP.
      Required before logging in or saving any data.
        Once the XAMPP control panel is open, click Start next to Apache and MySQL and ensure they            are running.
   
2. Confirm the CosmoTrack files and database.
      Make sure the CosmoTrack project folder sits inside the XAMPP web root (htdocs) and that the           DB_CosmoTrack database exists in MySQL.
   
3. Open CosmoTrack in your browser of choice.
	    Go to http://localhost/CosmoTrack/userLogin.php

4. Register for an account or sign into an existing one.


**Using the App**

Dashboard: Select one of the three different web API modules (JPL Horizons, CelesTrak, or Launch Library 2).

CelesTrak: Select a preset object, or query for other satellites or objects in the night sky. You may save favorites for later use. Return to dashboard on the bottom of the page.

JPL Horizons: Select a preset planet or celestial object, or query for other entities. You may save favorites for later use. Return to dashboard on the bottom of the page.

Launch Library 2: View the next upcoming rocket launches and space missions, when and where they will happen. Return to dashboard on the bottom of the page.


**Viewing Database Information**
Highlight this code from DB_CosmoTrack and click the yellow lightning symbol to view the user information.
SELECT user_id, username, user_email, user_creation_time FROM users;

Highlight this code from DB_CosmoTrack and click the yellow lightning symbol to view the contents of the search history table.
SELECT
    search_id,
    user_id,
    search_query,
    search_source,
    search_type,
    result_count,
    searched_at
FROM user_search_history
ORDER BY searched_at DESC, search_id DESC;
