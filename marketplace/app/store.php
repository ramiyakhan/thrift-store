<?php
if($page==='homepage'){?>
<section class="hero"><div class="copy"><div class="kicker">01 / The pre-loved edit</div>
<h1>Layers that<br><em>hang right.</em></h1>
<p>Good clothes deserve more than one story. Find your next favourite, or pass a piece on.</p>
<div class="line"><a class="button" href="shop.php">Shop the rail <span>→</span></a><a class="under" href="shop.php?mode=swap">Explore swaps →</a></div></div>
<div class="rail"><img src="homepage-rail.jpg" alt="A rail of pre-loved jackets and soft knitwear"></div></section>
<div class="cats"><?php foreach(categoryOptions() as $id=>$name)linkTo('shop.php?category='.$id,$name);?></div>
<section id="the-rail"><div class="between"><div><div class="kicker">02 / Just in</div><h2>On the rail now</h2></div><a class="under" href="shop.php">View all pieces →</a></div>
<?php $new=latest('',[],'p.product_id DESC','LIMIT 8');
if($new)productGrid($new);
else emptyState('The rail is waiting for its first piece.',$seller?'edit.php':($uid?'dashboard.php':'registration.php?role=seller'),$uid&&!$seller?'Open dashboard':'List a piece'); ?>
</section><section class="story" id="our-story"><div class="kicker">03 / Our story</div><div class="between"><h2>Good clothes.<br><em>Longer stories.</em></h2><div><p>A smaller wardrobe can go a long way. Shop a one-off, make an offer, or trade something you no longer wear.</p><a class="under" href="rules.php">How we trade →</a></div></div></section>
<?php return;}
if($page==='shop'){
    $mode=getv('mode');
    $swap=$mode==='swap';
    heading($swap?'Open to swaps':($mode==='new'?'New on the rail':'Shop the rail'),'The collection',$swap?'Pick a piece, then offer a photo of your own item. No seller account needed.':'');
    $conditions='';$args=[];
    $query=getv('search');
    if($query!==''){
        $conditions.=" AND CONCAT_WS(' ',p.title,p.description,p.brand,c.category_name) LIKE ?";
        $args[]='%'.$query.'%';
    }
    foreach(['category'=>'p.category_id','size'=>'p.size','condition'=>'p.`condition`','brand'=>'p.brand','min'=>'f.price','max'=>'f.price'] as $k=>$col){
        $v=getv($k);if($v==='')continue;
        $conditions.=' AND '.$col.(['min'=>'>=','max'=>'<='][$k]??'=').'?';$args[]=$v;
    }
    if($swap)$conditions.=' AND x.product_id IS NOT NULL';
    if($mode==='new')$conditions.=' AND p.listing_date>=CURDATE()-INTERVAL 30 DAY';
    $sort=['low'=>'f.price IS NULL,f.price ASC','high'=>'f.price DESC'][$key=getv('sort')]??'p.product_id DESC';
    $pieces=latest($conditions,$args,$sort);
    echo '<details class="filters" '.(getv('filter')?'open':'').'><summary>Filter & sort · '.count($pieces).' pieces</summary><form method="get" class="filtersForm"><input type="hidden" name="filter" value="1">';
    inputBox('search','Keyword',$query,'search',false);
    dropdown('mode','Collection',['new'=>'New this month','swap'=>'Open to swaps'],$mode,false,'All pieces');
    dropdown('category','Category',categoryOptions(),getv('category'),false,'All');
    foreach(['size'=>'Size','condition'=>'Condition','brand'=>'Brand'] as $k=>$label){
        $options=array_filter(array_column(rows("SELECT DISTINCT p.`$k` choice FROM product p WHERE status='Accepted' AND visibility='Public' ORDER BY choice"),'choice'));
        dropdown($k,$label,choices($options),getv($k),false,'All');
    }
    foreach(['min'=>'Min ৳','max'=>'Max ৳'] as $k=>$l)inputBox($k,$l,getv($k),'number',false,'min="0" step="0.01"');
    dropdown('sort','Sort by',['low'=>'Price ↑','high'=>'Price ↓'],$key,false,'Newest');
    submit('Apply filters');linkTo('shop.php','Reset','under');echo '</form></details>';
    if($pieces)productGrid($pieces);
    else emptyState('No pieces match this selection.','shop.php','Clear filters');
    return;
}
if($page==='seller'){
    $s=account($detail);must($s&&$s['selling']&&($s['access_state']==='Active'||$admin),'Seller unavailable.');
    heading($s['name'],$s['verified']?'Verified seller':'Seller',stars($detail));
    if($uid!=$detail)reportForm('User',$detail,'Report seller');
    productGrid(latest(' AND p.user_id_seller=?',[$detail]));
    echo '<h2>Seller reviews</h2>';
    foreach(reviewList('seller',"a.owner=? AND moderation_status='Approved'",[$detail]) as $r)showReview('seller',$r);
    return;
}
if($page==='item'){
    $p=product($detail);
    $owns=$p&&$p['user_id_seller']==$uid;
    must($p&&($owns||$admin||available($p)||($p['visibility']==='Public'&&in_array($p['status'],['Sold','Reserved','Exchanged','Returned']))),'That listing is no longer available.');
    $owner=$p['user_id_seller'];$photos=imagesFor($detail); ?>
    <div class="crumb"><a href="shop.php">The rail</a> / <?=h($p['category_name'])?></div>
    <section class="detail"><div><div class="gallery"><?php if(!$photos)thumb($detail,$p['title'],'large');foreach($photos as $photo)renderPhoto($photo,$p['title'],'large');?></div>
    <?php if(count($photos)>1):?><div class="previews"><?php foreach($photos as $n=>$pic):?><button type="button" data-photo="<?=$n?>" aria-label="Show photo <?=$n+1?>"><img src="<?=h($pic)?>" alt=""></button><?php endforeach;?></div><?php endif;?></div>
    <div class="buy"><div class="kicker"><?=h($p['brand']?:$p['category_name'])?></div><h1><?=h($p['title'])?></h1>
    <?php if($p['price']){ $cost=amount($p,$uid);echo '<h3>'.money($cost).($cost<$p['price']?' <s>'.money($p['price']).'</s> · Agreed price':'').'</h3>';} ?>
    <div class="line"><?php pill('Size · '.$p['size']);pill($p['condition']);?></div>
    <p><?=nl2br(h($p['description']))?></p>
    <?php linkTo('seller.php?id='.$owner,$p['name'].($p['verified']?' ✓':'').' · '.stars($owner),'under');
    echo '<div class="stack">';
    if($admin||($owns&&$p['visibility']==='Public'&&in_array($p['status'],['Pending','Rejected','Accepted'])))linkTo('edit.php?id='.$detail,'Edit listing','button light');
    if($admin)linkTo('approval.php#listing'.$detail,'Moderate this listing →','under');
    if($p['desired_item'])echo '<span>Open to swaps for '.h($p['desired_item']).'</span>';
    if(!available($p))pill($p['visibility']==='Public'?$p['status']:$p['visibility']);
    elseif(!$owns){
        if(!$uid)linkTo('login.php?item='.$detail,'Log in to buy, bargain or swap →','button');
        else{
            if($p['price'])quick('bag',$detail,'Add to my bag →',[],'');
            $saved=isSaved($detail);
            quick($saved?'unsave':'save',$detail,$saved?'♥ Remove from wishlist':'♡ Save to wishlist');
            if($p['price']){
                $n=val("SELECT status FROM negotiations WHERE product_id=? AND buyer_id=? AND status IN ('Open','Accepted')",$detail,$uid);
                if($n)linkTo('bargaining.php','View your bargain →','under');
                else{
                    echo '<details id="offer"><summary>Make an offer</summary>';
                    startForm('offer',$detail);
                    inputBox('amount','Your offer · ৳','','number',true,'step="0.01" min="0.01"');
                    area('message','Message (optional)','',500,false);finish('Send offer');echo '</details>';
                }
            }
            if($p['desired_item']){
                echo '<details id="swap"><summary>Offer an exchange</summary>';
                startForm('swap',$detail,'stack',true);
                $mine=latest(' AND p.user_id_seller=?',[$uid]);
                if($mine)dropdown('give','Offer a listing or upload below',array_column($mine,'title','product_id'),'',false,'Upload my own item');
                echo '<div class="stack swapFields">';
                inputBox('item_name','What are you offering?','','text',!$mine);
                area('item_details','Size, condition and details','',600,!$mine);
                echo '<label>One photo<input type="file" name="images[]" accept="image/jpeg,image/png,image/webp" '.(!$mine?'required':'').'></label></div>';
                area('message','Message (optional)','',500,false);finish('Send exchange request');echo '</details>';
            }
        }
    }
    if(!$owns){reportForm('Listing',$detail,'Report listing');reportForm('User',$owner,'Report seller');}
    echo '</div></div></section><div class="two">';
    foreach(['product','seller'] as $type){
        echo '<section><h2>'.ucfirst($type).' reviews</h2>';
        $reviews=reviewList($type,($type==='seller'?'a.owner=?':'a.product_id=?')." AND moderation_status='Approved'",[$type==='seller'?$owner:$detail]);
        if(!$reviews)echo '<p>No published reviews yet.</p>';
        foreach($reviews as $r)showReview($type,$r);
        echo '</section>';
    }
    echo '</div>';
    if($uid)linkTo('buyer_orders.php','Bought something? Review it in My orders →','under');return;
}
$wish=$page==='wishlist';$checkout=$page==='checkout';
heading($wish?'Your wishlist':($checkout?'Checkout':'My bag'),'The fitting room');
if($wish){
    $pieces=[];
    foreach(rows('SELECT product_id FROM Wishlist JOIN WishlistContains USING(wishlist_id) WHERE buyer_id=? ORDER BY added_at DESC',$uid) as $r)$pieces[]=product($r['product_id']);
}else $pieces=bag();
if(!$pieces){emptyState($wish?'Save your favourites with the heart.':'Your bag is empty.');return;}
echo '<div class="split"><section>';
$total=0;$valid=true;
foreach($pieces as $p){
    $id=$p['product_id'];$ok=available($p)&&$p['user_id_seller']!=$uid;
    echo '<article class="row">';thumb($id,$p['title']);echo '<div>';
    if($ok)linkTo('item.php?id='.$id,$p['title'],'title');
    else echo '<strong>'.h($p['title']).' · Unavailable</strong>';
    echo '<p>'.h($p['size'].' · '.$p['name']).'</p>';
    if($ok&&$p['price']){
        $cost=amount($p,$uid);$total+=(int)round($cost*100);
        echo '<b>'.money($cost).($cost<$p['price']?' · Agreed price':'').'</b>';
        if($wish)quick('move',$id,'Move to bag');
    }elseif(!$wish)$valid=false;
    if(!$checkout)quick($wish?'unsave':'unbag',$id,'Remove',[],'text');
    echo '</div></article>';
}
echo '</section>';
if(!$wish){
    echo '<aside class="panel"><div class="between"><h3>Total</h3><h3>'.money($total/100).'</h3></div>';
    if(!$valid){echo '<p>Remove unavailable pieces first.</p>';linkTo('cart.php','Review bag','button');}
    elseif(!$checkout){echo '<p>One of each piece. Your price is confirmed at checkout.</p>';linkTo('checkout.php','Checkout →','button');}
    else{
        startForm('checkout',0,'stack',false,['quote'=>bag_key($pieces)]);
        inputBox('name','Full name',$me['name']);inputBox('phone','Phone',$me['phone']);
        area('address','Delivery address',implode(', ',[$me['house'],$me['street'],$me['city']]));
        echo '<label class="check"><input type="checkbox" name="separate" value="1"> Use a different billing address</label>';
        area('billing','Billing address (if different)','',500,false);
        area('note','Delivery note (optional)','',250,false);
        echo '<small>Cash on delivery · Classroom demo. Each seller receives a separate order. No online charge.</small>';
        finish('Place order · '.money($total/100));
    }
    echo '</aside>';
}else echo '<aside class="panel"><h3>Ready to decide?</h3><p>Move sale pieces to your bag or open an item to make an offer.</p><a class="button" href="cart.php">View my bag →</a></aside>';
echo '</div>';
