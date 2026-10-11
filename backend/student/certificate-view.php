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
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Certificate — <?= htmlspecialchars($cert['course_title']) ?></title>
<style>
  *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
  body { background: #f5f4f0; font-family: 'Georgia', serif; display: flex; flex-direction: column; align-items: center; min-height: 100vh; padding: 2rem 1rem; }

  .toolbar { display: flex; gap: .75rem; margin-bottom: 2rem; }
  .toolbar a, .toolbar button {
    font-family: system-ui, sans-serif; font-size: .75rem; font-weight: 700;
    padding: .6rem 1.25rem; border-radius: .75rem; cursor: pointer; text-decoration: none;
    border: none; transition: background .15s;
  }
  .btn-back   { background: #fff; color: #374151; border: 1px solid #e5e7eb; }
  .btn-back:hover { background: #f9fafb; }
  .btn-print  { background: #111827; color: #fff; }
  .btn-print:hover { background: #1f2937; }

  /* ── Certificate ── */
  .cert-wrap {
    width: 100%; max-width: 860px;
    background: #0f1117;
    border-radius: 1.5rem;
    padding: 3px;
    box-shadow: 0 25px 60px rgba(0,0,0,.35);
  }
  .cert-inner {
    background: linear-gradient(135deg, #0f1117 0%, #1a1d27 100%);
    border-radius: calc(1.5rem - 3px);
    padding: 3.5rem 4rem;
    position: relative;
    overflow: hidden;
    text-align: center;
  }

  /* decorative blobs */
  .cert-inner::before {
    content: '';
    position: absolute; top: -80px; right: -80px;
    width: 320px; height: 320px;
    background: radial-gradient(circle, rgba(99,102,241,.18) 0%, transparent 70%);
    border-radius: 50%;
  }
  .cert-inner::after {
    content: '';
    position: absolute; bottom: -60px; left: -60px;
    width: 240px; height: 240px;
    background: radial-gradient(circle, rgba(16,185,129,.12) 0%, transparent 70%);
    border-radius: 50%;
  }

  /* corner accents */
  .corner { position: absolute; width: 28px; height: 28px; }
  .corner.tl { top: 20px; left: 20px; border-top: 2px solid rgba(251,191,36,.5); border-left: 2px solid rgba(251,191,36,.5); }
  .corner.tr { top: 20px; right: 20px; border-top: 2px solid rgba(251,191,36,.5); border-right: 2px solid rgba(251,191,36,.5); }
  .corner.bl { bottom: 20px; left: 20px; border-bottom: 2px solid rgba(251,191,36,.5); border-left: 2px solid rgba(251,191,36,.5); }
  .corner.br { bottom: 20px; right: 20px; border-bottom: 2px solid rgba(251,191,36,.5); border-right: 2px solid rgba(251,191,36,.5); }

  .cert-content { position: relative; z-index: 2; }

  .seal {
    width: 64px; height: 64px; border-radius: 1rem;
    background: linear-gradient(135deg, #f59e0b, #d97706);
    display: flex; align-items: center; justify-content: center;
    margin: 0 auto 1.5rem;
    box-shadow: 0 8px 24px rgba(245,158,11,.35);
    font-size: 1.5rem; font-weight: 900; color: #fff; font-family: system-ui, sans-serif;
  }

  .label {
    font-family: system-ui, sans-serif;
    font-size: .65rem; font-weight: 700; letter-spacing: .2em;
    text-transform: uppercase; color: rgba(255,255,255,.3);
    margin-bottom: .5rem;
  }
  .cert-title {
    font-size: 1.75rem; font-weight: 700; color: #fff;
    letter-spacing: .05em; margin-bottom: 2rem;
  }
  .certifies { font-size: .9rem; color: rgba(255,255,255,.35); margin-bottom: .75rem; }
  .student-name {
    font-size: 2.25rem; font-weight: 700; color: #fff;
    margin-bottom: .75rem; line-height: 1.2;
  }
  .completed-text { font-size: .9rem; color: rgba(255,255,255,.35); margin-bottom: .75rem; }
  .course-title {
    font-size: 1.25rem; font-weight: 700; color: #fbbf24;
    margin-bottom: 2.5rem; line-height: 1.4;
  }

  .divider { width: 80px; height: 2px; background: rgba(255,255,255,.1); margin: 0 auto 2.5rem; }

  .footer-row {
    display: flex; justify-content: space-between; align-items: flex-end;
    gap: 2rem; flex-wrap: wrap;
  }
  .footer-col { text-align: center; flex: 1; min-width: 140px; }
  .sig-line { width: 140px; height: 1px; background: rgba(255,255,255,.2); margin: 0 auto .5rem; }
  .footer-label { font-family: system-ui, sans-serif; font-size: .65rem; font-weight: 700; letter-spacing: .15em; text-transform: uppercase; color: rgba(255,255,255,.3); }
  .footer-value { font-family: system-ui, sans-serif; font-size: .8rem; color: rgba(255,255,255,.6); margin-top: .2rem; }

  .cert-id {
    margin-top: 2rem; padding-top: 1.5rem;
    border-top: 1px solid rgba(255,255,255,.07);
    font-family: 'Courier New', monospace; font-size: .7rem;
    color: rgba(255,255,255,.2);
  }
  .verify-url { font-size: .65rem; color: rgba(99,102,241,.5); margin-top: .3rem; word-break: break-all; }

  @media print {
    body { background: #fff; padding: 0; }
    .toolbar { display: none; }
    .cert-wrap { box-shadow: none; max-width: 100%; border-radius: 0; padding: 0; }
    .cert-inner { border-radius: 0; padding: 2.5rem 3rem; }
  }
</style>
</head>
<body>

<div class="toolbar no-print">
  <a href="javascript:history.back()" class="btn-back">← Back</a>
  <button onclick="window.print()" class="btn-print">⬇ Print / Save PDF</button>
</div>

<div class="cert-wrap">
  <div class="cert-inner">
    <div class="corner tl"></div>
    <div class="corner tr"></div>
    <div class="corner bl"></div>
    <div class="corner br"></div>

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
          <div class="seal" style="width:48px;height:48px;font-size:1rem;margin-bottom:.5rem;">G</div>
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
        <div class="verify-url">Verify at: <?= htmlspecialchars($verifyUrl) ?></div>
      </div>
    </div>
  </div>
</div>

</body>
</html>
