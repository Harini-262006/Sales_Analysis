<?php
$conn = new mysqli("127.0.0.1", "root", "", "sales_db", 3307);

if ($conn->connect_error) {
    die("FAILED: " . $conn->connect_error);
}

echo "MYSQL CONNECTED SUCCESSFULLY";
