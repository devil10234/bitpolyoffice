<?php
require_once '../includes/auth.php';
requireLogin('clerk');

$db  = getDB();
$uid = $_SESSION['user_id'];

// ─── Handle Actions ─────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $appId  = (int)($_POST['app_id'] ?? 0);
    $remark = trim($_POST['remark'] ?? '');

    if (in_array($action, array('approve','reject')) && $appId > 0) {
        $newStatus = ($action === 'approve') ? 'Approved' : 'Rejected';
        $fq = $db->prepare("SELECT * FROM exam_applications WHERE id=?");
        $fq->execute(array($appId));
        $app = $fq->fetch();

        if ($app && $app['status'] === 'Pending') {
            $db->prepare(
                "UPDATE exam_applications SET status=?,processed_by=?,processed_at=NOW(),clerk_remark=? WHERE id=?"
            )->execute(array($newStatus, $uid, $remark ?: null, $appId));

            $db->prepare(
                "INSERT INTO audit_logs (ref_id,ref_type,action,performed_by,performed_name,performed_role,remarks)
                 VALUES (?,?,?,?,?,?,?)"
            )->execute(array($appId,'exam','Exam Form '.$newStatus,$uid,$_SESSION['user_name'],'clerk',$remark?:null));

            $notifMsg = "Your Exam Form ({$app['serial_number']}) has been ".($newStatus==='Approved'?'approved ✅':'rejected ❌');
            if ($remark) $notifMsg .= '. Remark: '.$remark;
            addNotification($app['student_id'],$notifMsg,$newStatus==='Approved'?'success':'error',$appId,'exam');

            $successMsg = 'Application '.strtolower($newStatus).' successfully.';
            redirect(APP_URL.'/clerk/exam_requests.php?tab='.urlencode($_GET['tab']??'submitted').'&msg='.urlencode($successMsg));
        }
    }
}

// ─── Excel Export ────────────────────────────────────────────
if (isset($_GET['export'])) {
    $expType   = $_GET['export'];
    $expBranch = $_GET['exp_branch'] ?? '';
    $expYear   = $_GET['exp_year']   ?? '';

    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename="exam_forms_'.$expType.'_'.date('Y-m-d').'.xls"');
    header('Pragma: no-cache');
    header('Expires: 0');

    if ($expType === 'filled') {
        $wh = array('1=1'); $pr = array();
        if ($expBranch) { $wh[]='e.branch=?'; $pr[]=$expBranch; }
        if ($expYear)   { $wh[]='e.year=?';   $pr[]=$expYear; }
        $rs = $db->prepare("SELECT e.*,u.name clerk_name FROM exam_applications e LEFT JOIN users u ON u.id=e.processed_by WHERE ".implode(' AND ',$wh)." ORDER BY e.branch,e.year,e.student_name");
        $rs->execute($pr); $data = $rs->fetchAll();
        echo '<html><head><meta charset="UTF-8"></head><body>';
        echo '<table border="1" cellpadding="5" style="font-family:Arial,sans-serif;font-size:12px;">';
        echo '<tr style="background:#1a3a6b;color:white;"><th>Sr</th><th>Serial No</th><th>Student Name</th><th>Roll No</th><th>Branch</th><th>Year</th><th>Semester</th><th>Exam Type</th><th>Status</th><th>Remark</th><th>Processed By</th><th>Submitted On</th></tr>';
        foreach ($data as $i => $row) {
            $bg = $i%2===0?'#ffffff':'#f0f4ff';
            echo '<tr style="background:'.$bg.';">';
            echo '<td>'.($i+1).'</td>';
            echo '<td>'.htmlspecialchars($row['serial_number']).'</td>';
            echo '<td>'.htmlspecialchars($row['student_name']).'</td>';
            echo '<td>'.htmlspecialchars($row['roll_number']).'</td>';
            echo '<td>'.htmlspecialchars($row['branch']).'</td>';
            echo '<td>'.yearLabel($row['year']).'</td>';
            echo '<td>'.htmlspecialchars($row['semester']??'').'</td>';
            echo '<td>'.htmlspecialchars($row['exam_type']).'</td>';
            echo '<td>'.htmlspecialchars($row['status']).'</td>';
            echo '<td>'.htmlspecialchars($row['clerk_remark']??'').'</td>';
            echo '<td>'.htmlspecialchars($row['clerk_name']??'-').'</td>';
            echo '<td>'.date('d M Y',strtotime($row['created_at'])).'</td>';
            echo '</tr>';
        }
        echo '</table></body></html>';
    } else {
        $wh = array("u.role='student'","u.is_active=1"); $pr = array();
        if ($expBranch) { $wh[]='s.branch=?'; $pr[]=$expBranch; }
        if ($expYear)   { $wh[]='s.year=?';   $pr[]=$expYear; }
        $rs = $db->prepare("SELECT u.name sname,s.roll_number,s.branch,s.year,u.email FROM users u JOIN students s ON s.user_id=u.id WHERE ".implode(' AND ',$wh)." AND u.id NOT IN (SELECT DISTINCT student_id FROM exam_applications WHERE YEAR(created_at)=YEAR(NOW())) ORDER BY s.branch,s.year,u.name");
        $rs->execute($pr); $data = $rs->fetchAll();
        echo '<html><head><meta charset="UTF-8"></head><body>';
        echo '<table border="1" cellpadding="5" style="font-family:Arial,sans-serif;font-size:12px;">';
        echo '<tr style="background:#dc2626;color:white;"><th>Sr</th><th>Student Name</th><th>Roll No</th><th>Branch</th><th>Year</th><th>Email</th></tr>';
        foreach ($data as $i => $row) {
            $bg = $i%2===0?'#ffffff':'#fff1f2';
            echo '<tr style="background:'.$bg.';">';
            echo '<td>'.($i+1).'</td>';
            echo '<td>'.htmlspecialchars($row['sname']).'</td>';
            echo '<td>'.htmlspecialchars($row['roll_number']).'</td>';
            echo '<td>'.htmlspecialchars($row['branch']).'</td>';
            echo '<td>'.yearLabel($row['year']).'</td>';
            echo '<td>'.htmlspecialchars($row['email']).'</td>';
            echo '</tr>';
        }
        echo '</table></body></html>';
    }
    exit;
}

