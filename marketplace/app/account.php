<?php
if($page==='profile'){
    heading('Your details',$role.' · Profile');
    startForm('profile',0,'stack editor');
        echo '<div class="fields">';
        foreach(['name'=>'Full name','phone'=>'Phone','email'=>'Email','city'=>'City','street'=>'Street','house'=>'House / apartment'] as $key=>$label){
            inputBox($key,$label,$me[$key]??'',$key==='email'?'email':'text',true,$key==='email'&&($me['email']??'')===LOCAL_ADMIN_EMAIL?'readonly':'');
        }
        echo '</div>';
    inputBox('current','Current password to save','','password',true,'autocomplete="current-password"');
    inputBox('password','New password · leave blank to keep current','','password',false,'minlength="8" maxlength="72" autocomplete="new-password"');
    finish('Save changes');return;
}
if($page==='inbox'){
    heading('Inbox',$role.' · Notifications');
    if($admin){
        echo '<details class="panel"><summary>Send an announcement</summary>';startForm('announce');
        area('reason','Message to every member');finish('Send to everyone');echo '</details>';
    }
    quick('read',0,'Mark all read');
    noticeList();return;
}
heading($admin?'Store overview':'Hello, '.explode(' ',$me['name'])[0],$role.' dashboard');
$metrics=[];
if($admin){
    $metrics=[
    ['Total users',val('SELECT COUNT(*) FROM `user`'),'users'],
    ['Active listings',val("SELECT COUNT(*) FROM product JOIN `user` ON user_id=user_id_seller JOIN category USING(category_id) WHERE status='Accepted' AND visibility='Public' AND access_state='Active' AND enabled=1"),'approval'],
    ['Sales',money(val("SELECT COALESCE(SUM(total_amount-refund),0) FROM `Order` WHERE order_status IN ('Delivered','Completed','Refunded','Returned')")),'all_orders'],
    ['Exchanges',val('SELECT COUNT(*) FROM exchange_requests'),'all_swaps'],
    ['Open reports',val("SELECT COUNT(*) FROM store_reports WHERE state IN ('Open','Investigating')"),'reports'],
    ['Reviews to check',val("SELECT (SELECT COUNT(*) FROM reviews WHERE moderation_status='Pending')+(SELECT COUNT(*) FROM seller_reviews WHERE moderation_status='Pending')"),'admin_reviews.php?status=Pending'],
    ['Awaiting approval',val("SELECT COUNT(*) FROM product WHERE status='Pending' AND visibility='Public'"),'approval.php?status=Pending'],
    ['Pending orders',val("SELECT COUNT(*) FROM `Order` WHERE order_status='Pending'"),'all_orders.php?status=Pending']];
}elseif($seller){
    echo '<div class="line">';linkTo('edit.php','Pass a piece on →','button');linkTo('ratings.php',stars($uid).' · Your reviews','under');echo '</div>';
    $metrics=[
        ['Active listings',val("SELECT COUNT(*) FROM product JOIN category USING(category_id) WHERE user_id_seller=? AND visibility='Public' AND status='Accepted' AND enabled=1",$uid),'listings'],
        ['Incoming orders',val("SELECT COUNT(*) FROM `Order` WHERE seller_id=? AND order_status IN ('Pending','Accepted','Packed','Shipped')",$uid),'seller_orders'],
        ['Earnings',money(val("SELECT COALESCE(SUM(total_amount-refund),0) FROM `Order` WHERE seller_id=? AND order_status IN ('Delivered','Completed','Refunded','Returned')",$uid)),'seller_orders'],
        ['Open offers',val("SELECT COUNT(*) FROM negotiations WHERE seller_id=? AND status='Open'",$uid),'bargaining'],
        ['Swap requests',val("SELECT COUNT(*) FROM exchange_requests WHERE owner_id=? AND status='Pending'",$uid),'exchange']];
}else{
    $metrics=[
        ['My orders',val('SELECT COUNT(*) FROM `Order` WHERE buyer_id=?',$uid),'buyer_orders'],
        ['Active bargains',val("SELECT COUNT(*) FROM negotiations WHERE buyer_id=? AND status IN ('Open','Accepted')",$uid),'bargaining'],
        ['Exchange requests',val("SELECT COUNT(*) FROM exchange_requests WHERE requester_id=? AND status='Pending'",$uid),'exchange'],
        ['Saved pieces',$savedCount,'wishlist'],['New messages',$alerts,'inbox']];
}
echo '<div class="metrics">';
foreach($metrics as [$label,$count,$dest])echo '<a href="'.h(str_contains($dest,'.php')?$dest:$dest.'.php').'"><small>'.h($label).' →</small><strong>'.h($count).'</strong></a>';
echo '</div>';
if($admin){
    $returns=val("SELECT COUNT(*) FROM `Order` WHERE return_state='Requested'");
    if($returns)linkTo('all_orders.php?status=Returns',$returns.' open return requests →','button');
}
echo '<div class="two"><div class="panel"><h3>'.($seller?'Incoming orders':'Recent orders').'</h3>';
$orders=rows("SELECT * FROM `Order` ".($admin?'':($seller?'WHERE seller_id='.$uid:'WHERE buyer_id='.$uid))." ORDER BY order_id DESC LIMIT 6");
if(!$orders)echo '<p>Orders will appear here.</p>';
foreach($orders as $o){
    $target=$admin?'all_orders':($seller?'seller_orders':'buyer_orders');
    linkTo($target.'.php#order'.$o['order_id'],'#'.$o['order_id'].' · '.$o['order_status'].' · '.money($o['total_amount']).' →','noticeRow');
}
echo '</div><div class="panel"><h3>Notifications</h3>';noticeList('LIMIT 4');echo '</div></div>';
if($admin){echo '<h2>Recent activity</h2>';logList('1',[],'LIMIT 10');}
elseif($seller){
    echo '<h2>On your rail</h2>';
    foreach(rows('SELECT * FROM product WHERE user_id_seller=? ORDER BY product_id DESC LIMIT 6',$uid) as $row)
        linkTo('listings.php',$row['title'].' · '.($row['visibility']==='Public'?$row['status']:$row['visibility']),'noticeRow');
}else{echo '<h2>New on the rail</h2>';productGrid(latest('',[],'p.product_id DESC','LIMIT 4'));}
