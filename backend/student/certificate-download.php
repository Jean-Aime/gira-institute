<?php
require_once '../config/database.php';
require_once '../includes/session.php';

if (!isLoggedIn()) {
    header('Location: ../login.php'); exit;
}

$cert_number = trim($_GET['cert'] ?? '');
if (!$cert_number) { header('Location: ../student/certificates.php'); exit; }

$db   = (new Database())->getConnection();
$stmt = $db->prepare(
    "SELECT e.id, e.completion_date, u.full_name,
            c.title AS course_title, c.duration, c.course_level,
            sc.name AS category_name,
            CONCAT('CERT-', YEAR(e.completion_date), '-', LPAD(e.id, 6, '0')) AS certificate_number
     FROM enrollments e
     JOIN courses c ON c.id = e.course_id
     JOIN users   u ON u.id = e.user_id
     LEFT JOIN service_categories sc ON sc.id = c.category_id
     WHERE CONCAT('CERT-', YEAR(e.completion_date), '-', LPAD(e.id, 6, '0')) = ?
       AND e.user_id = ? AND e.status = 'completed' AND e.certificate_issued = 1"
);
$stmt->execute([$cert_number, getUserId()]);
$cert = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$cert) { header('Location: ../student/certificates.php'); exit; }

$issued = date('F j, Y', strtotime($cert['completion_date']));
$verifyUrl = (isset($_SERVER['HTTPS']) ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST']
           . '/gira-institute/backend/student/certificate-verify.php?cert=' . urlencode($cert['certificate_number']);

header('Content-Type: text/html; charset=UTF-8');
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Certificate — <?= htmlspecialchars($cert['course_title']) ?></title>
<style>
  *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
  @page { size: A4 landscape; margin: 1cm; }
  body { background: #fff; font-family: 'Georgia', serif; display: flex; align-items: center; justify-content: center; min-height: 100vh; }

  .cert-wrap {
    width: 100%; max-width: 900px;
    background: #0f1117;
    border-radius: 1.25rem;
    padding: 3px;
  }
  .cert-inner {
    background: linear-gradient(135deg, #0f1117 0%, #1a1d27 100%);
    border-radius: calc(1.25rem - 3px);
    padding: 3rem 4rem;
    position: relative; overflow: hidden; text-align: center;
  }
  .cert-inner::before {
    content: ''; position: absolute; top: -80px; right: -80px;
    width: 300px; height: 300px;
    background: radial-gradient(circle, rgba(99,102,241,.18) 0%, transparent 70%);
    border-radius: 50%;
  }
  .cert-inner::after {
    content: ''; position: absolute; bottom: -60px; left: -60px;
    width: 220px; height: 220px;
    background: radial-gradient(circle, rgba(16,185,129,.12) 0%, transparent 70%);
    border-radius: 50%;
  }
  .corner { position: absolute; width: 24px; height: 24px; }
  .corner.tl { top: 16px; left: 16px; border-top: 2px solid rgba(251,191,36,.5); border-left: 2px solid rgba(251,191,36,.5); }
  .corner.tr { top: 16px; right: 16px; border-top: 2px solid rgba(251,191,36,.5); border-right: 2px solid rgba(251,191,36,.5); }
  .corner.bl { bottom: 16px; left: 16px; border-bottom: 2px solid rgba(251,191,36,.5); border-left: 2px solid rgba(251,191,36,.5); }
  .corner.br { bottom: 16px; right: 16px; border-bottom: 2px solid rgba(251,191,36,.5); border-right: 2px solid rgba(251,191,36,.5); }

  .cert-content { position: relative; z-index: 2; }
  .seal {
    width: 56px; height: 56px; border-radius: .875rem;
    background: linear-gradient(135deg, #f59e0b, #d97706);
    display: flex; align-items: center; justify-content: center;
    margin: 0 auto 1.25rem;
    font-size: 1.25rem; font-weight: 900; color: #fff; font-family: system-ui, sans-serif;
  }
  .label { font-family: system-ui, sans-serif; font-size: .6rem; font-weight: 700; letter-spacing: .2em; text-transform: uppercase; color: rgba(255,255,255,.3); margin-bottom: .4rem; }
  .cert-title { font-size: 1.5rem; font-weight: 700; color: #fff; letter-spacing: .05em; margin-bottom: 1.75rem; }
  .certifies { font-size: .85rem; color: rgba(255,255,255,.35); margin-bottom: .6rem; }
  .student-name { font-size: 2rem; font-weight: 700; color: #fff; margin-bottom: .6rem; }
  .completed-text { font-size: .85rem; color: rgba(255,255,255,.35); margin-bottom: .6rem; }
  .course-title { font-size: 1.1rem; font-weight: 700; color: #fbbf24; margin-bottom: 2rem; line-height: 1.4; }
  .divider { width: 60px; height: 2px; background: rgba(255,255,255,.1); margin: 0 auto 2rem; }
  .footer-row { display: flex; justify-content: space-between; align-items: flex-end; gap: 1.5rem; }
  .footer-col { text-align: center; flex: 1; }
  .sig-line { width: 120px; height: 1px; background: rgba(255,255,255,.2); margin: 0 auto .4rem; }
  .footer-label { font-family: system-ui, sans-serif; font-size: .6rem; font-weight: 700; letter-spacing: .15em; text-transform: uppercase; color: rgba(255,255,255,.3); }
  .footer-value { font-family: system-ui, sans-serif; font-size: .75rem; color: rgba(255,255,255,.6); margin-top: .15rem; }
  .cert-id { margin-top: 1.5rem; padding-top: 1.25rem; border-top: 1px solid rgba(255,255,255,.07); font-family: 'Courier New', monospace; font-size: .65rem; color: rgba(255,255,255,.2); }
  .verify-url { font-size: .6rem; color: rgba(99,102,241,.5); margin-top: .25rem; }
</style>
</head>
<body>
<div class="cert-wrap">
  <div class="cert-inner">
    <div class="corner tl"></div><div class="corner tr"></div>
    <div class="corner bl"></div><div class="corner br"></div>
    <div class="cert-content">
      <div class="seal">G</div>
      <p class="label">Global Institute of Research &amp; Advisory</p>
      <h1 class="cert-title">Certificate of Completion</h1>
      <p class="certifies">This certifies that</p>
      <h2 class="student-name"><?= htmlspecialchars($cert['full_name']) ?></h2>
      <p class="completed-text">has successfully completed</p>
      <h3 class="course-title"><?= htmlspecialchars($cert['course_title']) ?></h3>
      <div class="divider"></div>
      <div class="footer-row">
        <div class="footer-col">
          <div class="sig-line"></div>
          <p class="footer-label">Issued by</p>
          <p class="footer-value">GIRA Institute</p>
        </div>
        <div class="footer-col">
          <div class="seal" style="width:40px;height:40px;font-size:.9rem;margin-bottom:.4rem;">G</div>
          <p class="footer-label">Official Seal</p>
        </div>
        <div class="footer-col">
          <div class="sig-line"></div>
          <p class="footer-label">Date Issued</p>
          <p class="footer-value"><?= $issued ?></p>
        </div>
      </div>
      <div class="cert-id">
        Certificate ID: <?= htmlspecialchars($cert['certificate_number']) ?>
        <div class="verify-url">Verify: <?= htmlspecialchars($verifyUrl) ?></div>
      </div>
    </div>
  </div>
</div>
<script>window.addEventListener('load', () => window.print())</script>
</body>
</html>