// ─── Filters ─────────────────────────────────────────────────
$tab      = $_GET['tab']       ?? 'submitted';
$branch   = trim($_GET['branch']    ?? '');
$year     = trim($_GET['year']      ?? '');
$examType = trim($_GET['exam_type'] ?? '');
$statusF  = trim($_GET['status']    ?? 'All');
$search   = trim($_GET['search']    ?? '');

$branches = $db->query("SELECT DISTINCT branch FROM students ORDER BY branch")->fetchAll(PDO::FETCH_COLUMN);

// ─── Overall stats ────────────────────────────────────────────
$statsRow   = $db->query("SELECT COUNT(*) t,SUM(status='Pending') p,SUM(status='Approved') a,SUM(status='Rejected') r FROM exam_applications")->fetch();
$totalSt    = (int)$db->query("SELECT COUNT(*) FROM students s JOIN users u ON u.id=s.user_id WHERE u.is_active=1")->fetchColumn();
$filledCnt  = (int)$db->query("SELECT COUNT(DISTINCT student_id) FROM exam_applications WHERE YEAR(created_at)=YEAR(NOW())")->fetchColumn();
$notFilled  = $totalSt - $filledCnt;

// ─── Data ────────────────────────────────────────────────────
if ($tab === 'submitted') {
    $wh = array('1=1'); $pr = array();
    if ($branch)   { $wh[]='e.branch=?';    $pr[]=$branch; }
    if ($year)     { $wh[]='e.year=?';      $pr[]=$year; }
    if ($examType) { $wh[]='e.exam_type=?'; $pr[]=$examType; }
    if ($statusF!=='All') { $wh[]='e.status=?'; $pr[]=$statusF; }
    if ($search) {
        $wh[] = '(e.student_name LIKE ? OR e.roll_number LIKE ? OR e.serial_number LIKE ?)';
        $pr   = array_merge($pr, array("%$search%","%$search%","%$search%"));
    }
    $dq = $db->prepare("SELECT e.*,u.name clerk_name FROM exam_applications e LEFT JOIN users u ON u.id=e.processed_by WHERE ".implode(' AND ',$wh)." ORDER BY e.created_at DESC");
    $dq->execute($pr); $rows = $dq->fetchAll();
} else {
    $wh = array("u.role='student'","u.is_active=1"); $pr = array();
    if ($branch) { $wh[]='s.branch=?'; $pr[]=$branch; }
    if ($year)   { $wh[]='s.year=?';   $pr[]=$year; }
    if ($search) {
        $wh[] = '(u.name LIKE ? OR s.roll_number LIKE ?)';
        $pr   = array_merge($pr, array("%$search%","%$search%"));
    }
    $dq = $db->prepare("SELECT u.name sname,s.roll_number,s.branch,s.year,u.email,u.id sid FROM users u JOIN students s ON s.user_id=u.id WHERE ".implode(' AND ',$wh)." AND u.id NOT IN (SELECT DISTINCT student_id FROM exam_applications WHERE YEAR(created_at)=YEAR(NOW())) ORDER BY s.branch,s.year,u.name");
    $dq->execute($pr); $rows = $dq->fetchAll();
}

