<?php
require_once __DIR__ . '/listing_helpers.php';
require_login();
$userId = current_seller_id();
$message = $_SESSION['listing_message'] ?? ''; unset($_SESSION['listing_message']);
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        check_csrf();
        $action = field('action'); $productId = filter_var($_POST['product_id'] ?? null, FILTER_VALIDATE_INT);
        if (!$productId) throw new InvalidArgumentException('Invalid product.');
        $product = db($conn, "SELECT p.product_id,p.user_id_seller,f.price FROM product p JOIN forsale f ON f.product_id=p.product_id WHERE p.product_id=? AND p.status='Accepted'", 'i', $productId)->get_result()->fetch_assoc();
        if (!$product) throw new InvalidArgumentException('This sale listing is unavailable.');
        if ((int)$product['user_id_seller'] === $userId) throw new InvalidArgumentException('You cannot bargain on your own product.');
        if ($action === 'offer') {
            $amount = field('amount');
            if (!preg_match('/^\d{1,8}(\.\d{1,2})?$/D', $amount) || (float)$amount <= 0 || (float)$amount >= 100000000) throw new InvalidArgumentException('Enter a valid offer amount.');
            $existing = db($conn, "SELECT negotiation_id FROM negotiations WHERE product_id=? AND buyer_id=? AND status='Open'", 'ii', $productId,$userId)->get_result()->fetch_assoc();
            if ($existing) throw new InvalidArgumentException('You already have an open negotiation for this product.');
            $conn->begin_transaction();
            db($conn, "INSERT INTO negotiations(product_id,buyer_id,seller_id,status) VALUES(?,?,?,'Open')", 'iii', $productId,$userId,(int)$product['user_id_seller']);
            $negId=$conn->insert_id;
            db($conn, "INSERT INTO negotiation_offers(negotiation_id,sender_id,amount,message) VALUES(?,?,?,?)", 'iids', $negId,$userId,$amount,field('message'));
            $conn->commit(); $_SESSION['listing_message']='Your offer has been sent.';
            header('Location: bargaining.php'); exit;
        }
        $negId = filter_var($_POST['negotiation_id'] ?? null, FILTER_VALIDATE_INT);
        $neg = db($conn,'SELECT * FROM negotiations WHERE negotiation_id=?','i',$negId)->get_result()->fetch_assoc();
        if (!$neg || !in_array($userId,[(int)$neg['buyer_id'],(int)$neg['seller_id']],true) || $neg['status'] !== 'Open') throw new InvalidArgumentException('Negotiation not found or already closed.');
        if ($action === 'counter') {
            $amount=field('amount');
            if (!preg_match('/^\d{1,8}(\.\d{1,2})?$/D',$amount) || (float)$amount<=0) throw new InvalidArgumentException('Enter a valid counteroffer.');
            db($conn,'INSERT INTO negotiation_offers(negotiation_id,sender_id,amount,message) VALUES(?,?,?,?)','iids',$negId,$userId,$amount,field('message'));
        } elseif ($action === 'accept' || $action === 'reject') {
            $last = db($conn,'SELECT amount FROM negotiation_offers WHERE negotiation_id=? ORDER BY offer_id DESC LIMIT 1','i',$negId)->get_result()->fetch_assoc();
            db($conn,'UPDATE negotiations SET status=?, accepted_amount=?, updated_at=NOW() WHERE negotiation_id=?','sdi',$action==='accept'?'Accepted':'Rejected',$action==='accept' ? (float)($last['amount'] ?? 0) : null,$negId);
        } else throw new InvalidArgumentException('Unknown action.');
        $_SESSION['listing_message']='Negotiation updated.'; header('Location: bargaining.php'); exit;
    } catch (Throwable $e) { if ($conn->errno) { try {$conn->rollback();} catch(Throwable $ignore){} } $error=$e instanceof InvalidArgumentException?$e->getMessage():'Could not process the offer. Check database setup.'; }
}
$products=db($conn,"SELECT p.product_id,p.title,f.price FROM product p JOIN forsale f ON f.product_id=p.product_id WHERE p.status='Accepted' AND p.user_id_seller<>? ORDER BY p.product_id DESC",'i',$userId)->get_result()->fetch_all(MYSQLI_ASSOC);
$negotiations=db($conn,'SELECT n.*,p.title,p.user_id_seller FROM negotiations n JOIN product p ON p.product_id=n.product_id WHERE n.buyer_id=? OR n.seller_id=? ORDER BY n.updated_at DESC','ii',$userId,$userId)->get_result()->fetch_all(MYSQLI_ASSOC);
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Bargaining | Thrift Store</title><link rel="stylesheet" href="listing_style.css"></head><body><main>
<nav><a href="homepage.php">Home</a><a href="search_products.php">Products</a><a href="exchange.php">Exchange</a></nav><h1>Bargaining System</h1>
<?php if($message):?><p class="notice"><?=h($message)?></p><?php endif;?><?php if($error):?><p class="error"><?=h($error)?></p><?php endif;?>
<h2>Make an offer</h2><p class="note">Choose a sale listing and submit your proposed price. The seller can accept, reject or counter.</p>
<?php foreach($products as $p):?><form method="post" class="product"><input type="hidden" name="csrf" value="<?=h(csrf_token())?>"><input type="hidden" name="action" value="offer"><input type="hidden" name="product_id" value="<?=$p['product_id']?>"><h3><?=h($p['title'])?></h3><p>Asking price: BDT <?=number_format((float)$p['price'],2)?></p><label>Your offer (BDT)<input type="number" name="amount" min="1" step="0.01" required></label><label>Message (optional)<input type="text" name="message" maxlength="500"></label><button type="submit">Send offer</button></form><?php endforeach;?>
<h2>Your negotiations</h2><?php if(!$negotiations):?><p>No negotiations yet.</p><?php endif;?>
<?php foreach($negotiations as $n):$offers=db($conn,'SELECT o.*,u.name FROM negotiation_offers o JOIN `user` u ON u.user_id=o.sender_id WHERE o.negotiation_id=? ORDER BY o.offer_id','i',$n['negotiation_id'])->get_result()->fetch_all(MYSQLI_ASSOC);?><section class="product"><h3><?=h($n['title'])?> — <?=h($n['status'])?></h3><?php foreach($offers as $o):?><p><strong><?=h($o['name'])?>:</strong> BDT <?=number_format((float)$o['amount'],2)?> <?=h($o['message'])?></p><?php endforeach;?>
<?php if($n['status']==='Open'):?><form method="post"><input type="hidden" name="csrf" value="<?=h(csrf_token())?>"><input type="hidden" name="negotiation_id" value="<?=$n['negotiation_id']?>"><label>Counteroffer (BDT)<input type="number" name="amount" min="1" step="0.01"></label><label>Message<input type="text" name="message" maxlength="500"></label><button name="action" value="counter">Send counteroffer</button> <button name="action" value="accept">Accept latest offer</button> <button name="action" value="reject" class="secondary">Reject</button></form><?php endif;?></section><?php endforeach;?></main></body></html>
