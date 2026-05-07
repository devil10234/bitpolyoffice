<?php
require_once '../includes/auth.php';
requireLogin('admin');
$db=getDB(); $success=$error='';

if($_SERVER['REQUEST_METHOD']==='POST'){
    $act=$_POST['action']??'';

    if($act==='update_info'){
        $fields=array('college_name','college_address','college_phone','college_email','principal_salutation','principal_name','app_name','support_email','footer_text');
        foreach($fields as $f){
            $val=trim($_POST[$f]??'');
            $db->prepare("UPDATE settings SET setting_val=? WHERE setting_key=?")->execute(array($val,$f));
        }
        $success='Settings updated successfully!';
    }

    if($act==='upload_logo'){
        $file=handleUpload('college_logo','logos',array('jpg','jpeg','png'));
        if($file===null){$error='Please select a logo image.';}
        elseif($file===false){$error='Invalid file. JPG/PNG only, max 5MB.';}
        else{
            // Delete old logo
            $old=$db->query("SELECT setting_val FROM settings WHERE setting_key='college_logo'")->fetchColumn();
            if($old && file_exists(UPLOAD_DIR.'logos/'.$old)) unlink(UPLOAD_DIR.'logos/'.$old);
            $db->prepare("UPDATE settings SET setting_val=? WHERE setting_key='college_logo'")->execute(array($file));
            $success='College logo uploaded!';
        }
    }

    if($act==='upload_signature'){
        $file=handleUpload('principal_signature','signatures',array('jpg','jpeg','png'));
        if($file===null){$error='Please select a signature image.';}
        elseif($file===false){$error='Invalid file. JPG/PNG only, max 2MB.';}
        else{
            $old=$db->query("SELECT setting_val FROM settings WHERE setting_key='principal_signature'")->fetchColumn();
            if($old && file_exists(UPLOAD_DIR.'signatures/'.$old)) unlink(UPLOAD_DIR.'signatures/'.$old);
            $db->prepare("UPDATE settings SET setting_val=? WHERE setting_key='principal_signature'")->execute(array($file));
            $success='Principal signature uploaded!';
        }
    }
}

// Load all settings
$settings=array();
foreach($db->query("SELECT setting_key,setting_val FROM settings")->fetchAll() as $row){
    $settings[$row['setting_key']]=$row['setting_val'];
}
$logoFile=$settings['college_logo']??'';
$sigFile=$settings['principal_signature']??'';

$pageTitle='College Settings'; $role='admin';
include '../includes/header.php';
?>
<?php if($success):?><div class="alert alert-success alert-dismissible fade show"><i class="bi bi-check-circle me-2"></i><?=h($success)?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div><?php endif;?>
<?php if($error):?><div class="alert alert-danger alert-dismissible fade show"><i class="bi bi-exclamation-circle me-2"></i><?=h($error)?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div><?php endif;?>

<div class="page-header mb-4"><h1>College Settings</h1><p>Manage branding, principal info, and app configuration</p></div>

