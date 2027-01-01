<?php
require __DIR__.'/identity.php';
require __DIR__.'/upload.php';
if(PHP_SAPI !== "cli"){
session_name('thrift_v3');
session_set_cookie_params(['httponly'=>true,'samesite'=>'Lax']);
session_start();
$_SESSION['token'] ??= bin2hex(random_bytes(32));
}

function sql($query,...$args) {
    global $conn;
    $stmt=$conn->prepare($query);
    if ($args) $stmt->bind_param(str_repeat('s',count($args)),...$args);
    $stmt->execute();
    return $stmt;
}
function rows($query,...$args){return sql($query,...$args)->get_result()->fetch_all(MYSQLI_ASSOC);}
function one($query,...$args){return sql($query,...$args)->get_result()->fetch_assoc();}
function val($query,...$args){return sql($query,...$args)->get_result()->fetch_row()[0]??null;}
function last_id(){global $conn;return (int)$conn->insert_id;}
function h($v){return htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function money($v){return '৳'.number_format((float)$v, floor((float)$v)==$v ? 0:2);}
function getv($key){return is_string($_GET[$key]??null)?trim($_GET[$key]):'';}
function must($condition,$why='You cannot perform this action.'){
    if(!$condition) throw new InvalidArgumentException($why);
}
function param($key,$limit=100,$required=true) {
    $s=field($key);
    must((!$required || $s!=='') && length_of($s)<=$limit, 'Check '.str_replace('_',' ',$key).' (maximum '.$limit.' characters).');
    return $s;
}
function price($key='price'){
    $p=field($key);
    must(preg_match('/^\d{1,8}(\.\d{1,2})?$/D',$p) && $p>0,'Enter a positive price with at most two decimal places.');
    return $p;
}
function go($path,$message=''){
    if ($message!=='') $_SESSION['flash']=$message;
    header('Location: '.$path,true,303);exit;
}
function account($key,$column='user_id'){
    return one("SELECT u.*, a.user_id IS NOT NULL AS staff, s.user_id IS NOT NULL AS selling
        FROM `user` u LEFT JOIN admin a USING(user_id) LEFT JOIN seller s USING(user_id) WHERE u.$column=?",$key);
}
$uid=(int)($_SESSION['id']??0);
$me=$uid?account($uid):null;
if ($uid && (!$me || $me['access_state']!=='Active' || $me['auth_version']!=$_SESSION['version'])) {
    $_SESSION=[];
    go('login.php','Your session ended. Check your account status or sign in again.');
}
$admin=!empty($me['staff']);
$seller=!empty($me['selling']);
$role=$admin?'Admin':($seller?'Seller':'Buyer');
function audit($verb,$subject,$reason=''){
    global $uid,$admin;
    sql("INSERT INTO store_events(actor,staff,action_name,subject,reason) VALUES(?,?,?,?,?)",$uid,(int)$admin,$verb,$subject,$reason?:$verb.' · '.$subject);
}
function notify($who,$body,$url='inbox.php'){
    sql('INSERT INTO store_inbox(recipient,body,destination) VALUES(?,?,?)',$who,$body,$url);
}
function staff_alert($body,$url){
    sql('INSERT INTO store_inbox(recipient,body,destination) SELECT user_id,?,? FROM admin',$body,$url);
}
function product($id,$lock=false){
    return one("SELECT p.*,f.price,x.desired_item,u.name,u.verified,u.access_state,c.category_name,c.enabled
        FROM product p JOIN `user` u ON p.user_id_seller=u.user_id JOIN category c USING(category_id)
        LEFT JOIN forsale f USING(product_id) LEFT JOIN forexchange x USING(product_id) WHERE p.product_id=?".($lock?' FOR UPDATE':''),$id);
}
function available($p){
    return $p && $p['status']==='Accepted' && $p['visibility']==='Public' && $p['access_state']==='Active' && $p['enabled'];
}
function purchasable($p) {
    global $uid;
    must(available($p) && $p['price'] && $p['user_id_seller']!=$uid,'This piece is not available to buy.');
}
function amount($p,$buyer){
    $deal=val("SELECT accepted_amount FROM negotiations WHERE product_id=? AND buyer_id=? AND status='Accepted' AND accepted_amount>0 ORDER BY negotiation_id DESC LIMIT 1",$p['product_id'],$buyer);
    return $deal?min($p['price'],$deal):$p['price'];
}
function bag($lock=false){
    global $uid;
    $lines=[];
    foreach(rows('SELECT product_id FROM Cart JOIN `Contains` USING(cart_id) WHERE buyer_id=? ORDER BY product_id'.($lock?' FOR UPDATE':''),$uid) as $r){
        $p=product($r['product_id'],$lock);
        $p['cost']=amount($p,$uid);
        $lines[]=$p;
    }
    return $lines;
}
function bag_key($items){
    return hash('sha256',json_encode(array_map(fn($i)=>[(int)$i['product_id'],(int)round($i['cost']*100)],$items)));
}
function closeOffers($id,$why,$except=0){
    foreach(rows("SELECT * FROM exchange_requests WHERE status='Pending' AND (requested_product_id=? OR offered_product_id=?) AND request_id<>? FOR UPDATE",$id,$id,$except) as $r){
        sql("UPDATE exchange_requests SET status='Cancelled' WHERE request_id=?",$r['request_id']);
        foreach([$r['requester_id'],$r['owner_id']] as $to) notify($to,'Swap #'.$r['request_id'].' closed. '.$why,'exchange.php');
    }
    foreach(rows("SELECT * FROM negotiations WHERE product_id=? AND status IN ('Open','Accepted') FOR UPDATE",$id) as $n){
        sql("UPDATE negotiations SET status='Rejected' WHERE negotiation_id=?",$n['negotiation_id']);
        notify($n['buyer_id'],'Offer #'.$n['negotiation_id'].' closed. '.$why,'bargaining.php');
    }
}
function rules($type){
    return array_column(rows("SELECT label FROM store_rules WHERE kind=? AND enabled=1 ORDER BY id",$type),'label');
}
function allowText($text){
    foreach(rules('Banned item') as $word) must(stripos($text,$word)===false,'This description includes a restricted item. Please check the community rules.');
}
function history($order,$status,$reason){
    global $uid;
    sql('INSERT INTO order_status_history(order_id,changed_by,status,note) VALUES(?,?,?,?)',$order,$uid,$status,$reason);
}
function orderActions($o,$management=false){
    global $uid,$admin;
    $s=$o['order_status'];$actions=[];
    if($management && $admin){
        if(in_array($s,['Pending','Accepted','Packed','Shipped'])) $actions['Cancelled']='Cancel order';
        if(in_array($s,['Delivered','Completed','Returned']) && (float)$o['refund']==0) $actions['Refunded']='Record full refund';
        if($o['return_state']==='Requested') $actions+=['Returned'=>'Accept return & refund','Declined'=>'Decline return'];
    } elseif ($uid==$o['seller_id']) {
        $actions=['Pending'=>['Accepted'=>'Confirm order','Rejected'=>'Reject'],'Accepted'=>['Packed'=>'Mark packed'],'Packed'=>['Shipped'=>'Mark shipped'],'Shipped'=>['Delivered'=>'Mark delivered']][$s]??[];
    } elseif($uid==$o['buyer_id']){
        if(in_array($s,['Pending','Accepted','Packed'])) $actions['Cancelled']='Cancel order';
        if(in_array($s,['Delivered','Completed']) && !$o['return_state']){
            $actions['Requested']='Request return';
            if($s==='Delivered') $actions['Completed']='Confirm receipt';
        }
    }
    return $actions;
}
function reviewTable($type){
    must(in_array($type,['product','seller']));
    return $type==='product'?['reviews','review_id']:['seller_reviews','seller_review_id'];
}
function reviewList($type,$where='1',$params=[]){
    [$table,$pk]=reviewTable($type);
    $select=$type==='product'?'r.user_id author,p.user_id_seller owner,p.title item':'r.reviewer_user_id author,r.seller_id owner,NULL item';
    $join=$type==='product'?'JOIN product p USING(product_id)':'';
    return rows("SELECT a.*,u.name author_name,s.name owner_name FROM (SELECT r.*,r.$pk rid,$select FROM $table r $join) a
        JOIN `user` u ON u.user_id=a.author JOIN `user` s ON s.user_id=a.owner WHERE $where ORDER BY a.rid DESC",...$params);
}
