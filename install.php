<?php
// --- DATABASE CONFIGURATION ---
$db_host = '127.0.0.1';
$db_user = 'root';
$db_pass = 'root';
$db_name = 'quickkart_db';
$admin_user = 'admin';
$admin_pass = 'password123'; // Default password

// --- ESTABLISH CONNECTION ---
$conn = new mysqli($db_host, $db_user, $db_pass);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// --- STYLING ---
echo <<<HTML
<style>
    body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif; background-color: #f0f2f5; color: #333; line-height: 1.6; padding: 20px; }
    .container { max-width: 600px; margin: 40px auto; background: #fff; border-radius: 8px; box-shadow: 0 4px 8px rgba(0,0,0,0.1); padding: 30px; }
    .status { padding: 12px 15px; margin-bottom: 15px; border-radius: 5px; font-weight: 500; }
    .success { background-color: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
    .error { background-color: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
    .info { background-color: #d1ecf1; color: #0c5460; border: 1px solid #bee5eb; }
    h2 { text-align: center; color: #1a202c; border-bottom: 2px solid #e2e8f0; padding-bottom: 10px; margin-bottom: 20px; }
    a { display: inline-block; text-align: center; background-color: #4a5568; color: #fff; padding: 10px 20px; border-radius: 5px; text-decoration: none; margin-top: 20px; transition: background-color 0.3s; }
    a:hover { background-color: #2d3748; }
</style>
<div class="container">
    <h2>Quick Kart Installation</h2>
HTML;

// --- CREATE DATABASE ---
$sql_db = "CREATE DATABASE IF NOT EXISTS $db_name";
if ($conn->query($sql_db) === TRUE) {
    echo "<div class='status success'>Database '$db_name' created or already exists.</div>";
    $conn->select_db($db_name);
} else {
    die("<div class='status error'>Error creating database: " . $conn->error . "</div></div>");
}

// --- SQL TABLES SCHEMA ---
$sql_tables = "
CREATE TABLE IF NOT EXISTS `users` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(100) NOT NULL,
  `phone` VARCHAR(15) NOT NULL UNIQUE,
  `email` VARCHAR(100) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `address` TEXT,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS `admin` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `username` VARCHAR(50) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL
);

CREATE TABLE IF NOT EXISTS `categories` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(100) NOT NULL,
  `image` VARCHAR(255)
);

CREATE TABLE IF NOT EXISTS `products` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `cat_id` INT,
  `name` VARCHAR(255) NOT NULL,
  `description` TEXT,
  `price` DECIMAL(10, 2) NOT NULL,
  `stock` INT NOT NULL,
  `image` VARCHAR(255),
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`cat_id`) REFERENCES `categories`(`id`) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS `orders` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT,
  `total_amount` DECIMAL(10, 2) NOT NULL,
  `status` VARCHAR(50) DEFAULT 'Placed',
  `shipping_address` TEXT,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS `order_items` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `order_id` INT,
  `product_id` INT,
  `quantity` INT NOT NULL,
  `price` DECIMAL(10, 2) NOT NULL,
  FOREIGN KEY (`order_id`) REFERENCES `orders`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE CASCADE
);
";

// --- EXECUTE TABLE CREATION ---
if ($conn->multi_query($sql_tables)) {
    // Clear results from multi_query
    while ($conn->next_result()) {;}
    echo "<div class='status success'>All tables created successfully.</div>";
} else {
    die("<div class='status error'>Error creating tables: " . $conn->error . "</div></div>");
}


// --- INSERT DEFAULT ADMIN ---
$hashed_password = password_hash($admin_pass, PASSWORD_DEFAULT);
$check_admin_sql = "SELECT id FROM admin WHERE username = ?";
$stmt = $conn->prepare($check_admin_sql);
$stmt->bind_param("s", $admin_user);
$stmt->execute();
$stmt->store_result();

if ($stmt->num_rows === 0) {
    $insert_admin_sql = "INSERT INTO admin (username, password) VALUES (?, ?)";
    $stmt_insert = $conn->prepare($insert_admin_sql);
    $stmt_insert->bind_param("ss", $admin_user, $hashed_password);
    if ($stmt_insert->execute()) {
        echo "<div class='status info'>Default admin created.<br>Username: <b>$admin_user</b><br>Password: <b>$admin_pass</b></div>";
    } else {
        echo "<div class='status error'>Error creating admin: " . $stmt_insert->error . "</div>";
    }
    $stmt_insert->close();
} else {
    echo "<div class='status info'>Admin user already exists.</div>";
}
$stmt->close();

// --- CREATE UPLOADS FOLDER ---
$upload_dir = 'uploads';
if (!is_dir($upload_dir)) {
    if (mkdir($upload_dir, 0755, true)) {
        echo "<div class='status success'>'uploads' directory created.</div>";
    } else {
        echo "<div class='status error'>Failed to create 'uploads' directory. Please create it manually.</div>";
    }
} else {
    echo "<div class='status info'>'uploads' directory already exists.</div>";
}

$conn->close();

echo "<a href='login.php'>Go to User Login</a> <a href='admin/login.php' style='background-color: #38a169;'>Go to Admin Login</a></div>";

?>