<?php
require_once("dbconnect.php");
$sql="SELECT p.product_id, p.description, p.condition, p.status, i.images FROM product p LEFT JOIN image_url i ON p.product_id = i.product_id WHERE p.status='Pending' ORDER BY p.product_id";
$result=mysqli_query($con, $sql);
?>
<!DOCTYPE html>
<html>
<head>
    <title>Admin Dashboard</title>

    <style>
        body {
            font-family: Arial;
            background-color: #f2f2f2;
            margin: 20px;
        }

        h2 {
            text-align: center;
        }

        .heading-row, .product-row {
            display: flex;
            align-items: center;
            padding: 15px;
            background-color: white;
            border-bottom: 1px solid #ddd;
        }

        .heading-row {
            font-weight: bold;
            background-color: #ddd;
        }

        .product-id, .condition, .description,
        .images, .actions {
            width: 20%;
        }

        .product-row img {
            width: 70px;
            height: 70px;
            object-fit: cover;
        }

        .accept {
            background-color: green;
            color: white;
            padding: 8px 12px;
            border: none;
            cursor: pointer;
        }

        .reject {
            background-color: red;
            color: white;
            padding: 8px 12px;
            border: none;
            cursor: pointer;
        }
    </style>
</head>
<body>
<h2>Product Approval Dashboard</h2>
<div class="heading-row">
<div class="product-id">Product ID</div>
<div class="condition">Condition</div>
<div class="description">Description</div>
<div class="images">Image</div>
<div class="actions">Actions</div>
</div>
<?php
$previousID = "";
while($row = mysqli_fetch_array($result))
{
?>
<div class="product-row">
<div class="product-id">
<?php echo $row['product_id']; ?>
</div>
<div class="condition">
<?php echo $row['condition']; ?>
</div>
<div class="description">
<?php echo $row['description']; ?>
</div>
<div class="images">
<img src="<?php echo $row['images']; ?>">
</div>
<div class="actions">
<?php
if($previousID != $row['product_id']){
	?>
    <form action="abcd.php" method="POST"> <input type="hidden" name="product_id" value="<?php echo $row['product_id']; ?>">

            <button type="submit" name="status"
                    value="Accepted" class="accept">
                Accept
            </button>

            <button type="submit" name="status"
                    value="Rejected" class="reject">
                Reject
            </button>

        </form>

        <?php
        }

        $previousID = $row['product_id'];
        ?>
</div>
</div>
<?php
}
?>

</body>
</html>