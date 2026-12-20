<?php
require 'includes/functions.php';staff_only();
$cl=my_classes();$cid=(int)($_REQUEST['c']??0);if(!isset($cl[$cid]))$cid=0;$d=$_REQUEST['d']??date('Y-m-d');$m=$_GET['m']??date('Y-m');$msg='';
$can=in_array(role(),['admin','teacher']); // principal and management can only view
if($can&&$cid&&isset($_POST['st'])&&is_array($_POST['st'])){
 try{
  $db->beginTransaction();
  $db->prepare("DELETE FROM attendance WHERE class_id=? AND a_date=?")->execute([$cid,$d]);
  $i=$db->prepare("INSERT INTO attendance(s_id,class_id,st_id,a_status,a_date) VALUES(?,?,?,?,?)");
  foreach($_POST['st'] as $s=>$v){$v=$v==='Absent'?'Absent':'Present';$i->execute([(int)$s,$cid,(int)$_SESSION['uid'],$v,$d]);}
  $db->commit();
  $msg='Attendance saved.';
 }catch(PDOException $x){if($db->inTransaction())$db->rollBack();error_log('Attendance save error: '.$x->getMessage());$msg='Could not save attendance. Please try again.';}
}
$title='Attendance';require 'includes/header.php';echo '<h1>Attendance</h1>';if($msg)echo '<p class="msg">'.e($msg).'</p>';
$opt='';foreach($cl as $id=>$l)$opt.='<option value="'.$id.'"'.($id==$cid?' selected':'').'>'.e($l).'</option>';?>
<form class="f" method="get"><label>Class<select name="c"><?=$opt?></select></label><label>Date<input type="date" name="d" value="<?=e($d)?>"></label><label>Report month<input type="month" name="m" value="<?=e($m)?>"></label><button>Open</button></form>
<?php if($cid){
 $x=$db->prepare("SELECT s_id,a_status FROM attendance WHERE class_id=? AND a_date=?");$x->execute([$cid,$d]);$ex=$x->fetchAll(PDO::FETCH_KEY_PAIR);
 $x=$db->prepare("SELECT s_id,s_name FROM student WHERE class_id=? ORDER BY s_name");$x->execute([$cid]);$st=$x->fetchAll();
 if($can){echo '<form method="post"><input type="hidden" name="c" value="'.$cid.'"><input type="hidden" name="d" value="'.e($d).'"><div class="tw"><table><tr><th>Enrolment no.</th><th>Student</th><th>Status</th></tr>';
  foreach($st as $s){echo '<tr><td>SS'.str_pad($s['s_id'],4,'0',STR_PAD_LEFT).'</td><td>'.e($s['s_name']).'</td><td>';foreach(['Present','Absent'] as $o)echo '<label class="radio"><input type="radio" name="st['.$s['s_id'].']" value="'.$o.'"'.((($ex[$s['s_id']]??'Present')==$o)?' checked':'').'>'.$o.'</label>';echo '</td></tr>';}
  echo '</table></div><p><button>Save attendance for '.e($d).'</button></p></form>';}
 $x=$db->prepare("SELECT s.s_id,s.s_name,COALESCE(SUM(a.a_status='Present'),0) p,COUNT(a.a_id) n,IF(COUNT(a.a_id),CONCAT(ROUND(SUM(a.a_status='Present')*100/COUNT(a.a_id)),'%'),'-') av FROM student s LEFT JOIN attendance a ON a.s_id=s.s_id AND DATE_FORMAT(a.a_date,'%Y-%m')=? WHERE s.class_id=? GROUP BY s.s_id,s.s_name ORDER BY s.s_name");$x->execute([$m,$cid]);
 echo '<h2>Attendance records for '.e($m).' (includes all records entered so far) <a class="btn alt" href="export.php?t=attendance&c='.$cid.'&m='.e($m).'">Download Excel</a></h2>';grid(['ID','Student','Days present','Days marked','Average'],$x->fetchAll(PDO::FETCH_NUM));}
require 'includes/footer.php';
