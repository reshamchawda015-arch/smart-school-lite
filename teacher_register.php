<?php
require 'includes/functions.php';$title='Teacher registration';$err='';
$classes=$db->query('SELECT class_id,class_standard FROM `class` ORDER BY class_id')->fetchAll();
$subs=$db->query('SELECT sub_id,sub_code,sub_name,class_id FROM subjects ORDER BY class_id,sub_code')->fetchAll();
$bycls=[];$sid=[];$map=[];
foreach($subs as $s){$bycls[(int)$s['class_id']][]=$s;$sid[(int)$s['sub_id']]=(int)$s['class_id'];$map[(int)$s['class_id']][]=[(int)$s['sub_id'],$s['sub_name'].' ('.$s['sub_code'].')'];}
$chk=array_values(array_filter(array_map('intval',(array)($_POST['subjects']??[]))));
// One row = a class dropdown + a subject dropdown that shows only that class's subjects.
function trow($classes,$bycls,$selClass,$selSub,$req){
 $h='<div class="trow"><select class="tc" aria-label="Class"><option value="">Choose class</option>';
 foreach($classes as $c)$h.='<option value="'.(int)$c['class_id'].'"'.((int)$c['class_id']===$selClass?' selected':'').'>'.e($c['class_standard']).'</option>';
 $h.='</select><select class="ts" name="subjects[]" aria-label="Subject"'.($req?' required':'').'><option value="">Choose subject</option>';
 foreach($bycls[$selClass]??[] as $s)$h.='<option value="'.(int)$s['sub_id'].'"'.((int)$s['sub_id']===$selSub?' selected':'').'>'.e($s['sub_name']).' ('.e($s['sub_code']).')</option>';
 return $h.'</select><button type="button" class="btn alt rm">Remove</button></div>';
}
if($_SERVER['REQUEST_METHOD']==='POST'){
 $v=['name'=>trim($_POST['name']??''),'email'=>strtolower(trim($_POST['email']??'')),'contact'=>trim($_POST['contact']??''),'address'=>trim($_POST['address']??''),'password'=>$_POST['password']??'','subjects'=>array_values(array_unique($chk))];
 if(!$v['name']||!filter_var($v['email'],FILTER_VALIDATE_EMAIL)||!preg_match('/^[0-9+() -]{8,15}$/',$v['contact'])||!$v['address']||strlen($v['password'])<8||$v['password']!==($_POST['confirm']??'')||!$v['subjects'])$err='Complete all required details, select at least one subject, and use matching passwords of at least 8 characters.';
 else{
  foreach($v['subjects'] as $s)if(!isset($sid[$s]))$err='Please select valid subjects.';
  if(!$err){$q=$db->prepare('SELECT st_id FROM staff WHERE st_email=?');$q->execute([$v['email']]);if($q->fetch())$err='An account with this email already exists.';}
  if(!$err){
   $cl=[];foreach($v['subjects'] as $s)$cl[$sid[$s]]=$sid[$s];$v['classes']=array_values($cl);
   $code=(string)random_int(100000,999999);$sent=send_registration_otp($v['email'],$v['name'],$code);
   if($sent===true){$_SESSION['pending_registration']=['type'=>'teacher','data'=>$v,'code'=>$code,'exp'=>time()+300];header('Location: '.BASE.'verify.php?registration=1');exit;}else $err=$sent;
  }
 }
}
require 'includes/header.php';?>
<style>
fieldset.pick{border:0;padding:0;margin:0}
.pick legend{font-weight:600;margin-bottom:.5rem}
.trow{display:grid;grid-template-columns:1fr 1.4fr auto;gap:.5rem;margin-bottom:.5rem;align-items:center}
.trow select{width:100%}
#addrow{margin-top:.2rem}
@media(max-width:640px){.trow{grid-template-columns:1fr}}
</style>
<div class="form-card"><h1>Teacher Registration</h1><p>Register your staff profile and select the classes and subjects you teach.</p><?php if($err)echo '<p class="msg">'.e($err).'</p>';?>
<form class="stack" method="post"><label>Full name *<input name="name" required value="<?=e($_POST['name']??'')?>"></label><label>Email address *<input type="email" name="email" required value="<?=e($_POST['email']??'')?>"></label><label>Contact number *<input name="contact" required value="<?=e($_POST['contact']??'')?>"></label><label>Residential address *<textarea name="address" required><?=e($_POST['address']??'')?></textarea></label>
<fieldset class="pick"><legend>Classes and subjects you teach *</legend><div id="rows"><?php $ids=$chk?:[0];foreach($ids as $i=>$id)echo trow($classes,$bycls,$sid[$id]??0,$id,$i===0);?></div><button type="button" id="addrow" class="btn alt">+ Add another subject</button></fieldset>
<template id="rowtpl"><?=trow($classes,$bycls,0,0,false)?></template>
<label>Password *<input type="password" name="password" minlength="8" required autocomplete="new-password"></label><label>Confirm password *<input type="password" name="confirm" minlength="8" required autocomplete="new-password"></label><button>Create teacher account</button></form><p class="form-bottom">Already registered? <a href="staff_login.php">Teacher login</a></p></div>
<script>
const SUBJ=<?=json_encode((object)$map,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT)?>;
const box=document.getElementById('rows');
function fill(row){const c=row.querySelector('.tc').value,s=row.querySelector('.ts');s.innerHTML='<option value="">Choose subject</option>';(SUBJ[c]||[]).forEach(function(x){const o=document.createElement('option');o.value=x[0];o.textContent=x[1];s.appendChild(o);});}
function syncReq(){box.querySelectorAll('.trow .ts').forEach(function(el,i){el.required=(i===0);});}
box.addEventListener('change',function(ev){if(ev.target.classList.contains('tc'))fill(ev.target.closest('.trow'));});
box.addEventListener('click',function(ev){if(ev.target.classList.contains('rm')){const rows=box.querySelectorAll('.trow');if(rows.length>1){ev.target.closest('.trow').remove();syncReq();}else{const r=rows[0];r.querySelector('.tc').value='';fill(r);}}});
document.getElementById('addrow').addEventListener('click',function(){const tpl=document.getElementById('rowtpl');box.appendChild(tpl.content.cloneNode(true));syncReq();});
syncReq();
</script>
<?php require 'includes/footer.php'; ?>