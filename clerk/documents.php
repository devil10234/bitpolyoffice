<?php
require_once '../includes/auth.php';
requireLogin('clerk');
$db = getDB();

// Handle delete (soft-delete)
if ($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['action']??'')==='delete') {
    $did = (int)($_POST['doc_id']??0);
    // Only allow deleting documents uploaded by this clerk
    $db->prepare("UPDATE documents SET is_active=0 WHERE id=? AND uploaded_by=?")
       ->execute(array($did,$_SESSION['user_id']));
    redirect(APP_URL.'/clerk/documents.php','Document removed.');
}

// Handle upload
if ($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['action']??'')==='upload') {
    $title = trim($_POST['title']??'');
    if (!$title) {
        $err = 'Title is required.';
    } else {
        $file = handleUpload('doc_file','documents',array('pdf','jpg','jpeg','png','docx','xlsx'));
        if (!$file) {
            $err = 'Invalid file. Allowed: PDF, JPG, PNG, DOCX, XLSX. Max 5MB.';
        } else {
            $ext = strtolower(pathinfo($file,PATHINFO_EXTENSION));
            $db->prepare("INSERT INTO documents (title,filename,file_type,uploaded_by) VALUES (?,?,?,?)")
               ->execute(array($title,$file,$ext,$_SESSION['user_id']));
            redirect(APP_URL.'/clerk/documents.php','Document uploaded successfully.');
        }
    }
}

$docs = $db->query("SELECT d.*,u.name uploader FROM documents d JOIN users u ON u.id=d.uploaded_by WHERE d.is_active=1 ORDER BY d.created_at DESC")->fetchAll();
$myUid = $_SESSION['user_id'];
$pageTitle = 'Documents'; $role = 'clerk';
include '../includes/header.php';
?>

<?php if(isset($_GET['msg'])):?><div class="alert alert-success alert-dismissible fade show"><i class="bi bi-check-circle me-2"></i><?=h($_GET['msg'])?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div><?php endif;?>
<?php if(isset($err)):?><div class="alert alert-danger alert-dismissible fade show"><i class="bi bi-exclamation-circle me-2"></i><?=h($err)?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div><?php endif;?>

<div class="page-header mb-4">
  <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
    <div><h1>Documents</h1><p>View and manage shared documents. You can delete documents you uploaded.</p></div>
    <button class="btn btn-app" data-bs-toggle="modal" data-bs-target="#uploadModal">
      <i class="bi bi-cloud-upload me-1"></i>Upload Document
    </button>
  </div>
</div>

<div class="row g-3">
  <?php if(empty($docs)):?>
  <div class="col-12"><div class="card"><div class="card-body text-center py-5 text-muted"><i class="bi bi-folder2-open" style="font-size:48px;display:block;margin-bottom:10px;"></i><h6>No documents available</h6></div></div></div>
  <?php else: foreach($docs as $d):
    $ext   = $d['file_type'];
    $icon  = $ext==='pdf'?'bi-file-earmark-pdf text-danger':($ext==='docx'?'bi-file-earmark-word text-primary':'bi-file-earmark-image text-success');
    $isOwn = $d['uploaded_by']==$myUid;
  ?>
  <div class="col-md-4">
    <div class="card h-100">
      <div class="card-body">
        <div class="d-flex align-items-start gap-3">
          <i class="bi <?=$icon?>" style="font-size:32px;flex-shrink:0;"></i>
          <div class="flex-grow-1 min-width-0">
            <h6 class="fw-600 mb-1" style="word-break:break-word;"><?=h($d['title'])?></h6>
            <p class="text-muted small mb-1"><?=date('d M Y',strtotime($d['created_at']))?></p>
            <p class="text-muted small mb-3" style="font-size:11px;">By: <?=h($d['uploader'])?></p>
            <div class="d-flex gap-2 flex-wrap">
              <a href="<?=APP_URL?>/uploads/documents/<?=h($d['filename'])?>" target="_blank" class="btn btn-sm btn-app"><i class="bi bi-eye me-1"></i>View</a>
              <?php if($isOwn):?>
              <form method="POST" class="d-inline" onsubmit="return confirm('Delete this document?')">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="doc_id" value="<?=$d['id']?>">
                <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
              </form>
              <?php endif;?>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
  <?php endforeach; endif;?>
</div>

<!-- Upload Modal -->
<div class="modal fade" id="uploadModal" tabindex="-1">
  <div class="modal-dialog"><div class="modal-content border-0 shadow">
    <div class="modal-header"><h5 class="modal-title fw-600"><i class="bi bi-cloud-upload me-2"></i>Upload Document</h5><button class="btn-close" data-bs-dismiss="modal"></button></div>
    <form method="POST" enctype="multipart/form-data">
      <input type="hidden" name="action" value="upload">
      <div class="modal-body row g-3">
        <div class="col-12"><label class="form-label">Document Title *</label><input type="text" name="title" class="form-control" required placeholder="e.g. Syllabus 2024-25"></div>
        <div class="col-12"><label class="form-label">File *</label><input type="file" name="doc_file" class="form-control" required accept=".pdf,.jpg,.jpeg,.png,.docx,.xlsx"><div class="form-text">PDF, JPG, PNG, DOCX, XLSX · Max 5MB</div></div>
      </div>
      <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-app">Upload</button></div>
    </form>
  </div></div>
</div>

<?php include '../includes/footer.php'; ?>
