<?php
$nav=['dashboard'=>'Overview','buyer_orders'=>'My orders','bargaining'=>'Bargains','exchange'=>'My swaps'];
if($seller)$nav['buyer_orders']='My purchases';
if($seller)$nav+=['listings'=>'My listings','seller_orders'=>'Incoming orders','ratings'=>'Ratings'];
$nav+=['inbox'=>'Inbox','reports'=>'Reports','profile'=>'Profile'];
$staffNav=['users'=>'Members','approval'=>'Listings','admin_reviews'=>'Reviews','all_orders'=>'All orders','all_swaps'=>'All swaps','rules'=>'Store rules','activity'=>'Activity log'];
$bagCount=$uid?val('SELECT COUNT(*) FROM Cart JOIN `Contains` USING(cart_id) WHERE buyer_id=?',$uid):0;
$savedCount=$uid?val('SELECT COUNT(*) FROM Wishlist JOIN WishlistContains USING(wishlist_id) WHERE buyer_id=?',$uid):0;
$alerts=$uid?val('SELECT COUNT(*) FROM store_inbox WHERE recipient=? AND seen=0',$uid):0;
$titles=['homepage'=>'Pre-loved, re-loved','shop'=>'The rail','cart'=>'My bag','item'=>'Piece details','registration'=>'Create account'];
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?=h($titles[$page]??$nav[$page]??$staffNav[$page]??ucfirst($page))?> | thrift.</title>
<link rel="stylesheet" href="store.css?v=3"><script defer src="store.js"></script></head>
<body id="top">
<div class="strip">PRE-LOVED, RE-LOVED <i>✳</i> BUY · BARGAIN · EXCHANGE</div>
<header class="site">
<a class="brand" href="homepage.php">thrift<span>.</span></a>
<nav class="main">
<a href="shop.php">Shop all</a><a href="shop.php?mode=new">New in</a>
<a href="shop.php?mode=swap">Exchange</a>
<?php if($seller):?><a href="edit.php">Sell a piece</a><?php elseif(!$uid):?><a href="registration.php?role=seller">Sell a piece</a><?php else:?><a href="homepage.php#our-story">Our story</a><?php endif;?>
</nav>
<form class="search" action="shop.php" method="get" role="search"><input aria-label="Search the rail" placeholder="Search the rail" name="search" type="search" value="<?=h(getv('search'))?>"><button aria-label="Search"><?php icon('M17 17l5 5M19 10.5a8.5 8.5 0 1 1-17 0 8.5 8.5 0 1 1 17 0');?></button></form>
<nav class="tools">
<?php if($uid):?>
<a href="dashboard.php" title="Dashboard" aria-label="Dashboard"><?php icon('M16 7a4 4 0 1 1-8 0 4 4 0 1 1 8 0M4 21c0-9 16-9 16 0');?><span>Dashboard</span></a>
<a href="inbox.php" title="Notifications" aria-label="Notifications"><?php icon('M3 18h18l-2-3V9a7 7 0 0 0-14 0v6zM10 21q2 2 4 0');if($alerts)echo "<b>$alerts</b>";?></a>
<?php else:?><a href="login.php">Log in</a><a href="registration.php" class="join">Join us →</a><?php endif;?>
<a href="wishlist.php" aria-label="Wishlist" title="Wishlist"><?php icon('M12 21 3 12C-3 5 7-2 12 6 17-2 27 5 21 12Z');if($savedCount)echo "<b>$savedCount</b>";?></a>
<a href="cart.php" aria-label="My bag" title="My bag"><?php icon('M4 8h16l1 13H3zM8 10V6a4 4 0 0 1 8 0v4');if($bagCount)echo "<b>$bagCount</b>";?></a>
</nav></header>
<main class="<?=h($page)?>">
<?php if(!empty($_SESSION['flash'])):?>
<p role="status" class="flash <?=!empty($_SESSION['error'])?'bad':''?>"><?=h($_SESSION['flash'])?></p>
<?php unset($_SESSION['flash'],$_SESSION['error']);endif;
if($uid && (isset($nav[$page])||in_array($page,['edit','ratings'])||($admin&&isset($staffNav[$page])))){
    echo '<nav class="sub">';
    foreach($nav as $dest=>$label) linkTo($dest.'.php',$label,$page===$dest?'active':'');
    quick('logout',0,'Log out',[],'text');
    echo '</nav>';
    if($admin){
        echo '<nav class="sub staff"><strong>Store team</strong>';
        foreach($staffNav as $dest=>$label)linkTo($dest.'.php',$label,$page===$dest?'active':'');
        echo '</nav>';
    }
}
?>
