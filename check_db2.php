<?php
include 'c:/xampp/htdocs/CoffieCorner/component/conect.php';

try {
    $q = $conn->query("DESCRIBE sellers");
    print_r($q->fetchAll(PDO::FETCH_ASSOC));
    
    $q2 = $conn->query("DESCRIBE couriers");
    print_r($q2->fetchAll(PDO::FETCH_ASSOC));
    
    // Check and add columns for users, sellers, couriers
    $tables = ['users', 'sellers', 'couriers'];
    foreach($tables as $table) {
        try {
            $conn->query("ALTER TABLE `$table` ADD COLUMN reset_token VARCHAR(64) NULL");
            $conn->query("ALTER TABLE `$table` ADD COLUMN reset_expires DATETIME NULL");
            echo "Added reset_token and reset_expires to $table\n";
        } catch (Exception $e) {
            echo "Column exists in $table or error: " . $e->getMessage() . "\n";
        }
    }
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>
