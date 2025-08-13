<?php
// config.php - Database configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'watchlist_db');

// Create database connection
try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

// Create table if it doesn't exist
$createTable = "
CREATE TABLE IF NOT EXISTS watchlist_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    type ENUM('Movie', 'TV Show') NOT NULL,
    genre VARCHAR(100) NOT NULL,
    year INT NULL,
    status ENUM('Want to Watch', 'Watching', 'Completed') NOT NULL DEFAULT 'Want to Watch',
    rating INT NULL CHECK (rating >= 1 AND rating <= 5),
    notes TEXT NULL,
    date_added TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    date_updated TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
)";

try {
    $pdo->exec($createTable);
} catch (PDOException $e) {
    die("Table creation failed: " . $e->getMessage());
}

// Insert sample data if table is empty
$count = $pdo->query("SELECT COUNT(*) FROM watchlist_items")->fetchColumn();
if ($count == 0) {
    $sampleData = [
        [
            'title' => 'The Matrix',
            'type' => 'Movie',
            'genre' => 'Sci-Fi',
            'year' => 1999,
            'status' => 'Completed',
            'rating' => 5,
            'notes' => 'Mind-blowing movie that changed everything!'
        ],
        [
            'title' => 'Stranger Things',
            'type' => 'TV Show',
            'genre' => 'Sci-Fi',
            'year' => 2016,
            'status' => 'Watching',
            'rating' => null,
            'notes' => 'Currently on Season 3, loving the 80s vibes'
        ],
        [
            'title' => 'Dune',
            'type' => 'Movie',
            'genre' => 'Sci-Fi',
            'year' => 2021,
            'status' => 'Want to Watch',
            'rating' => null,
            'notes' => 'Heard great things about this adaptation'
        ]
    ];

    $insertStmt = $pdo->prepare("
        INSERT INTO watchlist_items (title, type, genre, year, status, rating, notes) 
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ");

    foreach ($sampleData as $item) {
        $insertStmt->execute([
            $item['title'],
            $item['type'],
            $item['genre'],
            $item['year'],
            $item['status'],
            $item['rating'],
            $item['notes']
        ]);
    }
}
?>