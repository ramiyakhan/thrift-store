<?php
header('Location: item.php?id='.(int)($_GET['product_id']??0));exit;