$pageTitle = 'Exam Form Requests';
$role      = 'clerk';
include '../includes/header.php';
?>

<?php if(isset($_GET['msg'])): ?>
<div class="alert alert-success alert-dismissible fade show"><i class="bi bi-check-circle me-2"></i><?=h($_GET['msg'])?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>

<div class="page-header mb-4">
  <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
    <div>
      <h1>Exam Form Requests</h1>
      <p>Review student exam form submissions, approve/reject, and export reports.</p>
    </div>
    <div class="d-flex gap-2 flex-wrap">
      <a href="?export=filled&exp_branch=<?=urlencode($branch)?>&exp_year=<?=urlencode($year)?>"
         class="btn btn-sm fw-600" style="background:#16a34a;color:#fff;border:none;">
        <i class="bi bi-file-earmark-excel me-1"></i>Export Filled (.xls)
      </a>
      <a href="?export=not_filled&exp_branch=<?=urlencode($branch)?>&exp_year=<?=urlencode($year)?>"
         class="btn btn-sm fw-600" style="background:#dc2626;color:#fff;border:none;">
        <i class="bi bi-file-earmark-excel me-1"></i>Export Not Filled (.xls)
      </a>
    </div>
  </div>
</div>

<!-- Stats -->
<div class="row g-3 mb-4">
  <?php
  $statCards = array(
    array('Total Students',  $totalSt,              'bi-people',          '#e0e7ff','#3730a3'),
    array('Forms Filled',    $filledCnt,             'bi-journal-check',   '#dcfce7','#065f46'),
    array('Not Filled',      $notFilled,             'bi-journal-x',       '#fee2e2','#991b1b'),
    array('Pending Review',  $statsRow['p']??0,      'bi-hourglass-split', '#fef3c7','#92400e'),
    array('Approved',        $statsRow['a']??0,      'bi-check-circle',    '#dcfce7','#065f46'),
    array('Rejected',        $statsRow['r']??0,      'bi-x-circle',        '#fee2e2','#991b1b'),
  );
  foreach ($statCards as $c): ?>
  <div class="col-6 col-sm-4 col-lg-2">
    <div class="stat-card">
      <div class="stat-icon mb-2" style="background:<?=$c[3]?>;color:<?=$c[4]?>;width:36px;height:36px;font-size:15px;">
        <i class="bi <?=$c[2]?>"></i>
      </div>
      <div class="stat-value" style="font-size:22px;"><?=$c[1]?></div>
      <div class="stat-label"><?=$c[0]?></div>
    </div>
  </div>
  <?php endforeach; ?>
</div>

<!-- Tabs -->
<div class="d-flex gap-2 mb-3">
  <a href="?tab=submitted&branch=<?=urlencode($branch)?>&year=<?=urlencode($year)?>"
     class="btn btn-sm <?=$tab==='submitted'?'btn-app':'btn-outline-secondary'?>">
    <i class="bi bi-journal-check me-1"></i>Submitted Forms
    <span class="badge ms-1" style="background:rgba(255,255,255,.25);"><?=$filledCnt?></span>
  </a>
  <a href="?tab=not_submitted&branch=<?=urlencode($branch)?>&year=<?=urlencode($year)?>"
     class="btn btn-sm <?=$tab==='not_submitted'?'btn-danger':'btn-outline-danger'?>">
    <i class="bi bi-journal-x me-1"></i>Not Submitted
    <span class="badge ms-1" style="background:rgba(255,255,255,.25);"><?=$notFilled?></span>
  </a>
</div>

