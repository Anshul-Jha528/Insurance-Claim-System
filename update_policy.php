<?php
// update_policy.php
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$servername = "localhost";
$username   = "root";
$password   = "";
$dbname     = "Insurance_system";
$conn = new mysqli($servername, $username, $password, $dbname);
$conn->set_charset('utf8mb4');

// Read id and optional return URL
$rawId = trim($_GET['id'] ?? '');
if ($rawId === '' || !ctype_digit($rawId)) {
  die('Invalid id');
}
$id = (int)$rawId;



$errors = [];
$successMsg = '';

// Load policyholders for dropdown
$phResult = $conn->query("SELECT policyholder_id, name FROM policyholders ORDER BY name");
$policyholders = $phResult->fetch_all(MYSQLI_ASSOC);

// Supported policy types
$policyTypes = ['Health','Auto','Life','Home','Travel'];

// Fetch current policy
$stmt = $conn->prepare("SELECT policyholder_id, policy_type, premium FROM policies WHERE policy_id = ?");
$stmt->bind_param('i', $id);
$stmt->execute();
$res = $stmt->get_result();
$current = $res->fetch_assoc();
$stmt->close();

if (!$current) {
  die('Policy not found');
}

$policyholder_id = (string)$current['policyholder_id'];
$policy_type     = (string)$current['policy_type'];
$premium         = (string)$current['premium'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (isset($_POST['delete'])) {
    // Prevent delete if claims exist
    $stmt = $conn->prepare("SELECT COUNT(*) AS cnt FROM claims WHERE policy_id = ?");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $countRow = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($countRow && (int)$countRow['cnt'] > 0) {
      $errors[] = 'Cannot delete: there are existing claims associated with this policy.';
    } else {
      $stmt = $conn->prepare("DELETE FROM policies WHERE policy_id = ?");
      $stmt->bind_param('i', $id);
      $stmt->execute();
      $stmt->close();

      header('Location: view_table.php?table=Policies');
      exit;
    }
  } else {
    // Update flow
    $policyholder_id = trim($_POST['policyholder_id'] ?? '');
    $policy_type     = trim($_POST['policy_type'] ?? '');
    $premium         = trim($_POST['premium'] ?? '');

    if ($policyholder_id === '' || !ctype_digit($policyholder_id)) {
      $errors[] = 'Please select a valid policyholder.';
    }
    if ($policy_type === '' || !in_array($policy_type, $policyTypes, true)) {
      $errors[] = 'Please select a valid policy type.';
    }
    if ($premium === '' || !is_numeric($premium) || $premium < 0) {
      $errors[] = 'Premium must be a non-negative number.';
    }

    if (!$errors) {
      $stmt = $conn->prepare("UPDATE policies SET policyholder_id = ?, policy_type = ?, premium = ? WHERE policy_id = ?");
      $stmt->bind_param('isdi', $policyholder_id, $policy_type, $premium, $id);
      $stmt->execute();
      $stmt->close();

      // Option 1: redirect back to list (recommended PRG)
      header('Location: view_table.php?table=Policies');
      exit;

      // Option 2: show success (if you prefer to stay on page)
      // $successMsg = 'Policy updated successfully.';
    }
  }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <title>Update / Delete Policy</title>
  <style>
    body { font-family: Arial, sans-serif; background:#f7f7f7; }
    .container { width: 560px; margin:40px auto; background:#fff; padding:24px; box-shadow:0 0 10px #aaa; }
    h2 { text-align:center; margin:0 0 16px; }
    .field { margin-bottom:12px; }
    label { display:block; margin-bottom:6px; font-weight:600; }
    input[type="number"], select {
      width:100%; padding:10px; border:1px solid #ccc; border-radius:4px; box-sizing:border-box;
    }
    .btn { display:inline-block; padding:10px 16px; background:#007BFF; color:#fff; border:none; border-radius:4px; cursor:pointer; }
    .btn:hover { background:#0056b3; }
    .btn-danger { background:#f44336; }
    .btn-danger:hover { background:#d32f2f; }
    .msg { margin:10px 0; padding:10px; border-radius:4px; }
    .error { background:#ffe6e6; color:#a00; }
    .success { background:#e6ffe6; color:#0a0; }
    .actions { display:flex; gap:12px; margin-top:12px; justify-content:space-between; }
  </style>
</head>
<body>
  <div class="container">
    <h2>Update / Delete Policy</h2>

    <?php if ($errors): ?>
      <div class="msg error">
        <?php foreach ($errors as $e): ?>
          <div><?php echo htmlspecialchars($e); ?></div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <?php if ($successMsg): ?>
      <div class="msg success"><?php echo htmlspecialchars($successMsg); ?></div>
    <?php endif; ?>

    <form method="post">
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
          <?php foreach (['Health','Auto','Life','Home','Travel'] as $t): ?>
            <option value="<?php echo htmlspecialchars($t); ?>" <?php echo ($policy_type === $t) ? 'selected' : ''; ?>>
              <?php echo htmlspecialchars($t); ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="field">
        <label for="premium">Premium (₹)</label>
        <input id="premium" name="premium" type="number" step="0.01" min="0" required value="<?php echo htmlspecialchars((string)$premium); ?>">
      </div>

      <div class="actions">
        <button class="btn" type="submit" name="update" value="1">Update Policy</button>
        <button class="btn btn-danger" type="submit" name="delete" value="1" onclick="return confirm('Delete this policy? It must have no associated claims.')">Delete Policy</button>
      </div>

      <div class="actions" style="justify-content:flex-end;">
        <a class="btn" href="view_table.php?table=Policy">Back</a>
      </div>
    </form>
  </div>
</body>
</html>
<?php $conn->close(); ?>
