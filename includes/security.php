<?php
if (session_status() !== PHP_SESSION_ACTIVE) session_start();

function get_base_url(): string {
    if (isset($GLOBALS['base_url']) && !empty($GLOBALS['base_url'])) return $GLOBALS['base_url'];
    $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    // Check if within CEDMS_FINAL/CEDMS_FINAL or CEDMS_FINAL or CEDMS
    if (preg_match('#^(.*?/CEDMS_FINAL/CEDMS_FINAL)#i', $script, $m)) return $m[1];
    if (preg_match('#^(.*?/CEDMS_FINAL)#i', $script, $m)) return $m[1];
    if (preg_match('#^(.*?/CEDMS)#i', $script, $m)) return $m[1];
    return '';
}

function require_role(array $roles): void {
    $role = $_SESSION['user_role'] ?? '';
    if (!in_array($role, $roles, true)) { 
        $base = get_base_url();
        header('Location: ' . $base . '/auth/login.php'); 
        exit; 
    }
}

function h($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function faculty_can_manage_placements(mysqli $db, int $facultyId): bool {
    $s=mysqli_prepare($db,"SELECT can_manage_placements FROM placement_permissions WHERE faculty_id=?");
    if(!$s)return false; mysqli_stmt_bind_param($s,'i',$facultyId); mysqli_stmt_execute($s); $r=mysqli_stmt_get_result($s); $x=mysqli_fetch_assoc($r); return $x && (int)$x['can_manage_placements']===1;
}
function faculty_has_subject(mysqli $db,int $facultyId,int $subjectId,int $semester,string $division): bool {
    $s=mysqli_prepare($db,"SELECT id FROM faculty_subjects WHERE faculty_id=? AND subject_id=? AND semester=? AND division=?");
    mysqli_stmt_bind_param($s,'iiis',$facultyId,$subjectId,$semester,$division); mysqli_stmt_execute($s); return mysqli_num_rows(mysqli_stmt_get_result($s))>0;
}
function student_has_subject(mysqli $db,int $studentId,int $subjectId): bool {
    $s=mysqli_prepare($db,"SELECT s.id FROM students st JOIN subjects s ON s.id=? AND s.semester=st.semester WHERE st.id=?");
    mysqli_stmt_bind_param($s,'ii',$subjectId,$studentId); mysqli_stmt_execute($s); return mysqli_num_rows(mysqli_stmt_get_result($s))>0;
}
function make_university_email(mysqli $db,string $name,string $domain,string $excludeTable,string $excludeId=''): string {
    $parts=preg_split('/\s+/',trim($name)); $clean=[]; foreach($parts as $p){$p=strtolower(preg_replace('/[^a-z0-9]/i','',$p));if($p!=='')$clean[]=$p;}
    if(!$clean)$clean=['user'];
    $base=$domain==='marwadiuniversity.edu.in'?$clean[0]:($clean[0].'.'.(count($clean)>1?$clean[count($clean)-1]:'user'));
    $candidate=$base.'@'.$domain; $n=1;
    while(true){
        $sql="SELECT id FROM `$excludeTable` WHERE email=?".($excludeId!==''?" AND id<>?":'')." LIMIT 1";
        $st=mysqli_prepare($db,$sql); if($excludeId!==''){mysqli_stmt_bind_param($st,'si',$candidate,$excludeId);}else{mysqli_stmt_bind_param($st,'s',$candidate);} mysqli_stmt_execute($st);
        $exists=mysqli_num_rows(mysqli_stmt_get_result($st))>0;
        if(!$exists)return $candidate;
        $candidate=$base.$n.'@'.$domain; $n++;
    }
}
