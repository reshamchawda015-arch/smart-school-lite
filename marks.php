<?php
require 'includes/functions.php';staff_only();
$u=role()=='teacher'?(int)$_SESSION['uid']:0;
$cl=role()==='teacher'?my_classes():$db->query("SELECT class_id,class_standard FROM `class` ORDER BY class_id")->fetchAll(PDO::FETCH_KEY_PAIR);
$cid=(int)($_REQUEST['c']??0);if(!isset($cl[$cid]))$cid=0;$sub=(int)($_REQUEST['sub']??0);$exam=$_REQUEST['exam']??'';if(!isset($EXAMS[$exam]))$exam='';$msg='';$subs=[];
$can=in_array(role(),['admin','teacher']);$max=$exam?$EXAMS[$exam][1]:0;
if($cid){$q=$db->prepare("SELECT DISTINCT su.sub_id,CONCAT(su.sub_name,' (',su.sub_code,')') FROM subjects su LEFT JOIN teacher_subjects ts ON ts.sub_id=su.sub_id WHERE su.class_id=? AND (?=0 OR su.st_id=? OR ts.st_id=?) ORDER BY su.sub_code");$q->execute([$cid,$u,$u,$u]);$subs=$q->fetchAll(PDO::FETCH_KEY_PAIR);}
if(!isset($subs[$sub]))$sub=0;
if($can&&$sub&&$exam&&isset($_POST['m'])&&is_array($_POST['m'])){
 try{
  $db->beginTransaction();
  $valid=$db->prepare("SELECT s_id FROM student WHERE class_id=?");$valid->execute([$cid]);$allowed=array_flip($valid->fetchAll(PDO::FETCH_COLUMN));
  $ck=$db->prepare("SELECT r_id FROM result WHERE s_id=? AND sub_id=? AND r_exam=?");$up=$db->prepare("UPDATE result SET r_marks=?,class_id=? WHERE r_id=?");$in=$db->prepare("INSERT INTO result(r_marks,s_id,sub_id,class_id,r_exam) VALUES(?,?,?,?,?)");
  foreach($_POST['m'] as $s=>$v){$s=(int)$s;if(!isset($allowed[$s]))continue;$v=trim((string)$v);if($v===''||!is_numeric($v)||$v<0||$v>$max)continue;$ck->execute([$s,$sub,$exam]);
   if($r=$ck->fetchColumn())$up->execute([$v,$cid,$r]);else $in->execute([$v,$s,$sub,$cid,$exam]);}
  $db->commit();
  $msg='Marks saved.';
 }catch(PDOException $x){if($db->inTransaction())$db->rollBack();error_log('Marks save error: '.$x->getMessage());$msg='Could not save marks. Please try again.';}
}
$title='Marks';require 'includes/header.php';echo '<h1>Enter marks</h1>';if($msg)echo '<p class="msg">'.e($msg).'</p>';
echo '<form class="f" method="get"><label>Class<select name="c" onchange="this.form.sub.value=0;this.form.submit()"><option value="0">Choose class</option>';foreach($cl as $id=>$l)echo '<option value="'.$id.'"'.($id==$cid?' selected':'').'>'.e($l).'</option>';
echo '</select></label><label>Subject<select name="sub"><option value="0">Choose subject</option>';foreach($subs as $id=>$l)echo '<option value="'.$id.'"'.($id==$sub?' selected':'').'>'.e($l).'</option>';
echo '</select></label><label>Test<select name="exam"><option value="">Choose test</option>';foreach($EXAMS as $k=>$v)echo '<option value="'.$k.'"'.($k==$exam?' selected':'').'>'.e($v[0]).' - out of '.$v[1].'</option>';echo '</select></label><button>Open</button></form>';if($sub)echo '<p><a class="btn alt" href="export.php?t=marks&sub='.$sub.'">Download marks sheet (Excel)</a></p>';
if($sub&&$exam){$x=$db->prepare("SELECT s.s_id,s.s_name,r.r_marks FROM student s LEFT JOIN result r ON r.s_id=s.s_id AND r.sub_id=? AND r.r_exam=? WHERE s.class_id=? ORDER BY s.s_name");$x->execute([$sub,$exam,$cid]);
 echo '<form method="post"><input type="hidden" name="c" value="'.$cid.'"><input type="hidden" name="sub" value="'.$sub.'"><input type="hidden" name="exam" value="'.e($exam).'"><div class="tw"><table><tr><th>Student ID</th><th>Subject ID</th><th>Student</th><th>Marks (out of '.$max.')</th></tr>';
 foreach($x as $s)echo '<tr><td>'.$s['s_id'].'</td><td>'.$sub.'</td><td>'.e($s['s_name']).'</td><td>'.($can?'<input type="number" step="any" min="0" max="'.$max.'" name="m['.$s['s_id'].']" value="'.e($s['r_marks']===null?'':$s['r_marks']+0).'">':e($s['r_marks']===null?'-':$s['r_marks']+0)).'</td></tr>';
 echo '</table></div>'.($can?'<p><button>Save marks</button></p>':'').'</form>';}
require 'includes/footer.php';