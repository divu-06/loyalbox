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
        redirect('customer/dashboard.php');   // redirect after POST: refreshing can't resubmit
    }
    $error = $res['msg'];
}

$pageTitle = 'Claim points';
require __DIR__ . '/../includes/header.php';
?>
<div class="row justify-content-center">
  <div class="col-md-8 col-lg-6">
    <h1 class="h3 mb-1">Claim points</h1>
    <p class="text-muted mb-4">Find the code inside your product box, under the scratch panel, and type it below.</p>

    <?php if ($error): ?>
      <div class="alert alert-danger" role="alert"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="post" autocomplete="off">
      <?= csrf_field() ?>
      <div class="foil">
        <label class="foil-label" for="code">Product code</label>
        <input id="code" class="form-control code-input" name="code" maxlength="40"
               placeholder="XXXXX-XXXXX-XXXXX-XXXXX-XXXXXX"
               autocapitalize="characters" spellcheck="false" required autofocus>
      </div>
      <button class="btn btn-primary btn-lg w-100 mt-3">Claim points</button>
    </form>

    <a class="d-inline-block mt-3" href="<?= url('customer/dashboard.php') ?>">Back to dashboard</a>
  </div>
</div>

<script>
// Formats the code as the customer types (5-5-5-5-6). The server still validates and normalises it.
(function () {
  var input = document.getElementById('code');
  if (!input) return;
  input.addEventListener('input', function () {
    var raw = input.value.toUpperCase().replace(/[^0-9A-Z]/g, '').slice(0, 26);
    var parts = [raw.slice(0, 5), raw.slice(5, 10), raw.slice(10, 15), raw.slice(15, 20), raw.slice(20, 26)];
    input.value = parts.filter(Boolean).join('-');
  });
})();
</script>
<?php require __DIR__ . '/../includes/footer.php'; ?>