
<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/claim.php';
$u = require_role('customer');

$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $res = claim_code((int)$u['id'], (string)($_POST['code'] ?? ''), client_ip());
    if ($res['ok']) {
        flash('success', $res['points'] . ' points added to your balance!');
        redirect('customer/dashboard.php');
    }
    $error = $res['msg'];
}

$pageTitle = 'Claim points';
require __DIR__ . '/../includes/header.php';
?>

<div class="claim-page">
  <div class="claim-heading">
    <span class="claim-eyebrow">LOYALBOX REWARDS</span>
    <h1>Turn your purchase into points.</h1>
    <p>Every product has a reward waiting inside. Find your code and add points to your account.</p>
  </div>

  <div class="claim-steps">
    <div class="claim-step">
      <span>1</span>
      <div><strong>Find your code</strong><small>Inside your product box</small></div>
    </div>
    <div class="claim-step">
      <span>2</span>
      <div><strong>Enter your code</strong><small>Scratch the silver panel</small></div>
    </div>
    <div class="claim-step">
      <span>3</span>
      <div><strong>Earn points</strong><small>Enjoy your rewards</small></div>
    </div>
  </div>

  <div class="claim-card">
    <div class="claim-card-head">
      <div>
        <span class="claim-card-kicker">YOUR NEXT REWARD STARTS HERE</span>
        <h2>Enter product code</h2>
      </div>
      <span class="claim-box-icon" aria-hidden="true">✦</span>
    </div>

    <?php if ($error): ?>
      <div class="alert alert-danger" role="alert"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="post" autocomplete="off">
      <?= csrf_field() ?>

      <div class="foil">
        <label class="foil-label" for="code">Scratch-off product code</label>
        <input id="code" class="form-control code-input" name="code"
               maxlength="40"
               placeholder="XXXXX-XXXXX-XXXXX-XXXXX-XXXXXX"
               autocapitalize="characters"
               spellcheck="false"
               aria-describedby="code-help"
               required autofocus>
      </div>

      <p class="claim-code-help" id="code-help">
        Enter all 26 characters printed beneath the scratch panel.
      </p>

      <button class="btn btn-primary btn-lg w-100 claim-submit" type="submit">
        Claim my points <span aria-hidden="true">→</span>
      </button>
    </form>

    <div class="claim-assurance">
      <span aria-hidden="true">✓</span>
      Each product code can only be claimed once.
    </div>
  </div>

  <a class="claim-back" href="<?= url('customer/dashboard.php') ?>">
    ← Back to dashboard
  </a>
</div>

<script>
// Formats the code as the customer types (5-5-5-5-6).
// The server still validates and normalises it.
(function () {
  var input = document.getElementById('code');
  if (!input) return;
  input.addEventListener('input', function () {
    var raw = input.value.toUpperCase().replace(/[^0-9A-Z]/g, '').slice(0, 26);
    var parts = [
      raw.slice(0, 5),
      raw.slice(5, 10),
      raw.slice(10, 15),
      raw.slice(15, 20),
      raw.slice(20, 26)
    ];
    input.value = parts.filter(Boolean).join('-');
  });
})();
</script>

<?php require __DIR__ . '/../includes/footer.php'; ?>
