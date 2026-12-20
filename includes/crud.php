<?php
// Generic list / search / add / edit / delete page used by everything in /manage. Only the admin can change records.
staff_only();
if(role()=='teacher'&&!in_array($table,['student','subjects'],true)){header('Location: '.BASE.'dashboard.php');exit;}
$T=[
'staff'=>['Staff','st_id',['st_name'=>['Full name'],'st_email'=>['Email','email'],'st_address'=>['Address'],'st_contact_no'=>['Phone'],'st_designation'=>['Designation','enum',['Teacher','Principal','Admin','Management']]],'st_name'],
'student'=>['Students','s_id',['s_name'=>['Name'],'s_email'=>['Email','email'],'s_address'=>['Address'],'s_contact_no'=>['Contact'],'s_blood_group'=>['Blood group','enum',['A+','A-','B+','B-','AB+','AB-','O+','O-']],'class_id'=>['Class','fk','class']],'s_name'],
'class'=>['Classes','class_id',['class_standard'=>['Class'],'class_year'=>['Year','number'],'st_id'=>['Class teacher','fk','staff']],'class_standard'],
'subjects'=>['Subjects','sub_id',['sub_code'=>['Code'],'sub_name'=>['Subject'],'class_id'=>['Class','fk','class'],'st_id'=>['Teacher','fk','staff']],"CONCAT(sub_name,' [',sub_code,']')"],
];
[$title,$pk,$F]=$T[$table];$edit=can_edit();$msg='';$q=trim($_GET['q']??'');$fc=(int)($_GET['c']??0);$teacherClasses=role()==='teacher'?my_classes():[];if(role()==='teacher'&&$table==='student'&&$fc&&!isset($teacherClasses[$fc]))$fc=0;if(role()==='teacher'&&$table==='student'&&!$fc&&$teacherClasses)$fc=(int)array_key_first($teacherClasses);
if($edit&&$_SERVER['REQUEST_METHOD']=='POST'){
 try{
  if(isset($_POST['del']))$db->prepare("DELETE FROM `$table` WHERE $pk=?")->execute([$_POST['del']]);
  else{$c=[];$v=[];
   foreach($F as $k=>$f){$x=trim($_POST[$k]??'');if(($f[1]??'')=='fk'&&$x==='')$x=null;$c[]=$k;$v[]=$x;}
   if(!empty($_POST['id']))$db->prepare("UPDATE `$table` SET ".implode('=?,',$c)."=? WHERE $pk=?")->execute(array_merge($v,[$_POST['id']]));
   else{if($table=='staff'){$c[]='st_password';$v[]='';}elseif($table=='student'){$c[]='s_password';$v[]='';} // login uses OTP, not passwords
    $db->prepare("INSERT INTO `$table`(".implode(',',$c).") VALUES(".implode(',',array_fill(0,count($c),'?')).")")->execute($v);}
   $msg='Saved.';}
 }catch(PDOException $x){$msg='Could not save. Check for a duplicate email or code, a missing field, or a record that is still in use.';}
}
$row=[];if($edit&&isset($_GET['edit'])){$s=$db->prepare("SELECT * FROM `$table` WHERE $pk=?");$s->execute([$_GET['edit']]);$row=$s->fetch()?:[];}
require __DIR__.'/header.php';echo '<h1>'.e($title).'</h1>';if($msg)echo '<p class="msg">'.e($msg).'</p>';
if($edit){echo '<form class="f" method="post"><input type="hidden" name="id" value="'.e($row[$pk]??'').'">';
 foreach($F as $k=>$f){$ty=$f[1]??'text';echo '<label>'.e($f[0]);
  if($ty=='fk'){$o=$T[$f[2]];echo '<select name="'.$k.'"><option value="">- none -</option>';
   foreach($db->query("SELECT {$o[1]} id,{$o[3]} l FROM `{$f[2]}` ORDER BY {$o[1]}") as $x)echo '<option value="'.$x['id'].'"'.(($row[$k]??'')==$x['id']?' selected':'').'>'.e($x['l']).'</option>';echo '</select>';}
  elseif($ty=='enum'){echo '<select name="'.$k.'">';foreach($f[2] as $o)echo '<option'.(($row[$k]??'')==$o?' selected':'').'>'.$o.'</option>';echo '</select>';}
  elseif($ty=='number')echo '<input type="number" name="'.$k.'" value="'.e($row[$k]??'').'">';
  else echo '<input type="'.($ty=='email'?'email':'text').'" name="'.$k.'" value="'.e($row[$k]??'').'">';
  echo '</label>';}
 echo '<button>'.($row?'Update':'Add').' record</button></form>';}
