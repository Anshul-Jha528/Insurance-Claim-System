<?php
// add_policy.php
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$servername = "localhost";
$username   = "root";
$password   = "";
$dbname     = "Insurance_system";
$conn = new mysqli($servername, $username, $password, $dbname);
$conn->set_charset('utf8mb4');

$errors = [];
$successMsg = '';

// 1) Load policyholders for dropdown
$phResult = $conn->query("SELECT policyholder_id, name FROM policyholders ORDER BY name");
$policyholders = $phResult->fetch_all(MYSQLI_ASSOC);

// 2) Supported policy types
$policyTypes = ['Health','Auto','Life','Home','Travel'];

// 3) Defaults
$policyholder_id = '';
$policy_type     = '';
$premium         = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  // Read inputs
  $policyholder_id = trim($_POST['policyholder_id'] ?? '');
  $policy_type     = trim($_POST['policy_type'] ?? '');
  $premium         = trim($_POST['premium'] ?? '');

  // Validation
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
      $stmt = $conn->prepare("INSERT INTO policies (policyholder_id, policy_type, premium) VALUES (?, ?, ?)");
      // policyholder_id int, policy_type string, premium decimal
      $stmt->bind_param('isd', $policyholder_id, $policy_type, $premium);
      $stmt->execute();
      $newId = $conn->insert_id;
      $stmt->close();

      // Success message or redirect
      $successMsg = 'Policy added with ID: ' . htmlspecialchars((string)$newId);

      // To auto go back to list instead of showing message, uncomment:
      // header('Location: view.php?table=Policies');
      // exit;

      // Reset fields
      $policyholder_id = '';
      $policy_type     = '';
      $premium         = '';
    
  }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <title>Add Policy</title>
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
    .msg { margin:10px 0; padding:10px; border-radius:4px; }
    .error { background:#ffe6e6; color:#a00; }
    .success { background:#e6ffe6; color:#0a0; }
    .actions { display:flex; gap:12px; margin-top:12px; }
  </style>
</head>
<body>
  <div class="container">
    <h2>Add Policy</h2>

    <?php if ($errors): ?>
      <div class="msg error">
        <?php foreach ($errors as $e): ?>
          <div><?php echo htmlspecialchars($e); ?></div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <?php if ($successMsg): ?>
      <div class="msg success"><?php echo $successMsg; ?></div>
    <?php endif; ?>

    <form method="post">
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
        <label for="premium">Premium (₹)</label>
        <input id="premium" name="premium" type="number" step="0.01" min="0" required
               value="<?php echo htmlspecialchars($premium); ?>" placeholder="0.00">
      </div>

      <div class="actions">
        <button class="btn" type="submit">Add Policy</button>
        <button class="btn" type="button" onclick="history.back()">Back</button>
      </div>
    </form>
  </div>
</body>
</html>
<?php $conn->close(); ?>
