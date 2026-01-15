<?php
$conn = new mysqli("localhost", "root", "", "sales_db", 3307);
if ($conn->connect_error) {
    die("FAILED");
}
echo "CONNECTED SUCCESSFULLY";
?>
