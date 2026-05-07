<?php
require_once '../includes/auth.php';
requireLogin('student');
$db=$db2=getDB();
$docs=$db->query("SELECT d.*,u.name uploader FROM documents d JOIN users u ON u.id=d.uploaded_by WHERE d.is_active=1 ORDER BY d.created_at DESC")->fetchAll();
$pageTitle='Documents'; $role='student';
include '../includes/header.php';
?>
<div class="page-header mb-4"><h1>Documents</h1><p>Official documents shared by the college administration</p></div>
<div class="row g-3">
  <?php if(empty($docs)):?>
  <div class="col-12"><div class="card"><div class="card-body text-center py-5 text-muted"><i class="bi bi-folder2-open" style="font-size:48px;opacity:.25;display:block;margin-bottom:12px;"></i><h6>No documents available</h6></div></div></div>
  <?php else: foreach($docs as $d):
    $icon=$d['file_type']==='pdf'?'bi-file-earmark-pdf text-danger':'bi-file-earmark-image text-primary';
    $url=APP_URL.'/uploads/documents/'.h($d['filename']);
  ?>
  <div class="col-md-4">
    <div class="card h-100">
      <div class="card-body">
        <div class="d-flex align-items-start gap-3">
          <i class="bi <?=$icon?>" style="font-size:32px;flex-shrink:0;"></i>
          <div>
            <h6 class="fw-600 mb-1"><?=h($d['title'])?></h6>
            <p class="text-muted small mb-2">Uploaded by <?=h($d['uploader'])?></p>
            <p class="text-muted small mb-3"><?=date('d M Y',strtotime($d['created_at']))?></p>
            <a href="<?=$url?>" target="_blank" class="btn btn-sm btn-app"><i class="bi bi-eye me-1"></i>View / Download</a>
          </div>
        </div>
      </div>
    </div>
  </div>
  <?php endforeach; endif;?>
</div>
<?php include '../includes/footer.php'; ?>
