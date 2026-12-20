<?php
require 'includes/functions.php';
staff_only();
if (role() !== 'teacher') {
    header('Location: ' . BASE . 'manage/subjects.php');
    exit;
}
$title = 'My subjects';
require 'includes/header.php';
echo '<h1>' . e($title) . '</h1>';
$rows = [];
foreach (my_subjects() as $s) {
    $rows[] = [$s['class_standard'], $s['sub_code'], $s['sub_name']];
}
grid(['Class', 'Subject code', 'Subject'], $rows);
require 'includes/footer.php';
