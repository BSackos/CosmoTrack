CREATE DATABASE DB_CosmoTrack;
USE DB_CosmoTrack;

CREATE TABLE users (
user_id INT AUTO_INCREMENT PRIMARY KEY,
username VARCHAR(50) NOT NULL UNIQUE,
user_email VARCHAR(100) NOT NULL UNIQUE,
user_password VARCHAR(255) NOT NULL,
user_creation_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE user_saved_locations (
location_id INT AUTO_INCREMENT PRIMARY KEY,
user_id INT NOT NULL,
location_name VARCHAR(100) NOT NULL,
latitude DECIMAL(10, 6) NOT NULL,
longitude DECIMAL(9, 6) NOT NULL,
FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
);

CREATE TABLE user_favorites (
favorite_id INT AUTO_INCREMENT PRIMARY KEY,
user_id INT NOT NULL,
object_id VARCHAR(50) NOT NULL,
object_name VARCHAR(100) NOT NULL,
object_class VARCHAR(50) NOT NULL,
FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
);

USE DB_CosmoTrack;

CREATE TABLE IF NOT EXISTS user_search_history (
search_id INT AUTO_INCREMENT PRIMARY KEY,
user_id INT NOT NULL,
search_query VARCHAR(150) NOT NULL,
search_source VARCHAR(30) NOT NULL,
search_type VARCHAR(30) DEFAULT NULL,
result_count INT NOT NULL DEFAULT 0,
searched_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
INDEX idx_user_search_time (user_id, searched_at),
FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
);

DESCRIBE users;
SHOW TABLES FROM DB_CosmoTrack;
DESCRIBE DB_CosmoTrack.user_search_history;

-- View user information
SELECT user_id, username, user_email, user_creation_time FROM users;

-- View the contents of search history table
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