$sel='t.*';$cols=[];$w=[];$par=[];if(role()==='teacher'&&$table==='subjects'){$w[]='(t.st_id=? OR EXISTS(SELECT 1 FROM teacher_subjects ts WHERE ts.sub_id=t.sub_id AND ts.st_id=?))';$par[]=$_SESSION['uid'];$par[]=$_SESSION['uid'];}
foreach($F as $k=>$f){$ty=$f[1]??'';if($ty=='fk'){$o=$T[$f[2]];$sel.=",(SELECT {$o[3]} FROM `{$f[2]}` WHERE {$o[1]}=t.$k) AS `$k`";}elseif(in_array($ty,['','email']))$cols[]="t.$k";}
if($q!==''&&$cols){$w[]='CONCAT_WS(" ",'.implode(',',$cols).') LIKE ?';$par[]="%$q%";}
if(role()==='teacher'&&$table==='student'){$ids=array_map('intval',array_keys($teacherClasses));$w[]='t.class_id IN ('.($ids?implode(',',$ids):'0').')';}if($fc&&isset($F['class_id'])){$w[]='t.class_id=?';$par[]=$fc;}
echo '<form class="f" method="get"><label>Search<input name="q" value="'.e($q).'" placeholder="Type a keyword"></label>';
if(isset($F['class_id'])){echo '<label>Class<select name="c">'.(role()==='teacher'?'':'<option value="0">All classes</option>').'';if(role()==='teacher'){$classOptions=$teacherClasses;}else{$classOptions=$db->query("SELECT class_id,class_standard FROM `class` ORDER BY class_id")->fetchAll(PDO::FETCH_KEY_PAIR);}foreach($classOptions as $id=>$name)echo '<option value="'.$id.'"'.($fc==$id?' selected':'').'>'.e($name).'</option>';echo '</select></label>';}
echo '<button>Search</button>'.($table=='student'?'<a class="btn alt" href="'.BASE.'export.php?t=students&c='.$fc.'">Download Excel</a>':'').'</form>';
$s=$db->prepare("SELECT $sel FROM `$table` t ".($w?'WHERE '.implode(' AND ',$w):'')." ORDER BY ".(isset($F['class_id'])?'t.class_id,':'')."$pk");$s->execute($par);
echo '<div class="tw"><table><tr><th>'.($table=='student'?'Enrolment no.':'ID').'</th>';foreach($F as $f)echo '<th>'.e($f[0]).'</th>';echo $edit?'<th></th>':'','</tr>';
foreach($s as $x){echo '<tr><td>'.($table=='student'?'SS'.str_pad($x[$pk],4,'0',STR_PAD_LEFT):$x[$pk]).'</td>';
 foreach($F as $k=>$f)echo '<td>'.($table=='student'&&$k=='s_name'?'<a href="'.BASE.'student.php?id='.$x[$pk].'">'.e($x[$k]).'</a>':e($x[$k])).'</td>';
 if($edit)echo '<td><a class="btn alt" href="?edit='.$x[$pk].'">Edit</a> <form method="post" style="display:inline" onsubmit="return confirm(\'Delete this record?\')"><button class="del" name="del" value="'.$x[$pk].'">Delete</button></form></td>';
 echo '</tr>';}
echo '</table></div>';require __DIR__.'/footer.php';
