<?php
// functions.php - CRUD operations and helper functions

// CREATE - Add new item to watchlist
function createItem($data) {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("
            INSERT INTO watchlist_items (title, type, genre, year, status, rating, notes) 
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");
        
        $year = !empty($data['year']) ? (int)$data['year'] : null;
        $rating = !empty($data['rating']) ? (int)$data['rating'] : null;
        
        $stmt->execute([
            trim($data['title']),
            $data['type'],
            $data['genre'],
            $year,
            $data['status'],
            $rating,
            trim($data['notes'])
        ]);
        
        $_SESSION['success'] = "Item added successfully!";
        
    } catch (PDOException $e) {
        $_SESSION['error'] = "Error adding item: " . $e->getMessage();
    }
    
    // Redirect to prevent form resubmission
    header("Location: index.php");
    exit;
}

// READ - Get all items with optional filtering
function getFilteredItems($search = '', $status = '', $genre = '', $type = '') {
    global $pdo;
    
    $sql = "SELECT * FROM watchlist_items WHERE 1=1";
    $params = [];
    
    if (!empty($search)) {
        $sql .= " AND title LIKE ?";
        $params[] = "%$search%";
    }
    
    if (!empty($status)) {
        $sql .= " AND status = ?";
        $params[] = $status;
    }
    
    if (!empty($genre)) {
        $sql .= " AND genre = ?";
        $params[] = $genre;
    }
    
    if (!empty($type)) {
        $sql .= " AND type = ?";
        $params[] = $type;
    }
    
    $sql .= " ORDER BY date_added DESC";
    
    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        $_SESSION['error'] = "Error fetching items: " . $e->getMessage();
        return [];
    }
}

// READ - Get single item by ID
function getItemById($id) {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("SELECT * FROM watchlist_items WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    } catch (PDOException $e) {
        $_SESSION['error'] = "Error fetching item: " . $e->getMessage();
        return null;
    }
}

// UPDATE - Update existing item
function updateItem($id, $data) {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("
            UPDATE watchlist_items 
            SET title = ?, type = ?, genre = ?, year = ?, status = ?, rating = ?, notes = ?
            WHERE id = ?
        ");
        
        $year = !empty($data['year']) ? (int)$data['year'] : null;
        $rating = !empty($data['rating']) ? (int)$data['rating'] : null;
        
        $stmt->execute([
            trim($data['title']),
            $data['type'],
            $data['genre'],
            $year,
            $data['status'],
            $rating,
            trim($data['notes']),
            $id
        ]);
        
        $_SESSION['success'] = "Item updated successfully!";
        
    } catch (PDOException $e) {
        $_SESSION['error'] = "Error updating item: " . $e->getMessage();
    }
    
    // Redirect to prevent form resubmission
    header("Location: index.php");
    exit;
}

// DELETE - Remove item from watchlist
function deleteItem($id) {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("DELETE FROM watchlist_items WHERE id = ?");
        $stmt->execute([$id]);
        
        if ($stmt->rowCount() > 0) {
            $_SESSION['success'] = "Item deleted successfully!";
        } else {
            $_SESSION['error'] = "Item not found!";
        }
        
    } catch (PDOException $e) {
        $_SESSION['error'] = "Error deleting item: " . $e->getMessage();
    }
    
    // Redirect to prevent form resubmission
    header("Location: index.php");
    exit;
}

// Get statistics for dashboard
function getStats() {
    global $pdo;
    
    try {
        // Total count
        $total = $pdo->query("SELECT COUNT(*) FROM watchlist_items")->fetchColumn();
        
        // Count by status
        $completed = $pdo->query("SELECT COUNT(*) FROM watchlist_items WHERE status = 'Completed'")->fetchColumn();
        $watching = $pdo->query("SELECT COUNT(*) FROM watchlist_items WHERE status = 'Watching'")->fetchColumn();
        $want = $pdo->query("SELECT COUNT(*) FROM watchlist_items WHERE status = 'Want to Watch'")->fetchColumn();
        
        return [
            'total' => $total,
            'completed' => $completed,
            'watching' => $watching,
            'want' => $want
        ];
        
    } catch (PDOException $e) {
        return [
            'total' => 0,
            'completed' => 0,
            'watching' => 0,
            'want' => 0
        ];
    }
}

// Validate input data
function validateItemData($data) {
    $errors = [];
    
    if (empty(trim($data['title']))) {
        $errors[] = "Title is required";
    }
    
    if (empty($data['type'])) {
        $errors[] = "Type is required";
    }
    
    if (empty($data['genre'])) {
        $errors[] = "Genre is required";
    }
    
    if (!empty($data['year'])) {
        $year = (int)$data['year'];
        if ($year < 1900 || $year > 2030) {
            $errors[] = "Year must be between 1900 and 2030";
        }
    }
    
    if (!empty($data['rating'])) {
        $rating = (int)$data['rating'];
        if ($rating < 1 || $rating > 5) {
            $errors[] = "Rating must be between 1 and 5";
        }
    }
    
    return $errors;
}

// Search suggestions (for autocomplete - optional)
function getSearchSuggestions($term) {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("
            SELECT DISTINCT title 
            FROM watchlist_items 
            WHERE title LIKE ? 
            LIMIT 10
        ");
        $stmt->execute(["%$term%"]);
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    } catch (PDOException $e) {
        return [];
    }
}

// Get popular genres
function getPopularGenres() {
    global $pdo;
    
    try {
        $stmt = $pdo->query("
            SELECT genre, COUNT(*) as count 
            FROM watchlist_items 
            GROUP BY genre 
            ORDER BY count DESC 
            LIMIT 5
        ");
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        return [];
    }
}

// Export watchlist to CSV
function exportToCSV() {
    global $pdo;
    
    try {
        $stmt = $pdo->query("
            SELECT title, type, genre, year, status, rating, notes, date_added
            FROM watchlist_items 
            ORDER BY date_added DESC
        ");
        $items = $stmt->fetchAll();
        
        $filename = "watchlist_" . date('Y-m-d') . ".csv";
        
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        
        $output = fopen('php://output', 'w');
        
        // CSV headers
        fputcsv($output, ['Title', 'Type', 'Genre', 'Year', 'Status', 'Rating', 'Notes', 'Date Added']);
        
        // CSV data
        foreach ($items as $item) {
            fputcsv($output, [
                $item['title'],
                $item['type'],
                $item['genre'],
                $item['year'],
                $item['status'],
                $item['rating'],
                $item['notes'],
                $item['date_added']
            ]);
        }
        
        fclose($output);
        exit;
        
    } catch (PDOException $e) {
        $_SESSION['error'] = "Error exporting data: " . $e->getMessage();
        header("Location: index.php");
        exit;
    }
}

// Backup database
function backupWatchlist() {
    global $pdo;
    
    try {
        $stmt = $pdo->query("SELECT * FROM watchlist_items ORDER BY id");
        $items = $stmt->fetchAll();
        
        $backup = [
            'backup_date' => date('Y-m-d H:i:s'),
            'items' => $items
        ];
        
        $filename = "watchlist_backup_" . date('Y-m-d_H-i-s') . ".json";
        
        header('Content-Type: application/json');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        
        echo json_encode($backup, JSON_PRETTY_PRINT);
        exit;
        
    } catch (PDOException $e) {
        $_SESSION['error'] = "Error creating backup: " . $e->getMessage();
        header("Location: index.php");
        exit;
    }
}
?>