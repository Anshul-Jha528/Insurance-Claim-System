<?php
// update_policyholder.php
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$servername = "localhost";
$username   = "root";
$password   = "";
$dbname     = "Insurance_system";

$conn = new mysqli($servername, $username, $password, $dbname);
$conn->set_charset('utf8mb4');

// 1) Read and validate id
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
  die('Invalid ID');
}

// 2) POST handling (update or delete)
$errors = [];
$successMsg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (isset($_POST['delete'])) {
    // Check for dependent policies first
    $stmt = $conn->prepare('SELECT COUNT(*) AS cnt FROM policies WHERE policyholder_id = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $dep = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($dep && (int)$dep['cnt'] > 0) {
      $errors[] = 'Cannot delete: there are policies linked to this policyholder. Delete or reassign those policies first.';
    } else {
      $stmt = $conn->prepare('DELETE FROM policyholders WHERE policyholder_id = ?');
      $stmt->bind_param('i', $id);
      $stmt->execute();
      $stmt->close();

      header('Location: view_table.php?table=Policyholders');
      exit;
    }
  } else {
    // Update branch
    $name    = trim($_POST['name'] ?? '');
    $dob     = trim($_POST['dob'] ?? '');
    $contact = trim($_POST['contact'] ?? '');

    if ($name === '') {
      $errors[] = 'Name is required.';
    }
    if ($dob === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $dob)) {
      $errors[] = 'Valid DOB (YYYY-MM-DD) is required.';
    }
    if ($contact === '') {
      $errors[] = 'Contact is required.';
    }

    if (!$errors) {
      $stmt = $conn->prepare('UPDATE policyholders SET name = ?, dob = ?, contact = ? WHERE policyholder_id = ?');
      $stmt->bind_param('sssi', $name, $dob, $contact, $id);
      $stmt->execute();
      $stmt->close();

      header('Location: view_table.php?table=Policyholders');
      exit;
    }
  }
}

// 3) Fetch current row to prefill form
$stmt = $conn->prepare('SELECT name, dob, contact FROM policyholders WHERE policyholder_id = ?');
$stmt->bind_param('i', $id);
$stmt->execute();
$result = $stmt->get_result();
$row = $result->fetch_assoc();
$stmt->close();

if (!$row) {
  die('Policyholder not found');
}

// If there were validation errors after POST, keep user-entered values; else load from DB
if (!isset($name))    $name = $row['name'];
if (!isset($dob))     $dob = $row['dob'];
if (!isset($contact)) $contact = $row['contact'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <title>Edit Policyholder</title>
  <style>
    body { font-family: Arial, sans-serif; background:#f7f7f7; }
    .container { width: 520px; margin:40px auto; background:#fff; padding:24px; box-shadow:0 0 10px #aaa; }
    h2 { text-align:center; margin:0 0 16px; }
    .field { margin-bottom:12px; }
    label { display:block; margin-bottom:6px; }
    input[type="text"], input[type="date"] {
      width:100%; padding:10px; border:1px solid #ccc; border-radius:4px; box-sizing:border-box;
    }
    .btn { display:inline-block; padding:10px 16px; background:#007BFF; color:#fff; border:none; border-radius:4px; cursor:pointer; }
    .btn:hover { background:#0056b3; }
    .btn-danger { background:#f44336; }
    .btn-danger:hover { background:#d32f2f; }
    .msg { margin:10px 0; padding:10px; border-radius:4px; }
    .error { background:#ffe6e6; color:#a00; }
    .success { background:#e6ffe6; color:#0a0; }
    .actions { display:flex; gap:12px; justify-content:space-between; margin-top:12px; }
  </style>
</head>
<body>
  <div class="container">
    <h2>Update / Remove Policyholder</h2>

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
        <label for="name">Full Name</label>
        <input id="name" name="name" type="text" required value="<?php echo htmlspecialchars($name); ?>">

        <label for="dob">Date of Birth</label>
        <input id="dob" name="dob" type="date" required value="<?php echo htmlspecialchars($dob); ?>">

        <label for="contact">Contact (email or phone)</label>
        <input id="contact" name="contact" type="text" required value="<?php echo htmlspecialchars($contact); ?>">
      </div>
      <div class="actions">
        <button class="btn" type="submit" name="update" value="1">Update Policyholder</button>
        <button class="btn btn-danger" type="submit" name="delete" value="1" onclick="return confirm('Delete this policyholder?')">Remove Policyholder</button>
      </div>
      <br>
      <button class="btn" type="button" onclick="history.back()">Back</button>
    </form>
  </div>
</body>
</html>
<?php $conn->close(); ?>
