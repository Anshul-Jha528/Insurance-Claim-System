<?php
// Database connection details
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "Insurance_system";

// Connect to database
$conn = mysqli_connect($servername, $username, $password, $dbname);
if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}
?>

<?php
// After successful $conn
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$conn->set_charset('utf8mb4');

$errors = [];
$successMsg = '';
$name = $dob = $contact = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  // Trim inputs
  $name    = trim($_POST['name'] ?? '');
  $dob     = trim($_POST['dob'] ?? '');
  $contact = trim($_POST['contact'] ?? '');

  // Basic validation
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
    // Prepared INSERT
    $stmt = $conn->prepare('INSERT INTO policyholders (name, dob, contact) VALUES (?, ?, ?)');
    $stmt->bind_param('sss', $name, $dob, $contact); // three strings
    $stmt->execute();

    $newId = $conn->insert_id; // last inserted id [web:103][web:100]
    $stmt->close();

    // Success feedback and clear fields
    $successMsg = 'Policyholder added with ID: ' . htmlspecialchars((string)$newId);
    $name = $dob = $contact = '';

    header('Location : view_table.php?table=Polcies');
    exit;
  }
}
?>


<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <title>Add Policyholder</title>
  <style>
    body { 
        font-family: Arial, sans-serif; 
        background: #f7f7f7 ;
    }
    .container { 
        width: 520px; 
        margin:40px auto; 
        background:#fff; padding:24px; 
        box-shadow:0 0 10px #aaa; 
    }
    h2 { 
        text-align:center; 
        margin:0 0 16px; 
    }
    .field { 
        margin-bottom:12px; 
    }
    label { 
        display:block; 
        margin-bottom:6px; 
    }
    input[type="text"], input[type="date"], input[type="email"] {
        width:100%; 
        padding:10px; 
        border:1px solid #ccc; 
        border-radius:4px; 
    }
    .btn { 
        display:inline-block; 
        padding:10px 16px; 
        background:#007BFF; 
        color:#fff; 
        border:none; 
        border-radius:4px; 
        cursor:pointer; 
    }
    .btn:hover { 
        background:#0056b3; 
    }
    .msg { 
        margin:10px 0; 
        padding:10px; 
        border-radius:4px; 
    }
    .error { 
        background:#ffe6e6; 
        color:#a00; 
    }
    .success { 
        background:#e6ffe6; 
        color:#0a0; 
    }
  </style>
</head>
<body>
  <div class="container">
    <h2>Add Policyholder</h2>

    <form method="post" action="">
      <div class="field">
        <label for="name">Full Name</label>
        <input id="name" name="name" type="text" required value="<?php echo isset($name)?htmlspecialchars($name):''; ?>">
      </div>

      <div class="field">
        <label for="dob">Date of Birth</label>
        <input id="dob" name="dob" type="date" required value="<?php echo isset($dob)?htmlspecialchars($dob):''; ?>">
      </div>

      <div class="field">
        <label for="contact">Contact (email or phone)</label>
        <input id="contact" name="contact" type="text" required value="<?php echo isset($contact)?htmlspecialchars($contact):''; ?>">
      </div>

      <button class="btn" type="submit">Add Policyholder</button>
      <button class="btn" onclick=history.back()>Back</button>
    </form>
  </div>
</body>
</html>

