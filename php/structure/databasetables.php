<?php
require_once __DIR__ . '/../config/env.php';
$dbConfig = appDbConfig();
$servername = $dbConfig['host'];
$username = $dbConfig['user'];
$password = $dbConfig['pass'];
$dbname = $dbConfig['name'];
$javascriptalert = '';

// Let the authorization helper reuse the existing connection settings without
// connecting or running schema creation as a side effect.
if (!empty($databaseConfigOnly)) {
    return;
}

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    error_log('Database connection failed: ' . $conn->connect_error);
    http_response_code(500);
    die('Database connection unavailable.');
}

// Create users table
$sql = "CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(100) NOT NULL UNIQUE,
    passwordhash VARCHAR(255) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    phone VARCHAR(50),
    zipcode INT(5) NOT NULL , 
    location VARCHAR(255),
    picture VARCHAR(200) NOT NULL DEFAULT '../images/default.png',
    admin INT NOT NULL DEFAULT 0,
    created TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    reset_token VARCHAR(255) DEFAULT NULL,
    token_expiry DATETIME DEFAULT NULL
)";

if ($conn->query($sql) === TRUE) {
    $javascriptalert = "Users table created successfully";
} else {
    $javascriptalert = "Error creating table: " . $conn->error;
}

// Create episodes table
$sql = "CREATE TABLE IF NOT EXISTS episodes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    description TEXT,
    filepath VARCHAR(255) NOT NULL,
    cover_art VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    position INT,
    postid VARCHAR(255),
    play_count INT DEFAULT 0,
    cataloged TINYINT(1) DEFAULT 0
)";

if ($conn->query($sql) === TRUE) {
    $javascriptalert = "Episodes table created successfully";
} else {
    $javascriptalert = "Error creating table: " . $conn->error;
}

// Create mixtapes table
$sql = "CREATE TABLE IF NOT EXISTS mixtapes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    description TEXT,
    filepath VARCHAR(255) NOT NULL,
    cover_art VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    position INT,
    postid VARCHAR(255),
    play_count INT DEFAULT 0,
    cataloged TINYINT(1) DEFAULT 0
)";

if ($conn->query($sql) === TRUE) {
    $javascriptalert = "Mixtapes table created successfully";
} else {
    $javascriptalert = "Error creating table: " . $conn->error;
}

// Create interviews table
$sql = "CREATE TABLE IF NOT EXISTS interviews (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    description TEXT,
    filepath VARCHAR(255) NOT NULL,
    cover_art VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    position INT,
    postid VARCHAR(255),
    play_count INT DEFAULT 0,
    cataloged TINYINT(1) DEFAULT 0
)";

if ($conn->query($sql) === TRUE) {
    $javascriptalert = "Interviews table created successfully";
} else {
    $javascriptalert = "Error creating table: " . $conn->error;
}

// Create playlist table
$sql = "CREATE TABLE IF NOT EXISTS playlist (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    artist VARCHAR(255) NOT NULL,
    picturepath VARCHAR(255) NOT NULL,
    songpath VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    position INT,
    postid VARCHAR(255),
    play_count INT DEFAULT 0,
    cataloged TINYINT(1) DEFAULT 0
)";

if ($conn->query($sql) === TRUE) {
    $javascriptalert = "Playlist table created successfully";
} else {
    $javascriptalert = "Error creating table: " . $conn->error;
}

//create submissions table
$sql = "CREATE TABLE IF NOT EXISTS submissions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    email VARCHAR(255) NOT NULL,
    title VARCHAR(255) NOT NULL,
    artist VARCHAR(255) NOT NULL,
    description TEXT,
    filepath VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";

if ($conn->query($sql) === TRUE) {
    $javascriptalert = "Submissions table created successfully";
} else {
    $javascriptalert = "Error creating submissions table: " . $conn->error;
}

