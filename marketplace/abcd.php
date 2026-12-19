<?php
require_once("dbconnect.php");
if(isset($_POST['status']) && isset($_POST['product_id']))
{
    $productID = $_POST['product_id'];
    $status = $_POST['status'];
    if($status=="Accepted" || $status=="Rejected"){
        $sql = "UPDATE product SET status='$status' WHERE product_id='$productID'";
        mysqli_query($con, $sql);
    }
}
header("Location:approval.php");
?>