<!-- Filters -->
<div class="card mb-3">
  <div class="card-body py-3">
    <form method="GET" class="d-flex gap-2 flex-wrap align-items-end">
      <input type="hidden" name="sid" value="<?=getActiveSid()?>">
      <input type="hidden" name="tab" value="<?=h($tab)?>">
      <div>
        <div style="font-size:10.5px;font-weight:700;text-transform:uppercase;letter-spacing:.4px;color:#6b7280;margin-bottom:4px;">Branch</div>
        <select name="branch" class="form-select form-select-sm" style="min-width:155px;" onchange="this.form.submit()">
          <option value="">All Branches</option>
          <?php foreach ($branches as $b): ?>
          <option value="<?=h($b)?>" <?=$branch===$b?'selected':''?>><?=h($b)?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div>
        <div style="font-size:10.5px;font-weight:700;text-transform:uppercase;letter-spacing:.4px;color:#6b7280;margin-bottom:4px;">Year</div>
        <select name="year" class="form-select form-select-sm" style="min-width:115px;" onchange="this.form.submit()">
          <option value="">All Years</option>
          <?php foreach (array(1=>'1st Year',2=>'2nd Year',3=>'3rd Year') as $y=>$l): ?>
          <option value="<?=$y?>" <?=$year==$y?'selected':''?>><?=$l?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <?php if ($tab==='submitted'): ?>
      <div>
        <div style="font-size:10.5px;font-weight:700;text-transform:uppercase;letter-spacing:.4px;color:#6b7280;margin-bottom:4px;">Exam Type</div>
        <select name="exam_type" class="form-select form-select-sm" style="min-width:115px;" onchange="this.form.submit()">
          <option value="">All Types</option>
          <option value="Regular" <?=$examType==='Regular'?'selected':''?>>Regular</option>
          <option value="Back"    <?=$examType==='Back'?'selected':''?>>Back</option>
        </select>
      </div>
      <div>
        <div style="font-size:10.5px;font-weight:700;text-transform:uppercase;letter-spacing:.4px;color:#6b7280;margin-bottom:4px;">Status</div>
        <select name="status" class="form-select form-select-sm" style="min-width:115px;" onchange="this.form.submit()">
          <?php foreach(array('All','Pending','Approved','Rejected') as $o): ?>
          <option <?=$statusF===$o?'selected':''?>><?=$o?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <?php endif; ?>
      <div class="flex-grow-1">
        <div style="font-size:10.5px;font-weight:700;text-transform:uppercase;letter-spacing:.4px;color:#6b7280;margin-bottom:4px;">Search</div>
        <input type="text" name="search" class="form-control form-control-sm"
               placeholder="Name, roll number, serial..." value="<?=h($search)?>">
      </div>
      <div class="d-flex gap-1">
        <button type="submit" class="btn btn-sm btn-app"><i class="bi bi-funnel"></i></button>
        <a href="?tab=<?=h($tab)?>" class="btn btn-sm btn-outline-secondary"><i class="bi bi-x-lg"></i></a>
      </div>
    </form>
  </div>
</div>

