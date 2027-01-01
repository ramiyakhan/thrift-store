<?php
if($page==='users'){
    heading('Members','Accounts & verification');
    echo '<form class="line filterBar">';
    inputBox('search','Name, email, phone or ID',getv('search'),'search',false);
    dropdown('type','Role',choices(['Buyer','Seller','Verified']),getv('type'),false,'All roles');
    dropdown('state','Account',choices(['Active','Suspended','Banned']),getv('state'),false,'All states');
    submit('Search');linkTo('users.php','Clear','under');echo '</form>';
    $params=[];$q="SELECT u.*,s.user_id IS NOT NULL selling FROM `user` u LEFT JOIN seller s USING(user_id) LEFT JOIN admin a USING(user_id) WHERE a.user_id IS NULL";
    if($detail){$q.=' AND u.user_id=?';$params[]=$detail;}
    if(getv('search')!==''){$q.=" AND CONCAT_WS(' ',u.user_id,u.name,u.email,u.phone) LIKE ?";$params[]='%'.getv('search').'%';}
    if(getv('state')){$q.=' AND u.access_state=?';$params[]=getv('state');}
    $q.=['Seller'=>' AND s.user_id IS NOT NULL','Verified'=>' AND u.verified=1','Buyer'=>' AND s.user_id IS NULL'][getv('type')]??'';
    $people=rows($q.' ORDER BY u.user_id DESC',...$params);
    if(!$people)emptyState('No members found.','users.php','Show everyone');
    foreach($people as $u){
        $id=$u['user_id'];
        echo '<article class="panel"><div class="between"><h3>'.h('#'.$id.' · '.$u['name']).'</h3>';
        pill(($u['selling']?'Seller':'Buyer').' · '.$u['access_state'].($u['verified']?' · Verified':''));
        echo '</div><p>'.h($u['email'].' · '.$u['phone'].' · Joined '.$u['created_at']).'</p>';
        startForm('user',$id,'line');
        $opts=['Message'=>'Send message','Warning'=>'Warn','Suspended'=>'Suspend','Banned'=>'Ban','Active'=>'Unban / reactivate'];
        if($u['selling'])$opts+=[$u['verified']?'Unverify':'Verify'=>$u['verified']?'Remove verification':'Verify seller'];
        dropdown('decision','Action',$opts);
        inputBox('reason','Reason or message');finish('Apply');
        echo '<details><summary>Account history</summary>';
        foreach(rows('SELECT order_id,order_status,total_amount FROM `Order` WHERE buyer_id=? OR seller_id=? ORDER BY order_id DESC',$id,$id) as $order)
            linkTo('all_orders.php#order'.$order['order_id'],'Order #'.$order['order_id'].' · '.$order['order_status'].' · '.money($order['total_amount']),'noticeRow');
        foreach(rows('SELECT * FROM product WHERE user_id_seller=? ORDER BY product_id DESC',$id) as $p)
            linkTo('item.php?id='.$p['product_id'],'Listing #'.$p['product_id'].' · '.$p['title'].' · '.$p['status'],'noticeRow');
        foreach(rows('SELECT * FROM exchange_requests WHERE requester_id=? OR owner_id=? ORDER BY request_id DESC',$id,$id) as $r)
            linkTo('all_swaps.php#swap'.$r['request_id'],'Exchange #'.$r['request_id'].' · '.$r['status'],'noticeRow');
        logList('actor=? OR subject=?',[$id,'User #'.$id]);
        echo '</details></article>';
    }
    return;
}
if($page==='admin_reviews'){
    heading('Review moderation','Community trust','Approval checks the order again. Flagging a review hides it during investigation.');
    echo '<form class="line filterBar">';
    dropdown('status','Decision',choices(['Pending','Approved','Flagged','Rejected','Removed']),getv('status'),false,'All reviews');
    submit('Filter');echo '</form>';
    foreach(['product','seller'] as $type){
        echo '<h2>'.ucfirst($type).' reviews</h2>';
        $list=getv('status')?reviewList($type,'moderation_status=?',[getv('status')]):reviewList($type);
        if(!$list)echo '<p>No reviews in this queue.</p>';
        foreach($list as $r){echo '<div id="'.$type.$r['rid'].'">';showReview($type,$r,true);echo '</div>';}
    }
    return;
}
if($page==='reports'){
    heading($admin?'Reports & disputes':'Your reports',$admin?'Trust and safety':'Support','Report a listing, user, review, offer message, order or exchange from its own page.');
    $list=rows("SELECT r.*,u.name FROM store_reports r JOIN `user` u ON r.reporter=u.user_id ".($admin?'':'WHERE reporter='.$uid)." ORDER BY (state IN ('Open','Investigating')) DESC,r.id DESC");
    if(!$list)emptyState('No reports yet.','');
    foreach($list as $r){
        $id=$r['id'];$target=$r['target'];$kind=$r['kind'];
        echo '<article class="panel"><div class="between"><h3>'.h("Report #$id · $kind #$target").'</h3>';pill($r['state']);
        echo '</div><small>'.h($r['name'].' · '.$r['created_at']).'</small><p>'.h($r['details']).'</p><blockquote>'.h($r['evidence']).'</blockquote>';
        if($r['resolution'])echo '<p>Store response · '.h($r['resolution']).'</p>';
        if($admin){
            $url=['User'=>"users.php?id=$target",'Listing'=>"approval.php#listing$target",'Order'=>"all_orders.php#order$target",'Exchange'=>"all_swaps.php#swap$target",'product'=>"admin_reviews.php#product$target",'seller'=>"admin_reviews.php#seller$target"][$kind]??'';
            if($url)linkTo($url,'Inspect subject →','under');
            if($kind==='Message'){
                $n=val('SELECT negotiation_id FROM negotiation_offers WHERE offer_id=?',$target);
                foreach(rows('SELECT * FROM negotiation_offers WHERE negotiation_id=? ORDER BY offer_id',$n) as $msg){
                    echo '<div class="noticeRow">';linkTo('users.php?id='.$msg['sender_id'],'User #'.$msg['sender_id'].' →','under');echo h($msg['message'].' · '.money($msg['amount'])).'</div>';
                }
            }
            if(in_array($r['state'],['Open','Investigating'])){
                startForm('case',$id,'line');
                inputBox('reason','Response to reporter');
                foreach(['Investigating'=>'Investigate','Resolved'=>'Resolve','Dismissed'=>'Dismiss'] as $key=>$label)submit($label,'light','decision',$key);
                echo '</form>';
            }
        }
        echo '</article>';
    }
    return;
}
if($page==='activity'){
    heading('Activity log','Store team','Time in Dhaka · Account, action, subject and reason.');
    logList('staff=1');return;
}
heading($admin?'Store rules':'Community rules','The fine print','Agree on a price before checkout. For swaps, share only the details you need to arrange handover. Use Reports if something goes wrong.');
foreach(['Guideline','Banned item','Category','Size','Condition'] as $kind){
    echo '<h2>'.h(['Guideline'=>'Community guidelines','Banned item'=>'Banned items','Category'=>'Categories','Size'=>'Sizes','Condition'=>'Conditions'][$kind]).'</h2>';
    if(!$admin){
        echo '<div class="line">';
        foreach($kind==='Category'?categoryOptions():rules($kind) as $word)pill($word);
        echo '</div>';continue;
    }
    startForm('rules',0,'line filterBar',false,['kind'=>$kind]);
    inputBox('label','New '.strtolower($kind));inputBox('reason','Reason');finish('Add');
    $items=$kind==='Category'?rows("SELECT category_id id,category_name label,enabled FROM category"):rows('SELECT * FROM store_rules WHERE kind=?', $kind);
    foreach($items as $v){
        echo '<details><summary>'.h($v['label'].($v['enabled']?'':' · Disabled')).'</summary>';
        startForm('rules',$v['id'],'line',false,['kind'=>$kind]);
        inputBox('label',$kind,$v['label']);
        echo '<label class="check"><input type="checkbox" name="enabled" value="1" '.($v['enabled']?'checked':'').'>Enabled</label>';
        inputBox('reason','Reason for change');finish('Save');echo '</details>';
    }
}
