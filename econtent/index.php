<?php
require_once '../config/db.php'; require_once '../includes/security.php'; require_role(['admin','faculty']);
$fid=(int)($_SESSION['faculty_id']??0); $role=$_SESSION['user_role'];
if($role==='faculty'){$q=mysqli_prepare($db,"SELECT fs.*,s.subject_name,s.subject_code FROM faculty_subjects fs JOIN subjects s ON s.id=fs.subject_id WHERE fs.faculty_id=? ORDER BY fs.semester,s.subject_name");mysqli_stmt_bind_param($q,'i',$fid);}else{$q=mysqli_prepare($db,"SELECT fs.*,s.subject_name,s.subject_code FROM faculty_subjects fs JOIN subjects s ON s.id=fs.subject_id ORDER BY fs.semester,s.subject_name");}
mysqli_stmt_execute($q);$rows=mysqli_stmt_get_result($q);
include '../includes/header.php'; include '../includes/sidebar.php';
?>
<div class="content-wrapper"><div class="d-flex justify-content-between align-items-center mb-4"><div><h3 class="page-header-title">E-Content Management</h3><p class="text-muted">Manage learning materials for assigned subject, semester and division.</p></div><?php if($role==='admin'):?><a class="btn btn-primary" href="assign.php">Assign Subjects to Faculty</a><?php endif;?></div>
<div class="row g-3"><?php while($r=mysqli_fetch_assoc($rows)):?><div class="col-md-6 col-xl-4"><div class="card h-100 shadow-sm"><div class="card-body"><span class="badge bg-warning text-dark">Semester <?=h($r['semester'])?> · Division <?=h($r['division'])?></span><h5 class="mt-3"><?=h($r['subject_name'])?></h5><p class="text-muted mb-3"><?=h($r['subject_code'])?></p><?php if($role==='faculty'):?><a class="btn btn-outline-primary" href="manage.php?subject_id=<?=$r['subject_id']?>&semester=<?=$r['semester']?>&division=<?=urlencode($r['division'])?>">Manage Materials</a><?php endif;?></div></div></div><?php endwhile;?></div></div><?php include '../includes/footer.php'; ?>
