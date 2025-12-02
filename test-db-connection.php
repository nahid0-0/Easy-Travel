<?php
// Load configuration
require_once __DIR__ . '/config.local.php';

// Database configuration from config file
$host = DB_HOST;
$dbname = DB_NAME;
$username = DB_USER;
$password = DB_PASS;

echo "<h2>Database Connection Test</h2>";

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<p style='color: green;'>✓ Database connection successful!</p>";
    
    // Test tables
    echo "<h3>Tables in database:</h3>";
    $stmt = $pdo->query("SHOW TABLES");
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    echo "<ul>";
    foreach ($tables as $table) {
        echo "<li>$table</li>";
    }
    echo "</ul>";
    
    // Count users
    echo "<h3>Current data:</h3>";
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM users");
    $count = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "<p>Total users: " . $count['count'] . "</p>";
    
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM admin_profiles");
    $count = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "<p>Admin profiles: " . $count['count'] . "</p>";
    
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM customer_profiles");
    $count = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "<p>Customer profiles: " . $count['count'] . "</p>";
    
    // List users
    echo "<h3>Registered users:</h3>";
    $stmt = $pdo->query("SELECT id, name, email, role, status, created_at FROM users ORDER BY created_at DESC");
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (count($users) > 0) {
        echo "<table border='1' cellpadding='5' style='border-collapse: collapse;'>";
        echo "<tr><th>ID</th><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th>Created</th></tr>";
        foreach ($users as $user) {
            echo "<tr>";
            echo "<td>" . $user['id'] . "</td>";
            echo "<td>" . htmlspecialchars($user['name']) . "</td>";
            echo "<td>" . htmlspecialchars($user['email']) . "</td>";
            echo "<td>" . $user['role'] . "</td>";
            echo "<td>" . $user['status'] . "</td>";
            echo "<td>" . $user['created_at'] . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p>No users registered yet.</p>";
    }
    
} catch(PDOException $e) {
    echo "<p style='color: red;'>✗ Database connection failed: " . $e->getMessage() . "</p>";
}
?>
<style>
    body { font-family: Arial, sans-serif; margin: 20px; }
    table { margin-top: 10px; }
    th { background: #333; color: white; }
    tr:nth-child(even) { background: #f2f2f2; }
</style>