<!-- Results Table -->
<div class="card">
  <div class="card-header d-flex justify-content-between align-items-center">
    <span>
      <?php if ($tab==='submitted'): ?>
      <i class="bi bi-journal-check me-2 text-success"></i>Submitted Exam Forms
      <?php else: ?>
      <i class="bi bi-journal-x me-2 text-danger"></i>Students Who Have NOT Submitted
      <?php endif; ?>
    </span>
    <span class="text-muted" style="font-size:12px;font-weight:500;"><?=count($rows)?> record(s)</span>
  </div>
  <div class="card-body p-0">

    <?php if (empty($rows)): ?>
    <div class="text-center py-5">
      <i class="bi bi-inbox" style="font-size:48px;color:#cbd5e1;display:block;margin-bottom:12px;"></i>
      <h6 class="text-muted">No records found</h6>
      <?php if ($tab==='not_submitted'): ?>
      <p class="text-muted small">All students may have submitted their exam forms!</p>
      <?php endif; ?>
    </div>

    <?php elseif ($tab==='submitted'): ?>
    <div class="table-responsive">
      <table class="table table-hover mb-0">
        <thead>
          <tr>
            <th>#</th><th>Serial</th><th>Student</th><th>Branch / Year</th>
            <th>Exam Type</th><th>Semester</th><th>Uploaded Files</th><th>Submitted</th>
            <th>Status</th><th style="min-width:100px;">Action</th>
          </tr>
        </thead>
        <tbody>
        <?php foreach ($rows as $i => $r): ?>
        <tr>
          <td class="text-muted small"><?=$i+1?></td>
          <td><code style="font-size:11px;"><?=h($r['serial_number'])?></code></td>
          <td>
            <div class="fw-600 small"><?=h($r['student_name'])?></div>
            <small class="text-muted"><?=h($r['roll_number'])?></small>
          </td>
          <td class="small">
            <?=h($r['branch'])?><br>
            <span class="text-muted"><?=yearLabel($r['year'])?></span>
          </td>
          <td>
            <span class="sbadge"
              style="background:<?=$r['exam_type']==='Regular'?'#e0e7ff':'#fef3c7'?>;
                     color:<?=$r['exam_type']==='Regular'?'#3730a3':'#92400e'?>;">
              <?=h($r['exam_type'])?>
            </span>
          </td>
          <td class="small"><?=h($r['semester'] ?: '—')?></td>
          <td>
            <?php
            $efExt = strtolower(pathinfo($r['exam_form_file'],PATHINFO_EXTENSION));
            $frExt = strtolower(pathinfo($r['fee_receipt_file'],PATHINFO_EXTENSION));
            ?>
            <div class="d-flex flex-column gap-1" style="min-width:120px;">
              <a href="<?=UPLOAD_URL?>exam_forms/<?=h($r['exam_form_file'])?>"
                 target="_blank"
                 style="font-size:11.5px;padding:3px 8px;border:1px solid #e2e8f0;border-radius:6px;background:#fff;color:#374151;text-decoration:none;display:flex;align-items:center;gap:5px;">
                <i class="bi <?=$efExt==='pdf'?'bi-file-earmark-pdf text-danger':'bi-image text-primary'?>"></i>
                Exam Form
                <i class="bi bi-box-arrow-up-right ms-auto" style="font-size:10px;"></i>
              </a>
              <a href="<?=UPLOAD_URL?>fee_receipts/<?=h($r['fee_receipt_file'])?>"
                 target="_blank"
                 style="font-size:11.5px;padding:3px 8px;border:1px solid #e2e8f0;border-radius:6px;background:#fff;color:#374151;text-decoration:none;display:flex;align-items:center;gap:5px;">
                <i class="bi <?=$frExt==='pdf'?'bi-file-earmark-pdf text-danger':'bi-image text-primary'?>"></i>
                Fee Receipt
                <i class="bi bi-box-arrow-up-right ms-auto" style="font-size:10px;"></i>
              </a>
            </div>
          </td>
          <td class="text-muted small"><?=date('d M Y',strtotime($r['created_at']))?></td>
          <td>
            <span class="sbadge sb-<?=strtolower($r['status'])?>"><?=$r['status']?></span>
            <?php if ($r['clerk_remark']): ?>
            <div class="mt-1" style="font-size:11px;color:#64748b;max-width:130px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;" title="<?=h($r['clerk_remark'])?>">
              <i class="bi bi-chat-quote"></i> <?=h(mb_substr($r['clerk_remark'],0,35)).(mb_strlen($r['clerk_remark'])>35?'…':'')?>
            </div>
            <?php endif; ?>
          </td>
          <td>
            <?php if ($r['status']==='Pending'): ?>
            <div class="d-flex gap-1">
              <button class="btn btn-sm btn-success"
                      onclick="openModal(<?=$r['id']?>,'<?=h(addslashes($r['student_name']))?>','approve')"
                      title="Approve">
                <i class="bi bi-check-lg"></i>
              </button>
              <button class="btn btn-sm btn-danger"
                      onclick="openModal(<?=$r['id']?>,'<?=h(addslashes($r['student_name']))?>','reject')"
                      title="Reject">
                <i class="bi bi-x-lg"></i>
              </button>
            </div>
            <?php else: ?>
            <span class="text-muted small">
              <i class="bi bi-person-check me-1"></i><?=h($r['clerk_name']??'—')?>
            </span>
            <?php endif; ?>
          </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <?php else: ?>
    <!-- Not submitted list -->
    <div class="table-responsive">
      <table class="table table-hover mb-0">
        <thead>
          <tr><th>#</th><th>Student Name</th><th>Roll Number</th><th>Branch</th><th>Year</th><th>Email</th><th>Status</th></tr>
        </thead>
        <tbody>
        <?php foreach ($rows as $i => $r): ?>
        <tr>
          <td class="text-muted small"><?=$i+1?></td>
          <td class="fw-600 small"><?=h($r['sname'])?></td>
          <td><code style="font-size:11.5px;"><?=h($r['roll_number'])?></code></td>
          <td class="small"><?=h($r['branch'])?></td>
          <td>
            <span class="sbadge sb-year<?=min($r['year'],3)?>"><?=yearLabel($r['year'])?></span>
          </td>
          <td class="text-muted small"><?=h($r['email'])?></td>
          <td>
            <span class="sbadge sb-rejected" style="font-size:11px;">
              <i class="bi bi-x-circle me-1"></i>Not Submitted
            </span>
          </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php endif; ?>

  </div>
