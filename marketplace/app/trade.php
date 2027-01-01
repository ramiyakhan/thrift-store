<?php
if($page==='edit'){
    $p=$detail?product($detail):null;
    must($detail?($p&&($admin||($seller&&$p['user_id_seller']==$uid))):$seller,'You need a seller account to list a piece.');
    heading($p?'Edit piece':'Pass a piece on',$admin?'Store team':'Your rail','Add a price for sales, a swap preference for exchanges, or both.');
    startForm('listing',$detail,'stack editor',true);
    inputBox('title','Item title',$p['title']??'');
    area('description','Details and signs of wear',$p['description']??'',3000);
    echo '<div class="fields">';
    dropdown('category','Category',categoryOptions(),$p['category_id']??'');
    inputBox('brand','Brand (optional)',$p['brand']??'','text',false);
    foreach(['size'=>'Size','condition'=>'Condition'] as $k=>$label){
        $options=rules($label);
        dropdown($k,$label,choices($options),$p[$k]??'');
    }
    inputBox('price','Sale price · ৳',$p['price']??'','number',false,'min="0.01" step="0.01"');
    inputBox('swap','Open to swaps? What would you like?',$p['desired_item']??'','text',false);
    echo '</div>';
    if($p){echo '<div class="line">';foreach(imagesFor($detail) as $src)renderPhoto($src,$p['title'],'thumb');echo '</div>';}
    echo '<label>'.($p?'Replace all photos (optional)':'Add photos').' · 1–5 JPG, PNG or WebP
        <input type="file" multiple name="images[]" accept="image/jpeg,image/png,image/webp" '.($p?'':'required').'></label><div id="preview" class="line"></div>';
    if($admin)inputBox('reason','Reason for edit');
    echo '<small>Changes close outstanding offers. Seller edits return to the approval queue.</small>';
    finish($admin?'Save changes':'Submit for approval →');return;
}
if(in_array($page,['approval','listings'])){
    $all=$page==='approval';
    heading($all?'Manage listings':'Your listings',$all?'Moderation':'Seller workspace');
    if(!$all){
        linkTo('edit.php','Pass a piece on →','button');
        if(!val("SELECT id FROM store_events WHERE actor=? AND action_name='Submitted samples'",$uid)){
            echo '<details class="samples"><summary>Try the store with four sample pieces</summary><p>Submit the hoodie, jacket, sweater and overshirt from our homepage as your listings. An admin must approve them before they appear in the shop.</p>';
            quick('samples',0,'Submit four samples');
            echo '</details>';
        }
    }
    $filter=getv('status');
    echo '<form class="line filterBar">';
    inputBox('search','Find a title, seller or listing number',getv('search'),'search',false);
    dropdown('status','Status',choices(['Pending','Accepted','Rejected','Reserved','Sold','Exchanged','Returned','Flagged','Hidden','Removed']),$filter,false,'All');
    submit('Filter');echo '</form>';
    $q="SELECT p.*,u.name,f.price,x.desired_item,c.enabled FROM product p JOIN `user` u ON u.user_id=p.user_id_seller JOIN category c USING(category_id) LEFT JOIN forsale f USING(product_id) LEFT JOIN forexchange x USING(product_id) WHERE 1";
    $params=[];
    if(!$all){$q.=" AND p.user_id_seller=? AND p.visibility<>'Removed'";$params[]=$uid;}
    if($filter){$q.=in_array($filter,['Flagged','Hidden','Removed'])?' AND p.visibility=?':" AND p.visibility='Public' AND p.status=?";$params[]=$filter;}
    if(getv('search')!==''){$q.=" AND CONCAT_WS(' ',p.title,u.name,p.product_id) LIKE ?";$params[]='%'.getv('search').'%';}
    $items=rows($q." ORDER BY (p.status='Pending') DESC,p.product_id DESC",...$params);
    if(!$items)emptyState('No listings here yet.','');
    foreach($items as $p){
        $id=$p['product_id'];$editable=in_array($p['status'],['Pending','Accepted','Rejected']);
        echo '<article id="listing'.$id.'" class="panel row">';thumb($id,$p['title']);echo '<div><div class="between">';
        linkTo('item.php?id='.$id,'#'.$id.' · '.$p['title'],'title');
        pill(($p['status']==='Accepted'?'Available':$p['status']).($p['visibility']!=='Public'?' · '.$p['visibility']:'').(!$p['enabled']?' · Category disabled':''));
        echo '</div><p>'.h($p['name'].' · '.$p['size'].' · '.($p['price']?money($p['price']):'Swap only').' · '.$p['listing_date']).'</p>';
        if($all||($editable&&$p['visibility']==='Public'))linkTo('edit.php?id='.$id,'Edit listing →','under');
        if($all){
            echo '<p>'.h($p['description']).'</p>';
            if($p['desired_item'])echo '<p>Wants to swap for '.h($p['desired_item']).'</p>';
            startForm('moderate',$id,'line');
            inputBox('reason','Reason');
            $choices=$editable?['Accepted'=>'Approve','Rejected'=>'Reject']:[];
            $choices+=['Flagged'=>'Flag','Hidden'=>'Hide','Removed'=>'Remove'];
            if($p['visibility']!=='Public')$choices['Public']='Restore';
            foreach($choices as $s=>$label)submit($label,'light','decision',$s);
            echo '</form>';
        }elseif($editable){
            echo '<details><summary>Delete listing</summary><p>Remove this item from the rail? Past transaction records will remain.</p>';
            quick('moderate',$id,'Confirm deletion',['decision'=>'Removed']);echo '</details>';
        }
        echo '</div></article>';
    }
    return;
}
if($page==='bargaining'){
    heading('Bargains','Negotiations','Open a sale listing to start a bargain. Once accepted, your price follows you to checkout.');
    $deals=rows("SELECT n.*,p.title,f.price,b.name buyer,s.name seller FROM negotiations n JOIN product p USING(product_id) LEFT JOIN forsale f USING(product_id)
        JOIN `user` b ON b.user_id=n.buyer_id JOIN `user` s ON s.user_id=n.seller_id WHERE n.buyer_id=? OR n.seller_id=? ORDER BY n.updated_at DESC,n.negotiation_id DESC",$uid,$uid);
    if(!$deals)emptyState('No offers yet.');
    foreach($deals as $n){
        $id=$n['negotiation_id'];$buy=$uid==$n['buyer_id'];
        echo '<article class="panel"><div class="between">';
        linkTo('item.php?id='.$n['product_id'],$n['title'].' · '.money($n['price']),'title');pill($n['status']);
        echo '</div><p>'.h('Bargain #'.$id.' · '.($buy?'Seller '.$n['seller']:'Buyer '.$n['buyer'])).'</p>';
        $last=null;
        foreach(rows("SELECT * FROM negotiation_offers WHERE negotiation_id=? ORDER BY offer_id",$id) as $msg){
            $last=$msg;$mine=$uid==$msg['sender_id'];
            echo '<div class="bubble '.($mine?'mine':'').'"><small>'.h(($mine?'You':($buy?$n['seller']:$n['buyer'])).' · '.$msg['created_at']).'</small><strong>'.money($msg['amount']).'</strong>'.h($msg['message']);
            if(!$mine)reportForm('Message',$msg['offer_id'],'Report message');
            echo '</div>';
        }
        if($last && $n['status']==='Open'){
            if($last['sender_id']==$uid)echo '<p>Waiting for a response.</p>';
            else{
                $data=['last'=>$last['offer_id']];
                echo '<div class="line">';
                quick('respond',$id,'Accept '.money($last['amount']),$data+['decision'=>'Accepted'],'');
                quick('respond',$id,'Reject',$data+['decision'=>'Rejected']);echo '</div>';
                startForm('respond',$id,'line',false,$data+['decision'=>'Counter']);
                inputBox('amount','Counteroffer · ৳','','number',true,'step="0.01" min="0.01"');
                inputBox('message','Message (optional)','','text',false);
                finish('Counter','light');
            }
        }elseif($n['status']==='Accepted'&&$buy)quick('bag',$n['product_id'],'Add to bag · '.money($n['accepted_amount']),[],'');
        echo '</article>';
    }
    return;
}
if(in_array($page,['exchange','all_swaps'])){
    $all=$page==='all_swaps';
    heading($all?'All exchanges':'Your exchanges','Swap desk');
    linkTo('shop.php?mode=swap','Browse swaps →','button');
    $requests=rows("SELECT r.*,p.title,b.name requester,s.name owner FROM exchange_requests r JOIN product p ON p.product_id=r.requested_product_id
      JOIN `user` b ON b.user_id=r.requester_id JOIN `user` s ON s.user_id=r.owner_id ".($all?'':'WHERE requester_id='.$uid.' OR owner_id='.$uid)." ORDER BY r.request_id DESC");
    if(!$requests)emptyState('No swaps yet. Choose an item and open “Offer an exchange”.','');
    foreach($requests as $r){
        $id=$r['request_id'];$own=$r['owner_id']==$uid;
        echo '<article class="panel" id="swap'.$id.'"><div class="between"><h3>'.h('Swap #'.$id.' · '.$r['requester'].' ↔ '.$r['owner']).'</h3>';
        pill($r['status']);echo '</div><div class="two"><div class="row">';
        thumb($r['requested_product_id'],$r['title']);
        linkTo('item.php?id='.$r['requested_product_id'],'Requested · '.$r['title'],'under');
        echo '</div><div class="row">';
        if($r['offered_product_id']){
            $offer=product($r['offered_product_id']);
            thumb($offer['product_id'],$offer['title']);linkTo('item.php?id='.$offer['product_id'],'Offered · '.$offer['title'],'under');
        }else{
            if($src=safe_photo_src($r['photo']??''))echo '<a href="'.h($src).'"><img class="thumb" src="'.h($src).'" alt="Offered item"></a>';
            echo '<div><strong>Offered · '.h($r['item_name']).'</strong><p>'.h($r['item_details']).'</p></div>';
        }
        echo '</div></div><p>'.h($r['message']).'</p>';
        if($r['status']==='Accepted'&&!$all){
            $other=account($own?$r['requester_id']:$r['owner_id']);
            echo '<p>Arrange handover with '.h($other['name'].' · '.$other['email']).'</p>';
        }
        if($r['status']==='Pending'||($all&&$r['status']==='Accepted')){
            startForm('exchange',$id,'line',false,['manage'=>(int)$all]);
            if($admin)inputBox('reason','Reason');
            if($own&&!$all){
                submit('Accept swap','','decision','Accepted');submit('Reject','light','decision','Rejected');
            }else submit('Cancel swap','light','decision','Cancelled');
            echo '</form>';
        }
        if(!$all)reportForm('Exchange',$id,'Report swap or dispute handover');
        echo '</article>';
    }
    return;
}
if($page==='ratings'){
    heading('Your ratings',stars($uid));
    foreach(['seller','product'] as $kind){
        echo '<h2>'.ucfirst($kind).' reviews</h2>';
        $reviews=reviewList($kind,"a.owner=? AND moderation_status='Approved'",[$uid]);
        if(!$reviews)echo '<p>No published feedback yet.</p>';
        foreach($reviews as $r)showReview($kind,$r);
    }
    return;
}
function reviewForm($order,$piece,$label){
    global $uid;
    $old=$piece?one('SELECT * FROM reviews WHERE product_id=? AND user_id=?',$piece,$uid):one('SELECT * FROM seller_reviews WHERE order_id=? AND reviewer_user_id=?',$order,$uid);
    echo '<details><summary>'.h($old?$label.' · '.$old['moderation_status']:$label).'</summary>';
    if($old)echo '<p>'.h($old['rating'].' / 5 · '.$old['comment']).'</p>'.($old['reply']?'<blockquote>'.h($old['reply']).'</blockquote>':'');
    else{
        startForm('review',$order,'stack',false,['piece'=>$piece]);
        dropdown('rating','Your rating',[5=>'★★★★★ Excellent',4=>'★★★★ Good',3=>'★★★ Fair',2=>'★★ Poor',1=>'★ Bad']);
        area('comment','Share your experience','',1000);
        finish('Submit for review');
    }
    echo '</details>';
}
$all=$page==='all_orders';$selling=$page==='seller_orders';
heading($all?'All orders':($selling?'Incoming orders':'My orders'),$all?'Order management':($selling?'Sales history':'Purchase history'));
if(!$all&&!$selling)echo '<p>Review your seller as soon as you order. Product reviews open after delivery.</p>';
if($all)echo '<p>Refunds record the full order amount in this demo. They do not move funds.</p>';
$where=$all?'1':($selling?'o.seller_id='.$uid:'o.buyer_id='.$uid);
echo '<form class="line filterBar">';
inputBox('search','Order number, buyer or seller',getv('search'),'search',false);
dropdown('status','Order status',choices(['Pending','Accepted','Packed','Shipped','Delivered','Completed','Cancelled','Rejected','Returns','Returned','Refunded']),getv('status'),false,'All orders');
submit('Filter');linkTo($page.'.php','Reset','under');echo '</form>';
$params=[];
if(getv('status')==='Returns')$where.=" AND o.return_state='Requested'";
elseif(getv('status')!==''){$where.=' AND o.order_status=?';$params[]=getv('status');}
if(getv('search')!==''){
    $where.=" AND CONCAT_WS(' ',o.order_id,b.name,s.name) LIKE ?";
    $params[]='%'.getv('search').'%';
}
$orders=rows("SELECT o.*,b.name buyer,s.name seller FROM `Order` o JOIN `user` b ON b.user_id=o.buyer_id JOIN `user` s ON s.user_id=o.seller_id WHERE $where ORDER BY o.order_id DESC",...$params);
if(!$orders)emptyState($selling?'No sales yet.':'No orders yet.');
foreach($orders as $o){
    $id=$o['order_id'];
    echo '<article class="panel" id="order'.$id.'"><div class="between"><h3>Order #'.$id.' · '.money($o['total_amount']).'</h3>';
    pill($o['order_status']);echo '</div><p>'.h($o['order_date'].' · '.$o['buyer'].' → '.$o['seller']).'</p>';
    foreach(rows('SELECT i.*,p.title FROM Includes i JOIN product p USING(product_id) WHERE order_id=?',$id) as $item){
        echo '<div class="row">';thumb($item['product_id'],$item['title']);
        linkTo('item.php?id='.$item['product_id'],$item['title'].' · '.money($item['price_at_purchase']),'under');echo '</div>';
        if(!$all&&!$selling&&in_array($o['order_status'],['Delivered','Completed']))reviewForm($id,$item['product_id'],'Review product · '.$item['title']);
    }
    if(!$selling&&!$all&&$o['order_status']!=='Cancelled')reviewForm($id,0,'Review seller · '.$o['seller']);
    echo '<details><summary>Delivery details & timeline</summary><p>'.h($o['contact'].' · '.$o['shipping_address'].' · '.$o['delivery_note']).'</p>';
    if(!$selling)echo '<p>Billing · '.h($o['billing']?:$o['shipping_address']).'</p>';
    foreach(rows('SELECT * FROM order_status_history WHERE order_id=? ORDER BY history_id',$id) as $event)
        echo '<p>'.h($event['created_at'].' · '.$event['status'].' · '.$event['note']).'</p>';
    echo '</details>';
    if($o['return_state'])echo '<p>'.h('Return · '.$o['return_state'].' · '.$o['return_note']).'</p>';
    if($o['refund']>0)echo '<strong>Refund recorded · '.money($o['refund']).'</strong>';
    $buttons=orderActions($o,$all);
    if($buttons){
        startForm('order',$id,'line',false,['manage'=>(int)$all]);
        $reasonLabel=$all?'Decision reason':(isset($buttons['Rejected'])?'Reason if rejecting':(isset($buttons['Requested'])?'Reason if returning':(isset($buttons['Cancelled'])?'Cancellation reason':'')));
        if($reasonLabel)inputBox('reason',$reasonLabel,'','text',$all,'maxlength="500"');
        foreach($buttons as $status=>$label)submit($label,in_array($status,['Rejected','Cancelled','Declined'])?'light':'','status',$status);
        echo '</form>';
    }
    if(!$all){
        reportForm('Order',$id,'Open a dispute');
        reportForm('User',$selling?$o['buyer_id']:$o['seller_id'],$selling?'Report buyer':'Report seller');
    }
    echo '</article>';
}
