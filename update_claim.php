<?php
// update_claim.php
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$mysqli = new mysqli('localhost', 'root', '', 'Insurance_system');
$mysqli->set_charset('utf8mb4');

// Validate id
$raw = trim($_GET['id'] ?? '');
if ($raw === '' || !ctype_digit($raw)) { die('Invalid id'); }
$claim_id = (int)$raw;

// Optional return
$return = 'view_table.php?table=claims';

$errors = [];
$successMsg = '';

// Load policyholders, types, statuses
$phRes = $mysqli->query("SELECT policyholder_id, name FROM policyholders ORDER BY name");
$policyholders = $phRes->fetch_all(MYSQLI_ASSOC);
$policyTypes = ['Health','Auto','Life','Home','Travel'];
$statuses    = ['Pending','Approved','Rejected'];

// Fetch current claim with its policyholder and policy_type
$sql = "
  SELECT c.policy_id, c.claim_date, c.claim_amount, c.status,
         p.policyholder_id, p.policy_type
  FROM claims c
  JOIN policies p ON c.policy_id = p.policy_id
  WHERE c.claim_id = ?
  LIMIT 1
";
$stmt = $mysqli->prepare($sql);
$stmt->bind_param('i', $claim_id);
$stmt->execute();
$current = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$current) { die('Claim not found'); }

$policyholder_id = (string)$current['policyholder_id'];
$policy_type     = (string)$current['policy_type'];
$claim_date      = (string)$current['claim_date'];
$claim_amount    = (string)$current['claim_amount'];
$status          = (string)$current['status'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (isset($_POST['delete'])) {
    // Delete claim
    $stmt = $mysqli->prepare("DELETE FROM claims WHERE claim_id = ?");
    $stmt->bind_param('i', $claim_id);
    $stmt->execute();
    $stmt->close();

    header('Location: ' . $return);
    exit;
  } else {
    // Update claim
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
      // Resolve or create policy for (policyholder_id, policy_type)
      $policy_id = null;
      $stmt = $mysqli->prepare("SELECT policy_id FROM policies WHERE policyholder_id = ? AND policy_type = ? LIMIT 1");
      $stmt->bind_param('is', $policyholder_id, $policy_type);
      $stmt->execute();
      $r = $stmt->get_result()->fetch_assoc();
      $stmt->close();

      if ($r) {
        $policy_id = (int)$r['policy_id'];
      } else {
        // If policy must pre-exist, error instead of create
        $defaultPremium = 0.00;
        $stmt = $mysqli->prepare("INSERT INTO policies (policyholder_id, policy_type, premium) VALUES (?, ?, ?)");
        $stmt->bind_param('isd', $policyholder_id, $policy_type, $defaultPremium);
        $stmt->execute();
        $policy_id = $mysqli->insert_id;
        $stmt->close();
      }

      // Update claim
      $stmt = $mysqli->prepare("UPDATE claims SET policy_id = ?, claim_date = ?, claim_amount = ?, status = ? WHERE claim_id = ?");
      $stmt->bind_param('isdsi', $policy_id, $claim_date, $claim_amount, $status, $claim_id);
      $stmt->execute();
      $stmt->close();

      header('Location: ' . $return);
      exit;
    }
  }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <title>Update / Delete Claim</title>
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
    .btn-danger { background:#f44336; }
    .btn-danger:hover { background:#d32f2f; }
    .msg { margin:10px 0; padding:10px; border-radius:4px; }
    .error { background:#ffe6e6; color:#a00; }
    .actions { display:flex; gap:12px; margin-top:12px; justify-content:space-between; }
  </style>
</head>
<body>
  <div class="container">
    <h2>Update / Delete Claim</h2>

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
              <?php echo ((string)$ph['policyholder_id'] === (string)$policyholder_id) ? 'selected' : ''; ?>>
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

      <div class="field">
        <label for="status">Status</label>
        <select id="status" name="status" required>
          <?php foreach ($statuses as $s): ?>
            <option value="<?php echo htmlspecialchars($s); ?>" <?php echo ($status === $s) ? 'selected' : ''; ?>>
              <?php echo htmlspecialchars($s); ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="actions">
        <a class="btn" href="<?php echo htmlspecialchars($return); ?>">Back</a>
        <div>
          <button class="btn" type="submit" name="update" value="1">Update Claim</button>
          <button class="btn btn-danger" type="submit" name="delete" value="1" onclick="return confirm('Delete this claim?')">Delete Claim</button>
        </div>
      </div>
    </form>
  </div>
</body>
</html>
