<?php
// Database connection details
$servername = "localhost";
$username   = "root";
$password   = "";
$dbname     = "Insurance_system";

// 1) Bootstrap DB and schema
$cx = @new mysqli($servername, $username, $password);
if (!$cx->connect_errno) {
  // Create DB if missing
  $cx->query("CREATE DATABASE IF NOT EXISTS `Insurance_system` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"); // ensure DB exists [web:33]
  $cx->select_db($dbname); 

  // Run schema statements one by one
  $stmts = [
    // Policyholders
    "CREATE TABLE IF NOT EXISTS policyholders (
      policyholder_id INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
      name VARCHAR(150) NOT NULL,
      dob DATE NOT NULL,
      contact VARCHAR(100) NOT NULL
    ) ENGINE=InnoDB",

    // Policies
    "CREATE TABLE IF NOT EXISTS policies (
      policy_id INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
      policyholder_id INT UNSIGNED NOT NULL,
      policy_type VARCHAR(100) NOT NULL,
      premium DECIMAL(12,2) NOT NULL,
      CONSTRAINT fk_policies_policyholder
        FOREIGN KEY (policyholder_id) REFERENCES policyholders(policyholder_id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
    ) ENGINE=InnoDB",

    // Claims
    "CREATE TABLE IF NOT EXISTS claims (
      claim_id INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
      policy_id INT UNSIGNED NOT NULL,
      claim_date DATE NOT NULL,
      claim_amount DECIMAL(12,2) NOT NULL,
      status VARCHAR(50) NOT NULL,
      CONSTRAINT fk_claims_policy
        FOREIGN KEY (policy_id) REFERENCES policies(policy_id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
    ) ENGINE=InnoDB",

    // Agents
    "CREATE TABLE IF NOT EXISTS agents (
      agent_id INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
      agent_name VARCHAR(150) NOT NULL,
      phone VARCHAR(30) NOT NULL
    ) ENGINE=InnoDB"
  ];

  foreach ($stmts as $sql) {
    if (!$cx->query($sql)) {
      die("Schema error: " . $cx->error);
    }
  }
  $cx->close();
}

// 2) App connection
$conn = mysqli_connect($servername, $username, $password, $dbname);
if (!$conn) { die("Connection failed: " . mysqli_connect_error()); }

// 3) Validate and get table name from URL parameter (make names consistent with created tables)
$allowed_tables = array('policyholders', 'policies', 'claims', 'agents');
if (!isset($_GET['table']) || !in_array($_GET['table'], $allowed_tables)) {
    die("Invalid table selected.");
}
$table = $_GET['table'];

// 4) Route files and PK per table
$pk = ''; $update = ''; $add = '';
if ($table == 'policyholders') { $update = "update_policyholder.php"; $add = "add_policyholder.php"; $pk = 'policyholder_id'; }
if ($table == 'policies')       { $update = "update_policy.php";       $add = "add_policy.php";       $pk = 'policy_id'; }
if ($table == 'claims')         { $update = "update_claim.php";        $add = "add_claim.php";        $pk = 'claim_id'; }
if ($table == 'agents')         { $update = "update_agent.php";        $add = "add_agent.php";        $pk = 'agent_id'; }

// 5) Fetch data
$sql = "SELECT * FROM `$table`";
$result = mysqli_query($conn, $sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<title>View Table - <?php echo htmlspecialchars($table); ?></title>
<style>
/* ... your CSS unchanged ... */
</style>
</head>
<body>
<div class="container">
    <h2>Data from Table: <?php echo htmlspecialchars($table); ?></h2>
    <?php if ($result && mysqli_num_rows($result) > 0): ?>
    <table>
        <thead>
            <tr>
                <?php
                $fields = mysqli_fetch_fields($result);
                foreach ($fields as $field) {
                    echo "<th>" . htmlspecialchars($field->name) . "</th>";
                }
                echo "<th>Actions</th>";
                ?>
            </tr>
        </thead>
        <tbody>
            <?php
            while ($row = mysqli_fetch_assoc($result)) {
                $id = $row[$pk] ?? '';
                echo "<tr>";
                foreach ($row as $cell) {
                    echo "<td>" . htmlspecialchars($cell) . "</td>";
                }
                echo "<td><a href='".htmlspecialchars($update)."?id=".urlencode($id)."'>Edit/Delete</a></td>";
                echo "</tr>";
            }
            ?>
        </tbody>
    </table>
    <?php else: ?>
    <p>No data found in the <?php echo htmlspecialchars($table); ?> table.</p>
    <?php endif; ?>

    <a href="index.php" class="back-btn">Back to Home</a>
    <a href="<?php echo htmlspecialchars($add); ?>" class="add-btn">Add</a>
</div>
</body>
</html>
<?php mysqli_close($conn); ?>
