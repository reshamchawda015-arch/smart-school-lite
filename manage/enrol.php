<?php
require '../includes/functions.php';staff_only();if(role()=='teacher'){header('Location: '.BASE.'attendance.php');exit;}$edit=can_edit('learns');$msg='';
if($edit&&$_SERVER['REQUEST_METHOD']=='POST'){
 try{
  if(isset($_POST['del'])){[$a,$b]=explode('-',$_POST['del']);$db->prepare("DELETE FROM learns WHERE sub_id=? AND s_id=?")->execute([$a,$b]);}
  elseif(isset($_POST['auto'])){$n=$db->exec("INSERT IGNORE INTO learns(sub_id,s_id) SELECT su.sub_id,s.s_id FROM subjects su JOIN student s ON s.class_id=su.class_id");$msg="Enrolment updated ($n new).";}
  else{$db->prepare("INSERT IGNORE INTO learns(sub_id,s_id) VALUES(?,?)")->execute([$_POST['sub_id'],$_POST['s_id']]);$msg='Saved.';}
 }catch(PDOException $x){$msg='Could not save. Pick a student and a subject.';}}
$title='Enrollment';require '../includes/header.php';echo '<h1>Enrollment (who learns which subject)</h1>';if($msg)echo '<p class="msg">'.e($msg).'</p>';
if($edit){echo '<form class="f" method="post"><label>Student<select name="s_id">';
 foreach($db->query("SELECT s_id,s_name FROM student ORDER BY s_name") as $x)echo '<option value="'.$x['s_id'].'">'.e($x['s_name']).'</option>';
 echo '</select></label><label>Subject<select name="sub_id">';
 foreach($db->query("SELECT sub_id,CONCAT(sub_name,' [',sub_code,']') l FROM subjects ORDER BY 2") as $x)echo '<option value="'.$x['sub_id'].'">'.e($x['l']).'</option>';
 echo '</select></label><button>Enrol student</button></form><form method="post"><button name="auto" value="1">Enrol every student in their class subjects</button></form><br>';}
echo '<div class="tw"><table><tr><th>Student</th><th>Subject</th><th></th></tr>';
foreach($db->query("SELECT l.sub_id,l.s_id,s.s_name,CONCAT(su.sub_name,' [',su.sub_code,']') l FROM learns l JOIN student s ON s.s_id=l.s_id JOIN subjects su ON su.sub_id=l.sub_id ORDER BY s.s_name") as $x)
 echo '<tr><td>'.e($x['s_name']).'</td><td>'.e($x['l']).'</td><td>'.($edit?'<form method="post"><button class="del" name="del" value="'.$x['sub_id'].'-'.$x['s_id'].'">Remove</button></form>':'').'</td></tr>';
echo '</table></div>';require '../includes/footer.php';
