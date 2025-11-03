<!DOCTYPE html>
<html>
<head>
    <title>Insurance Claim System</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f4f4f4;
        }
        .container {
            width: 800px;
            margin: 50px auto;
            background: white;
            padding: 30px;
            box-shadow: 0 0 10px #999;
            text-align: center;
        }
        button {
            margin: 10px;
            padding: 12px 25px;
            font-size: 18px;
            cursor: pointer;
            background-color: #007BFF;
            border: none;
            border-radius: 5px;
            color: white;
            transition: background-color 0.3s;
        }
        button:hover {
            background-color: #0056b3;
        }
    </style>

</head>
<body>
    <div class = "container">
    <marquee behavior="alternate"><h1>Welcome to the Insurance Claim System</h1></marquee>
    <h2>Please select a table</h2>
    <button onclick="window.location.href='view_table.php?table=Policyholders'">Policy Holders</button> <br>
    <button onclick="window.location.href='view_table.php?table=Policies'">Policies</button> <br>
    <button onclick="window.location.href='view_table.php?table=claims'">Claims</button> <br>
    <button onclick="window.location.href='view_table.php?table=agents'">Agents</button> <br>
    </div>
</body>
</html>