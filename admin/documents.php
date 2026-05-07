<?php
require_once '../includes/auth.php';
requireLogin('admin');
$db=getDB(); $uid=$_SESSION['user_id']; $error=$success='';

if($_SERVER['REQUEST_METHOD']==='POST'){
    $act=$_POST['action']??'';
    if($act==='upload'){
        $title=trim($_POST['title']??'');
        if(!$title){$error='Document title required.';}
        else{
            $file=handleUpload('doc_file','documents',array('jpg','jpeg','png','pdf'));
            if($file===null){$error='Please select a file.';}
            elseif($file===false){$error='Invalid file. JPG, PNG, or PDF. Max 5MB.';}
            else{
                $ext=strtolower(pathinfo($file,PATHINFO_EXTENSION));
                $type=$ext==='pdf'?'pdf':'image';
                $db->prepare("INSERT INTO documents (title,filename,file_type,uploaded_by) VALUES (?,?,?,?)")->execute(array($title,$file,$type,$uid));
                $success="Document '$title' uploaded!";
            }
        }
    }
    if($act==='toggle'){
        $db->prepare("UPDATE documents SET is_active=1-is_active WHERE id=?")->execute(array((int)$_POST['doc_id']));
        $success='Document visibility updated.';
    }
    if($act==='delete'){
        $did=(int)$_POST['doc_id'];
        $doc=$db->prepare("SELECT filename FROM documents WHERE id=?"); $doc->execute(array($did)); $d=$doc->fetch();
        if($d){
            $fp=UPLOAD_DIR.'documents/'.$d['filename'];
            if(file_exists($fp)) unlink($fp);
            $db->prepare("DELETE FROM documents WHERE id=?")->execute(array($did));
        }
        $success='Document deleted.';
    }
}

$docs=$db->query("SELECT d.*,u.name uploader FROM documents d JOIN users u ON u.id=d.uploaded_by ORDER BY d.created_at DESC")->fetchAll();
$pageTitle='Manage Documents'; $role='admin';
include '../includes/header.php';
?>
<?php if($success):?><div class="alert alert-success alert-dismissible fade show"><i class="bi bi-check-circle me-2"></i><?=h($success)?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div><?php endif;?>
<?php if($error):?><div class="alert alert-danger alert-dismissible fade show"><i class="bi bi-exclamation-circle me-2"></i><?=h($error)?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div><?php endif;?>

<div class="page-header mb-4">
  <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
    <div><h1>Documents</h1><p>Upload documents visible to students and clerks</p></div>
    <button class="btn btn-app" data-bs-toggle="modal" data-bs-target="#uploadModal"><i class="bi bi-upload me-1"></i>Upload Document</button>
  </div>
</div>

<div class="row g-3">
  <?php if(empty($docs)):?>
  <div class="col-12"><div class="card"><div class="card-body text-center py-5 text-muted"><h6>No documents uploaded</h6></div></div></div>
  <?php else: foreach($docs as $d):
    $icon=$d['file_type']==='pdf'?'bi-file-earmark-pdf text-danger':'bi-file-earmark-image text-primary';
  ?>
  <div class="col-md-4">
    <div class="card h-100" style="border-left:4px solid <?=$d['is_active']?'#c9a84c':'#e2e8f0'?>;">
      <div class="card-body">
        <div class="d-flex align-items-start gap-3">
          <i class="bi <?=$icon?>" style="font-size:28px;flex-shrink:0;"></i>
          <div class="flex-grow-1">
            <h6 class="fw-600 mb-1"><?=h($d['title'])?><?php if(!$d['is_active']):?><span class="sbadge sb-inactive ms-1" style="font-size:10px;">Hidden</span><?php endif;?></h6>
            <p class="text-muted small mb-2"><?=date('d M Y',strtotime($d['created_at']))?></p>
            <div class="d-flex gap-1 flex-wrap">
              <a href="<?=APP_URL?>/uploads/documents/<?=h($d['filename'])?>" target="_blank" class="btn btn-sm btn-app py-1 px-2"><i class="bi bi-eye"></i></a>
              <form method="POST" class="d-inline">
                <input type="hidden" name="action" value="toggle"><input type="hidden" name="doc_id" value="<?=$d['id']?>">
                <button type="submit" class="btn btn-sm btn-outline-secondary py-1 px-2"><i class="bi <?=$d['is_active']?'bi-eye-slash':'bi-eye'?>"></i></button>
              </form>
              <form method="POST" class="d-inline" onsubmit="return confirm('Delete?')">
                <input type="hidden" name="action" value="delete"><input type="hidden" name="doc_id" value="<?=$d['id']?>">
                <button type="submit" class="btn btn-sm btn-outline-danger py-1 px-2"><i class="bi bi-trash"></i></button>
              </form>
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
  <div class="modal-dialog">
    <div class="modal-content border-0 shadow">
      <div class="modal-header"><h5 class="modal-title fw-600">Upload Document</h5><button class="btn-close" data-bs-dismiss="modal"></button></div>
      <form method="POST" enctype="multipart/form-data"><input type="hidden" name="action" value="upload">
        <div class="modal-body">
          <div class="mb-3"><label class="form-label">Document Title <span class="text-danger">*</span></label><input type="text" name="title" class="form-control" required placeholder="e.g. Semester Schedule 2024-25"></div>
          <div class="mb-3"><label class="form-label">File <span class="text-danger">*</span></label><input type="file" name="doc_file" class="form-control" accept=".jpg,.jpeg,.png,.pdf"><div class="form-text">JPG, PNG or PDF. Max 5MB.</div></div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-app"><i class="bi bi-upload me-1"></i>Upload</button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php include '../includes/footer.php'; ?>
