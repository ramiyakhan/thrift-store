<?php
session_start();
require_once("dbconnect.php");

if(!isset($_SESSION['buyer_id']))
{
    header("Location: test_login.php");
    exit();
}

$buyerID = $_SESSION['buyer_id'];

$sql = "SELECT cart_id FROM Cart
        WHERE buyer_id = '$buyerID'";

$result = mysqli_query($con, $sql);
$cart = mysqli_fetch_array($result);

if(!$cart)
{
    echo "Your cart is empty.";
    exit();
}

$cartID = $cart['cart_id'];

$sql = "SELECT p.product_id, p.title, p.status,
               p.user_id_Seller, f.price
        FROM Contains c
        INNER JOIN Product p
        ON c.product_id = p.product_id
        INNER JOIN ForSale f
        ON p.product_id = f.product_id
        WHERE c.cart_id = '$cartID'
        ORDER BY p.user_id_Seller";

$result = mysqli_query($con, $sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Checkout</title>
    <link rel="stylesheet" href="checkout.css">
</head>
<body>

<h1>Checkout</h1>

<?php
if(mysqli_num_rows($result) > 0)
{
    $previousSeller = "";

    while($row = mysqli_fetch_array($result))
    {
        if($previousSeller != $row['user_id_Seller'])
        {
            if($previousSeller != "")
            {
                echo "</div>";
            }

            $sellerID = $row['user_id_Seller'];
?>

            <div class="order-box">

            <h2>Order for Seller <?php echo $sellerID; ?></h2>

            <form action="place_order.php" method="POST">

                <input type="hidden" name="seller_id"
                       value="<?php echo $sellerID; ?>">

                <p>
                    Product: <?php echo $row['title']; ?>
                </p>

                <p>
                    Price: <?php echo $row['price']; ?>
                </p>

<?php
            $previousSeller = $row['user_id_Seller'];
        }
        else
        {
?>

                <p>
                    Product: <?php echo $row['title']; ?>
                </p>

                <p>
                    Price: <?php echo $row['price']; ?>
                </p>

<?php
        }
    }
?>

                <label>Shipping Address</label>

                <textarea name="shipping_address" required></textarea>

                <input type="submit" value="Place Order">

            </form>

            </div>

<?php
}
else
{
    echo "<p>Your cart is empty.</p>";
}
?>

<a href="cart.php">Back to Cart</a>

</body>
</html>