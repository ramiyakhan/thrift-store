<?php
session_start();
require_once("dbconnect.php");

$buyerID = $_SESSION['buyer_id'];

$sql = "SELECT * FROM Order
        WHERE buyer_id = '$buyerID'
        ORDER BY order_id DESC";

$result = mysqli_query($con, $sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>My Orders</title>
    <link rel="stylesheet" href="checkout.css">
</head>
<body>

<h1>My Orders</h1>

<?php
if(mysqli_num_rows($result) > 0)
{
    while($row = mysqli_fetch_array($result))
    {
?>

    <div class="order-box">

        <h2>Order #<?php echo $row['order_id']; ?></h2>

        <p>Date: <?php echo $row['order_date']; ?></p>

        <p>Total: <?php echo $row['total_amount']; ?></p>

        <p>Shipping Address:
            <?php echo $row['shipping_address']; ?>
        </p>

        <p>Status: <?php echo $row['order_status']; ?></p>

        <?php
        if($row['order_status'] == "Pending")
        {
            echo "<p>Waiting for seller approval.</p>";
        }
        else if($row['order_status'] == "Accepted")
        {
            echo "<p>Your order has been accepted!</p>";
            echo "<a href='#'>Proceed to Payment</a>";
        }
        else if($row['order_status'] == "Rejected")
        {
            echo "<p>Your order was rejected.</p>";
        }
        ?>

    </div>

<?php
    }
}
else
{
    echo "<p>No orders found.</p>";
}
?>

<a href="cart.php">Back to Cart</a>

</body>
</html>
