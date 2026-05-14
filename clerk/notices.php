<?php
require_once '../includes/auth.php';
requireLogin('clerk');
$db=getDB(); $uid=$_SESSION['user_id'];
$error=$success='';

if($_SERVER['REQUEST_METHOD']==='POST'){
    $act=$_POST['action']??'';
    if($act==='add'){
        $title=trim($_POST['title']??''); $content=trim($_POST['content']??'');
        $sendEmail = isset($_POST['send_email']) ? 1 : 0;
        
        if(!$title||!$content){$error='Title and content required.';}
        else{
            $db->prepare("INSERT INTO notices (title,content,notice_date,created_by,sent_by,email_sent) VALUES (?,?,CURDATE(),?,?,?)")
               ->execute(array($title,$content,$uid,$uid,$sendEmail));
            $noticeId = $db->lastInsertId();
            
            // Send email to all active students if checkbox is checked
            if ($sendEmail) {
                $students = $db->query("SELECT u.email, u.name FROM users u WHERE u.role='student' AND u.is_active=1 AND u.email!='' AND u.email IS NOT NULL")->fetchAll();
                
                if (!empty($students)) {
                    $mailer = new Mailer();
                    $emailsSent = 0;
                    $emailsFailed = 0;
                    
                    foreach ($students as $student) {
                        $to = $student['email'];
                        $studentName = $student['name'];
                        
                        $subject = "New Notice: " . $title;
                        
                        // Create HTML email body for better formatting
                        $htmlMessage = "<html><body style=\"font-family: Arial, sans-serif; color: #333; line-height: 1.6;\">";
                        $htmlMessage .= "<div style=\"max-width: 600px; margin: 0 auto;\">";
                        $htmlMessage .= "<h2 style=\"color: #2c3e50; border-bottom: 2px solid #3498db; padding-bottom: 10px;\">New Notice</h2>";
                        $htmlMessage .= "<p style=\"margin-top: 20px;\">Dear <strong>" . htmlspecialchars($studentName) . "</strong>,</p>";
                        $htmlMessage .= "<p>A new notice has been posted in your portal:</p>";
                        $htmlMessage .= "<div style=\"background: #f5f5f5; padding: 15px; border-left: 4px solid #3498db; margin: 20px 0;\">";
                        $htmlMessage .= "<h3 style=\"margin-top: 0; color: #2c3e50;\">" . htmlspecialchars($title) . "</h3>";
                        $htmlMessage .= "<p>" . nl2br(htmlspecialchars($content)) . "</p>";
                        $htmlMessage .= "</div>";
                        $htmlMessage .= "<p style=\"margin-top: 20px; font-size: 12px; color: #666;\">";
                        $htmlMessage .= "<strong>Posted by:</strong> " . htmlspecialchars($_SESSION['user_name']) . "<br>";
                        $htmlMessage .= "<strong>Date:</strong> " . date('d M Y H:i') . "<br>";
                        $htmlMessage .= "</p>";
                        $htmlMessage .= "<p style=\"margin-top: 30px; padding-top: 15px; border-top: 1px solid #ddd; font-size: 12px; color: #666;\">";
                        $htmlMessage .= "Please login to your portal for more details and updates.<br>";
                        $htmlMessage .= "If you have any questions, please contact your clerk.<br>";
                        $htmlMessage .= "<br>Regards,<br>";
                        $htmlMessage .= "<strong>" . htmlspecialchars(getSetting('college_name', 'BitPolyOffice')) . "</strong>";
                        $htmlMessage .= "</p>";
                        $htmlMessage .= "</div></body></html>";
                        
                        if ($mailer->send($to, $subject, $htmlMessage, true)) {
                            $emailsSent++;
                        } else {
                            $emailsFailed++;
                        }
                    }
                    
                    $db->prepare("INSERT INTO audit_logs (ref_id, ref_type, action, performed_by, performed_name, performed_role, remarks) VALUES (?, ?, ?, ?, ?, ?, ?)")
                       ->execute([$noticeId, 'notice', 'Notice Posted with Email', $uid, $_SESSION['user_name'], 'clerk', "Sent: $emailsSent, Failed: $emailsFailed"]);
                    
                    if ($emailsSent > 0) {
                        $success = "Notice posted and sent to <strong>$emailsSent student" . ($emailsSent === 1 ? "" : "s") . "</strong>!";
                        if ($emailsFailed > 0) {
                            $success .= " <span style=\"color: #f39c12;\">($emailsFailed failed - check SMTP settings)</span>";
                        }
                    } else {
                        $error = "Notice posted but emails failed to send. Check your server's mail configuration or SMTP settings in <code>includes/config.php</code>.";
                    }
                } else {
                    $success = "Notice posted! (No active students found to email)";
                    $db->prepare("INSERT INTO audit_logs (ref_id, ref_type, action, performed_by, performed_name, performed_role) VALUES (?, ?, ?, ?, ?, ?)")
                       ->execute([$noticeId, 'notice', 'Notice Posted', $uid, $_SESSION['user_name'], 'clerk']);
                }
            } else {
                $db->prepare("INSERT INTO audit_logs (ref_id, ref_type, action, performed_by, performed_name, performed_role) VALUES (?, ?, ?, ?, ?, ?)")
                   ->execute([$noticeId, 'notice', 'Notice Posted', $uid, $_SESSION['user_name'], 'clerk']);
                $success = 'Notice posted!';
            }
        }
    }
    if($act==='delete'){
        $nid=(int)($_POST['notice_id']??0);
        $db->prepare("DELETE FROM notices WHERE id=? AND created_by=?")->execute(array($nid,$uid));
        $success='Notice deleted.';
    }
    if($act==='toggle'){
        $nid=(int)($_POST['notice_id']??0);
        $db->prepare("UPDATE notices SET is_active=1-is_active WHERE id=? AND created_by=?")->execute(array($nid,$uid));
        $success='Notice updated.';
    }
}

