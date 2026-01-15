<?php
include "db.php";

$id = $_POST['id'];
$qty = $_POST['quantity'];
$price = $_POST['price'];

$query = "UPDATE sales SET 
quantity='$qty', price='$price' 
WHERE id='$id'";

mysqli_query($conn, $query);
?>
