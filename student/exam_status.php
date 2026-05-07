<?php
require_once '../includes/auth.php';
requireLogin('student');

$db  = getDB();
$uid = $_SESSION['user_id'];

// Fetch all exam applications for this student
$stmt = $db->prepare(
    "SELECT e.*, u.name clerk_name
     FROM exam_applications e
     LEFT JOIN users u ON u.id = e.processed_by
     WHERE e.student_id = ?
     ORDER BY e.created_at DESC"
);
$stmt->execute(array($uid));
$apps = $stmt->fetchAll();

// Stats
$stats = $db->prepare(
    "SELECT
        COUNT(*) total,
        SUM(status='Pending')  pending,
        SUM(status='Approved') approved,
        SUM(status='Rejected') rejected
     FROM exam_applications WHERE student_id = ?"
);
$stats->execute(array($uid));
$st = $stats->fetch();

$pageTitle = 'My Exam Form Applications';
$role      = 'student';
include '../includes/header.php';
?>

<?php if (isset($_GET['msg'])): ?>
<div class="alert alert-success alert-dismissible fade show">
    <i class="bi bi-check-circle me-2"></i><?= h($_GET['msg']) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<div class="page-header mb-4">
    <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
        <div>
            <h1>My Exam Form Applications</h1>
            <p>Track the status of your submitted exam forms and view clerk remarks.</p>
        </div>
        <a href="<?= APP_URL ?>/student/exam_apply.php" class="btn btn-app">
            <i class="bi bi-plus-lg me-1"></i>New Application
        </a>
    </div>
</div>

<!-- Stats -->
<div class="row g-3 mb-4">
    <?php foreach (array(
        array('Total Submitted', $st['total']??0,    'bi-journal-text',  '#e0e7ff','#3730a3'),
        array('Pending',         $st['pending']??0,  'bi-hourglass-split','#fef3c7','#92400e'),
        array('Approved',        $st['approved']??0, 'bi-check-circle',  '#dcfce7','#065f46'),
        array('Rejected',        $st['rejected']??0, 'bi-x-circle',      '#fee2e2','#991b1b'),
    ) as $c): ?>
    <div class="col-6 col-md-3">
        <div class="stat-card">
            <div class="d-flex align-items-center gap-3">
                <div class="stat-icon" style="background:<?= $c[3] ?>;color:<?= $c[4] ?>">
                    <i class="bi <?= $c[2] ?>"></i>
                </div>
                <div>
                    <div class="stat-label"><?= $c[0] ?></div>
                    <div class="stat-value"><?= $c[1] ?></div>
                </div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<?php if (empty($apps)): ?>
<div class="card">
    <div class="card-body text-center py-5">
        <i class="bi bi-journal-x" style="font-size:52px;color:#cbd5e1;display:block;margin-bottom:16px;"></i>
        <h5 class="text-muted fw-600">No exam form applications yet</h5>
        <p class="text-muted small">Submit your exam form and fee receipt to get started.</p>
        <a href="<?= APP_URL ?>/student/exam_apply.php" class="btn btn-app mt-2">
            <i class="bi bi-plus-lg me-1"></i>Apply Now
        </a>
    </div>
</div>
<?php else: ?>