</div>

<!-- Approve / Reject Modal -->
<div class="modal fade" id="actionModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 shadow-lg" style="border-radius:14px;overflow:hidden;">
      <div class="modal-header" id="modalHeader" style="border-bottom:none;padding:20px 24px 12px;">
        <h5 class="modal-title fw-700" id="modalTitle">Action</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form method="POST" id="actionForm">
        <input type="hidden" name="app_id"  id="modalAppId">
        <input type="hidden" name="action"  id="modalAction">
        <div class="modal-body" style="padding:8px 24px 20px;">
          <p class="text-muted mb-3" id="modalDesc" style="font-size:13.5px;"></p>
          <label class="form-label">
            Remark / Comment
            <span id="reqStar"   class="text-danger"  style="display:none;"> *</span>
            <span id="optNote"   class="text-muted"   style="font-size:12px;"> (optional)</span>
          </label>
          <textarea name="remark" id="modalRemark" class="form-control" rows="3"
                    placeholder="Enter remark or feedback for the student..."></textarea>
          <div class="form-text mt-1" id="remarkHint" style="font-size:12px;"></div>
        </div>
        <div class="modal-footer" style="border-top:1px solid #f1f5f9;padding:14px 24px;">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn px-4" id="modalBtn">Submit</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
function openModal(appId, studentName, action) {
    var hdr    = document.getElementById('modalHeader');
    var title  = document.getElementById('modalTitle');
    var desc   = document.getElementById('modalDesc');
    var btn    = document.getElementById('modalBtn');
    var reqS   = document.getElementById('reqStar');
    var optN   = document.getElementById('optNote');
    var hint   = document.getElementById('remarkHint');
    document.getElementById('modalAppId').value  = appId;
    document.getElementById('modalAction').value = action;
    document.getElementById('modalRemark').value = '';
    document.getElementById('modalRemark').style.borderColor = '';
    hint.textContent = '';

    if (action === 'approve') {
        hdr.style.background  = '#f0fdf4';
        title.innerHTML       = '<span style="color:#15803d;">&#10003; Approve Application</span>';
        desc.textContent      = 'Approve the exam form submitted by ' + studentName + '.';
        btn.className         = 'btn btn-success px-4';
        btn.textContent       = 'Approve';
        reqS.style.display    = 'none';
        optN.style.display    = '';
        hint.textContent      = 'Student will receive an approval notification.';
    } else {
        hdr.style.background  = '#fef2f2';
        title.innerHTML       = '<span style="color:#dc2626;">&#10007; Reject Application</span>';
        desc.textContent      = 'Reject the exam form submitted by ' + studentName + '. Please state the reason.';
        btn.className         = 'btn btn-danger px-4';
        btn.textContent       = 'Reject';
        reqS.style.display    = '';
        optN.style.display    = 'none';
        hint.textContent      = 'The student will see this remark on their Exam Status page.';
    }
    new bootstrap.Modal(document.getElementById('actionModal')).show();
}

document.getElementById('actionForm').addEventListener('submit', function(e) {
    if (document.getElementById('modalAction').value === 'reject') {
        var r = document.getElementById('modalRemark').value.trim();
        if (!r) {
            e.preventDefault();
            document.getElementById('modalRemark').style.borderColor = '#dc2626';
            document.getElementById('remarkHint').textContent = '⚠ Please provide a reason for rejection.';
            document.getElementById('remarkHint').style.color = '#dc2626';
        }
    }
});
document.getElementById('modalRemark').addEventListener('input', function() {
    this.style.borderColor = '';
    document.getElementById('remarkHint').style.color = '';
});
</script>

<?php include '../includes/footer.php'; ?>
