<?php
// All writes run in the request transaction. Handlers return [redirect, message].
function act($action,$id){
    global $uid,$admin,$seller,$me,$newPaths;
    if($action==='login'){
        must(!$uid,'Sign out before switching accounts.');
        $name=param('login',254);
        $pass=is_string($_POST['password']??null)?$_POST['password']:'';
        $special=strcasecmp($name,'admin')===0;
        $user=account($special?LOCAL_ADMIN_EMAIL:$name,'email');
        $hash=$user['password']??INSTALL_HASH;
        $valid=strlen($pass)<=72 && strpos($pass,"\0")===false && password_verify($pass,$hash);
        // Allow whitespace accidentally copied with the initial local password only.
        if(!$valid && $special && strlen($pass)<150 && !str_contains($pass,"\0")){
            $clean=preg_replace('/^[\s\p{Z}\x{FEFF}]+|[\s\p{Z}\x{FEFF}]+$/u','',$pass);
            if($clean!==null && $clean!==$pass && strlen($clean)<=72 && password_verify($clean,INSTALL_HASH) && password_verify($clean,$hash)){
                $valid=true;
                $pass=$clean;
            }
        }
        must($valid && ($special||$user),'Incorrect email, username or password. Please try again.');
        if(!$user && $special){
            $user=createStoreAdmin($pass);
        }
        must(!$special||$user['staff'],'This account has no administrator access.');
        must($user['access_state']==='Active','This account is currently '.strtolower($user['access_state']).'.');
        return signIn($user);
    }
    if($action==='register'||$action==='profile'){
        $create=$action==='register';
        must($create?!$uid:$uid);
        $name=param('name');$email=param('email',254);
        must(filter_var($email,FILTER_VALIDATE_EMAIL) && (strcasecmp($email,LOCAL_ADMIN_EMAIL)!==0 || (!$create && $me['email']===LOCAL_ADMIN_EMAIL)), 'Choose a valid email.');
        $info=[$name,$email,param('phone',30),param('city'),param('street',150),param('house',50)];
        $pass=is_string($_POST['password']??null)?$_POST['password']:'';
        if($create||$pass!=='') must(strlen($pass)>=8 && strlen($pass)<=72 && strpos($pass,"\0")===false,'Use a password of 8 to 72 bytes.');
        if($create){
            $type=param('role');
            must(in_array($type,['buyer','seller']),'Select Buyer or Seller.');
            $info[]=password_hash($pass,PASSWORD_DEFAULT);
            sql('INSERT INTO `user`(name,email,phone,city,street,house,password) VALUES(?,?,?,?,?,?,?)',...$info);
            $id=last_id();
            sql("INSERT INTO $type(user_id) VALUES(?)",$id);
            return signIn(account($id),'Registered');
        }
        must(password_verify((string)($_POST['current']??''),$me['password']),'Enter your current password.');
        if($me['email']===LOCAL_ADMIN_EMAIL) must($email===$me['email'],'The local admin login is fixed.');
        $info[]=$uid;
        sql("UPDATE `user` SET name=?,email=?,phone=?,city=?,street=?,house=? WHERE user_id=?",...$info);
        if($pass!==''){
            sql("UPDATE `user` SET password=?,auth_version=auth_version+1 WHERE user_id=?",password_hash($pass,PASSWORD_DEFAULT),$uid);
            $_SESSION['version']++;
            session_regenerate_id(true);
        }
        audit('Updated profile','Account #'.$uid,$pass!==''?'Changed account password':'Edited contact or delivery details');
        return ['profile.php','Your changes are saved.'];
    }
    must($uid,'Please sign in first.');
    if($action==='logout'){
        audit('Signed out','Account #'.$uid);
        $_SESSION=[];session_regenerate_id(true);
        return ['homepage.php','Signed out.'];
    }
    if($action==='read'){
        sql("UPDATE store_inbox SET seen=1 WHERE recipient=?",$uid);
        audit('Read notifications','Inbox');
        return ['inbox.php','Marked all as read.'];
    }
    if(in_array($action,['save','unsave','bag','move','unbag'])){
        $wish=in_array($action,['save','unsave']);
        [$head,$body,$column]=$wish?['Wishlist','WishlistContains','wishlist_id']:['Cart','`Contains`','cart_id'];
        if(!in_array($action,['unsave','unbag'])){
            $p=product($id,true);
            if($wish) must(available($p) && $uid!=$p['user_id_seller'],'This item cannot be saved.');
            else purchasable($p);
        }
        sql("INSERT IGNORE INTO $head (buyer_id) VALUES (?)",$uid);
        $key=val("SELECT $column FROM $head WHERE buyer_id=?",$uid);
        if(in_array($action,['unsave','unbag'])) sql("DELETE FROM $body WHERE $column=? AND product_id=?",$key,$id);
        else sql("INSERT IGNORE INTO $body ($column,product_id) VALUES (?,?)",$key,$id);
        if($action==='move') sql('DELETE wc FROM WishlistContains wc JOIN Wishlist w USING(wishlist_id) WHERE buyer_id=? AND product_id=?',$uid,$id);
        audit(['save'=>'Saved','unsave'=>'Unsaved','bag'=>'Added to bag','unbag'=>'Removed from bag','move'=>'Moved to bag'][$action],'Listing #'.$id);
        return [$wish?'wishlist.php':'cart.php',['save'=>'Saved to your wishlist.','unsave'=>'Removed from wishlist.','bag'=>'In your bag.','unbag'=>'Removed from bag.','move'=>'Moved to your bag.'][$action]];
    }
    if($action==='checkout'){
        $lines=bag(true);
        must($lines && hash_equals(bag_key($lines),field('quote')),'Your bag or a price changed. Please review the total again.');
        $address=param('address',500);$billing=field('separate')?param('billing',500):$address;
        $contact=param('name').' · '.param('phone',30);
        $note=param('note',250,false);
        foreach($lines as $p){purchasable($p);$groups[$p['user_id_seller']][]=$p;}
        foreach($groups as $who=>$pieces){
            $total=array_sum(array_map(fn($p)=>round($p['cost']*100),$pieces))/100;
            sql("INSERT INTO `Order`(buyer_id,seller_id,total_amount,shipping_address,billing,contact,delivery_note) VALUES(?,?,?,?,?,?,?)",$uid,$who,$total,$address,$billing,$contact,$note);
            $order=last_id();
            foreach($pieces as $p){
                $pid=$p['product_id'];
                must(sql("UPDATE product SET status='Reserved' WHERE product_id=? AND status='Accepted'",$pid)->affected_rows===1,'This piece is already reserved.');
                sql('INSERT INTO Includes(order_id,product_id,price_at_purchase) VALUES(?,?,?)',$order,$pid,$p['cost']);
                sql('DELETE c FROM `Contains` c JOIN Cart USING(cart_id) WHERE buyer_id=? AND product_id=?',$uid,$pid);
                sql("UPDATE negotiations SET status='Purchased' WHERE product_id=? AND buyer_id=? AND status='Accepted'",$pid,$uid);
                closeOffers($pid,'The item has been reserved.');
            }
            history($order,'Pending','Checkout');
            audit('Placed order','Order #'.$order,money($total).' · cash on delivery');
            notify($who,'New order #'.$order.' · '.money($total).' waiting for confirmation.','seller_orders.php');
            notify($uid,'Order #'.$order.' placed. You can now review the seller.','buyer_orders.php');
        }
        return ['buyer_orders.php','Order placed. Follow delivery here.'];
    }
    if($action==='order'){
        $o=one('SELECT * FROM `Order` WHERE order_id=? FOR UPDATE',$id);
        $next=param('status');$manage=field('manage')==='1';
        must($o && isset(orderActions($o,$manage)[$next]),'This action is no longer available.');
        $reason=param('reason',500,$manage||in_array($next,['Requested','Rejected','Cancelled']))?:$next;
        $refund=in_array($next,['Refunded','Returned']);
        if(in_array($next,['Requested','Declined'])){
            sql("UPDATE `Order` SET return_state=?,return_note=? WHERE order_id=?",$next,$reason,$id);
            if($next==='Requested') staff_alert("Return request for order #$id. ".$reason,'all_orders.php');
        }else{
            sql("UPDATE `Order` SET order_status=? WHERE order_id=?",$next,$id);
            if($refund) sql("UPDATE `Order` SET refund=total_amount,return_state=?,return_note=? WHERE order_id=?",$next,$reason,$id);
            $stock=['Rejected'=>'Accepted','Cancelled'=>'Accepted','Delivered'=>'Sold','Returned'=>'Returned'][$next]??null;
            if($stock) sql("UPDATE product p JOIN Includes i USING(product_id) SET p.status=? WHERE i.order_id=? AND p.status IN ('Reserved','Sold')",$stock,$id);
        }
        history($id,$next,$reason);
        foreach([$o['seller_id'],$o['buyer_id']] as $to) notify($to,"Order #$id · $next".($reason!==$next?" · $reason":""),$to==$o['seller_id']?'seller_orders.php':'buyer_orders.php');
        audit($next,'Order #'.$id,$reason);
        return [$manage?'all_orders.php':($uid==$o['seller_id']?'seller_orders.php':'buyer_orders.php'),$refund?'Full refund recorded in the demo ledger. No money was transferred.':'Order updated.'];
    }
    if($action==='samples')return submitSamples();
    if($action==='listing'){
        must($seller||($admin&&$id));
        $p=$id?product($id,true):null;
        must(!$id||($p && ($admin||($p['user_id_seller']==$uid && $p['visibility']==='Public' && in_array($p['status'],['Accepted','Pending','Rejected'])))),'This listing cannot be edited.');
        $title=param('title');$description=param('description',3000);
        $category=(int)field('category');$condition=param('condition',30);$size=param('size',20);
        $brand=param('brand',50,false);$swap=param('swap',255,false);
        $cost=field('price')!==''?price():null;
        must($cost||$swap,'Set a price, describe your desired swap, or do both.');
        must(val('SELECT category_id FROM category WHERE category_id=? AND enabled=1',$category) && in_array($condition,rules('Condition')) && in_array($size,rules('Size')),'Select a current category, size and condition.');
        allowText("$title $description $brand $swap");
        upload_photos($newPaths);
        must($newPaths || ($id && val("SELECT COUNT(*) FROM image_url WHERE product_id=?",$id)),'Include at least one photo.');
        $reason=$admin?param('reason',500):($id?'Seller revision':'New listing');
        if($id){
            sql('UPDATE product SET title=?,description=?,category_id=?,`condition`=?,size=?,brand=? WHERE product_id=?',$title,$description,$category,$condition,$size,$brand,$id);
            if(!$admin) sql("UPDATE product SET status='Pending',user_id_admin=NULL WHERE product_id=?",$id);
            closeOffers($id,'The listing details changed.');
            if($newPaths)sql('DELETE FROM image_url WHERE product_id=?',$id);
            sql('DELETE FROM forsale WHERE product_id=?',$id);
            sql('DELETE FROM forexchange WHERE product_id=?',$id);
        }else{
            sql("INSERT INTO product(title,description,category_id,`condition`,size,brand,user_id_seller,listing_date,status) VALUES(?,?,?,?,?,?,?,CURDATE(),'Pending')",$title,$description,$category,$condition,$size,$brand,$uid);
            $id=last_id();
        }
        foreach($newPaths as $photo) sql('INSERT INTO image_url(product_id,images) VALUES(?,?)',$id,$photo);
        if($cost)sql('INSERT INTO forsale(product_id,price) VALUES(?,?)',$id,$cost);
        if($swap)sql('INSERT INTO forexchange(product_id,desired_item) VALUES(?,?)',$id,$swap);
        audit($p?'Edited listing':'Listed item',"Listing #$id",$reason);
        if($admin)notify($p['user_id_seller'],"Your listing #$id was edited. $reason",'listings.php');
        else staff_alert("Listing #$id needs approval.",'approval.php');
        return [$admin?'approval.php':'listings.php',$admin?'Listing updated.':'Sent for approval.'];
    }
    if($action==='moderate'){
        $p=product($id,true);$s=param('decision');
        must($p && ($admin||($p['user_id_seller']==$uid && $s==='Removed' && in_array($p['status'],['Pending','Accepted','Rejected']))));
        $why=$admin?param('reason',500):'Seller removed item';
        if(in_array($s,['Accepted','Rejected'])){
            must($admin && in_array($p['status'],['Pending','Accepted','Rejected']));
            sql("UPDATE product SET status=?, user_id_admin=?,visibility='Public' WHERE product_id=?",$s,$uid,$id);
        }else{
            must(in_array($s,['Flagged','Hidden','Removed','Public']));
            sql('UPDATE product SET visibility=? WHERE product_id=?',$s,$id);
        }
        if(!in_array($s,['Accepted','Public']))closeOffers($id,'The listing is no longer available.');
        audit($s,"Listing #$id",$why);
        notify($p['user_id_seller'],"Listing #$id · $s. $why",'listings.php');
        return [$admin?'approval.php':'listings.php','Listing updated.'];
    }
    return communityAction($action,$id);
}
function signIn($user,$event='Signed in'){
    global $uid,$admin;
    session_regenerate_id(true);
    $uid=(int)$user['user_id'];$admin=(bool)$user['staff'];
    $dest=$_SESSION['after']??'dashboard.php';
    $_SESSION=['id'=>$uid,'version'=>$user['auth_version']];
    audit($event,'Account #'.$uid);
    return [$admin?'dashboard.php':$dest,'Welcome, '.$user['name'].'.'];
}
