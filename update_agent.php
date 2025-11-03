<?php
// update_agent.php
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$mysqli = new mysqli('localhost', 'root', '', 'Insurance_system');
$mysqli->set_charset('utf8mb4');

// Validate id
$raw = trim($_GET['id'] ?? '');
if ($raw === '' || !ctype_digit($raw)) { die('Invalid id'); }
$agent_id = (int)$raw;

// Optional return
$return = $_GET['return'] ?? 'view_table.php?table=agents';

$errors = [];

// Load current agent
$stmt = $mysqli->prepare('SELECT agent_name, phone FROM agents WHERE agent_id = ?');
$stmt->bind_param('i', $agent_id);
$stmt->execute();
$current = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$current) { die('Agent not found'); }

$agent_name = (string)$current['agent_name'];
$phone      = (string)$current['phone'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (isset($_POST['delete'])) {
    // If later Agents is referenced elsewhere via FK, add a pre-delete check here similar to Policies→Claims.
    $stmt = $mysqli->prepare('DELETE FROM agents WHERE agent_id = ?');
    $stmt->bind_param('i', $agent_id);
    $stmt->execute();
    $stmt->close();

    header('Location: ' . $return);
    exit;
  } else {
    $agent_name = trim($_POST['agent_name'] ?? '');
    $phone      = trim($_POST['phone'] ?? '');

    if ($agent_name === '') { $errors[] = 'Agent name is required.'; }
    if ($phone === '')      { $errors[] = 'Phone is required.'; }
    // Optional phone format check:
    // if (!preg_match('/^[\+\d][\d\s\-]{6,}$/', $phone)) { $errors[] = 'Phone format looks invalid.'; }

    if (!$errors) {
      $stmt = $mysqli->prepare('UPDATE agents SET agent_name = ?, phone = ? WHERE agent_id = ?');
      $stmt->bind_param('ssi', $agent_name, $phone, $agent_id);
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
  <title>Update / Delete Agent</title>
  <style>
    body { font-family: Arial, sans-serif; background:#f7f7f7; }
    .container { width: 520px; margin:40px auto; background:#fff; padding:24px; box-shadow:0 0 10px #aaa; }
    h2 { text-align:center; margin:0 0 16px; }
    .field { margin-bottom:12px; }
    label { display:block; margin-bottom:6px; font-weight:600; }
    input[type="text"] { width:100%; padding:10px; border:1px solid #ccc; border-radius:4px; box-sizing:border-box; }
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
    <h2>Update / Delete Agent</h2>

    <?php if ($errors): ?>
      <div class="msg error">
        <?php foreach ($errors as $e): ?><div><?php echo htmlspecialchars($e); ?></div><?php endforeach; ?>
      </div>
    <?php endif; ?>

    <form method="post">
      <div class="field">
        <label for="agent_name">Agent Name</label>
        <input id="agent_name" name="agent_name" type="text" required value="<?php echo htmlspecialchars($agent_name); ?>">
      </div>

      <div class="field">
        <label for="phone">Phone</label>
        <input id="phone" name="phone" type="text" required value="<?php echo htmlspecialchars($phone); ?>">
      </div>

      <div class="actions">
        <a class="btn" href="<?php echo htmlspecialchars($return); ?>">Back</a>
        <div>
          <button class="btn" type="submit" name="update" value="1">Update Agent</button>
          <button class="btn btn-danger" type="submit" name="delete" value="1" onclick="return confirm('Delete this agent?')">Delete Agent</button>
        </div>
      </div>
    </form>
  </div>
</body>
</html>
