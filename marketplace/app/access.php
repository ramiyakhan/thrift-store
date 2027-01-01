<?php
$join=$page==='registration';
$old=$_SESSION['input']??[];
$flash=$_SESSION['flash']??'';
$failed=!empty($_SESSION['error']);
unset($_SESSION['input'],$_SESSION['flash'],$_SESSION['error']);
$selected=$old['role']??getv('role');
function accessField($name,$label,$type,$auto,$hint,$symbol='',$limit=100){
    global $old,$join;
    $secret=$type==='password';
    $value=$secret?'':($old[$name]??'');
?>
<div class="field">
  <label for="f-<?=$name?>"><?=h($label)?><?php if($secret&&$join):?><span>8+ characters</span><?php endif;?></label>
  <div class="entry">
    <?php if($symbol)icon($symbol);?>
    <input id="f-<?=$name?>" name="<?=$name?>" type="<?=$type?>" placeholder="<?=h($hint)?>" value="<?=h($value)?>" autocomplete="<?=$auto?>" maxlength="<?=$limit?>" required <?=$secret&&$join?'minlength="8"':''?> <?=in_array($name,['login','email'])?'autocapitalize="none" spellcheck="false"':''?>>
    <?php if($secret):?>
    <button class="reveal" type="button" aria-label="Show password" title="Show password" aria-controls="f-password" hidden>
      <?php icon('M1.5 12Q12-4 22.5 12Q12 28 1.5 12ZM15 12a3 3 0 1 1-6 0a3 3 0 1 1 6 0');?>
    </button>
    <?php endif;?>
  </div>
  <?php if($secret):?><small id="caps" role="status" hidden>Caps Lock is on.</small><?php endif;?>
</div>
<?php }
function accessHeading($lead,$accent){
    echo '<h1>'.h($lead).' <em>'.h($accent).'.<svg viewBox="0 0 130 15" preserveAspectRatio="none" aria-hidden="true"><path d="M3 12Q50 -2 127 7M34 12Q78 4 115 9"/></svg></em></h1>';
}
$arrow='M3 12h17m-6-6 6 6-6 6';
$lock='M5 10h14v11H5zM8 10V7a4 4 0 0 1 8 0v3m-4 5v2';
?>
<!doctype html>
<html lang="en"><head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?=$join?'Join thrift.':'Log in | thrift.'?></title>
<link rel="stylesheet" href="access.css?v=4">
<script src="access.js?v=4" defer></script>
</head>
<body class="<?=$join?'joining':'returning'?>">
<main class="spread">
  <aside class="editorial" aria-label="thrift.">
    <img src="atelier.png" fetchpriority="high" alt="A shopper browsing pre-loved knitwear in a sunlit shop">
    <a class="logo" href="homepage.php" aria-label="Thrift home">thrift<span>.</span></a>
    <div class="caption">
      <div class="eyeline"><i></i> The pre-loved edit</div>
      <p><?=$join?'Your wardrobe,<br><em>in good company.</em>':'Good clothes.<br><em>Longer stories.</em>'?></p>
    </div>
    <svg class="stamp" viewBox="0 0 116 116" aria-hidden="true">
      <defs><path id="ring" d="M58,58m-41,0a41,41 0 1,1 82,0a41,41 0 1,1 -82,0"/></defs>
      <circle cx="58" cy="58" r="55" stroke-dasharray="2 4"/>
      <circle cx="58" cy="58" r="33"/>
      <text><textPath href="#ring" textLength="252">PRE-LOVED ✳ RE-LOVED ✳ </textPath></text>
      <path class="hanger" d="M52 49c-2-10 15-11 12-1-1 4-6 4-6 9L35 70q-3 3 2 3h42q5 0 2-3L58 57"/>
    </svg>
  </aside>
  <section class="paper">
    <div class="top"><a href="homepage.php"><?php icon('M21 12H4l6-6m-6 6 6 6');?> Back to shop</a></div>
    <div class="content">
      <?php if(!$join):?>
        <div class="eyeline label"><span></span> Member login</div>
        <?php accessHeading('Welcome','back');?>
        <p class="sub">Pick up where you left off.</p>
      <?php endif;?>
      <?php if($flash!==''):?><div class="message <?=$failed?'bad':''?>" role="<?=$failed?'alert':'status'?>"><?=h($flash)?>
        <?php if(!$join && $failed && strcasecmp($old['login']??'','admin')===0):?>
        <details><summary>Need to reset your local password?</summary>
        On your XAMPP computer, open <b>Set_Admin_Password.bat</b> inside your store folder. Check that it shows <b><?=h($dbname)?></b>, set a password, then log in here with <b>admin</b>.</details>
        <?php endif;?>
      </div><?php endif;?>
      <?php startForm($join?'register':'login',0,'access');?>
      <?php if($join):?>
        <div class="progress" hidden><div class="eyeline">Create account</div><span id="step-count" aria-live="polite">Step 1 of 2</span><div class="thread"><i></i></div></div>
        <section id="basics">
        <?php accessHeading('Join','thrift');?>
        <fieldset><legend>Choose your role</legend><div class="roles">
        <?php foreach(['buyer'=>['Buyer','Find pieces','M5 8h14l2 13H3zM8 10V6a4 4 0 0 1 8 0v4'],'seller'=>['Seller','List pieces','M9.5 6a2.5 2.5 0 1 1 4 2l-1.5 1.5v1L2 17q-1 2 1 2h18q2 0 1-2L12 10.5']] as $key=>[$title,$meaning,$path]):?>
          <label class="role"><input type="radio" name="role" value="<?=$key?>" <?=$selected===$key?'checked':''?> required>
            <span class="rolebox"><?php icon($path);?><span><b><?=$title?></b><small><?=$meaning?></small></span><i></i></span>
          </label>
        <?php endforeach;?>
        </div></fieldset>
        <?php accessField('name','Full name','text','name','Your name');
        accessField('email','Email address','email','email','you@example.com','',254);
        accessField('password','Create password','password','new-password','Choose a password','',72);?>
        <button type="button" class="primary" id="next" hidden>Continue <?php icon($arrow);?></button>
        </section>
        <section id="address">
          <?php accessHeading('Your','details');?>
          <p class="sub">Add a contact number and your delivery address. You can edit these later.</p>
          <?php accessField('phone','Phone number','tel','tel','01XXX XXX XXX','',30);
          accessField('city','City','text','address-level2','City');
          accessField('street','Street or area','text','address-line1','Street or neighbourhood','',150);
          accessField('house','House or apartment','text','address-line2','House, building or flat','',50);?>
          <div class="actions"><button id="previous" type="button" aria-label="Previous step" hidden><?php icon('M21 12H4l6-6m-6 6 6 6');?></button><button class="primary" type="submit">Create account <?php icon($arrow);?></button></div>
        </section>
      <?php else:?>
        <?php accessField('login','Email or username','text','username','Enter your email or username','M3 5h18v14H3zM3 6l9 7 9-7',254);
        accessField('password','Password','password','current-password','Enter your password',$lock,72);?>
        <button type="submit" class="primary">Log in <?php icon($arrow);?></button>
      <?php endif;?>
      </form>
      <p class="switch"><?=$join?'Already a member?':'New here?'?> <a href="<?=$join?'login':'registration'?>.php"><?=$join?'Log in':'Create an account'?></a></p>
    </div>
    <div class="bottom"><span>thrift. &copy; <?=date('Y')?></span><a href="rules.php">Community rules</a></div>
  </section>
</main></body></html>
