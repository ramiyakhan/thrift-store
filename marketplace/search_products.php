<?php
require_once("DBconnect.php");

$search = $_GET['search'] ?? "";
$min = $_GET['min_price'] ?? "";
$max = $_GET['max_price'] ?? "";
$category = $_GET['category'] ?? "";
$size = $_GET['size'] ?? "";
$condition = $_GET['condition'] ?? "";
$sort = $_GET['sort'] ?? "";
?>

<!DOCTYPE html>
<html>
<head>
    <title>Product Search</title>
</head>
<body>

    <h1>Search Products</h1>

    <form action="search_products.php" method="GET">

        <!-- Product Name -->
        <input type="text" name="search"
               placeholder="Enter product name"
               value="<?php echo htmlspecialchars($search); ?>">

        <!-- Minimum Price -->
        <input type="number" name="min_price"
               placeholder="Minimum price" min="0" step="0.01"
               value="<?php echo htmlspecialchars($min); ?>">

        <!-- Maximum Price -->
        <input type="number" name="max_price"
               placeholder="Maximum price" min="0" step="0.01"
               value="<?php echo htmlspecialchars($max); ?>">

        <!-- Category -->
        <input type="text" name="category"
               placeholder="Category"
               value="<?php echo htmlspecialchars($category); ?>">

        <!-- Size -->
        <input type="text" name="size"
               placeholder="Size"
               value="<?php echo htmlspecialchars($size); ?>">

        <!-- Condition -->
        <input type="text" name="condition"
               placeholder="Condition"
               value="<?php echo htmlspecialchars($condition); ?>">

        <!-- Sorting -->
        <select name="sort">

            <option value="">Default</option>

            <option value="low"
                <?php if ($sort == "low") echo "selected"; ?>>
                Price: Low to High
            </option>

            <option value="high"
                <?php if ($sort == "high") echo "selected"; ?>>
                Price: High to Low
            </option>

        </select>

        <input type="submit" value="Search">

        <a href="search_products.php">Reset Filters</a>

    </form>

    <br>

<?php

if (isset($_GET['search'])) {

    // Default price range

    if ($min == "") {
        $min = 0;
    }

    if ($max == "") {
        $max = 99999999.99;
    }

    // Validate the price range

    if (!is_numeric($min) || !is_numeric($max)
        || $min < 0 || $max < $min) {

        echo "Invalid price range.";

    } else {

        // Prepare search keywords

        $keyword = "%" . $search . "%";

        if ($category == "") {
            $category = "%";
        }

        if ($size == "") {
            $size = "%";
        }

        if ($condition == "") {
            $condition = "%";
        }

        // SQL query

        $sql = "SELECT * FROM products
                WHERE product_name LIKE ?
                AND status = 'approved'
                AND price BETWEEN ? AND ?
                AND category LIKE ?
                AND size LIKE ?
                AND product_condition LIKE ?";

        // Sorting

        if ($sort == "low") {
            $sql = $sql . " ORDER BY price ASC";
        }
        elseif ($sort == "high") {
            $sql = $sql . " ORDER BY price DESC";
        }

        // Execute query

        $stmt = mysqli_prepare($conn, $sql);

        mysqli_stmt_bind_param(
            $stmt,
            "sddsss",
            $keyword,
            $min,
            $max,
            $category,
            $size,
            $condition
        );

        mysqli_stmt_execute($stmt);

        $result = mysqli_stmt_get_result($stmt);

        // Display results

        if (mysqli_num_rows($result) > 0) {

            echo "<h2>Search Results</h2>";

            echo mysqli_num_rows($result) . " product(s) found";

            echo "<table border='1' cellpadding='10'>";

            echo "<tr>
                    <th>Product ID</th>
                    <th>Product Name</th>
                    <th>Category</th>
                    <th>Size</th>
                    <th>Condition</th>
                    <th>Price (Tk)</th>
                  </tr>";

            while ($row = mysqli_fetch_assoc($result)) {

                echo "<tr>";

                echo "<td>" . $row['product_id'] . "</td>";

                echo "<td>" . htmlspecialchars($row['product_name']) . "</td>";

                echo "<td>" . htmlspecialchars($row['category']) . "</td>";

                echo "<td>" . htmlspecialchars($row['size']) . "</td>";

                echo "<td>" . htmlspecialchars($row['product_condition']) . "</td>";

                echo "<td>" . $row['price'] . "</td>";

                echo "</tr>";
            }

            echo "</table>";

        } else {

            echo "No products found";
        }

        mysqli_stmt_close($stmt);
    }
}

?>

</body>
</html>