<?php
require dirname(__DIR__).'/DBconnect.php';
require __DIR__.'/core.php';
require __DIR__.'/samples.php';
require __DIR__.'/actions.php';
require __DIR__.'/community.php';
require __DIR__.'/ui.php';
$staffPages=['all_orders','all_swaps','approval','users','admin_reviews','activity'];
$publicPages=['homepage','shop','item','login','registration','rules','seller'];
$detail=(int)getv('id');
$method=$_SERVER['REQUEST_METHOD'];
if($page==='login' && (int)getv('item')>0)$_SESSION['after']='item.php?id='.(int)getv('item');
if(!$uid && !in_array($page,$publicPages)){
    $_SESSION['after']=$page.'.php'.($detail?'?id='.$detail:'');
    go('login.php','Sign in to continue.');
}
if(in_array($page,$staffPages)&&!$admin)go('dashboard.php','This area requires staff access.');
if($page==='listings'&&!$seller)go('dashboard.php','Your account has no seller listings.');
if($uid&&in_array($page,['login','registration']))go('dashboard.php');
if($method==='POST'){
    $newPaths=[];
    $back=basename($_SERVER['SCRIPT_NAME']).(($_SERVER["QUERY_STRING"]??"")!==''?'?'.$_SERVER['QUERY_STRING']:'');
    try{
        must(hash_equals($_SESSION['token'],field('token')),'This form expired or the upload is too large. Refresh and try again.');
        $conn->begin_transaction();
        [$target,$text]=act(field('action'),(int)field('id'));
        $conn->commit();
        go($target,$text);
    }catch(Throwable $e){
        $conn->rollback();
        foreach($newPaths as $path) remove_uploaded_file($path);
        if(!($e instanceof InvalidArgumentException))error_log($e->getMessage());
        if(in_array($page,['login','registration'])){
            $_SESSION['input']=[];
            foreach(['login','role','name','email','phone','house','street','city'] as $key){
                $_SESSION['input'][$key]=substr(field($key),0,254);
            }
        }
        $_SESSION['error']=true;
        go($back,$e instanceof InvalidArgumentException?$e->getMessage():($e->getCode()==1062?'That entry already exists. Check for duplicate accounts, names or reviews.':'Could not save your changes. Check the XAMPP error log.'));
    }
}
$section=match($page){
    'homepage','shop','item','seller','cart','wishlist','checkout'=>'store',
    'login','registration','profile','dashboard','inbox'=>'account',
    'listings','approval','edit','bargaining','exchange','all_swaps','buyer_orders','seller_orders','all_orders','ratings'=>'trade',
    default=>'office'
};
ob_start();
try{
    if(in_array($page,['login','registration'],true)){
        require __DIR__.'/access.php';
        ob_end_flush();
        exit;
    }
    require __DIR__.'/layout.php';
    require __DIR__.'/'.$section.'.php';
    echo '</main><footer><a class="brand" href="homepage.php">thrift<span>.</span></a><span>Pre-loved pieces. New stories.</span><a href="rules.php">Community rules</a><a href="#top">Back to top ↑</a></footer></body></html>';
    ob_end_flush();
}catch(Throwable $e){
    ob_end_clean();
    error_log($e->getMessage());
    if($e instanceof InvalidArgumentException) go('homepage.php',$e->getMessage());
    http_response_code(500);
    echo 'This page could not load. Check the XAMPP error log. <a href="homepage.php">Home</a>';
}
