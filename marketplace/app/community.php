<?php
function communityAction($action,$id){
    global $uid,$admin,$newPaths;
    if($action==='offer'||$action==='respond'){
        $new=$action==='offer';
        $msg=param('message',500,false);
        $response=$new?'Offer':param('decision');
        if($new){
            $p=product($id,true);
            purchasable($p);
            must(!val("SELECT negotiation_id FROM negotiations WHERE product_id=? AND buyer_id=? AND status IN ('Accepted','Open')",$id,$uid),'Check your existing offer in Bargains.');
            $to=$p['user_id_seller'];
            sql("INSERT INTO negotiations(product_id,buyer_id,seller_id) VALUES(?,?,?)",$id,$uid,$to);
            $id=last_id();
        }else{
            $n=one("SELECT * FROM negotiations WHERE negotiation_id=? AND status='Open' FOR UPDATE",$id);
            must($n && ($uid==$n['buyer_id']||$uid==$n['seller_id']));
            $p=product($n['product_id'],true);
            $last=one('SELECT * FROM negotiation_offers WHERE negotiation_id=? ORDER BY offer_id DESC LIMIT 1',$id);
            must(available($p)&&$last && $last['sender_id']!=$uid && $last['offer_id']==field('last'),'Wait for the other person or refresh to see the latest offer.');
            $to=$last['sender_id'];
            must(in_array($response,['Accepted','Rejected','Counter']));
            if($response!=='Counter')sql('UPDATE negotiations SET status=?,accepted_amount=? WHERE negotiation_id=?',$response,$response==='Accepted'?$last['amount']:null,$id);
        }
        if($new||$response==='Counter'){
            $cost=price('amount');
            must($cost<=$p['price'] && (!$new || $cost<$p['price']),'Offer a lower price than the listing.');
            sql('INSERT INTO negotiation_offers(negotiation_id,sender_id,amount,message) VALUES(?,?,?,?)',$id,$uid,$cost,$msg);
            sql('UPDATE negotiations SET updated_at=NOW() WHERE negotiation_id=?',$id);
        }
        audit($response,"Bargain #$id",isset($cost)?money($cost):$response);
        notify($to,$response.' · '.$p['title'].(isset($cost)?' for '.money($cost):''),'bargaining.php');
        return ['bargaining.php','Bargain updated.'];
    }
    if($action==='swap'){
        $p=product($id,true);
        must(available($p)&&$p['desired_item'] && $uid!=$p['user_id_seller'],'Choose an available swap.');
        must(!val("SELECT request_id FROM exchange_requests WHERE requester_id=? AND requested_product_id=? AND status='Pending'",$uid,$id),'You already have an open request here.');
        $give=(int)field('give');$name=$details=$photo=null;
        if($give){
            $own=product($give,true);
            must(available($own)&&$uid==$own['user_id_seller'],'Select your own available item.');
        }else{
            $name=param('item_name');$details=param('item_details',600);
            allowText("$name $details");
            upload_photos($newPaths);
            must(count($newPaths)===1,'Add one photo of the piece you are offering.');
            $photo=$newPaths[0];
        }
        sql("INSERT INTO exchange_requests(requested_product_id,offered_product_id,requester_id,owner_id,message,item_name,item_details,photo) VALUES(?,?,?,?,?,?,?,?)",$id,$give?:null,$uid,$p['user_id_seller'],param('message',500,false),$name,$details,$photo);
        $request=last_id();
        audit('Requested swap',"Exchange #$request");
        notify($p['user_id_seller'],'New swap request for '.$p['title'],'exchange.php');
        return ['exchange.php','Exchange sent.'];
    }
    if($action==='exchange'){
        $r=one("SELECT * FROM exchange_requests WHERE request_id=? FOR UPDATE",$id);
        $next=param('decision');
        must($r);
        $pending=$r['status']==='Pending';
        $cancel=$next==='Cancelled';
        must(($pending && (($uid==$r['owner_id']&&in_array($next,['Accepted','Rejected'])) || ($uid==$r['requester_id']&&$cancel))) || ($admin&&$cancel&&($pending||$r['status']==='Accepted')));
        $why=$admin?param('reason',500):$next;
        $items=array_filter([$r['requested_product_id'],$r['offered_product_id']]);
        if($next==='Accepted'){
            must(val("SELECT user_id FROM `user` WHERE user_id=? AND access_state='Active'",$r['requester_id']),'Requester unavailable.');
            foreach($items as $key=>$pid){
                $p=product($pid,true);
                must(available($p)&&$p['user_id_seller']==$r[$key?'requester_id':'owner_id'],'One of these pieces is no longer available.');
                sql("UPDATE product SET status='Exchanged' WHERE product_id=?",$pid);
                closeOffers($pid,'An exchange was accepted.',$id);
            }
        }elseif(!$pending&&$cancel){
            foreach($items as $pid)sql("UPDATE product SET status='Accepted',visibility='Hidden' WHERE product_id=? AND status='Exchanged'",$pid);
        }
        sql("UPDATE exchange_requests SET status=? WHERE request_id=?",$next,$id);
        audit($next,"Exchange #$id",$why);
        foreach([$r['owner_id'],$r['requester_id']] as $to)notify($to,"Swap #$id · $next. $why",'exchange.php');
        return [$admin&&field('manage')?'all_swaps.php':'exchange.php','Swap updated.'];
    }
    if($action==='review'){
        $o=one("SELECT * FROM `Order` WHERE order_id=? AND buyer_id=?",$id,$uid);
        must($o,'An order is required.');
        $rating=(int)field('rating');$comment=param('comment',1000);$pid=(int)field('piece');
        must($rating>=1&&$rating<=5,'Select a rating.');
        if($pid){
            must(in_array($o['order_status'],['Delivered','Completed']) && val('SELECT product_id FROM Includes WHERE order_id=? AND product_id=?',$id,$pid),'Product reviews require delivery.');
            sql("INSERT INTO reviews(user_id,product_id,rating,comment,order_id,verified_purchase) VALUES(?,?,?,?,?,1)",$uid,$pid,$rating,$comment,$id);
        }else{
            must($o['order_status']!=='Cancelled','Cancelled orders do not qualify.');
            sql('INSERT INTO seller_reviews(reviewer_user_id,seller_id,order_id,rating,comment) VALUES(?,?,?,?,?)',$uid,$o['seller_id'],$id,$rating,$comment);
        }
        audit('Submitted review',"Order #$id",$pid?'Product #'.$pid:'Seller #'.$o['seller_id']);
        staff_alert("New review for order #$id.",'admin_reviews.php');
        return ['buyer_orders.php','Review sent for moderation.'];
    }
    if(in_array($action,['reply','moderateReview'])){
        $kind=param('kind');[$table,$pk]=reviewTable($kind);
        $r=reviewList($kind,'a.rid=?',[$id])[0]??null;
        must($r);
        if($action==='reply'){
            must($uid==$r['owner']&&$r['moderation_status']==='Approved');
            sql("UPDATE $table SET reply=? WHERE $pk=?",param('reply',1000),$id);
            audit('Replied',"$kind review #$id");
            notify($r['author'],'A seller replied to your review.','buyer_orders.php');
            return ['ratings.php','Reply published.'];
        }
        must($admin);
        $why=param('reason',500);$s=param('decision');
        must(in_array($s,['Approved','Flagged','Rejected','Removed']));
        if($s==='Approved'){
            $o=one("SELECT * FROM `Order` WHERE order_id=? AND buyer_id=? AND seller_id=? FOR UPDATE",$r['order_id'],$r['author'],$r['owner']);
            must($o && $o['order_status']!=='Cancelled','No qualifying order.');
            if($kind==='product')must(in_array($o['order_status'],['Delivered','Completed'])&&val('SELECT product_id FROM Includes WHERE product_id=? AND order_id=?',$r['product_id'],$o['order_id']),'No delivered order for this piece.');
        }
        sql("UPDATE $table SET moderation_status=?,moderated_by=?,moderation_note=?,moderated_at=NOW(),verified_purchase=? WHERE $pk=?",$s,$uid,$why,(int)($s==='Approved'),$id);
        audit($s,"$kind review #$id",$why);
        notify($r['author'],"Your $kind review was ".strtolower($s).". $why",'buyer_orders.php');
        if($s==='Approved')notify($r['owner'],'New rating published. You can reply now.','ratings.php');
        return ['admin_reviews.php','Review updated.'];
    }
    if($action==='report'){
        $kind=param('kind');
        $detail=param('details',1000);
        $snapshot=evidence($kind,$id);
        must($snapshot,'Select a valid subject.');
        sql("INSERT INTO store_reports(reporter,kind,target,details,evidence) VALUES(?,?,?,?,?)",$uid,$kind,$id,$detail,$snapshot);
        $number=last_id();
        audit('Filed report',"Report #$number");
        staff_alert("Report #$number · $kind #$id",'reports.php');
        return ['reports.php','Report sent. Track the decision here.'];
    }
    must($admin);
    $why=param('reason',500);
    if($action==='case'){
        $case=one("SELECT * FROM store_reports WHERE id=? AND state IN ('Open','Investigating') FOR UPDATE",$id);
        $s=param('decision');
        must($case && in_array($s,['Investigating','Resolved','Dismissed']));
        sql('UPDATE store_reports SET state=?,resolution=?,handled_by=? WHERE id=?',$s,$why,$uid,$id);
        audit($s,"Report #$id",$why);
        notify($case['reporter'],"Report #$id · $s. $why",'reports.php');
        return ['reports.php','Report updated.'];
    }
    if($action==='user'){
        $u=account($id);$s=param('decision');
        must($u&&!$u['staff']&&$uid!=$id);
        if(in_array($s,['Active','Suspended','Banned'])){
            sql('UPDATE `user` SET access_state=?,auth_version=auth_version+1 WHERE user_id=?',$s,$id);
        }elseif(in_array($s,['Verify','Unverify'])&&$u['selling']){
            sql("UPDATE `user` SET verified=? WHERE user_id=?",(int)($s==='Verify'),$id);
        }else must(in_array($s,['Warning','Message']));
        audit($s,"User #$id",$why);
        notify($id,"Store team · $s. $why");
        return ['users.php?id='.$id,'Account updated and message sent.'];
    }
    if($action==='announce'){
        sql("INSERT INTO store_inbox(recipient,body,destination) SELECT user_id,?,'inbox.php' FROM `user`",'Announcement · '.$why);
        audit('Announcement','All members',$why);
        return ['inbox.php','Announcement sent to all member inboxes.'];
    }
    if($action==='rules'){
        $kind=param('kind');
        must(in_array($kind,['Category','Condition','Size','Guideline','Banned item']));
        $cat=$kind==='Category';
        $table=$cat?'category':'store_rules';
        $pk=$cat?'category_id':'id';
        $col=$cat?'category_name':'label';
        $value=param('label',['Category'=>100,'Size'=>20,'Condition'=>30][$kind]??500);
        if($id){
            $old=one("SELECT * FROM $table WHERE $pk=? FOR UPDATE",$id);
            must($old && ($cat||$old['kind']===$kind));
            $enabled=field('enabled')?1:0;
            sql("UPDATE $table SET $col=?,enabled=? WHERE $pk=?",$value,$enabled,$id);
            $subject="$kind #$id ".($enabled?'enabled':'disabled');
        }else{
            if($cat)sql('INSERT INTO category(category_name) VALUES(?)',$value);
            else sql('INSERT INTO store_rules(kind,label) VALUES(?,?)',$kind,$value);
            $subject=$kind.' #'.last_id();
        }
        audit($id?'Changed rule':'Added rule',$subject,$value.' · '.$why);
        return ['rules.php','Rules saved.'];
    }
    throw new InvalidArgumentException('Unknown action.');
}
function evidence($kind,$id){
    global $uid,$admin;
    switch($kind){
        case 'Listing':$p=product($id);return $p?($p['title'].' · Seller #'.$p['user_id_seller'].' · '.$p['description']):'';
        case 'User':return val('SELECT name FROM `user` WHERE user_id=?',$id);
        case 'product':case 'seller':
            $r=reviewList($kind,"a.rid=? AND a.moderation_status='Approved'",[$id])[0]??null;
            return $r?'Author #'.$r['author'].' · '.$r['comment'].' · Reply '.$r['reply']:'';
        case 'Message':
            $r=one('SELECT o.* FROM negotiation_offers o JOIN negotiations n USING(negotiation_id) WHERE offer_id=? AND (buyer_id=? OR seller_id=? OR ?=1)',$id,$uid,$uid,(int)$admin);
            return $r?'From #'.$r['sender_id'].' · '.money($r['amount']).' · '.$r['message']:'';
        case 'Order':return val("SELECT CONCAT('Order #',order_id,' · ',order_status,' · BDT ',total_amount) FROM `Order` WHERE order_id=? AND (buyer_id=? OR seller_id=? OR ?=1)",$id,$uid,$uid,(int)$admin);
        case 'Exchange':return val("SELECT CONCAT('Swap #',request_id,' · ',status,' · From #',requester_id,' · ',COALESCE(message,'')) FROM exchange_requests WHERE request_id=? AND (requester_id=? OR owner_id=? OR ?=1)",$id,$uid,$uid,(int)$admin);
    }
    return '';
}
