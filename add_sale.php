<?php
include "db.php";

$product = $_POST['product'];
$category = $_POST['category'];
$qty = $_POST['quantity'];
$price = $_POST['price'];
$date = $_POST['date'];

$query = "INSERT INTO sales 
(product_name, category, quantity, price, sale_date)
VALUES ('$product','$category','$qty','$price','$date')";

mysqli_query($conn, $query);
?>
