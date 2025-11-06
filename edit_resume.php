<?php
session_start();
include("db.php");

if (!isset($_SESSION["username"])) {
    header("Location: login.php");
    exit();
}

$username = $_SESSION["username"];
$result = pg_query_params($conn, "SELECT * FROM resumes WHERE username = $1", array($username));
$row = pg_fetch_assoc($result);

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

// Helper: convert PHP array to Postgres text[] literal
function php_array_to_pg_textarray($arr) {
    if (!is_array($arr) || count($arr) === 0) return '{}';
    $escaped = array_map(function($v) {
        $v = (string)$v;
        $v = str_replace(['\\','"'], ['\\\\','\\"'], $v);
        return '"' . $v . '"';
    }, $arr);
    return '{' . implode(',', $escaped) . '}';
}

// Default values
$fullname = $row['fullname'] ?? "";
$title = $row['title'] ?? "";
$address = $row['address'] ?? "";
$email = $row['email'] ?? "";
$number = $row['number'] ?? "";
$github = $row['github'] ?? "";
$skills = $row['skills'] ?? "";
$objective = $row['objective'] ?? "";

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

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $fullname = $_POST["fullname"] ?? "";
    $title = $_POST["title"] ?? "";
    $address = $_POST["address"] ?? "";
    $email = $_POST["email"] ?? "";
    $number = $_POST["number"] ?? "";
    $github = $_POST["github"] ?? "";
    $skills = $_POST["skills"] ?? "";
    $objective = $_POST["objective"] ?? "";

    // Build education array
    $edu = [];
    if (!empty($_POST["edu_level"])) {
        foreach ($_POST["edu_level"] as $i => $level) {
            if (!empty($level)) {
                $edu[] = [
                    "level" => $_POST["edu_level"][$i] ?? "",
                    "school" => $_POST["edu_school"][$i] ?? "",
                    "year_range" => $_POST["edu_year"][$i] ?? "",
                    "program" => $_POST["edu_program"][$i] ?? ""
                ];
            }
        }
    }

    // Achievements
    $ach = array_values(array_filter($_POST["achievements"] ?? [], function($v){ return trim($v) !== ""; }));

    $education_json = json_encode($edu, JSON_UNESCAPED_UNICODE);
    $ach_pg = php_array_to_pg_textarray($ach);

    $query = "UPDATE resumes 
          SET fullname=$1, title=$2, address=$3, email=$4, number=$5, github=$6, skills=$7, 
              objective=$8, education=$9::jsonb, achievements=$10::text[] 
          WHERE username=$11";

    $result = pg_query_params($conn, $query, array(
        $fullname, $title, $address, $email, $number,
        $github, $skills, $objective, $education_json, $ach_pg, $username
    ));

    if ($result) {
        header("Location: myresume.php");
        exit();
    } else {
        echo "<p style='color:red;'>Error saving data: " . pg_last_error($conn) . "</p>";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Edit Resume</title>
    <style>
        body {
            font-family: 'Open Sans', sans-serif;
            background-color: #f4f6f8;
            padding: 40px;
            color: #333;
        }
        .container {
            max-width: 900px;
            margin: auto;
            background: #fff;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0px 6px 20px rgba(0,0,0,0.1);
        }
        h2 {
            text-align: center;
            font-size: 28px;
            margin-bottom: 30px;
            color: #2c3e50;
        }
        h3 {
            margin-top: 30px;
            font-size: 22px;
            color: #34495e;
            border-bottom: 2px solid #eee;
            padding-bottom: 5px;
        }
        label {
            font-weight: 600;
            display: block;
            margin-top: 15px;
        }
        input, select, textarea {
            width: 96%;
            padding: 10px 12px;
            margin-top: 5px;
            border: 1px solid #ccc;
            border-radius: 6px;
            box-sizing: border-box;
            font-size: 14px;
        }
        textarea {
            resize: vertical;
            min-height: 80px;
        }
        button {
            margin-top: 15px;
            padding: 10px 16px;
            background-color: #3498db;
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 600;
            transition: background-color 0.2s;
        }
        button:hover {
            background-color: #2980b9;
        }
        .remove-btn {
            background-color: #e74c3c;
            border: none;
            padding: 6px 10px;
            color: white;
            border-radius: 4px;
            cursor: pointer;
            float: right;
        }
        .remove-btn:hover {
            background-color: #c0392b;
        }
        .back-link {
            display: inline-block;
            margin-left: 10px;
            color: #3498db;
            text-decoration: none;
        }
        .back-link:hover {
            text-decoration: underline;
        }
        .education-item, .achievement-item {
            margin-bottom: 12px;
            padding: 15px;
            border: 1px solid #ddd;
            border-radius: 8px;
            background-color: #fafafa;
        }
        @media (max-width: 768px) {
            input, select, textarea {
                width: 100%;
            }
        }
    </style>
</head>

<body>
<div class="container">
    <h2>Edit Your Resume</h2>
    <form method="POST">
        <label>Full Name:</label>
        <input type="text" name="fullname" value="<?= htmlspecialchars($fullname) ?>">

        <label>Title:</label>
        <input type="text" name="title" value="<?= htmlspecialchars($title) ?>">

        <label>Address:</label>
        <input type="text" name="address" value="<?= htmlspecialchars($address) ?>">

        <label>Email:</label>
        <input type="email" name="email" value="<?= htmlspecialchars($email) ?>">

        <label>Number:</label>
        <input type="text" name="number" value="<?= htmlspecialchars($number) ?>">

        <label>GitHub:</label>
        <input type="text" name="github" value="<?= htmlspecialchars($github) ?>">

        <label>Skills (comma separated):</label>
        <input type="text" name="skills" value="<?= htmlspecialchars($skills) ?>">

        <label>Objective:</label>
        <textarea name="objective"><?= htmlspecialchars($objective) ?></textarea>

        <h3>Education</h3>
        <div id="education-container">
            <?php 
            if (!empty($education)) {
                foreach ($education as $eduItem) { ?>
                    <div class="education-item">
                        <label>Education Level:</label>
                        <select name="edu_level[]">
                            <option value="Elementary" <?= ($eduItem['level'] ?? '')=="Elementary"?"selected":"" ?>>Elementary</option>
                            <option value="Highschool" <?= ($eduItem['level'] ?? '')=="Highschool"?"selected":"" ?>>Highschool</option>
                            <option value="Senior Highschool" <?= ($eduItem['level'] ?? '')=="Senior Highschool"?"selected":"" ?>>Senior Highschool</option>
                            <option value="College" <?= ($eduItem['level'] ?? '')=="College"?"selected":"" ?>>College</option>
                        </select>
                        <label>School:</label>
                        <input type="text" name="edu_school[]" value="<?= htmlspecialchars($eduItem['school'] ?? '') ?>">
                        <label>Year Range:</label>
                        <input type="text" name="edu_year[]" value="<?= htmlspecialchars($eduItem['year_range'] ?? '') ?>">
                        <label>Program (if applicable):</label>
                        <input type="text" name="edu_program[]" value="<?= htmlspecialchars($eduItem['program'] ?? '') ?>">
                        <button type="button" class="remove-btn" onclick="this.parentElement.remove()">Remove</button>
                    </div>
                <?php }
            }
            ?>
        </div>
        <button type="button" onclick="addEducation()">Add Education</button>

        <h3>Achievements</h3>
        <div id="achievements-container">
            <?php 
            if (!empty($achievements)) {
                foreach ($achievements as $achv) {
                    echo "<div class='achievement-item'><input type='text' name='achievements[]' value='".htmlspecialchars($achv)."'><button type='button' class='remove-btn' onclick='this.parentElement.remove()'>Remove</button></div>";
                }
            }
            ?>
        </div>
        <button type="button" onclick="addAchievement()">Add Achievement</button>

        <br><br>
        <button type="submit">Save Changes</button>
        <a href="myresume.php" class="back-link">← Back to Resume</a>
    </form>
</div>

<script>
function addEducation() {
    const container = document.getElementById('education-container');
    const div = document.createElement('div');
    div.className = 'education-item';
    div.innerHTML = `
        <label>Education Level:</label>
        <select name="edu_level[]">
            <option value="Elementary">Elementary</option>
            <option value="Highschool">Highschool</option>
            <option value="Senior Highschool">Senior Highschool</option>
            <option value="College">College</option>
        </select>
        <label>School:</label>
        <input type="text" name="edu_school[]" placeholder="Enter school name">
        <label>Year Range:</label>
        <input type="text" name="edu_year[]" placeholder="e.g. 2021-2023">
        <label>Program (if applicable):</label>
        <input type="text" name="edu_program[]" placeholder="Enter program or course">
        <button type="button" class="remove-btn" onclick="this.parentElement.remove()">Remove</button>
    `;
    container.appendChild(div);
}

function addAchievement() {
    const container = document.getElementById('achievements-container');
    const div = document.createElement('div');
    div.className = 'achievement-item';
    div.innerHTML = `
        <input type="text" name="achievements[]" placeholder="Enter achievement">
        <button type="button" class="remove-btn" onclick="this.parentElement.remove()">Remove</button>
    `;
    container.appendChild(div);
}
</script>


</body>
</html>