<div class="row g-4">
  <!-- General Settings -->
  <div class="col-lg-8">
    <div class="card">
      <div class="card-header"><i class="bi bi-gear me-2"></i>General Settings</div>
      <div class="card-body">
        <form method="POST">
          <input type="hidden" name="action" value="update_info">
          <div class="row g-3">
            <div class="col-12"><h6 class="text-muted" style="font-size:11px;text-transform:uppercase;letter-spacing:.5px;">App Branding</h6></div>
            <div class="col-md-6"><label class="form-label">App Name</label><input type="text" name="app_name" class="form-control" value="<?=h($settings['app_name']??'BitPolyOffice')?>"></div>
            <div class="col-md-6"><label class="form-label">Support Email</label><input type="email" name="support_email" class="form-control" value="<?=h($settings['support_email']??'')?>"></div>
            <div class="col-12"><label class="form-label">Footer Text</label><input type="text" name="footer_text" class="form-control" value="<?=h($settings['footer_text']??'')?>"><div class="form-text">HTML allowed. E.g.: &amp;copy; Copyright Devendra Thawari</div></div>

            <div class="col-12"><hr><h6 class="text-muted" style="font-size:11px;text-transform:uppercase;letter-spacing:.5px;">College Information</h6></div>
            <div class="col-12"><label class="form-label">College Name</label><input type="text" name="college_name" class="form-control" value="<?=h($settings['college_name']??'')?>"></div>
            <div class="col-12"><label class="form-label">College Address</label><input type="text" name="college_address" class="form-control" value="<?=h($settings['college_address']??'')?>"></div>
            <div class="col-md-6"><label class="form-label">Phone</label><input type="text" name="college_phone" class="form-control" value="<?=h($settings['college_phone']??'')?>"></div>
            <div class="col-md-6"><label class="form-label">Email</label><input type="email" name="college_email" class="form-control" value="<?=h($settings['college_email']??'')?>"></div>

            <div class="col-12"><hr><h6 class="text-muted" style="font-size:11px;text-transform:uppercase;letter-spacing:.5px;">Principal Details</h6></div>
            <div class="col-md-4">
              <label class="form-label">Salutation</label>
              <select name="principal_salutation" class="form-select">
                <?php foreach(array('Dr.','Prof.','Mr.','Mrs.','Ms.') as $sal):?>
                <option <?=($settings['principal_salutation']??'')===$sal?'selected':''?>><?=$sal?></option>
                <?php endforeach;?>
              </select>
            </div>
            <div class="col-md-8"><label class="form-label">Principal Name</label><input type="text" name="principal_name" class="form-control" value="<?=h($settings['principal_name']??'')?>"></div>
          </div>
          <div class="mt-4">
            <button type="submit" class="btn btn-app"><i class="bi bi-check2 me-2"></i>Save Settings</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- Logo & Signature -->
  <div class="col-lg-4">
    <!-- College Logo -->
    <div class="card mb-4">
      <div class="card-header"><i class="bi bi-image me-2"></i>College Logo</div>
      <div class="card-body">
        <?php if($logoFile):?>
        <div class="text-center mb-3">
          <img src="<?=APP_URL?>/uploads/logos/<?=h($logoFile)?>" style="max-height:80px;max-width:100%;object-fit:contain;border:1px solid #e2e8f0;border-radius:8px;padding:8px;">
          <p class="text-muted small mt-2">Current logo</p>
        </div>
        <?php endif;?>
        <form method="POST" enctype="multipart/form-data">
          <input type="hidden" name="action" value="upload_logo">
          <input type="file" name="college_logo" class="form-control mb-3" accept=".jpg,.jpeg,.png">
          <div class="form-text mb-2">JPG or PNG. Recommended: 200×200px</div>
          <button type="submit" class="btn btn-app btn-sm w-100"><i class="bi bi-upload me-1"></i>Upload Logo</button>
        </form>
      </div>
    </div>

    <!-- Principal Signature -->
    <div class="card">
      <div class="card-header"><i class="bi bi-pen me-2"></i>Principal Signature</div>
      <div class="card-body">
        <?php if($sigFile):?>
        <div class="text-center mb-3">
          <img src="<?=APP_URL?>/uploads/signatures/<?=h($sigFile)?>" style="max-height:60px;max-width:100%;object-fit:contain;border:1px solid #e2e8f0;border-radius:8px;padding:6px;">
          <p class="text-muted small mt-2">Current signature</p>
        </div>
        <?php endif;?>
        <form method="POST" enctype="multipart/form-data">
          <input type="hidden" name="action" value="upload_signature">
          <input type="file" name="principal_signature" class="form-control mb-3" accept=".jpg,.jpeg,.png">
          <div class="form-text mb-2">JPG or PNG with white/transparent background</div>
          <button type="submit" class="btn btn-app btn-sm w-100"><i class="bi bi-upload me-1"></i>Upload Signature</button>
        </form>
      </div>
    </div>
  </div>
</div>

<?php include '../includes/footer.php'; ?>
