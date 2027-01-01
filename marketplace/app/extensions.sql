CREATE TABLE IF NOT EXISTS buyer (
  user_id INT NOT NULL PRIMARY KEY,
  CONSTRAINT fk_buyer_user FOREIGN KEY (user_id) REFERENCES `user`(user_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO buyer(user_id) SELECT u.user_id FROM `user` u LEFT JOIN seller s ON s.user_id=u.user_id LEFT JOIN admin a ON a.user_id=u.user_id WHERE s.user_id IS NULL AND a.user_id IS NULL;

INSERT IGNORE INTO category(category_name) VALUES
 ('Accessories'),('Coats'),('Dresses'),('Hoodies'),('Jackets'),('Jeans'),('Knitwear'),('Pants'),('Shirts');

CREATE TABLE IF NOT EXISTS negotiations (
  negotiation_id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  product_id INT NOT NULL,
  buyer_id INT NOT NULL,
  seller_id INT NOT NULL,
  status ENUM('Open','Accepted','Rejected') NOT NULL DEFAULT 'Open',
  accepted_amount DECIMAL(10,2) DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_neg_product_buyer_status (product_id,buyer_id,status),
  KEY idx_neg_seller_status (seller_id,status),
  CONSTRAINT fk_neg_product FOREIGN KEY (product_id) REFERENCES product(product_id) ON DELETE CASCADE,
  CONSTRAINT fk_neg_buyer FOREIGN KEY (buyer_id) REFERENCES `user`(user_id) ON DELETE CASCADE,
  CONSTRAINT fk_neg_seller FOREIGN KEY (seller_id) REFERENCES `user`(user_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS negotiation_offers (
  offer_id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  negotiation_id INT NOT NULL,
  sender_id INT NOT NULL,
  amount DECIMAL(10,2) NOT NULL,
  message VARCHAR(500) DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_offer_negotiation (negotiation_id,offer_id),
  CONSTRAINT fk_offer_negotiation FOREIGN KEY (negotiation_id) REFERENCES negotiations(negotiation_id) ON DELETE CASCADE,
  CONSTRAINT fk_offer_sender FOREIGN KEY (sender_id) REFERENCES `user`(user_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS exchange_requests (
  request_id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  requested_product_id INT NOT NULL,
  offered_product_id INT NULL,
  requester_id INT NOT NULL,
  owner_id INT NOT NULL,
  message VARCHAR(500) DEFAULT NULL,
  status ENUM('Pending','Accepted','Rejected') NOT NULL DEFAULT 'Pending',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_exchange_owner (owner_id,status),
  KEY idx_exchange_requester (requester_id,status),
  CONSTRAINT fk_exchange_requested FOREIGN KEY (requested_product_id) REFERENCES product(product_id) ON DELETE CASCADE,
  CONSTRAINT fk_exchange_offered FOREIGN KEY (offered_product_id) REFERENCES product(product_id) ON DELETE CASCADE,
  CONSTRAINT fk_exchange_requester FOREIGN KEY (requester_id) REFERENCES `user`(user_id) ON DELETE CASCADE,
  CONSTRAINT fk_exchange_owner FOREIGN KEY (owner_id) REFERENCES `user`(user_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS Cart (
  cart_id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  buyer_id INT NOT NULL UNIQUE,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_cart_buyer FOREIGN KEY (buyer_id) REFERENCES `user`(user_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `Contains` (
  cart_id INT NOT NULL,
  product_id INT NOT NULL,
  quantity INT NOT NULL DEFAULT 1,
  added_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (cart_id,product_id),
  CONSTRAINT fk_contains_cart FOREIGN KEY (cart_id) REFERENCES Cart(cart_id) ON DELETE CASCADE,
  CONSTRAINT fk_contains_product FOREIGN KEY (product_id) REFERENCES product(product_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `Order` (
  order_id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  order_date TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  total_amount DECIMAL(10,2) NOT NULL,
  order_status ENUM('Pending','Accepted','Rejected','Delivered','Completed') NOT NULL DEFAULT 'Pending',
  shipping_address VARCHAR(500) NOT NULL,
  buyer_id INT NOT NULL,
  seller_id INT NOT NULL,
  KEY idx_order_buyer (buyer_id,order_id),
  KEY idx_order_seller (seller_id,order_status),
  CONSTRAINT fk_order_buyer FOREIGN KEY (buyer_id) REFERENCES `user`(user_id),
  CONSTRAINT fk_order_seller FOREIGN KEY (seller_id) REFERENCES seller(user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS Includes (
  order_id INT NOT NULL,
  product_id INT NOT NULL,
  price_at_purchase DECIMAL(10,2) NOT NULL,
  PRIMARY KEY (order_id,product_id),
  CONSTRAINT fk_includes_order FOREIGN KEY (order_id) REFERENCES `Order`(order_id) ON DELETE CASCADE,
  CONSTRAINT fk_includes_product FOREIGN KEY (product_id) REFERENCES product(product_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS reviews (
  review_id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  product_id INT NOT NULL,
  rating TINYINT UNSIGNED NOT NULL,
  comment VARCHAR(1000) DEFAULT NULL,
  rating_date TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_review_user_product (user_id,product_id),
  KEY idx_review_product (product_id,rating_date),
  CONSTRAINT fk_review_user FOREIGN KEY (user_id) REFERENCES `user`(user_id) ON DELETE CASCADE,
  CONSTRAINT fk_review_product FOREIGN KEY (product_id) REFERENCES product(product_id) ON DELETE CASCADE,
  CONSTRAINT chk_review_rating CHECK (rating BETWEEN 1 AND 5)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- MARKETPLACE MODULES V2
ALTER TABLE reviews
  ADD COLUMN IF NOT EXISTS order_id INT NULL,
  ADD COLUMN IF NOT EXISTS moderation_status ENUM('Pending','Approved','Rejected') NOT NULL DEFAULT 'Pending',
  ADD COLUMN IF NOT EXISTS verified_purchase TINYINT(1) NOT NULL DEFAULT 0,
  ADD COLUMN IF NOT EXISTS moderated_by INT NULL,
  ADD COLUMN IF NOT EXISTS moderated_at DATETIME NULL,
  ADD COLUMN IF NOT EXISTS moderation_note VARCHAR(500) NULL;

CREATE TABLE IF NOT EXISTS seller_reviews (
  seller_review_id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  reviewer_user_id INT NOT NULL,
  seller_id INT NOT NULL,
  order_id INT NOT NULL,
  rating TINYINT UNSIGNED NOT NULL,
  comment VARCHAR(1000) NOT NULL,
  moderation_status ENUM('Pending','Approved','Rejected') NOT NULL DEFAULT 'Pending',
  verified_purchase TINYINT(1) NOT NULL DEFAULT 1,
  moderated_by INT NULL,
  moderated_at DATETIME NULL,
  moderation_note VARCHAR(500) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_seller_review_order (reviewer_user_id,seller_id,order_id),
  KEY idx_seller_review_queue (moderation_status,created_at),
  KEY idx_seller_review_seller (seller_id,moderation_status),
  CONSTRAINT fk_seller_review_user FOREIGN KEY (reviewer_user_id) REFERENCES `user`(user_id) ON DELETE CASCADE,
  CONSTRAINT fk_seller_review_seller FOREIGN KEY (seller_id) REFERENCES seller(user_id) ON DELETE CASCADE,
  CONSTRAINT fk_seller_review_order FOREIGN KEY (order_id) REFERENCES `Order`(order_id) ON DELETE CASCADE,
  CONSTRAINT chk_seller_review_rating CHECK (rating BETWEEN 1 AND 5)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS order_status_history (
  history_id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  order_id INT NOT NULL,
  changed_by INT NOT NULL,
  status VARCHAR(30) NOT NULL,
  note VARCHAR(500) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_order_history (order_id,created_at),
  CONSTRAINT fk_order_history_order FOREIGN KEY (order_id) REFERENCES `Order`(order_id) ON DELETE CASCADE,
  CONSTRAINT fk_order_history_user FOREIGN KEY (changed_by) REFERENCES `user`(user_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Wishlist support (not present in the uploaded marketplace4 archive).
CREATE TABLE IF NOT EXISTS Wishlist (
  wishlist_id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  buyer_id INT NOT NULL UNIQUE,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_wishlist_buyer FOREIGN KEY (buyer_id) REFERENCES `user`(user_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS WishlistContains (
  wishlist_id INT NOT NULL,
  product_id INT NOT NULL,
  added_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (wishlist_id,product_id),
  CONSTRAINT fk_wishlist_contains_wishlist FOREIGN KEY (wishlist_id) REFERENCES Wishlist(wishlist_id) ON DELETE CASCADE,
  CONSTRAINT fk_wishlist_contains_product FOREIGN KEY (product_id) REFERENCES product(product_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Allow the order record to reflect a returned item. Seller reviews remain eligible for any genuine order record.
ALTER TABLE `user` ADD COLUMN IF NOT EXISTS access_state VARCHAR(16) DEFAULT 'Active' NOT NULL,
 ADD COLUMN IF NOT EXISTS verified TINYINT NOT NULL DEFAULT 0,
 ADD COLUMN IF NOT EXISTS auth_version INT NOT NULL DEFAULT 1;
ALTER TABLE product ADD COLUMN IF NOT EXISTS visibility VARCHAR(20) NOT NULL DEFAULT 'Public';
ALTER TABLE `Order` MODIFY order_status VARCHAR(30) NOT NULL DEFAULT 'Pending',
 ADD COLUMN IF NOT EXISTS billing VARCHAR(600),
 ADD COLUMN IF NOT EXISTS contact VARCHAR(160),
 ADD COLUMN IF NOT EXISTS delivery_note VARCHAR(250),
 ADD COLUMN IF NOT EXISTS return_state VARCHAR(30),
 ADD COLUMN IF NOT EXISTS return_note VARCHAR(500),
 ADD COLUMN IF NOT EXISTS refund DECIMAL(10,2) NOT NULL DEFAULT 0;
ALTER TABLE exchange_requests MODIFY offered_product_id INT NULL, MODIFY status VARCHAR(20) NOT NULL DEFAULT 'Pending',
 ADD COLUMN IF NOT EXISTS item_name VARCHAR(100),
 ADD COLUMN IF NOT EXISTS item_details VARCHAR(600),
 ADD COLUMN IF NOT EXISTS photo VARCHAR(255);
ALTER TABLE reviews MODIFY moderation_status VARCHAR(20) NOT NULL DEFAULT 'Pending', ADD COLUMN IF NOT EXISTS reply VARCHAR(1000);
ALTER TABLE seller_reviews MODIFY moderation_status VARCHAR(20) NOT NULL DEFAULT 'Pending', ADD COLUMN IF NOT EXISTS reply VARCHAR(1000);
ALTER TABLE category ADD COLUMN IF NOT EXISTS enabled TINYINT NOT NULL DEFAULT 1;
CREATE TABLE IF NOT EXISTS store_rules (
 id INT AUTO_INCREMENT PRIMARY KEY, kind VARCHAR(25) NOT NULL, label VARCHAR(500) NOT NULL,
 enabled TINYINT NOT NULL DEFAULT 1, UNIQUE KEY rule_text(kind,label)
) ENGINE=InnoDB;
INSERT IGNORE INTO store_rules(kind,label) VALUES
 ('Size','XS'),('Size','S'),('Size','M'),('Size','L'),('Size','XL'),('Size','XXL'),('Size','One size'),
 ('Condition','New'),('Condition','Like new'),('Condition','Excellent'),('Condition','Good'),('Condition','Fair'),
 ('Banned item','Counterfeit'),('Guideline','Use your own photos and describe any wear or damage.'),
 ('Guideline','Keep offers respectful. Report unsafe items and misleading claims.');
CREATE TABLE IF NOT EXISTS store_events (
 id INT AUTO_INCREMENT PRIMARY KEY, actor INT NOT NULL, staff TINYINT NOT NULL, action_name VARCHAR(60) NOT NULL,
 subject VARCHAR(160) NOT NULL, reason VARCHAR(1200) NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 INDEX(actor,id),INDEX(staff,id)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS store_inbox (
 id INT AUTO_INCREMENT PRIMARY KEY, recipient INT NOT NULL, body VARCHAR(1500) NOT NULL, destination VARCHAR(160) NOT NULL,
 seen TINYINT DEFAULT 0, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, INDEX(recipient,id)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS store_reports (
 id INT AUTO_INCREMENT PRIMARY KEY, reporter INT NOT NULL, kind VARCHAR(30) NOT NULL, target INT NOT NULL,
 details VARCHAR(1000) NOT NULL, evidence TEXT NOT NULL, state VARCHAR(20) DEFAULT 'Open',
 resolution VARCHAR(1000), handled_by INT, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, INDEX(state,id)
) ENGINE=InnoDB;
ALTER TABLE negotiations MODIFY status VARCHAR(20) NOT NULL DEFAULT 'Open';
CREATE TABLE IF NOT EXISTS thrift_release_v3 (version_id INT PRIMARY KEY) ENGINE=InnoDB;
INSERT IGNORE INTO thrift_release_v3 VALUES(1);