$notices=$db->query("SELECT n.*,u.name author FROM notices n JOIN users u ON u.id=n.created_by ORDER BY n.created_at DESC")->fetchAll();
$pageTitle='Notice Board'; $role='clerk';
include '../includes/header.php';
?>
<?php if($success):?><div class="alert alert-success alert-dismissible fade show"><i class="bi bi-check-circle me-2"></i><?=h($success)?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div><?php endif;?>
<?php if($error):?><div class="alert alert-danger alert-dismissible fade show"><i class="bi bi-exclamation-circle me-2"></i><?=h($error)?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div><?php endif;?>

<div class="page-header mb-4">
  <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
    <div><h1>Notice Board</h1><p>Post notices visible to all students</p></div>
    <button class="btn btn-app" data-bs-toggle="modal" data-bs-target="#addNoticeModal"><i class="bi bi-plus-lg me-1"></i>Post Notice</button>
  </div>
</div>

<div class="row g-3">
  <?php if(empty($notices)):?>
  <div class="col-12"><div class="card"><div class="card-body text-center py-5 text-muted"><i class="bi bi-megaphone" style="font-size:48px;opacity:.25;display:block;margin-bottom:12px;"></i><h6>No notices posted</h6></div></div></div>
  <?php else: foreach($notices as $n):?>
  <div class="col-md-6">
    <div class="card" style="border-left:4px solid <?=$n['is_active']?'#c9a84c':'#e2e8f0'?>;">
      <div class="card-body">
        <div class="d-flex justify-content-between align-items-start">
          <div class="flex-grow-1">
            <h6 class="fw-600 mb-1"><?=h($n['title'])?><?php if(!$n['is_active']):?><span class="sbadge sb-inactive ms-2" style="font-size:10px;">Hidden</span><?php endif;?></h6>
            <p class="text-muted small mb-2"><?=nl2br(h($n['content']))?></p>
            <small class="text-muted" style="font-size:11px;">— <?=h($n['author'])?> &nbsp;|&nbsp; <?=date('d M Y H:i',strtotime($n['created_at']))?></small>
          </div>
          <?php if($n['created_by']==$uid):?>
          <div class="d-flex gap-1 ms-2">
            <form method="POST" class="d-inline">
              <input type="hidden" name="action" value="toggle">
              <input type="hidden" name="notice_id" value="<?=$n['id']?>">
              <button type="submit" class="btn btn-sm btn-outline-secondary" title="<?=$n['is_active']?'Hide':'Show'?>">
                <i class="bi <?=$n['is_active']?'bi-eye-slash':'bi-eye'?>"></i>
              </button>
            </form>
            <form method="POST" class="d-inline" onsubmit="return confirm('Delete notice?')">
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="notice_id" value="<?=$n['id']?>">
              <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
            </form>
          </div>
          <?php endif;?>
        </div>
      </div>
    </div>
  </div>
  <?php endforeach; endif;?>
</div>

<!-- Add Notice Modal -->
<div class="modal fade" id="addNoticeModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content border-0 shadow">
      <div class="modal-header"><h5 class="modal-title fw-600">Post New Notice</h5><button class="btn-close" data-bs-dismiss="modal"></button></div>
      <form method="POST">
        <input type="hidden" name="action" value="add">
        <div class="modal-body">
          <div class="mb-3"><label class="form-label">Title <span class="text-danger">*</span></label><input type="text" name="title" class="form-control" required></div>
          <div class="mb-3"><label class="form-label">Content <span class="text-danger">*</span></label><textarea name="content" class="form-control" rows="4" required></textarea></div>
          <div class="mb-3">
            <div class="form-check">
              <input class="form-check-input" type="checkbox" name="send_email" id="send_email" checked>
              <label class="form-check-label" for="send_email">
                <i class="bi bi-envelope me-1"></i>Send email to all active students
              </label>
            </div>
            <small class="text-muted">This will send the notice via email to all active students</small>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-app"><i class="bi bi-megaphone me-1"></i>Post Notice</button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php include '../includes/footer.php'; ?>
