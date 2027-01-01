<?php
header('Location: seller.php?id='.(int)($_GET['seller_id']??0));exit;
