<?php
// index.php - Main application file
session_start();
require_once 'config.php';
require_once 'functions.php';

// Handle CRUD operations
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'create':
                createItem($_POST);
                break;
            case 'update':
                updateItem($_POST['id'], $_POST);
                break;
            case 'delete':
                deleteItem($_POST['id']);
                break;
        }
    }
}

// Get filter parameters
$search = $_GET['search'] ?? '';
$status_filter = $_GET['status'] ?? '';
$genre_filter = $_GET['genre'] ?? '';
$type_filter = $_GET['type'] ?? '';

// Fetch filtered items
$watchlist = getFilteredItems($search, $status_filter, $genre_filter, $type_filter);
$stats = getStats();

// Handle edit mode
$edit_item = null;
if (isset($_GET['edit'])) {
    $edit_item = getItemById($_GET['edit']);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Watchlist - PHP CRUD</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            background: white;
            border-radius: 15px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            overflow: hidden;
        }

        .header {
            background: linear-gradient(45deg, #2c3e50, #34495e);
            color: white;
            padding: 30px;
            text-align: center;
        }

        .header h1 {
            font-size: 2.5rem;
            margin-bottom: 10px;
        }

        .main-content {
            padding: 30px;
        }

        .form-section {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 25px;
            margin-bottom: 30px;
            border-left: 5px solid #667eea;
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 20px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
        }

        .form-group label {
            color: #555;
            margin-bottom: 8px;
            font-weight: 600;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            padding: 12px;
            border: 2px solid #e1e8ed;
            border-radius: 8px;
            font-size: 16px;
        }

        .btn {
            padding: 12px 25px;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            text-align: center;
        }

        .btn-primary {
            background: linear-gradient(45deg, #667eea, #764ba2);
            color: white;
        }

        .btn-secondary {
            background: #6c757d;
            color: white;
            padding: 8px 16px;
            font-size: 14px;
        }

        .btn-danger {
            background: #dc3545;
            color: white;
            padding: 8px 16px;
            font-size: 14px;
        }

        .stats {
            display: flex;
            gap: 20px;
            margin-bottom: 25px;
            flex-wrap: wrap;
        }

        .stat-card {
            background: linear-gradient(45deg, #667eea, #764ba2);
            color: white;
            padding: 20px;
            border-radius: 10px;
            text-align: center;
            flex: 1;
            min-width: 150px;
        }

        .stat-number {
            font-size: 2rem;
            font-weight: bold;
        }

        .filters {
            display: flex;
            gap: 15px;
            margin-bottom: 25px;
            flex-wrap: wrap;
        }

        .filters input,
        .filters select {
            padding: 10px;
            border: 2px solid #e1e8ed;
            border-radius: 6px;
        }

        .watchlist-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 20px;
        }

        .watchlist-item {
            background: white;
            border: 1px solid #e1e8ed;
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .item-title {
            font-size: 1.3rem;
            font-weight: bold;
            color: #2c3e50;
            margin-bottom: 10px;
        }

        .item-type {
            background: #667eea;
            color: white;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
        }

        .item-details {
            margin: 15px 0;
            color: #666;
        }

        .item-detail {
            margin-bottom: 8px;
            display: flex;
            justify-content: space-between;
        }

        .status-badge {
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 600;
        }

        .status-want { background: #ffeaa7; color: #d63031; }
        .status-watching { background: #74b9ff; color: white; }
        .status-completed { background: #00b894; color: white; }

        .item-actions {
            display: flex;
            gap: 10px;
            margin-top: 15px;
        }

        .notes {
            background: #f8f9fa;
            padding: 12px;
            border-radius: 6px;
            margin: 10px 0;
            font-style: italic;
        }

        .success {
            background: #d4edda;
            color: #155724;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            border: 1px solid #c3e6cb;
        }

        .error {
            background: #f8d7da;
            color: #721c24;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            border: 1px solid #f5c6cb;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🎬 My Watchlist</h1>
            <p>PHP CRUD Application with MySQL Database</p>
        </div>

        <div class="main-content">
            <!-- Success/Error Messages -->
            <?php if (isset($_SESSION['success'])): ?>
                <div class="success">
                    <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
                </div>
            <?php endif; ?>

            <?php if (isset($_SESSION['error'])): ?>
                <div class="error">
                    <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
                </div>
            <?php endif; ?>

            <!-- Add/Edit Form -->
            <div class="form-section">
                <h2><?php echo $edit_item ? 'Edit Movie/Show' : 'Add New Movie/Show'; ?></h2>
                <form method="POST">
                    <input type="hidden" name="action" value="<?php echo $edit_item ? 'update' : 'create'; ?>">
                    <?php if ($edit_item): ?>
                        <input type="hidden" name="id" value="<?php echo $edit_item['id']; ?>">
                    <?php endif; ?>

                    <div class="form-grid">
                        <div class="form-group">
                            <label for="title">Title *</label>
                            <input type="text" id="title" name="title" value="<?php echo $edit_item['title'] ?? ''; ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="type">Type *</label>
                            <select id="type" name="type" required>
                                <option value="">Select Type</option>
                                <option value="Movie" <?php echo ($edit_item['type'] ?? '') === 'Movie' ? 'selected' : ''; ?>>Movie</option>
                                <option value="TV Show" <?php echo ($edit_item['type'] ?? '') === 'TV Show' ? 'selected' : ''; ?>>TV Show</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="genre">Genre *</label>
                            <select id="genre" name="genre" required>
                                <option value="">Select Genre</option>
                                <?php 
                                $genres = ['Action', 'Comedy', 'Drama', 'Horror', 'Romance', 'Sci-Fi', 'Thriller', 'Documentary', 'Animation', 'Fantasy'];
                                foreach ($genres as $genre): 
                                ?>
                                    <option value="<?php echo $genre; ?>" <?php echo ($edit_item['genre'] ?? '') === $genre ? 'selected' : ''; ?>><?php echo $genre; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="year">Release Year</label>
                            <input type="number" id="year" name="year" min="1900" max="2030" value="<?php echo $edit_item['year'] ?? ''; ?>">
                        </div>
                        <div class="form-group">
                            <label for="status">Watch Status *</label>
                            <select id="status" name="status" required>
                                <option value="Want to Watch" <?php echo ($edit_item['status'] ?? 'Want to Watch') === 'Want to Watch' ? 'selected' : ''; ?>>Want to Watch</option>
                                <option value="Watching" <?php echo ($edit_item['status'] ?? '') === 'Watching' ? 'selected' : ''; ?>>Currently Watching</option>
                                <option value="Completed" <?php echo ($edit_item['status'] ?? '') === 'Completed' ? 'selected' : ''; ?>>Completed</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="rating">Personal Rating (1-5)</label>
                            <select id="rating" name="rating">
                                <option value="">Not Rated</option>
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <option value="<?php echo $i; ?>" <?php echo ($edit_item['rating'] ?? '') == $i ? 'selected' : ''; ?>>
                                        <?php echo str_repeat('⭐', $i) . " ($i)"; ?>
                                    </option>
                                <?php endfor; ?>
                            </select>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="notes">Personal Notes</label>
                        <textarea id="notes" name="notes" rows="3"><?php echo $edit_item['notes'] ?? ''; ?></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary">
                        <?php echo $edit_item ? 'Update Item' : 'Add to Watchlist'; ?>
                    </button>
                    <?php if ($edit_item): ?>
                        <a href="index.php" class="btn btn-secondary" style="margin-left: 10px;">Cancel</a>
                    <?php endif; ?>
                </form>
            </div>

            <!-- Stats -->
            <div class="stats">
                <div class="stat-card">
                    <div class="stat-number"><?php echo $stats['total']; ?></div>
                    <div>Total Items</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $stats['completed']; ?></div>
                    <div>Completed</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $stats['watching']; ?></div>
                    <div>Currently Watching</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $stats['want']; ?></div>
                    <div>Want to Watch</div>
                </div>
            </div>

            <!-- Filters -->
            <form method="GET" class="filters">
                <input type="text" name="search" placeholder="Search titles..." value="<?php echo htmlspecialchars($search); ?>">
                <select name="status">
                    <option value="">All Status</option>
                    <option value="Want to Watch" <?php echo $status_filter === 'Want to Watch' ? 'selected' : ''; ?>>Want to Watch</option>
                    <option value="Watching" <?php echo $status_filter === 'Watching' ? 'selected' : ''; ?>>Currently Watching</option>
                    <option value="Completed" <?php echo $status_filter === 'Completed' ? 'selected' : ''; ?>>Completed</option>
                </select>
                <select name="genre">
                    <option value="">All Genres</option>
                    <?php foreach ($genres as $genre): ?>
                        <option value="<?php echo $genre; ?>" <?php echo $genre_filter === $genre ? 'selected' : ''; ?>><?php echo $genre; ?></option>
                    <?php endforeach; ?>
                </select>
                <select name="type">
                    <option value="">All Types</option>
                    <option value="Movie" <?php echo $type_filter === 'Movie' ? 'selected' : ''; ?>>Movies</option>
                    <option value="TV Show" <?php echo $type_filter === 'TV Show' ? 'selected' : ''; ?>>TV Shows</option>
                </select>
                <button type="submit" class="btn btn-secondary">Filter</button>
                <a href="index.php" class="btn btn-secondary">Clear</a>
            </form>

            <!-- Watchlist Items -->
            <div class="watchlist-grid">
                <?php if (empty($watchlist)): ?>
                    <div style="grid-column: 1/-1; text-align: center; padding: 60px; color: #666;">
                        <h3>No items found</h3>
                        <p>Add some movies or TV shows to get started!</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($watchlist as $item): ?>
                        <div class="watchlist-item">
                            <div class="item-title"><?php echo htmlspecialchars($item['title']); ?></div>
                            <span class="item-type"><?php echo htmlspecialchars($item['type']); ?></span>
                            
                            <div class="item-details">
                                <div class="item-detail">
                                    <span>Genre:</span>
                                    <span><?php echo htmlspecialchars($item['genre']); ?></span>
                                </div>
                                <?php if ($item['year']): ?>
                                <div class="item-detail">
                                    <span>Year:</span>
                                    <span><?php echo $item['year']; ?></span>
                                </div>
                                <?php endif; ?>
                                <div class="item-detail">
                                    <span>Status:</span>
                                    <span class="status-badge status-<?php echo strtolower(str_replace(' ', '', $item['status'])); ?>">
                                        <?php echo $item['status']; ?>
                                    </span>
                                </div>
                                <div class="item-detail">
                                    <span>Rating:</span>
                                    <span><?php echo $item['rating'] ? str_repeat('⭐', $item['rating']) : 'Not Rated'; ?></span>
                                </div>
                                <div class="item-detail">
                                    <span>Added:</span>
                                    <span><?php echo date('M j, Y', strtotime($item['date_added'])); ?></span>
                                </div>
                            </div>

                            <?php if ($item['notes']): ?>
                                <div class="notes">"<?php echo htmlspecialchars($item['notes']); ?>"</div>
                            <?php endif; ?>

                            <div class="item-actions">
                                <a href="?edit=<?php echo $item['id']; ?>" class="btn btn-secondary">Edit</a>
                                <form method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this item?')">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?php echo $item['id']; ?>">
                                    <button type="submit" class="btn btn-danger">Delete</button>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>