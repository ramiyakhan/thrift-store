<?php
// Existing rail photograph displayed through four CSS windows. No image downloads.
function sampleRail(){
    return [
        1=>['Grey zip hoodie','Hoodies','L',950,'A relaxed grey hoodie with a full zip and front pockets.'],
        2=>['Ink chore jacket','Jackets','M',1450,'A structured everyday jacket with a pointed collar and patch pockets.'],
        3=>['Oatmeal rib knit','Knitwear','M',1100,'A soft, textured crew neck with ribbed cuffs and a roomy cut.'],
        4=>['Stone overshirt','Shirts','S',850,'A light layer with a straight hem and matching buttons.']
    ];
}
function submitSamples(){
    global $seller,$uid;
    must($seller,'Use a seller account.');
    sql('SELECT user_id FROM seller WHERE user_id=? FOR UPDATE',$uid);
    must(!val("SELECT id FROM store_events WHERE actor=? AND action_name='Submitted samples'",$uid),'Sample set already created.');
    foreach(sampleRail() as $slot=>[$title,$category,$size,$price,$description]){
        $cid=val("SELECT category_id FROM category WHERE category_name=? AND enabled=1",$category);
        must($cid && in_array($size,rules('Size')) && in_array('Good',rules('Condition')),'The store rules have changed. Create individual listings instead.');
        allowText($title.' '.$description.' Denim or knitwear');
        sql("INSERT INTO product(title,description,category_id,`condition`,size,brand,user_id_seller,listing_date,status) VALUES(?,?,?,'Good',?,'Rail sample',?,CURDATE(),'Pending')",$title,$description.' Sample for local testing.',$cid,$size,$uid);
        $id=last_id();
        sql('INSERT INTO image_url(product_id,images) VALUES(?,?)',$id,'homepage-rail.jpg#'.$slot);
        sql('INSERT INTO forsale(product_id,price) VALUES(?,?)',$id,$price);
        sql("INSERT INTO forexchange(product_id,desired_item) VALUES(?,'Denim or knitwear')",$id);
        audit('Listed item',"Listing #$id",'Optional sample');
    }
    audit('Submitted samples','Four listings');
    staff_alert('Four sample listings need approval.','approval.php?status=Pending');
    return ['listings.php','Four sample listings sent for approval.'];
}
