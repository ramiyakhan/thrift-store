<?php
// Local XAMPP settings. Use the existing marketplace database.
if (PHP_SAPI !== 'cli' && !in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1','::1','::ffff:127.0.0.1'], true)) {
    http_response_code(403);
    exit('This project runs on localhost.');
}
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$servername = 'localhost';
$username = 'root';
$password = '';
$dbname = strtolower(basename(__DIR__)) === 'marketplace_v2' ? 'thrift_store_v2' : 'thrift_store_demo';

function install_sql($name) {
    global $conn;
    $conn->multi_query(file_get_contents(__DIR__.'/app/'.$name.'.sql'));
    do {
        if ($r=$conn->store_result()) $r->free();
    } while ($conn->more_results() && $conn->next_result());
}
try {
    $conn=new mysqli($servername,$username,$password);
    $conn->set_charset('utf8mb4');
    if (!preg_match('/^[a-z0-9_]+$/iD',$dbname)) throw new Exception('Check database name.');
    $conn->query("CREATE DATABASE IF NOT EXISTS `$dbname` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $conn->select_db($dbname);
    if (!$conn->query("SHOW TABLES LIKE 'thrift_release_v3'")->num_rows || !$conn->query("SELECT * FROM thrift_release_v3")->num_rows) {
        if (!$conn->query("SELECT GET_LOCK('thrift_install',15)")->fetch_row()[0]) throw new Exception('Another installation is running.');
        try {
            if (!$conn->query('SHOW TABLES')->num_rows) install_sql('base');
            foreach (['user','seller','admin','category','product','forsale','forexchange','image_url'] as $required) {
                if (!$conn->query("SHOW TABLES LIKE '$required'")->num_rows) throw new Exception("Incomplete base schema. Missing $required.");
            }
            install_sql('extensions');
        } finally { $conn->query("SELECT RELEASE_LOCK('thrift_install')"); }
    }
    $conn->query("SET time_zone='+06:00'");
} catch(Throwable $e) {
    error_log($e->getMessage());
    if (PHP_SAPI==="cli"){fwrite(STDERR,"Check MySQL in XAMPP and DBconnect.php.\n");exit(1);}
    http_response_code(503);
    exit('Start MySQL in XAMPP and check DBconnect.php. Setup stopped. '.htmlspecialchars($e->getMessage(),ENT_QUOTES));
}
