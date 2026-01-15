<?php
session_start();
if(!isset($_SESSION['admin'])){
    header("Location: login.php");
    exit;
}

// DB Connection
$conn = new mysqli("127.0.0.1","root","","sales_db",3307);
if($conn->connect_error){ die("Connection failed: ".$conn->connect_error); }

// DELETE
if(isset($_GET['delete'])){
    $id = $_GET['delete'];
    $conn->query("DELETE FROM sales WHERE id=$id");
    header("Location: index.php");
    exit;
}

// EDIT
$edit_mode = false;
if(isset($_GET['edit'])){
    $edit_id = $_GET['edit'];
    $edit_mode = true;
    $res = $conn->query("SELECT * FROM sales WHERE id=$edit_id");
    $edit_row = $res->fetch_assoc();
}

// ADD / UPDATE
if(isset($_POST['submit'])){
    $pname = $_POST['product_name'];
    $customer = $_POST['customer_name'];
    $cat = $_POST['category'];
    $qty = $_POST['quantity'];
    $price = $_POST['price'];
    $date = $_POST['sale_date'];

    $total = $qty * $price;

    if($edit_mode){
        $conn->query("UPDATE sales SET 
            customer_name='$customer',
            product_name='$pname',
            category='$cat',
            quantity=$qty,
            price=$price,
            sale_date='$date'
            WHERE id=$edit_id");
        header("Location: index.php");
        exit;
    } else {
        $conn->query("INSERT INTO sales (customer_name, product_name, category, quantity, price, sale_date)
                      VALUES ('$customer','$pname','$cat',$qty,$price,'$date')");
        // SweetAlert notification for high sales
        if($total>10000){
            echo "<script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script>
            <script>
            Swal.fire({
                icon: 'success',
                title: 'High Sale!',
                text: 'A sale of ₹$total has been added.',
                timer: 4000,
                showConfirmButton: false
            });
            </script>";
        }
    }
}

// SEARCH
$search = '';
if(isset($_GET['search'])){
    $search = $_GET['search'];
    $sales_query = "SELECT * FROM sales WHERE customer_name LIKE '%$search%' ORDER BY sale_date DESC";
} else {
    $sales_query = "SELECT * FROM sales ORDER BY sale_date DESC";
}
$sales_res = $conn->query($sales_query);

// Top 10 high-spending customers
$top_customers_res = $conn->query("
    SELECT customer_name, SUM(quantity*price) as total_spent 
    FROM sales 
    GROUP BY customer_name 
    ORDER BY total_spent DESC 
    LIMIT 10
");

// Monthly revenue for chart
$months = $totals = [];
$res_chart = $conn->query("SELECT DATE_FORMAT(sale_date,'%Y-%m') as month, SUM(quantity*price) as total 
                           FROM sales GROUP BY month ORDER BY month");
while($row = $res_chart->fetch_assoc()){
    $months[] = $row['month'];
    $totals[] = $row['total'];
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Professional Sales Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.1/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            background: linear-gradient(to right, #667eea, #764ba2);
            font-family: 'Segoe UI', sans-serif;
            min-height: 100vh;
        }
        .container {
            background:#fff; 
            padding:30px; 
            border-radius:15px; 
            box-shadow:0 15px 50px rgba(0,0,0,0.3); 
            margin-top: 30px;
        }
        h2{
            text-align:center; 
            margin-bottom:30px; 
            color:#333;
        }
        .card-section {
            margin-bottom: 30px;
        }
        table th, table td{
            text-align:center; 
            vertical-align: middle;
        }
        .btn-edit{
            background-color:#0d6efd; 
            color:white;
            border-radius: 50px;
        }
        .btn-edit:hover{
            background-color:#0b5ed7; 
        }
        .btn-delete{
            background-color:#dc3545; 
            color:white;
            border-radius: 50px;
        }
        .btn-delete:hover{
            background-color:#bb2d3b;
        }
        .form-control, .form-select{
            border-radius: 10px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        .input-group .btn{
            border-radius: 0 10px 10px 0;
        }
        .total-revenue{
            background: #f1f5f9;
            padding: 20px;
            border-radius: 15px;
            text-align: center;
            font-size: 1.3rem;
            font-weight: bold;
            color: #0d6efd;
        }
        .top-customers table{
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        canvas{
            background:#f1f5f9;
            border-radius:15px;
            padding:10px;
        }
    </style>
</head>
<body>
<div class="container">
    <h2><i class="fas fa-chart-line"></i> Sales Dashboard</h2>

    <!-- Add/Edit Form -->
    <div class="card card-section shadow-sm">
        <div class="card-body">
            <form method="POST" class="row g-3">
                <div class="col-md-4">
                    <input type="text" name="product_name" class="form-control" placeholder="Product Name" 
                           value="<?php echo $edit_mode?$edit_row['product_name']:''; ?>" required>
                </div>
                <div class="col-md-4">
                    <input type="text" name="customer_name" class="form-control" placeholder="Customer Name" 
                           value="<?php echo $edit_mode?$edit_row['customer_name']:''; ?>" required>
                </div>
                <div class="col-md-4">
                    <select name="category" class="form-select" required>
                        <option value="Electronics" <?php if($edit_mode && $edit_row['category']=='Electronics') echo 'selected'; ?>>Electronics</option>
                        <option value="Clothing" <?php if($edit_mode && $edit_row['category']=='Clothing') echo 'selected'; ?>>Clothing</option>
                        <option value="Grocery" <?php if($edit_mode && $edit_row['category']=='Grocery') echo 'selected'; ?>>Grocery</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <input type="number" name="quantity" class="form-control" placeholder="Quantity" 
                           value="<?php echo $edit_mode?$edit_row['quantity']:''; ?>" required>
                </div>
                <div class="col-md-2">
                    <input type="number" step="0.01" name="price" class="form-control" placeholder="Price" 
                           value="<?php echo $edit_mode?$edit_row['price']:''; ?>" required>
                </div>
                <div class="col-md-3">
                    <input type="date" name="sale_date" class="form-control" 
                           value="<?php echo $edit_mode?$edit_row['sale_date']:''; ?>" required>
                </div>
                <div class="col-md-3">
                    <button type="submit" name="submit" class="btn btn-success w-100">
                        <?php echo $edit_mode?'Update Sale':'Add Sale'; ?> <i class="fas fa-plus-circle"></i>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Search Bar -->
    <form method="GET" class="mb-3">
        <div class="input-group">
            <input type="text" name="search" class="form-control" placeholder="Search by Customer Name" 
                   value="<?php echo htmlspecialchars($search); ?>">
            <button class="btn btn-primary" type="submit"><i class="fas fa-search"></i> Search</button>
            <a href="index.php" class="btn btn-secondary"><i class="fas fa-sync-alt"></i> Reset</a>
        </div>
    </form>

    <!-- Total Revenue -->
    <div class="total-revenue mb-4">
        Total Revenue: ₹ <?php
            $totalRevenue = 0;
            while($rowCheck = $sales_res->fetch_assoc()){
                $totalRevenue += $rowCheck['quantity']*$rowCheck['price'];
            }
            echo $totalRevenue;
        ?>
    </div>

    <!-- Sales Table -->
    <div class="card card-section shadow-sm mb-4">
        <div class="card-body table-responsive">
            <table class="table table-hover table-striped">
                <thead class="table-dark">
                    <tr>
                        <th>ID</th>
                        <th>Customer</th>
                        <th>Product</th>
                        <th>Category</th>
                        <th>Qty</th>
                        <th>Price</th>
                        <th>Total</th>
                        <th>Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php
                // Reset the sales query
                $sales_res = $conn->query($sales_query);
                while($row = $sales_res->fetch_assoc()){
                    $total = $row['quantity']*$row['price'];
                    echo "<tr>
                            <td>{$row['id']}</td>
                            <td>{$row['customer_name']}</td>
                            <td>{$row['product_name']}</td>
                            <td>{$row['category']}</td>
                            <td>{$row['quantity']}</td>
                            <td>{$row['price']}</td>
                            <td>$total</td>
                            <td>{$row['sale_date']}</td>
                            <td>
                                <a href='index.php?edit={$row['id']}' class='btn btn-sm btn-edit'><i class='fas fa-edit'></i> Edit</a>
                                <a href='index.php?delete={$row['id']}' onclick=\"return confirm('Are you sure?')\" class='btn btn-sm btn-delete'><i class='fas fa-trash'></i> Delete</a>
                            </td>
                          </tr>";
                }
                ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Top 10 Customers -->
    <div class="card card-section shadow-sm mb-4 top-customers">
        <div class="card-body">
            <h4><i class="fas fa-users"></i> Top 10 High-Spending Customers</h4>
            <table class="table table-striped table-hover">
                <thead class="table-dark">
                    <tr><th>Customer</th><th>Total Spent</th></tr>
                </thead>
                <tbody>
                <?php while($row=$top_customers_res->fetch_assoc()){
                    echo "<tr><td>{$row['customer_name']}</td><td>₹ {$row['total_spent']}</td></tr>";
                } ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Monthly Revenue Chart -->
    <div class="card card-section shadow-sm">
        <div class="card-body">
            <h4><i class="fas fa-chart-bar"></i> Monthly Revenue</h4>
            <canvas id="revenueChart"></canvas>
        </div>
    </div>
</div>

<script>
const ctx = document.getElementById('revenueChart').getContext('2d');
new Chart(ctx,{
    type:'bar',
    data:{
        labels: <?php echo json_encode($months); ?>,
        datasets:[{
            label:'Revenue (₹)',
            data: <?php echo json_encode($totals); ?>,
            backgroundColor:'rgba(102,126,234,0.7)',
            borderColor:'rgba(102,126,234,1)',
            borderWidth:1
        }]
    },
    options:{
        responsive:true,
        scales:{y:{beginAtZero:true}}
    }
});
</script>

</body>
</html>
