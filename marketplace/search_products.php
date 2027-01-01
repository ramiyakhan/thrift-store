<?php
header('Location: '.(isset($_GET['mine'])?'listings.php':'shop.php?'.http_build_query($_GET)));exit;
