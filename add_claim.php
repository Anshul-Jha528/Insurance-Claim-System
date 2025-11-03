<?php
// add_claim.php
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$mysqli = new mysqli('localhost', 'root', '', 'Insurance_system');
$mysqli->set_charset('utf8mb4');

$errors = [];
$successMsg = '';

// Optional return URL for redirect after success
$return = $_GET['return'] ?? 'view_table.php?table=claims';


// Load policyholders
$phRes = $mysqli->query("SELECT policyholder_id, name FROM policyholders ORDER BY name");
$policyholders = $phRes->fetch_all(MYSQLI_ASSOC);

// Supported policy types and claim statuses
$policyTypes = ['Health','Auto','Life','Home','Travel'];
$statuses    = ['Pending','Approved','Rejected'];

// Defaults
$policyholder_id = '';
$policy_type     = '';
$claim_date      = date('Y-m-d');
$claim_amount    = '';
$status          = 'Pending';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $policyholder_id = trim($_POST['policyholder_id'] ?? '');
  $policy_type     = trim($_POST['policy_type'] ?? '');
  $claim_date      = trim($_POST['claim_date'] ?? '');
  $claim_amount    = trim($_POST['claim_amount'] ?? '');
  $status          = trim($_POST['status'] ?? '');

  if ($policyholder_id === '' || !ctype_digit($policyholder_id)) {
    $errors[] = 'Please select a valid policyholder.';
  }
  if ($policy_type === '' || !in_array($policy_type, $policyTypes, true)) {
    $errors[] = 'Please select a valid policy type.';
  }
  if ($claim_date === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $claim_date)) {
    $errors[] = 'Valid claim date (YYYY-MM-DD) is required.';
  }
  if ($claim_amount === '' || !is_numeric($claim_amount) || $claim_amount <= 0) {
    $errors[] = 'Valid claim amount (> 0) is required.';
  }
  if ($status === '' || !in_array($status, $statuses, true)) {
    $errors[] = 'Please select a valid status.';
  }

  if (!$errors) {
    // Resolve or create a policy for (policyholder_id, policy_type)
    $policy_id = null;
    $stmt = $mysqli->prepare("SELECT policy_id FROM policies WHERE policyholder_id = ? AND policy_type = ? LIMIT 1");
    $stmt->bind_param('is', $policyholder_id, $policy_type);
    $stmt->execute();
    $r = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($r) {
      $policy_id = (int)$r['policy_id'];
    } else {
      // If policies must pre-exist, comment out the insert and add an error instead.
      $defaultPremium = 0.00;
      $stmt = $mysqli->prepare("INSERT INTO policies (policyholder_id, policy_type, premium) VALUES (?, ?, ?)");
      $stmt->bind_param('isd', $policyholder_id, $policy_type, $defaultPremium);
      $stmt->execute();
      $policy_id = $mysqli->insert_id;
      $stmt->close();
    }

    // Insert claim
    $stmt = $mysqli->prepare("INSERT INTO claims (policy_id, claim_date, claim_amount, status) VALUES (?, ?, ?, ?)");
    $stmt->bind_param('isds', $policy_id, $claim_date, $claim_amount,"Pending");
    $stmt->execute();
    $newId = $mysqli->insert_id;
    $stmt->close();

    // Redirect (PRG)
    header('Location: ' . $return);
    exit;
  }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <title>Add Claim</title>
  <style>
    body { font-family: Arial, sans-serif; background:#f7f7f7; }
    .container { width: 560px; margin:40px auto; background:#fff; padding:24px; box-shadow:0 0 10px #aaa; }
    h2 { text-align:center; margin:0 0 16px; }
    .field { margin-bottom:12px; }
    label { display:block; margin-bottom:6px; font-weight:600; }
    input[type="date"], input[type="number"], select {
      width:100%; padding:10px; border:1px solid #ccc; border-radius:4px; box-sizing:border-box;
    }
    .btn { display:inline-block; padding:10px 16px; background:#007BFF; color:#fff; border:none; border-radius:4px; cursor:pointer; }
    .btn:hover { background:#0056b3; }
    .msg { margin:10px 0; padding:10px; border-radius:4px; }
    .error { background:#ffe6e6; color:#a00; }
    .actions { display:flex; gap:12px; margin-top:12px; justify-content:space-between; }
  </style>
</head>
<body>
  <div class="container">
    <h2>Add Claim</h2>

    <?php if ($errors): ?>
      <div class="msg error">
        <?php foreach ($errors as $e): ?><div><?php echo htmlspecialchars($e); ?></div><?php endforeach; ?>
      </div>
    <?php endif; ?>

    <form method="post" action="">
      <div class="field">
        <label for="policyholder_id">Policyholder</label>
        <select id="policyholder_id" name="policyholder_id" required>
          <option value="" disabled <?php echo $policyholder_id === '' ? 'selected' : ''; ?>>Select policyholder</option>
          <?php foreach ($policyholders as $ph): ?>
            <option value="<?php echo htmlspecialchars((string)$ph['policyholder_id']); ?>"
              <?php echo ($policyholder_id == $ph['policyholder_id']) ? 'selected' : ''; ?>>
              <?php echo htmlspecialchars($ph['name']); ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="field">
        <label for="policy_type">Policy Type</label>
        <select id="policy_type" name="policy_type" required>
          <option value="" disabled <?php echo $policy_type === '' ? 'selected' : ''; ?>>Select policy type</option>
          <?php foreach ($policyTypes as $t): ?>
            <option value="<?php echo htmlspecialchars($t); ?>" <?php echo ($policy_type === $t) ? 'selected' : ''; ?>>
              <?php echo htmlspecialchars($t); ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="field">
        <label for="claim_date">Claim Date</label>
        <input id="claim_date" name="claim_date" type="date" required value="<?php echo htmlspecialchars($claim_date); ?>">
      </div>

      <div class="field">
        <label for="claim_amount">Claim Amount</label>
        <input id="claim_amount" name="claim_amount" type="number" step="0.01" min="0.01" required value="<?php echo htmlspecialchars($claim_amount); ?>" placeholder="0.00">
      </div>

      <div class="actions">
        <a class="btn" href="<?php echo htmlspecialchars($return); ?>">Back</a>
        <button class="btn" type="submit">Add Claim</button>
      </div>
    </form>
  </div>
</body>
</html>
