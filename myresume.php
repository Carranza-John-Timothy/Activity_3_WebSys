<?php
session_start();
if (!isset($_SESSION["username"])) {
    header("Location: login.php");
    exit();
}

$conn = pg_connect("host=localhost dbname=resume_portfolio user=postgres password=1234");
if (!$conn) {
    die("Connection failed: " . pg_last_error());
}

$username = $_SESSION["username"];
$result = pg_query_params($conn, "SELECT * FROM resumes WHERE username=$1", array($username));
$row = pg_fetch_assoc($result);

// Decode education JSON
$education = [];
if (!empty($row['education'])) {
    $decoded = json_decode($row['education'], true);
    if (is_array($decoded)) $education = $decoded;
}

// Parse achievements text[]
$achievements = [];
if (!empty($row['achievements'])) {
    $text = trim($row['achievements'], '{}');
    if ($text !== '') {
        $elements = preg_split('/,(?=(?:[^"]*"[^"]*")*[^"]*$)/', $text);
        foreach ($elements as $el) {
            $el = trim($el, '"');
            if ($el !== '') $achievements[] = $el;
        }
    }
}

// Other fields
$fullname = $row['fullname'] ?? "Your Name";
$title = $row['title'] ?? "Your Title";
$address = $row['address'] ?? "Your Address";
$email = $row['email'] ?? "Your Email";
$number = $row['number'] ?? "Your Number";
$github = $row['github'] ?? "#";
$skills = isset($row['skills']) ? explode(',', $row['skills']) : [];
$objective = $row['objective'] ?? "No objective added yet.";
?>
<!DOCTYPE html>
<html>
<head>
    <title>My Resume</title>
    <link href="https://fonts.googleapis.com/css2?family=Open+Sans:wght@400;600&family=Poppins:wght@500;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Open Sans', sans-serif; background-color: #f4f6f8; margin: 40px; color: #333; }
        .container { max-width: 1000px; margin: auto; background: #fff; padding: 30px; border-radius: 8px; box-shadow: 0px 4px 12px rgba(0,0,0,0.08); display: grid; grid-template-columns: 1fr 2fr; gap: 30px; }
        .header { grid-column: span 2; text-align: center; margin-bottom: 20px; padding-bottom: 20px; border-bottom: 2px solid #eee; position: relative; }
        .header h2 { font-family: 'Poppins', sans-serif; font-size: 30px; margin: 0; color: #2c3e50; font-weight: 700; }
        .header h3 { font-family: 'Poppins', sans-serif; font-size: 18px; color: #555; margin: 5px 0 0 0; font-weight: 500; }
        .header-buttons { position: absolute; right: 20px; top: 20px; display: flex; gap: 10px; }
        .header-buttons button { padding: 6px 12px; font-size: 13px; border: none; border-radius: 6px; cursor: pointer; background-color: #3498db; color: white; font-family: 'Poppins', sans-serif; }
        .header-buttons button:hover { background-color: #2980b9; }
        h4 { font-family: 'Poppins', sans-serif; margin-top: 20px; padding-bottom: 5px; font-size: 18px; color: #2c3e50; border-bottom: 2px solid #eee; font-weight: 600; }
        p { margin: 8px 0 15px 0; line-height: 1.6; font-size: 15px; }
        ul { padding-left: 20px; margin: 10px 0; font-size: 15px; }
        a { color: #3498db; text-decoration: none; }
        a:hover { text-decoration: underline; }
        .skills-container { display: flex; flex-wrap: wrap; gap: 10px; margin-top: 10px; }
        .skill { background: #f0f2f5; border: 1px solid #ddd; border-radius: 20px; padding: 6px 14px; font-size: 14px; color: #333; }
        @media print { .header-buttons { display: none; } body { background: #fff; margin: 0; } .container { box-shadow: none; border-radius: 0; } }
    </style>
    <script>
        function printResume() { window.print(); }
        document.addEventListener("DOMContentLoaded", function() {
            const shareBtn = document.getElementById("shareBtn");
            shareBtn.addEventListener("click", function() {
                const username = "<?= htmlspecialchars($_SESSION['username']); ?>";
                const url = window.location.origin + "/public_resume.php?username=" + encodeURIComponent(username);
                navigator.clipboard.writeText(url).then(() => {
                    alert("Public resume link copied to clipboard!");
                }).catch(() => { prompt("Copy this link:", url); });
            });
        });
    </script>
</head>
<body>
    <div class="container">
        <div class="header">
            <h2><?= htmlspecialchars($fullname); ?></h2>
            <h3><?= htmlspecialchars($title); ?></h3>
            <div class="header-buttons">
                <button id="printBtn">Print</button>
                <button id="shareBtn" title="Copy public resume link">Share</button>
            </div>
            <p>
                Welcome, <?= htmlspecialchars($_SESSION["username"]); ?>! 
                <a href="logout.php">Logout</a> | 
                <a href="edit_resume.php">Edit Resume</a>
            </p>
        </div>

        <div>
            <h4>Personal Information</h4>
            <p>Address: <?= htmlspecialchars($address); ?></p>

            <h4>Contacts</h4>
            <p>
                Email: <?= htmlspecialchars($email); ?><br>
                Number: <?= htmlspecialchars($number); ?><br>
                GitHub: <a href="<?= htmlspecialchars($github); ?>" target="_blank"><?= htmlspecialchars($github); ?></a>
            </p>

            <h4>Skills & Tech</h4>
            <div class="skills-container">
                <?php 
                if (!empty($skills)) {
                    foreach ($skills as $skill) echo "<div class='skill'>" . htmlspecialchars(trim($skill)) . "</div>";
                } else echo "<p>No skills listed yet.</p>";
                ?>
            </div>
        </div>

        <div>
            <h4>Objective</h4>
            <p><?= nl2br(htmlspecialchars($objective)); ?></p>

            <h4>Education</h4>
            <?php if (!empty($education)): ?>
                <ul>
                    <?php foreach ($education as $eduItem): ?>
                        <li>
                            <b><?= htmlspecialchars($eduItem['level'] ?? '') ?></b>
                            <?php if(!empty($eduItem['program'])) echo " - ".htmlspecialchars($eduItem['program']); ?><br>
                            <?= htmlspecialchars($eduItem['school'] ?? '') ?> 
                            <?php if(!empty($eduItem['year_range'])) echo " (".htmlspecialchars($eduItem['year_range']).")"; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <p>No education entries yet.</p>
            <?php endif; ?>

            <h4>Achievements</h4>
            <?php if (!empty($achievements)): ?>
                <ul>
                    <?php foreach ($achievements as $ach): ?>
                        <li><?= htmlspecialchars(trim($ach)) ?></li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <p>No achievements listed yet.</p>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
