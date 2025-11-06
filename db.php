<?php
$conn = pg_connect("host=localhost dbname=resume_portfolio user=postgres password=1234");

if (!$conn) {
    die("Database connection failed: " . pg_last_error());
}
?>