// Create videos table
$sql = "CREATE TABLE IF NOT EXISTS videos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    artist VARCHAR(255) NOT NULL,
    youtube_id VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    position INT,
    postid VARCHAR(255),
    cataloged TINYINT(1) DEFAULT 0
)";

if ($conn->query($sql) === TRUE) {
    $javascriptalert = "Playlist table created successfully";
} else {
    $javascriptalert = "Error creating table: " . $conn->error;
}

// Create upcomingevents table
$sql = "CREATE TABLE IF NOT EXISTS upcomingevents (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    description TEXT,
    eventdate DATE NOT NULL,
    picturepath VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";

if ($conn->query($sql) === TRUE) {
    $javascriptalert = "Upcoming events table created successfully";
} else {
    $javascriptalert = "Error creating table: " . $conn->error;
}

// Create mailinglist table
$sql = "CREATE TABLE IF NOT EXISTS mailinglist (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    email VARCHAR(255) NOT NULL UNIQUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";

if ($conn->query($sql) === TRUE) {
    $javascriptalert = "Mailing list table created successfully";
} else {
    $javascriptalert = "Error creating table: " . $conn->error;
}

// Create posts table
$sql = "CREATE TABLE IF NOT EXISTS posts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user VARCHAR(255) NOT NULL,
    caption VARCHAR(1000) NOT NULL,
    type VARCHAR(255) NOT NULL,
    datapath VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    postid VARCHAR(255),
    replyto VARCHAR(255) DEFAULT 'none',
    favorites INT DEFAULT 0,
    flagged TINYINT(1) DEFAULT 0
)";

if ($conn->query($sql) === TRUE) {
    $javascriptalert = "Playlist table created successfully";
} else {
    $javascriptalert = "Error creating table: " . $conn->error;
}

$sql = "CREATE TABLE IF NOT EXISTS timestamps (
    id INT AUTO_INCREMENT PRIMARY KEY,
    postid VARCHAR(255) NOT NULL,
    timestamp VARCHAR(255) NOT NULL,
    note TEXT NOT NULL
)";

if ($conn->query($sql) === TRUE) {
    $javascriptalert = "Timestamps table created successfully";
} else {
    $javascriptalert = "Error creating timestamps table: " . $conn->error;
}

// Create livestream table (store embed code and live flag)
$sql = "CREATE TABLE IF NOT EXISTS livestream (
    id INT AUTO_INCREMENT PRIMARY KEY,
    embed_code TEXT,
    is_live TINYINT(1) DEFAULT 0,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
)";

if ($conn->query($sql) === TRUE) {
    $javascriptalert = "Livestream table created successfully";
} else {
    $javascriptalert = "Error creating livestream table: " . $conn->error;
}
// create favorties table
$sql = "CREATE TABLE IF NOT EXISTS favorites (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR (255) NOT NULL,
    postid VARCHAR (255) NOT NULL,
    type VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";
if ($conn->query($sql) === TRUE) {
    $javascriptalert = "Favorites table created successfully";
} else {
    $javascriptalert = "Error creating favorites table: " . $conn->error;
}
$conn->close();

if (strpos($javascriptalert, 'Error ') === 0) {
    error_log($javascriptalert);
    $javascriptalert = 'Database setup failed.';
}

/* function from godaddy

CREATE TABLE `mixshow`.`users` (`id` INT NOT NULL AUTO_INCREMENT , `username` VARCHAR(100) NOT NULL , `passwordhash` VARCHAR(255) NOT NULL , `email` VARCHAR(100) NOT NULL , `phone` VARCHAR(50) NOT NULL , `zipcode` INT(5) NOT NULL , `picture` VARCHAR(200) NOT NULL DEFAULT '../images/default.png' , `created` TIMESTAMP DEFAULT CURRENT_TIMESTAMP , PRIMARY KEY (`id`), UNIQUE `username` (`username`), UNIQUE `email` (`email`)) ENGINE = InnoDB;

*/
?>
<script>
    console.log(<?php echo json_encode($javascriptalert); ?>);
</script>