<?php foreach ($apps as $a): ?>
<div class="card mb-3">
    <div class="card-body">
        <div class="row g-3 align-items-start">

            <!-- Status badge + serial -->
            <div class="col-sm-4 col-md-3">
                <div class="text-muted" style="font-size:11px;font-weight:600;text-transform:uppercase;letter-spacing:.4px;margin-bottom:4px;">Serial No.</div>
                <code style="font-size:12px;"><?= h($a['serial_number']) ?></code>
                <div class="mt-2">
                    <?php
                    $statusConfig = array(
                        'Pending'  => array('sb-pending',  '⏳', 'Waiting for clerk review'),
                        'Approved' => array('sb-approved', '✅', 'Approved by clerk'),
                        'Rejected' => array('sb-rejected', '❌', 'Rejected by clerk'),
                    );
                    $sc = $statusConfig[$a['status']] ?? array('sb-pending','⏳','');
                    ?>
                    <span class="sbadge <?= $sc[0] ?>" style="font-size:13px;">
                        <?= $sc[1] ?> <?= $a['status'] ?>
                    </span>
                </div>
            </div>

            <!-- Details -->
            <div class="col-sm-8 col-md-5">
                <div class="row g-2">
                    <?php if($a['semester']): ?>
                    <div class="col-6">
                        <div class="text-muted" style="font-size:11px;font-weight:600;text-transform:uppercase;letter-spacing:.4px;">Semester</div>
                        <div class="mt-1 fw-600 small"><?= h($a['semester']) ?></div>
                    </div>
                    <?php endif; ?>
                    <div class="col-6">
                        <div class="text-muted" style="font-size:11px;font-weight:600;text-transform:uppercase;letter-spacing:.4px;">Exam Type</div>
                        <div class="mt-1">
                            <span class="sbadge" style="background:<?= $a['exam_type']==='Regular'?'#e0e7ff':'#fef3c7' ?>;color:<?= $a['exam_type']==='Regular'?'#3730a3':'#92400e' ?>;">
                                <?= h($a['exam_type']) ?>
                            </span>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="text-muted" style="font-size:11px;font-weight:600;text-transform:uppercase;letter-spacing:.4px;">Submitted</div>
                        <div class="fw-500 small mt-1"><?= date('d M Y', strtotime($a['created_at'])) ?></div>
                    </div>
                    <?php if ($a['processed_at']): ?>
                    <div class="col-6">
                        <div class="text-muted" style="font-size:11px;font-weight:600;text-transform:uppercase;letter-spacing:.4px;">Processed On</div>
                        <div class="fw-500 small mt-1"><?= date('d M Y', strtotime($a['processed_at'])) ?></div>
                    </div>
                    <?php endif; ?>
                    <?php if ($a['clerk_name']): ?>
                    <div class="col-6">
                        <div class="text-muted" style="font-size:11px;font-weight:600;text-transform:uppercase;letter-spacing:.4px;">Processed By</div>
                        <div class="fw-500 small mt-1"><?= h($a['clerk_name']) ?></div>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Clerk Remark -->
                <?php if ($a['clerk_remark']): ?>
                <div class="mt-3 p-3 rounded-3" style="background:<?= $a['status']==='Approved'?'#f0fdf4':'#fef2f2' ?>;border:1px solid <?= $a['status']==='Approved'?'#bbf7d0':'#fecaca' ?>;">
                    <div style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.4px;color:<?= $a['status']==='Approved'?'#15803d':'#dc2626' ?>;margin-bottom:4px;">
                        <i class="bi bi-chat-quote me-1"></i>Clerk's Remark
                    </div>
                    <div style="font-size:13.5px;color:#374151;"><?= nl2br(h($a['clerk_remark'])) ?></div>
                </div>
                <?php elseif ($a['status'] === 'Pending'): ?>
                <div class="mt-3 p-3 rounded-3" style="background:#fffbeb;border:1px solid #fde68a;">
                    <p class="small mb-0" style="color:#92400e;">
                        <i class="bi bi-hourglass-split me-1"></i>
                        Your application is under review. You will be notified once processed.
                    </p>
                </div>
                <?php endif; ?>
            </div>

            <!-- Uploaded Files -->
            <div class="col-md-4">
                <div class="text-muted mb-2" style="font-size:11px;font-weight:600;text-transform:uppercase;letter-spacing:.4px;">Uploaded Files</div>
                <?php
                $examExt = strtolower(pathinfo($a['exam_form_file'], PATHINFO_EXTENSION));
                $feeExt  = strtolower(pathinfo($a['fee_receipt_file'], PATHINFO_EXTENSION));
                ?>
                <div class="d-flex flex-column gap-2">
                    <a href="<?= UPLOAD_URL ?>exam_forms/<?= h($a['exam_form_file']) ?>"
                       target="_blank"
                       class="btn btn-sm btn-outline-secondary d-flex align-items-center gap-2">
                        <i class="bi <?= $examExt==='pdf'?'bi-file-earmark-pdf text-danger':'bi-image text-primary' ?>"></i>
                        <span>View Exam Form</span>
                        <i class="bi bi-box-arrow-up-right ms-auto" style="font-size:11px;"></i>
                    </a>
                    <a href="<?= UPLOAD_URL ?>fee_receipts/<?= h($a['fee_receipt_file']) ?>"
                       target="_blank"
                       class="btn btn-sm btn-outline-secondary d-flex align-items-center gap-2">
                        <i class="bi <?= $feeExt==='pdf'?'bi-file-earmark-pdf text-danger':'bi-image text-primary' ?>"></i>
                        <span>View Fee Receipt</span>
                        <i class="bi bi-box-arrow-up-right ms-auto" style="font-size:11px;"></i>
                    </a>
                </div>
            </div>

        </div>
    </div>
</div>
<?php endforeach; ?>

<?php endif; ?>

<?php include '../includes/footer.php'; ?>
