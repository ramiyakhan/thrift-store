<?php
session_start();
require_once("dbconnect.php");

if(isset($_POST['seller_id']) && isset($_POST['shipping_address']))
{
    $buyerID = $_SESSION['buyer_id'];
    $sellerID = $_POST['seller_id'];
    $shippingAddress = $_POST['shipping_address'];

    $sql = "SELECT cart_id FROM Cart
            WHERE buyer_id = '$buyerID'";

    $result = mysqli_query($con, $sql);
    $cart = mysqli_fetch_array($result);

    $cartID = $cart['cart_id'];

    $sql = "SELECT p.product_id, p.status, f.price
            FROM Contains c
            INNER JOIN Product p
            ON c.product_id = p.product_id
            INNER JOIN ForSale f
            ON p.product_id = f.product_id
            WHERE c.cart_id = '$cartID'
            AND p.user_id_Seller = '$sellerID'";

    $result = mysqli_query($con, $sql);

    $total = 0;
    $available = true;
    $products = array();

    while($row = mysqli_fetch_array($result))
    {
        if($row['status'] != "Available")
        {
            $available = false;
        }

        $total = $total + $row['price'];
        $products[] = $row['product_id'];
    }

    if($available == true && count($products) > 0)
    {
        $sql = "INSERT INTO Order
                (order_date, total_amount, order_status,
                 shipping_address, buyer_id)
                VALUES
                (NOW(), '$total', 'Pending',
                 '$shippingAddress', '$buyerID')";

        $result = mysqli_query($con, $sql);

        if(mysqli_affected_rows($con) > 0)
        {
            $orderID = mysqli_insert_id($con);

            foreach($products as $productID)
            {
                $sql = "INSERT INTO Includes
                        VALUES ('$orderID', '$productID')";

                mysqli_query($con, $sql);

                $sql = "DELETE FROM Contains
                        WHERE cart_id = '$cartID'
                        AND product_id = '$productID'";

                mysqli_query($con, $sql);
            }

            header("Location: buyer_orders.php");
            exit();
        }
    }
    else
    {
        echo "Sorry! One or more products are no longer available.";
        echo "<br><a href='cart.php'>Back to Cart</a>";
    }
}
else
{
    header("Location: checkout.php");
    exit();
}
?>