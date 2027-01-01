<?php
const LOCAL_ADMIN_EMAIL = 'admin-92b738ab@localhost.invalid';
const INSTALL_HASH = '$2y$12$MstykBLJffpRMDGpmsPeB.Q4.voh2iT2ojXiGkqIXenP.lM65YGVu';

// Both first sign-in and the XAMPP owner's console use the same identity.
function createStoreAdmin(string $secret): array {
    sql("INSERT INTO `user` (name,email,password,phone,city,street,house) VALUES ('Store Admin',?,?,?,'Local','Office','1')", LOCAL_ADMIN_EMAIL,password_hash($secret,PASSWORD_DEFAULT),'staff-'.bin2hex(random_bytes(8)));
    $id=last_id();
    sql("INSERT INTO admin(user_id) VALUES(?)",$id);
    return account($id);
}
