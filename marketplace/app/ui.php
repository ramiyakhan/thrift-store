<?php
function linkTo($url,$label,$class=''){
    echo '<a class="'.h($class).'" href="'.h($url).'">'.h($label).'</a>';
}
function startForm($action,$id=0,$class='stack',$upload=false,$extras=[]){
    echo '<form method="post" class="'.h($class).'"'.($upload?' enctype="multipart/form-data"':'').'>';
    foreach(['token'=>$_SESSION['token'],'action'=>$action,'id'=>$id]+$extras as $name=>$v)
        echo '<input type="hidden" name="'.h($name).'" value="'.h($v).'">';
}
function submit($text,$class='',$name='',$value=''){
    echo '<button class="'.h($class).'" type="submit" name="'.h($name).'" value="'.h($value).'">'.h($text).'</button>';
}
function finish($text,$class=''){submit($text,$class);echo '</form>';}
function quick($action,$id,$label,$data=[],$class='light'){
    startForm($action,$id,'inline',false,$data);finish($label,$class);
}
function inputBox($name,$label,$value='',$type='text',$required=true,$attr=''){
    echo '<label>'.h($label).'<input name="'.h($name).'" type="'.$type.'" '.($required?'required ':'').'value="'.h($value).'" '.$attr.'></label>';
}
function area($name,$label,$value='',$limit=500,$required=true){
    echo '<label>'.h($label).'<textarea rows="3" name="'.h($name).'" maxlength="'.$limit.'" '.($required?'required':'').'>'.h($value).'</textarea></label>';
}
function dropdown($name,$label,$options,$initial='',$required=true,$empty='Choose'){
    echo '<label>'.h($label).'<select name="'.h($name).'" '.($required?'required':'').'><option value="">'.h($empty).'</option>';
    foreach($options as $key=>$v)echo '<option value="'.h($key).'" '.((string)$initial===(string)$key?'selected':'').'>'.h($v).'</option>';
    echo '</select></label>';
}
function choices($labels){return array_combine($labels,$labels);}
function categoryOptions(){return array_column(rows('SELECT category_id,category_name FROM category WHERE enabled=1 ORDER BY category_name'),'category_name','category_id');}
function heading($title,$tag='Account',$desc=''){
    echo '<header class="intro"><div class="kicker">'.h($tag).'</div><h1>'.h($title).'<em>.</em></h1>'.($desc?'<p>'.h($desc).'</p>':'').'</header>';
}
function emptyState($text,$url='shop.php',$cta='Browse pieces'){
    echo '<div class="empty"><h3>'.h($text).'</h3>';
    if($url) linkTo($url,$cta,'button');
    echo '</div>';
}
function pill($text){echo '<span class="pill">'.h($text).'</span>';}
function reportForm($kind,$id,$label='Report'){
    global $uid;
    if(!$uid)return;
    echo '<details class="compact"><summary>'.h($label).'</summary>';
    startForm('report',$id,'stack',false,['kind'=>$kind]);
    area('details','What happened?','',1000);
    finish('Send report');echo '</details>';
}
function imagesFor($id){
    return array_values(array_filter(array_map('safe_photo_src',array_column(rows('SELECT images FROM image_url WHERE product_id=? ORDER BY images',$id),'images'))));
}
function thumb($id,$name,$class='thumb'){
    $photo=imagesFor($id)[0]??null;
    if($photo)renderPhoto($photo,$name,$class);
    else echo '<div class="'.$class.' placeholder">thrift.</div>';
}
function renderPhoto($photo,$name,$class){
    if(str_starts_with($photo,'homepage-rail.jpg#')){
        $slot=(int)substr($photo,-1);
        echo '<div role="img" aria-label="'.h($name).'" class="'.$class.' swatch swatch'.$slot.'"></div>';
    }else echo '<img class="'.$class.'" src="'.h($photo).'" loading="lazy" alt="'.h($name).'">';
}
function stars($id){
    $s=one("SELECT COUNT(*) n,AVG(rating) score FROM seller_reviews WHERE seller_id=? AND moderation_status='Approved'",$id);
    return $s['n']?'★ '.number_format($s['score'],1).' ('.$s['n'].')':'No ratings yet';
}
function productGrid($items){
    global $uid;
    echo '<div class="grid">';
    foreach($items as $p){
        $id=$p['product_id'];
        echo '<article class="tile"><a href="item.php?id='.$id.'">';
        thumb($id,$p['title'],'cover');
        echo '<div class="between"><strong>'.h($p['title']).'</strong><b>'.($p['price']?money($p['price']):'Swap').'</b></div><p>'.h(implode(' · ',array_filter([$p['brand'],$p['size'],$p['condition']]))).'</p></a>';
        if($uid!=$p['user_id_seller']){
            $saved=isSaved($id);
            if($uid)quick($saved?'unsave':'save',$id,$saved?'♥':'♡',[],'heart');
            else linkTo('login.php','♡','heart');
        }
        if($p['desired_item'])echo '<span class="swapBadge">Swap available</span>';
        echo '</article>';
    }
    echo '</div>';
}
function isSaved($id){
    global $uid;
    return $uid && val('SELECT 1 FROM Wishlist JOIN WishlistContains USING(wishlist_id) WHERE buyer_id=? AND product_id=?',$uid,$id);
}
function latest($extra='',$params=[],$sort='p.product_id DESC',$limit=''){
    return rows("SELECT p.*,f.price,x.desired_item FROM product p JOIN `user` u ON p.user_id_seller=u.user_id
        JOIN category c USING(category_id) LEFT JOIN forsale f USING(product_id) LEFT JOIN forexchange x USING(product_id)
        WHERE p.status='Accepted' AND p.visibility='Public' AND u.access_state='Active' AND c.enabled=1 $extra ORDER BY $sort $limit",...$params);
}
function showReview($type,$r,$manage=false){
    global $uid;
    echo '<article class="panel"><div class="between"><strong>'.h($r['author_name']).' · '.str_repeat('★',(int)$r['rating']).'</strong>';
    pill(($type==='product'?$r['item']:'Seller').' · '.($r['verified_purchase']?'Order linked':'Unverified'));
    echo '</div><p>'.nl2br(h($r['comment'])).'</p>';
    if($r['reply'])echo '<blockquote>'.h($r['owner_name']).' replied · '.h($r['reply']).'</blockquote>';
    if($manage){
        $order=one("SELECT * FROM `Order` WHERE order_id=?",$r['order_id']);
        echo '<p>'.h(ucfirst($type).' review #'.$r['rid'].' · '.$r['owner_name'].' · '.$r['moderation_status'].' · Order #'.$r['order_id'].' '.($order['order_status']??'Unknown')).'</p>';
        startForm('moderateReview',$r['rid'],'line',false,['kind'=>$type]);
        inputBox('reason','Decision reason','','text',true,'maxlength="500"');
        foreach(['Approved'=>'Approve','Rejected'=>'Reject','Flagged'=>'Flag','Removed'=>'Remove'] as $key=>$value)submit($value,'light','decision',$key);
        echo '</form>';
    }else{
        if($r['owner']==$uid){
            startForm('reply',$r['rid'],'stack',false,['kind'=>$type]);area('reply','Seller reply',$r['reply'],1000);finish('Save reply','light');
        }
        reportForm($type,$r['rid'],'Report review or reply');
    }
    echo '</article>';
}
function noticeList($limit=''){
    global $uid;
    $notes=rows("SELECT * FROM store_inbox WHERE recipient=? ORDER BY id DESC $limit",$uid);
    if(!$notes)echo '<p>All caught up.</p>';
    foreach($notes as $n){
        echo '<div class="noticeRow"><small>'.h($n['created_at']).($n['seen']?'':' · New').'</small>';
        linkTo($n['destination'],$n['body'].' →');
        echo '</div>';
    }
}
function logList($filter,$params=[],$limit=''){
    $events=rows("SELECT e.*,u.name FROM store_events e JOIN `user` u ON u.user_id=e.actor WHERE $filter ORDER BY e.id DESC $limit",...$params);
    if(!$events)echo '<p>No recorded activity yet.</p>';
    foreach($events as $e)echo '<div class="noticeRow"><small>'.h($e['created_at'].' · '.$e['name'].' #'.$e['actor']).'</small><strong>'.h($e['action_name'].' · '.$e['subject']).'</strong><span>'.h($e['reason']).'</span></div>';
}
function icon($shape){
    echo '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="'.$shape.'"/></svg>';
}
