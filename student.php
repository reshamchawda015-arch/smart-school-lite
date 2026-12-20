<?php
require 'includes/functions.php';staff_only();$sid=(int)($_GET['id']??0);$title='Student record';require 'includes/header.php';echo '<h1>Student record</h1>';
$ok=true;if(role()=='teacher'){$q=$db->prepare("SELECT class_id FROM student WHERE s_id=?");$q->execute([$sid]);$ok=isset(my_classes()[$q->fetchColumn()]);}
if($ok)require 'includes/student_view.php';else echo '<p class="msg">No data available.</p>';
require 'includes/footer.php';