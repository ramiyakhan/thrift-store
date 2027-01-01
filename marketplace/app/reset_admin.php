<?php
// Only callable by the local operator with filesystem/console access.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require dirname(__DIR__).'/DBconnect.php';
require __DIR__.'/core.php';
$target = account(LOCAL_ADMIN_EMAIL,'email');
if ($target && (!$target['staff'] || $target['access_state']!=='Active')) {
    fwrite(STDERR, "The reserved login is disabled or belongs to a non-admin. No changes made.\n");
    exit(1);
}
if (($argv[1]??'')==='--show'){
    echo "Database    ".$dbname."\nLogin       admin\n";
    echo $target?"Only the dedicated admin password will change.\n":"This creates a dedicated admin account.\n";
    echo "Other accounts and orders will stay unchanged.\n";
    exit(0);
}
function readSecret(){
    $line=fgets(STDIN);
    return $line===false?'':rtrim($line,"\r\n");
}
$secret=readSecret();
$again=readSecret();
if(strlen($secret)<10 || strlen($secret)>72 || trim($secret)!==$secret || str_contains($secret,"\0") || !hash_equals($secret,$again)){
    fwrite(STDERR, "The passwords must match and use 10 to 72 bytes without leading or trailing spaces. No changes made.\n");
    exit(1);
}
$conn->begin_transaction();
try{
    if($target){
        $uid=(int)$target['user_id'];
        $result=sql("UPDATE `user` u JOIN admin a ON a.user_id=u.user_id SET u.password=?,u.auth_version=u.auth_version+1 WHERE u.user_id=? AND u.email=? AND u.access_state='Active' AND u.auth_version=?",
            password_hash($secret,PASSWORD_DEFAULT),$uid,LOCAL_ADMIN_EMAIL,$target['auth_version']);
        must($result->affected_rows===1);
    }else{
        $target=createStoreAdmin($secret);
        $uid=(int)$target['user_id'];
    }
    $admin=true;
    audit('Local account recovery','Account #'.$uid,'Password set from the XAMPP console');
    $conn->commit();
    echo "\nPassword saved. Use the username admin and your new password.\n";
    echo "http://localhost/".basename(dirname(__DIR__))."/login.php\n";
}catch(Throwable $e){
    $conn->rollback();
    fwrite(STDERR, "Password change failed. Check the selected database and try again.\n");
    exit(1);
}
