<?php
require_once __DIR__ . '/config.php';

// ═══════════════════════════════════════════════════════════
// BONAFIDE CERTIFICATE — Matches official BIT format exactly
// ═══════════════════════════════════════════════════════════
function generateBonafidePDF(array $app, string $clerkName): string {
    if (!is_dir(CERT_DIR)) mkdir(CERT_DIR, 0755, true);

    $serial   = $app['serial_number'];
    $filename = 'BF_' . str_replace('/', '_', $serial) . '_' . time() . '.html';
    $filepath = CERT_DIR . $filename;

    // Settings
    $collegeName    = getSetting('college_name', 'BALLARPUR INSTITUTE OF TECHNOLOGY, BALLARPUR - 442 701');
    $collegeAddress = getSetting('college_address', 'MOUZA - BAMNI, TAL - BALLARPUR DIST.CHANDRAPUR - 442 701');
    $regNo          = getSetting('college_reg_no',  'Krushijvan Vikas Pratishtan-Yenbodi, Reg. No. F- 294');
    $msbteCode      = getSetting('msbte_code',      '1543');
    $dteCode        = getSetting('dte_code',         '4188');
    $website        = getSetting('college_website',  'www.bitedu.co.in');
    $email          = getSetting('college_email',    'bit.diploma@gmail.com');
    $principalSal   = getSetting('principal_salutation', 'Prof.');
    $principalName  = getSetting('principal_name',   'Shirikant S. Goje');
    $logoFile       = getSetting('college_logo', '');
    $logoUrl        = $logoFile ? UPLOAD_URL . 'logos/' . $logoFile : '';
    $sigFile        = getSetting('principal_signature', '');
    $sigUrl         = $sigFile ? UPLOAD_URL . 'signatures/' . $sigFile : '';

    // Student data
    $studentName  = h2($app['student_name']);
    $rollNumber   = h2($app['roll_number']);
    $branch       = h2($app['branch']);
    $yearLabel    = array(1=>'First', 2=>'Second', 3=>'Third', 100=>'Final');
    $yearText     = isset($yearLabel[$app['year']]) ? $yearLabel[$app['year']] : strval($app['year']);
    $purposeText  = ($app['purpose']==='Other') ? h2($app['other_purpose']) : h2($app['purpose']);

    // Extra student details from students table (fetched in caller or passed via $app)
    $fatherName   = h2($app['father_name']   ?? '');
    $nationality  = h2($app['nationality']   ?? 'INDIAN');
    $caste        = h2($app['caste']         ?? '');
    $dobWords     = h2($app['dob_in_words']  ?? '');
    $enrollNo     = h2($app['enrollment_no'] ?? '');
    
    // Get active session or construct from current year (with fallback if sessions table doesn't exist)
    $db = getDB();
    try {
        $sessionQuery = $db->query("SELECT session_name FROM sessions WHERE is_active=1 LIMIT 1");
        $sessionData = $sessionQuery->fetch();
        if ($sessionData && !empty($sessionData['session_name'])) {
            $sessionParts = explode('-', $sessionData['session_name']);
            $yearSession = isset($sessionParts[0]) ? $sessionParts[0] : date('Y');
            $yearEnd = isset($sessionParts[1]) ? $sessionParts[1] : (date('Y') + 1);
        } else {
            $yearSession  = date('Y');
            $yearEnd      = $yearSession + 1;
        }
    } catch (PDOException $e) {
        // Sessions table doesn't exist, use current year
        $yearSession  = date('Y');
        $yearEnd      = $yearSession + 1;
    }

    $issueDate  = date('d/m/Y');
    $refNo      = 'BIT/EST/' . date('Y') . ' ' . date('y');
    $certNum    = str_pad($app['id'] ?? rand(1000,9999), 4, '0', STR_PAD_LEFT);
    $certId     = strtoupper(substr(md5($app['id'] . $serial), 0, 12));

    $logoHtml = $logoUrl
        ? '<img src="'.$logoUrl.'" style="height:55px;object-fit:contain;" alt="Logo">'
        : '<div style="font-size:36px;line-height:1;">🎓</div>';

    $sigHtml = $sigUrl
        ? '<img src="'.$sigUrl.'" style="height:45px;margin-bottom:2px;" alt="Sig">'
        : '';

    $html = '<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Bonafide Certificate - '.$serial.'</title>
<style>
* { margin:0; padding:0; box-sizing:border-box; }
body { font-family: Arial, Helvetica, sans-serif; background:#fff; font-size:12pt; }
.print-bar { text-align:center; padding:12px; background:#1a3a6b; display:flex; align-items:center; justify-content:center; gap:12px; }
.btn-pr { background:#c9a84c; color:#1a3a6b; border:none; padding:9px 24px; border-radius:6px; font-weight:700; font-size:13px; cursor:pointer; }
.btn-cl { background:rgba(255,255,255,.15); color:#fff; border:1px solid rgba(255,255,255,.3); padding:9px 18px; border-radius:6px; cursor:pointer; font-size:13px; }
.page { width:210mm; min-height:148mm; margin:0 auto; padding:6mm 10mm; }
.cert-wrap { border:2px solid #333; padding:4mm 6mm; min-height:140mm; position:relative; }
/* Header */
.hdr { display:flex; align-items:center; justify-content:space-between; margin-bottom:3mm; }
.hdr-logo { flex-shrink:0; width:55px; text-align:center; }
.hdr-center { flex:1; text-align:center; padding:0 8px; }
.reg-line { font-size:8pt; color:#333; margin-bottom:2px; }
.college-name { font-size:14pt; font-weight:900; color:#8B0000; line-height:1.15; }
.school-line { font-size:9pt; font-weight:700; color:#333; margin-top:2px; }
.approval-line { font-size:7.5pt; color:#444; margin-top:1px; }
.addr-line { font-size:7.5pt; color:#444; }
.code-row { font-size:7.5pt; color:#444; margin-top:2px; display:flex; justify-content:space-between; }
.divider { border:none; border-top:1.5px solid #333; margin:2mm 0 1mm; }
/* Ref row */
.ref-row { display:flex; justify-content:space-between; align-items:center; margin:1mm 0 2mm; font-size:9pt; }
.cert-num { font-size:16pt; font-weight:900; color:#cc0000; font-family:"Times New Roman",serif; letter-spacing:2px; }
/* Title */
.cert-title-box { border:2px solid #333; text-align:center; padding:2px 10px; display:inline-block; margin:1mm auto 2mm; }
.cert-title { font-size:13pt; font-weight:900; font-family:"Times New Roman",serif; font-style:italic; }
.title-row { text-align:center; }
/* Body text */
.body-line { font-size:10.5pt; font-family:"Times New Roman",serif; font-style:italic; line-height:1.7; margin:0; }
.blank { border-bottom:1px solid #333; display:inline-block; min-width:180px; vertical-align:bottom; }
.blank-sm { border-bottom:1px solid #333; display:inline-block; min-width:80px; vertical-align:bottom; }
.blank-lg { border-bottom:1px solid #333; display:inline-block; min-width:260px; vertical-align:bottom; }
.filled { font-weight:700; font-style:normal; }
/* Signature */
.sig-area { margin-top:6mm; overflow:hidden; }
.sig-r { float:right; text-align:center; }
.sig-name { font-size:10pt; font-weight:700; font-family:"Times New Roman",serif; }
.sig-title { font-size:9pt; font-family:"Times New Roman",serif; }
.cert-footer { font-size:7pt; color:#888; text-align:center; margin-top:4mm; border-top:1px solid #eee; padding-top:2mm; }
@media print {
  .print-bar { display:none; }
  body { -webkit-print-color-adjust:exact; print-color-adjust:exact; }
  .page { margin:0; padding:5mm 8mm; }
}
</style>
</head>
<body>
<div class="print-bar">
  <button class="btn-pr" onclick="window.print()">&#128424; Print / Save as PDF</button>
  <button class="btn-cl" onclick="window.close()">&#10005; Close</button>
</div>
<div class="page">
<div class="cert-wrap">

  <!-- HEADER -->
  <div class="hdr">
    <div class="hdr-logo">'.$logoHtml.'</div>
    <div class="hdr-center">
      <div class="reg-line">'.$regNo.'</div>
      <div class="college-name">'.strtoupper($collegeName).'</div>
      <div class="school-line">BTC - SCHOOL OF DIPLOMA IN ENGINEERING (POLYTECHNIC)</div>
      <div class="approval-line">(Approved by - AICTE New Delhi, DTE Mumbai &amp; Affilated to MSBTE, Mumbai)</div>
      <div class="addr-line">'.$collegeAddress.'</div>
      <div class="code-row">
        <span>MSBTE INSTITUTE CODE :- '.$msbteCode.'</span>
        <span>DTE CODE :- '.$dteCode.'</span>
      </div>
      <div class="code-row">
        <span>Website : '.$website.'</span>
        <span>Email : '.$email.'</span>
      </div>
    </div>
    <div class="hdr-logo">'.$logoHtml.'</div>
  </div>

  <hr class="divider">

  <!-- REF + NUMBER -->
  <div class="ref-row">
    <span><strong>Ref. No.: '.$refNo.'</strong></span>
    <span class="cert-num">'.$certNum.'</span>
    <span>Date : <span class="blank-sm">&nbsp;'.$issueDate.'&nbsp;</span></span>
  </div>

  <!-- TITLE -->
  <div class="title-row">
    <div class="cert-title-box"><span class="cert-title">Bonafide Certificate</span></div>
  </div>

  <!-- BODY -->
  <div style="margin-top:3mm;">
    <p class="body-line">This is to certify that Mr/Miss
      <span class="blank filled">&nbsp;'.$studentName.'&nbsp;</span>
      D/S/Of
    </p>
    <p class="body-line">Mr. <span class="blank filled">&nbsp;'.$fatherName.'&nbsp;</span>
      is a bonafide student of this College studying
      <span class="blank-sm filled">&nbsp;'.$yearText.'&nbsp;</span>
    </p>
    <p class="body-line">Year
      <span class="blank-sm filled">&nbsp;'.$branch.'&nbsp;</span>
      Branch in Diploma in Session '.$yearSession.'-'.$yearEnd.'
      &nbsp;She/He belongs to <span class="blank-sm filled">&nbsp;'.$caste.'&nbsp;</span>
    </p>
    <p class="body-line">Category She/ He has submitted all Original Document to the College.
      Her/His date of Birth according
    </p>
    <p class="body-line">to the college record is (in words
      <span class="blank-lg filled">&nbsp;'.$dobWords.'&nbsp;</span>
      )
    </p>
    <p class="body-line">this Certificate is issued for
      <span class="blank filled">&nbsp;'.$purposeText.'&nbsp;</span>
      only.
    </p>
  </div>

  <!-- SIGNATURE -->
  <div class="sig-area">
    <div class="sig-r">
      <div><strong class="sig-name">Principal</strong></div>
      <div style="margin-top:8mm;">'.$sigHtml.'</div>
      <div class="sig-name">('.$principalSal.' '.$principalName.')</div>
    </div>
    <div style="clear:both;"></div>
  </div>

  <div class="cert-footer">Cert ID: '.$certId.' &nbsp;|&nbsp; Printed: '.date('d M Y, H:i').' &nbsp;|&nbsp; '.$collegeName.'</div>
</div><!-- cert-wrap -->
</div><!-- page -->
</body>
</html>';

    file_put_contents($filepath, $html);
    return $filename;
}

// ═══════════════════════════════════════════════════════════
// TRANSFER CERTIFICATE — Matches official BIT TC format
// ═══════════════════════════════════════════════════════════
function generateTCPDF(array $app, string $clerkName, bool $isDuplicate = false): string {
    if (!is_dir(CERT_DIR)) mkdir(CERT_DIR, 0755, true);

    $serial   = $app['serial_number'];
    $filename = 'TC_' . str_replace('/', '_', $serial) . '_' . time() . '.html';
    $filepath = CERT_DIR . $filename;

    // Settings
    $collegeName    = getSetting('college_name', 'BALLARPUR INSTITUTE OF TECHNOLOGY');
    $regNo          = getSetting('college_reg_no', 'KRUSHI JIVAN VIKAS PRATISHTAN-YENBODI Reg.No.F-294');
    $campusLine     = getSetting('campus_line', 'BALLARPUR TECHNICAL CAMPUS');
    $schoolLine     = getSetting('school_line', 'SCHOOL OF DIPLOMA IN ENGINEERING (POLYTECHNIC 1543)');
    $collegeAddress = getSetting('college_address', 'MOUZA-BAMNI,TAL.BALLARPUR, DIST.CHANDRAPUR - 442701');
    $website        = getSetting('college_website', 'www.bitedu.co.in');
    $collegeEmail   = getSetting('college_email_tc', 'bit.ballarpur@gmail.com');
    $msbteApproval  = getSetting('msbte_approval', 'Approved by Govt.of Maharasthra, Affiliated to MSBTE & AICTE,New Delhi');
    $principalSal   = getSetting('principal_salutation', 'Prof.');
    $principalName  = getSetting('principal_name', 'Shirikant S. Goje');
    $logoFile       = getSetting('college_logo', '');
    $logoUrl        = $logoFile ? UPLOAD_URL . 'logos/' . $logoFile : '';
    $sigFile        = getSetting('principal_signature', '');
    $sigUrl         = $sigFile ? UPLOAD_URL . 'signatures/' . $sigFile : '';

    // Student data
    $studentName  = h2($app['student_name']);
    $rollNumber   = h2($app['roll_number']);
    $branch       = h2($app['branch']);
    $reason       = h2($app['reason'] ?? '');

    // Extra details from student profile
    $fatherName    = h2($app['father_name']    ?? '');
    $motherName    = h2($app['mother_name']    ?? '');
    $caste         = h2($app['caste']          ?? '');
    $religion      = h2($app['religion']       ?? '');
    $nationality   = h2($app['nationality']    ?? 'INDIAN');
    $enrollNo      = h2($app['enrollment_no']  ?? '');
    $admRegNo      = h2($app['admission_reg_no'] ?? '');
    $dischargeNo   = h2($app['discharge_no']   ?? '');
    $dob           = $app['date_of_birth'] ? date('d/m/Y', strtotime($app['date_of_birth'])) : '';
    $dobWords      = h2($app['dob_in_words']   ?? '');
    $placeOfBirth  = h2($app['place_of_birth'] ?? '');
    $tahsil        = h2($app['tahsil']         ?? '');
    $district      = h2($app['district']       ?? '');
    $classFrom     = h2($app['class_from']     ?? '');
    $classTill     = h2($app['class_till']     ?? '');
    $heldIn        = h2($app['held_in']        ?? '');
    $feeStatus     = h2($app['fee_status']     ?? '');
    $leavingReason = $reason ?: h2($app['leaving_reason'] ?? '');

    $issueDate  = date('d/m/Y');
    $certId     = strtoupper(substr(md5($app['id'] . $serial), 0, 12));
    $tcNo       = str_pad($app['id'] ?? rand(1000,9999), 4, '0', STR_PAD_LEFT);

    $watermarkText = $isDuplicate ? 'DUPLICATE' : 'ORIGINAL';
    $watermarkColor = $isDuplicate ? '#cc0000' : '#065f46';

    $logoHtml = $logoUrl
        ? '<img src="'.$logoUrl.'" style="height:55px;object-fit:contain;" alt="Logo">'
        : '<div style="font-size:12pt;font-weight:900;border:2px solid #8B0000;padding:4px;color:#8B0000;">BIT</div>';

    $sigHtml = $sigUrl
        ? '<img src="'.$sigUrl.'" style="height:40px;margin-bottom:2px;" alt="Sig">'
        : '';

    $html = '<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Transfer Certificate - '.$serial.'</title>
<style>
* { margin:0; padding:0; box-sizing:border-box; }
body { font-family: Arial, Helvetica, sans-serif; background:#fff; font-size:11pt; }
.print-bar { text-align:center; padding:12px; background:#1a3a6b; display:flex; align-items:center; justify-content:center; gap:12px; }
.btn-pr { background:#c9a84c; color:#1a3a6b; border:none; padding:9px 24px; border-radius:6px; font-weight:700; font-size:13px; cursor:pointer; }
.btn-cl { background:rgba(255,255,255,.15); color:#fff; border:1px solid rgba(255,255,255,.3); padding:9px 18px; border-radius:6px; cursor:pointer; font-size:13px; }
.page { width:210mm; min-height:295mm; margin:0 auto; padding:6mm 8mm; }
.cert-wrap { border:3px solid #333; padding:4mm 6mm; min-height:280mm; position:relative; overflow:hidden; }
.watermark { position:absolute; top:45%; left:50%; transform:translate(-50%,-50%) rotate(-35deg);
  font-size:70pt; font-weight:900; opacity:0.06; pointer-events:none; color:'.$watermarkColor.'; letter-spacing:4px; z-index:0; }
.content { position:relative; z-index:1; }
/* Header */
.hdr { display:flex; align-items:center; justify-content:space-between; margin-bottom:2mm; }
.hdr-logo { flex-shrink:0; width:60px; text-align:center; }
.hdr-center { flex:1; text-align:center; padding:0 6px; }
.reg-line { font-size:8pt; color:#333; }
.college-name { font-size:16pt; font-weight:900; color:#8B0000; line-height:1.2; margin:1mm 0; }
.campus-box { background:#333; color:#fff; font-size:9pt; font-weight:700; padding:2px 8px; display:inline-block; letter-spacing:1px; margin:1mm 0; }
.school-line { font-size:8pt; font-weight:700; color:#333; }
.addr-line { font-size:7.5pt; color:#444; margin-top:1px; }
.web-row { font-size:7.5pt; color:#444; display:flex; justify-content:center; gap:20px; margin-top:1px; }
.approval-line { font-size:7pt; color:#555; margin-top:1px; }
.divider { border:none; border-top:2px solid #333; margin:2mm 0; }
/* Title */
.cert-title-box { border:2.5px solid #333; text-align:center; padding:3px 20px; display:inline-block; margin:1mm auto 0; }
.cert-title { font-size:14pt; font-weight:900; letter-spacing:2px; }
.orig-line { font-size:11pt; font-weight:700; text-align:center; margin:1mm 0 2mm; }
/* Date / No row */
.date-row { display:flex; justify-content:space-between; margin:2mm 0; font-size:10pt; }
.tc-no { font-size:14pt; font-weight:900; color:#cc0000; font-family:"Times New Roman",serif; letter-spacing:2px; }
/* Fields */
.field-line { font-size:10.5pt; margin:2.5mm 0; line-height:1.5; }
.blank { border-bottom:1px solid #333; display:inline-block; min-width:150px; vertical-align:bottom; padding:0 4px; }
.blank-sm { border-bottom:1px solid #333; display:inline-block; min-width:60px; vertical-align:bottom; padding:0 3px; }
.blank-lg { border-bottom:1px solid #333; display:inline-block; min-width:220px; vertical-align:bottom; padding:0 4px; }
.filled { font-weight:700; }
/* Signature row */
.sig-row { display:flex; justify-content:space-between; align-items:flex-end; margin-top:6mm; }
.sig-box { text-align:center; }
.sig-label { font-size:10pt; font-weight:700; }
.sig-name-sm { font-size:9pt; }
.cert-footer { font-size:7pt; color:#888; text-align:center; margin-top:3mm; border-top:1px solid #eee; padding-top:2mm; }
@media print {
  .print-bar { display:none; }
  body { -webkit-print-color-adjust:exact; print-color-adjust:exact; }
  .page { margin:0; padding:5mm 6mm; }
}
</style>
</head>
<body>
<div class="print-bar">
  <button class="btn-pr" onclick="window.print()">&#128424; Print / Save as PDF</button>
  <button class="btn-cl" onclick="window.close()">&#10005; Close</button>
</div>
<div class="page">
<div class="cert-wrap">
  <div class="watermark">'.$watermarkText.'</div>
  <div class="content">

  <!-- HEADER -->
  <div class="hdr">
    <div class="hdr-logo">'.$logoHtml.'</div>
    <div class="hdr-center">
      <div class="reg-line">'.$regNo.'</div>
      <div class="college-name">'.strtoupper($collegeName).'</div>
      <div><span class="campus-box">'.strtoupper($campusLine).'</span></div>
      <div class="school-line">'.$schoolLine.'</div>
      <div class="addr-line">'.$collegeAddress.'</div>
      <div class="web-row">
        <span>Website : '.$website.'</span>
        <span>Email : '.$collegeEmail.'</span>
      </div>
      <div class="approval-line">( '.$msbteApproval.' )</div>
    </div>
    <div class="hdr-logo">'.$logoHtml.'</div>
  </div>

  <hr class="divider">

  <!-- TITLE -->
  <div style="text-align:center;">
    <div class="cert-title-box"><span class="cert-title">TRANSFER CERTIFICATE</span></div>
  </div>
  <div class="orig-line">'.($isDuplicate ? 'Duplicate' : 'Original').' / '.($isDuplicate ? 'Original' : 'Duplicate').'</div>

  <!-- DATE / NO -->
  <div class="date-row">
    <span>Date : <span class="blank">&nbsp;'.$issueDate.'&nbsp;</span></span>
    <span>No. &nbsp;<span class="tc-no">'.$tcNo.'</span></span>
  </div>

  <!-- FIELDS -->
  <div class="field-line">
    Admission Regd No. <span class="blank filled">&nbsp;'.$admRegNo.'&nbsp;</span>
    &nbsp;&nbsp; Discharge No. <span class="blank filled">&nbsp;'.$dischargeNo.'&nbsp;</span>
  </div>

  <div class="field-line">
    This is to certify that Mr./Mrs./Miss.
    <span class="blank-lg filled">&nbsp;'.$studentName.'&nbsp;</span>
  </div>

  <div class="field-line">
    Son/Daughter of Mr./Mrs. <span class="blank filled">&nbsp;'.$fatherName.'&nbsp;</span>
    &nbsp; Mother\'s Name <span class="blank filled">&nbsp;'.$motherName.'&nbsp;</span>
  </div>

  <div class="field-line">
    By Caste <span class="blank-sm filled">&nbsp;'.$caste.'&nbsp;</span>
    &nbsp; Religion <span class="blank-sm filled">&nbsp;'.$religion.'&nbsp;</span>
    &nbsp; Nationality <u><strong>&nbsp;'.$nationality.'&nbsp;</strong></u>
    &nbsp; Enrollment No <span class="blank filled">&nbsp;'.$enrollNo.'&nbsp;</span>
  </div>

  <div class="field-line">
    Was a student in the Department of
    <span class="blank-lg filled">&nbsp;'.$branch.'&nbsp;</span>
    Engineering
  </div>

  <div class="field-line">
    Class from <span class="blank filled">&nbsp;'.$classFrom.'&nbsp;</span>
    &nbsp;&nbsp; Till <span class="blank filled">&nbsp;'.$classTill.'&nbsp;</span>
  </div>

  <div class="field-line">
    He/She leave (reason) <span class="blank-lg filled">&nbsp;'.$leavingReason.'&nbsp;</span>
  </div>

  <div class="field-line">
    heid in March / October <span class="blank-lg filled">&nbsp;'.$heldIn.'&nbsp;</span>
  </div>

  <div class="field-line">
    His/ Her date of Birth as entered in college register is
    <span class="blank filled">&nbsp;'.$dob.'&nbsp;</span>
  </div>

  <div class="field-line">
    (in words) <span class="blank-lg filled">&nbsp;'.$dobWords.'&nbsp;</span>
  </div>

  <div class="field-line">
    Place of Birth :- <span class="blank filled">&nbsp;'.$placeOfBirth.'&nbsp;</span>
    &nbsp; Tah :- <span class="blank-sm filled">&nbsp;'.$tahsil.'&nbsp;</span>
    &nbsp; Dist :- <span class="blank-sm filled">&nbsp;'.$district.'&nbsp;</span>
  </div>

  <div class="field-line">
    His/Her conduct was found to be <strong>Satisfactory/Good</strong>
  </div>

  <div class="field-line">
    He/She paid all the fees due from him/her to the college till
    <span class="blank filled">&nbsp;'.$feeStatus.'&nbsp;</span>
  </div>

  <hr class="divider" style="margin-top:3mm;">

  <!-- SIGNATURES -->
  <div class="sig-row">
    <div class="sig-box">
      <div class="sig-label">Issuing Authority</div>
    </div>
    <div class="sig-box">
      <div class="sig-label">Seal</div>
    </div>
    <div class="sig-box">
      <div class="sig-label">Checked by</div>
    </div>
    <div class="sig-box">
      '.$sigHtml.'
      <div class="sig-label">Principal</div>
      <div class="sig-name-sm">('.$principalSal.' '.$principalName.')</div>
    </div>
  </div>

  <div class="cert-footer">
    Cert ID: '.$certId.' &nbsp;|&nbsp; '.(
      $isDuplicate ? '<strong style="color:#cc0000;">DUPLICATE COPY</strong>' : 'ORIGINAL'
    ).' &nbsp;|&nbsp; Printed: '.date('d M Y, H:i').' &nbsp;|&nbsp; '.$collegeName.'
  </div>

  </div><!-- content -->
</div><!-- cert-wrap -->
</div><!-- page -->
</body>
</html>';

    file_put_contents($filepath, $html);
    return $filename;
}

// Internal HTML escape helper
function h2($str) {
    return htmlspecialchars((string)($str !== null ? $str : ''), ENT_QUOTES, 'UTF-8');
}

function sendCertificateEmail(int $studentId, array $app, string $filename, string $type = 'bonafide'): void {
    $db   = getDB();
    $stmt = $db->prepare("SELECT email,name FROM users WHERE id=?");
    $stmt->execute(array($studentId));
    $s = $stmt->fetch();
    if (!$s) return;
    $label   = $type === 'tc' ? 'Transfer Certificate' : 'Bonafide Certificate';
    $subject = "$label Ready — " . $app['serial_number'];
    $body    = "Dear {$s['name']},\n\nYour $label ({$app['serial_number']}) is ready.\nLogin to your portal to view it.\n\nRegards,\n" . getSetting('college_name', 'BIT College');
    $headers = 'From: ' . getSetting('app_name','BitPolyOffice') . ' <' . SMTP_FROM . ">\r\n";
    @mail($s['email'], $subject, $body, $headers);
}
