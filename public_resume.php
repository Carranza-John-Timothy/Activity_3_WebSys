<?php
// public_resume.php
include("db.php");

// Get the username from URL
$username = isset($_GET['username']) ? trim($_GET['username']) : '';

if ($username === '') {
    die("Invalid username.");
}

// Fetch resume by username
$result = pg_query_params($conn, "SELECT * FROM resumes WHERE username = $1", array($username));
$row = pg_fetch_assoc($result);

if (!$row) {
    die("Resume not found.");
}

// Helper: parse Postgres text[] literal to PHP array
function pg_textarray_to_php($text) {
    $text = trim($text);
    if ($text === '' || $text === null || $text === '{}' ) return [];
    $text = trim($text, '{}');
    if ($text === '') return [];
    $elements = [];
    $regex = '/"((?:\\\\.|[^"\\\\])*)"|([^,]+)/';
    preg_match_all($regex, $text, $matches, PREG_SET_ORDER);
    foreach ($matches as $m) {
        if (isset($m[1]) && $m[1] !== '') {
            $val = stripcslashes($m[1]);
        } else {
            $val = $m[2];
        }
        $elements[] = $val;
    }
    return $elements;
}

// Load values
$fullname = $row['fullname'] ?? "Your Name";
$title = $row['title'] ?? "Your Title";
$address = $row['address'] ?? "Your Address";
$email = $row['email'] ?? "Your Email";
$number = $row['number'] ?? "Your Number";
$github = $row['github'] ?? "#";
$skills = isset($row['skills']) ? explode(',', $row['skills']) : [];
$objective = $row['objective'] ?? "No objective added yet.";

// Education JSON
$education = [];
if (!empty($row['education'])) {
    $decoded = json_decode($row['education'], true);
    if (is_array($decoded)) $education = $decoded;
}

// Achievements text[]
$achievements = [];
if (isset($row['achievements']) && $row['achievements'] !== null) {
    $achievements = pg_textarray_to_php($row['achievements']);
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Public Resume - <?= htmlspecialchars($fullname) ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Open+Sans:wght@400;600&family=Poppins:wght@500;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Open Sans', sans-serif; background-color: #f4f6f8; margin: 40px; color: #333; }
        .container { max-width: 1000px; margin: auto; background: #fff; padding: 30px; border-radius: 8px; box-shadow: 0px 4px 12px rgba(0,0,0,0.08); }
        .header { text-align: center; margin-bottom: 20px; padding-bottom: 20px; border-bottom: 2px solid #eee; }
        .header h2 { font-family: 'Poppins', sans-serif; font-size: 30px; margin: 0; color: #2c3e50; font-weight: 700; }
        .header h3 { font-family: 'Poppins', sans-serif; font-size: 18px; color: #555; margin: 5px 0 0 0; font-weight: 500; }
        .section { display: flex; flex-wrap: wrap; gap: 30px; }
        .left, .right { flex: 1; min-width: 300px; }
        h4 { font-family: 'Poppins', sans-serif; margin-top: 20px; padding-bottom: 5px; font-size: 18px; color: #2c3e50; border-bottom: 2px solid #eee; font-weight: 600; }
        p, li { margin: 8px 0 15px 0; line-height: 1.6; font-size: 15px; }
        ul { padding-left: 20px; margin: 10px 0; font-size: 15px; }
        a { color: #3498db; text-decoration: none; }
        a:hover { text-decoration: underline; }
        .skills-container { display: flex; flex-wrap: wrap; gap: 10px; margin-top: 10px; }
        .skill { background: #f0f2f5; border: 1px solid #ddd; border-radius: 20px; padding: 6px 14px; font-size: 14px; color: #333; }
        #printBtn { position: absolute; right: 20px; top: 20px; padding: 8px 14px; font-size: 14px; border: none; background-color: #3498db; color: white; border-radius: 6px; cursor: pointer; font-family: 'Poppins', sans-serif; }
        #printBtn:hover { background-color: #2980b9; }
        @media print { #printBtn { display: none; } body { background: #fff; margin: 0; } .container { box-shadow: none; border-radius: 0; } }
    </style>
    <script>function printResume(){window.print();}</script>
</head>
<body>
    <div class="container">
        <div class="header">
            <h2><?= htmlspecialchars($fullname); ?></h2>
            <h3><?= htmlspecialchars($title); ?></h3>
            <button id="printBtn" onclick="printResume()">Print Resume</button>
        </div>

        <div class="section">
            <div class="left">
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
                    <?php if (!empty($skills)) {
                        foreach ($skills as $skill) {
                            echo "<div class='skill'>" . htmlspecialchars(trim($skill)) . "</div>";
                        }
                    } else { echo "<p>No skills listed yet.</p>"; } ?>
                </div>

                <h4>Objective</h4>
                <p><?= nl2br(htmlspecialchars($objective)); ?></p>
            </div>

            <div class="right">
                <h4>Education</h4>
                <?php if (!empty($education)): ?>
                    <ul>
                        <?php foreach ($education as $eduItem): ?>
                            <li>
                                <b><?= htmlspecialchars($eduItem['level'] ?? ''); ?></b>
                                <?php if (!empty($eduItem['program'])) echo " - " . htmlspecialchars($eduItem['program']); ?>
                                : <?= htmlspecialchars($eduItem['school'] ?? ''); ?>
                                (<?= htmlspecialchars($eduItem['year_range'] ?? ''); ?>)
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php else: ?>
                    <p>No education listed yet.</p>
                <?php endif; ?>

                <h4>Achievements</h4>
                <?php if (!empty($achievements)): ?>
                    <ul>
                        <?php foreach ($achievements as $ach): ?>
                            <li><?= htmlspecialchars($ach); ?></li>
                        <?php endforeach; ?>
                    </ul>
                <?php else: ?>
                    <p>No achievements listed yet.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>
