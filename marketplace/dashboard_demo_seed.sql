-- LOCAL DEMONSTRATION ACCOUNTS ONLY.
-- Select the thriftstore database before importing this file.
-- These accounts do not have real passwords and must not be used in production.

START TRANSACTION;

-- Buyer demo account
INSERT INTO `user` (`name`, `email`, `password`, `join_date`, `phone`, `city`, `street`, `house`)
SELECT 'Thrift Demo Buyer', 'demo.buyer@thriftstore.test', 'demo-only', CURDATE(), '1700000101', 'Dhaka', 'Demo Road', '10'
WHERE NOT EXISTS (
    SELECT 1 FROM `user` WHERE `email` = 'demo.buyer@thriftstore.test'
);
SET @demo_buyer_id := (
    SELECT `user_id` FROM `user`
    WHERE `email` = 'demo.buyer@thriftstore.test'
    ORDER BY `user_id` LIMIT 1
);
INSERT INTO `buyer` (`user_id`)
SELECT @demo_buyer_id
WHERE NOT EXISTS (SELECT 1 FROM `buyer` WHERE `user_id` = @demo_buyer_id);

-- Seller demo account (the same account used by the demonstration product SQL)
INSERT INTO `user` (`name`, `email`, `password`, `join_date`, `phone`, `city`, `street`, `house`)
SELECT 'Thrift Demo Seller', 'demo.seller@thriftstore.test', 'demo-only', CURDATE(), '1700000001', 'Dhaka', 'Demo Road', '1'
WHERE NOT EXISTS (
    SELECT 1 FROM `user` WHERE `email` = 'demo.seller@thriftstore.test'
);
SET @demo_seller_id := (
    SELECT `user_id` FROM `user`
    WHERE `email` = 'demo.seller@thriftstore.test'
    ORDER BY `user_id` LIMIT 1
);
INSERT INTO `seller` (`user_id`)
SELECT @demo_seller_id
WHERE NOT EXISTS (SELECT 1 FROM `seller` WHERE `user_id` = @demo_seller_id);

-- Admin demo account (the same account used by the demonstration product SQL)
INSERT INTO `user` (`name`, `email`, `password`, `join_date`, `phone`, `city`, `street`, `house`)
SELECT 'Thrift Demo Admin', 'demo.admin@thriftstore.test', 'demo-only', CURDATE(), '1700000002', 'Dhaka', 'Demo Road', '2'
WHERE NOT EXISTS (
    SELECT 1 FROM `user` WHERE `email` = 'demo.admin@thriftstore.test'
);
SET @demo_admin_id := (
    SELECT `user_id` FROM `user`
    WHERE `email` = 'demo.admin@thriftstore.test'
    ORDER BY `user_id` LIMIT 1
);
INSERT INTO `admin` (`user_id`)
SELECT @demo_admin_id
WHERE NOT EXISTS (SELECT 1 FROM `admin` WHERE `user_id` = @demo_admin_id);

COMMIT;

SELECT u.user_id, u.name, u.email, 'buyer' AS demo_role
FROM `user` u JOIN `buyer` b ON b.user_id = u.user_id
WHERE u.email = 'demo.buyer@thriftstore.test'
UNION ALL
SELECT u.user_id, u.name, u.email, 'seller' AS demo_role
FROM `user` u JOIN `seller` s ON s.user_id = u.user_id
WHERE u.email = 'demo.seller@thriftstore.test'
UNION ALL
SELECT u.user_id, u.name, u.email, 'admin' AS demo_role
FROM `user` u JOIN `admin` a ON a.user_id = u.user_id
WHERE u.email = 'demo.admin@thriftstore.test';
