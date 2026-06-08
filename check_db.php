<?php
include 'c:/xampp/htdocs/CoffieCorner/component/conect.php';

try {
    $q = $conn->query("DESCRIBE orders");
    $columns = $q->fetchAll(PDO::FETCH_ASSOC);
    print_r($columns);
    
    // Check if payment_proof exists
    $has_payment_proof = false;
    foreach($columns as $col) {
        if($col['Field'] == 'payment_proof') {
            $has_payment_proof = true;
        }
    }
    
    if(!$has_payment_proof) {
        $conn->query("ALTER TABLE orders ADD COLUMN payment_proof VARCHAR(255) NULL AFTER method");
        echo "Added payment_proof column to orders table.\n";
    } else {
        echo "payment_proof column already exists.\n";
    }
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>
