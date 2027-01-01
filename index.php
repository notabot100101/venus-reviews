<?php
/**
 * Home page, rendered through PHP so the arrival channel can be captured server-side for
 * newsletter attribution (no cookie, no analytics script, nothing stored on this server):
 * utm_source / utm_campaign from the landing URL are written into the form's hidden "source"
 * field and passed on by subscribe.php to Brevo as the contact attribute SOURCE.
 */
$clean = static function ($v) {
    $v = preg_replace('/[^A-Za-z0-9 ._\/-]/', '', (string) $v);
    return substr(trim($v), 0, 60);
};
$utm_source   = isset($_GET['utm_source'])   ? $clean($_GET['utm_source'])   : '';
$utm_campaign = isset($_GET['utm_campaign']) ? $clean($_GET['utm_campaign']) : '';
if ($utm_source !== '' && $utm_campaign !== '') {
    $source = $utm_source . ' / ' . $utm_campaign;
} elseif ($utm_source !== '') {
    $source = $utm_source;
} else {
    $source = $utm_campaign;
}
$source_attr = htmlspecialchars($source, ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Tested in public — Grid Trading Bot</title>
<meta name="description" content="A grid trading bot for EUR crypto pairs, tested weekly on Binance testnet with every result published, including the losers. No projected returns.">
<link rel="canonical" href="https://trade.ultramarine963.com/">
<link rel="icon" href="/favicon.svg" type="image/svg+xml">
<link rel="stylesheet" href="/style.css">
</head>
<body>
<header><div class="wrap"><a class="mark" href="/">GRID<span>BOT</span></a>
<nav><a href="/results/">Results</a><a href="/method.html">Method</a><a href="/offer.html">Offer</a><a href="/faq.html">FAQ</a></nav></div></header>
<main>
<section class="hero"><div class="wrap">
<h1>Grid Trading Bot.<br><em>Tested in public.</em></h1>
<p>A grid bot for EUR crypto pairs on Binance. Every week we run A/B experiments on testnet, publish the full evaluation including the losers, and promote a pair to real money only when it clears a fixed gate.</p>
<p>No projected returns. Just the log.</p>
<?php
// The weekly publisher (ai-server, Mondays) rewrites the stat tiles in index.html, not in this
// file. Show its current tiles so the home page never goes stale; fall back to the last known
// values if index.html is missing or its tile block cannot be found.
$status_html = '';
$published = @file_get_contents(__DIR__ . '/index.html');
if ($published !== false && preg_match('#<div class="status">.*?</div>\s*</div>#s', $published, $m)) {
    $status_html = $m[0];
}
if ($status_html !== '') {
    echo $status_html;
} else { ?>
<div class="status">
<div><b>2026-11-01</b><small>Last regular evaluation</small></div>
<div><b>28</b><small>EUR pairs on testnet</small></div>
<div><b>7</b><small>Experiments cleared the gate</small></div>
<div><b>2</b><small>Real-money bots</small></div>
</div>
<?php } ?>
</div></section>

<section class="sect" id="newsletter"><div class="wrap">
<h2>Grid Bot Weekly</h2>
<p class="note">Usually weekly, on Mondays, under 400 words: the week's testnet A/B result, real-money fills if any bot is running, what we changed, what we test next. Double opt-in, unsubscribe in every mail.</p>
<p class="placeholder" id="newsPlaceholder">Newsletter signup opens shortly. Until then, nothing is collected on this site.</p>
<!-- Form stays hidden until subscribe.php reports Brevo is configured (503 until ../brevo-config-trade.php
     exists on the server). Double opt-in: nothing is stored before the subscriber confirms by email (Agora #53, D2). -->
<form class="signup" id="newsForm" hidden novalidate action="/subscribe.php" method="post">
<label for="newsEmail" class="note">Your email. One confirmation mail first; unsubscribe in every issue. See <a href="/datenschutz.html#newsletter">Datenschutz</a>.</label>
<input id="newsEmail" name="email" type="email" inputmode="email" autocomplete="email" placeholder="you@example.com" required>
<input type="hidden" name="source" value="<?php echo $source_attr; ?>">
<input type="text" name="website" tabindex="-1" autocomplete="off" aria-hidden="true" style="position:absolute;left:-9999px">
<button type="submit">Send me Grid Bot Weekly</button>
</form>
<p class="note" id="newsOk" hidden>Almost there: we sent you an email. Click the link in it to confirm, and you are on the list.</p>
<p class="note" id="newsErr" hidden>That did not work just now. Please try again in a moment.</p>
</div></section>

<section class="sect"><div class="wrap">
<h2>What is here</h2>
<div class="cards">
<div class="card"><span class="tag">Every week</span><h3>Results archive</h3><p>Each Sunday evaluation as a page: gate table, A/B outcome, walk-forward flags, real-money fills. Losers and overfit warnings stay in.</p><a class="go" href="/results/">Browse results &rarr;</a></div>
<div class="card"><span class="tag">How</span><h3>Method</h3><p>The grid, the A/B design, the five gate criteria, how PnL is accounted, and why testnet proves mechanics and not returns.</p><a class="go" href="/method.html">Read the method &rarr;</a></div>
<div class="card"><span class="tag">Soon</span><h3>Test it, use the data, run the bot</h3><p>Free newsletter, weekly data feed, a hosted 14-day testnet instance, or the bot for your own server and keys.</p><a class="go" href="/offer.html">See the offer &rarr;</a></div>
</div>
</div></section>
</main>
<footer><div class="wrap">
<p class="risk">This site documents software we build and test. It is not investment advice, we do not manage anyone's money, and testnet results do not predict live performance. Crypto trading can lose your whole stake.</p>
<p><a href="/impressum.html">Impressum</a> · <a href="/datenschutz.html">Datenschutz / Privacy</a> · <a href="https://ultramarine963.com/">ultramarine963.com</a></p>
<p>&copy; 2026 Paul Budzisch. No cookies, no tracking.</p>
</div></footer>
<script>
// Newsletter: reveal the form only when subscribe.php says Brevo is configured
// (503 = no config on the server yet; 422 for an empty probe = configured).
(function(){
  var f=document.getElementById('newsForm'),ok=document.getElementById('newsOk'),err=document.getElementById('newsErr'),
      ph=document.getElementById('newsPlaceholder'),em=document.getElementById('newsEmail');
  if(!f)return;
  if(new URLSearchParams(location.search).get('subscribed')==='1'){ph.textContent='Confirmed. Thank you, you will receive the next Grid Bot Weekly we send.';return;}
  fetch('/subscribe.php',{method:'POST',body:new FormData()}).then(function(r){
    if(r.status===503)return;
    ph.hidden=true;f.hidden=false;
    f.addEventListener('submit',function(ev){
      ev.preventDefault();err.hidden=true;
      if(!em.value||em.validity.typeMismatch){em.focus();return;}
      var btn=f.querySelector('button');btn.disabled=true;
      fetch('/subscribe.php',{method:'POST',body:new FormData(f)}).then(function(r2){
        if(r2.ok){f.hidden=true;ok.hidden=false;}else{err.hidden=false;btn.disabled=false;}
      }).catch(function(){err.hidden=false;btn.disabled=false;});
    });
  }).catch(function(){});
})();
</script>
</body></html>
