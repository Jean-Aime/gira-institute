<?php
require_once '../config/database.php';

$cert_number = trim($_GET['cert'] ?? '');
$cert = null;

if ($cert_number) {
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
           AND e.status = 'completed' AND e.certificate_issued = 1"
    );
    $stmt->execute([$cert_number]);
    $cert = $stmt->fetch(PDO::FETCH_ASSOC);
}

$valid  = $cert !== null && $cert !== false;
$issued = $valid ? date('F j, Y', strtotime($cert['completion_date'])) : '';
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Certificate Verification — GIRA Institute</title>
<style>
  *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
  body { background: #0f1117; font-family: system-ui, -apple-system, sans-serif; min-height: 100vh; display: flex; flex-direction: column; align-items: center; justify-content: center; padding: 2rem 1rem; color: #fff; }

  .card {
    width: 100%; max-width: 520px;
    background: #1a1d27; border-radius: 1.5rem;
    border: 1px solid rgba(255,255,255,.07);
    padding: 2.5rem 2rem; text-align: center;
  }

  .icon { font-size: 3rem; margin-bottom: 1.25rem; }
  .status-title { font-size: 1.25rem; font-weight: 800; margin-bottom: .5rem; }
  .status-sub { font-size: .85rem; color: rgba(255,255,255,.4); margin-bottom: 1.75rem; }

  .valid .status-title { color: #34d399; }
  .invalid .status-title { color: #f87171; }

  .details {
    background: rgba(255,255,255,.04); border: 1px solid rgba(255,255,255,.07);
    border-radius: 1rem; padding: 1.25rem; text-align: left; margin-bottom: 1.75rem;
  }
  .detail-row { display: flex; justify-content: space-between; gap: 1rem; padding: .6rem 0; border-bottom: 1px solid rgba(255,255,255,.05); }
  .detail-row:last-child { border-bottom: none; }
  .detail-label { font-size: .7rem; font-weight: 700; letter-spacing: .1em; text-transform: uppercase; color: rgba(255,255,255,.3); }
  .detail-value { font-size: .8rem; color: rgba(255,255,255,.75); text-align: right; font-weight: 600; }
  .detail-value.mono { font-family: 'Courier New', monospace; font-size: .75rem; }

  .badge {
    display: inline-flex; align-items: center; gap: .5rem;
    background: rgba(52,211,153,.1); border: 1px solid rgba(52,211,153,.25);
    color: #34d399; font-size: .75rem; font-weight: 700;
    padding: .6rem 1.25rem; border-radius: 2rem; margin-bottom: 1.75rem;
  }

  .actions { display: flex; gap: .75rem; justify-content: center; flex-wrap: wrap; }
  .btn {
    font-size: .75rem; font-weight: 700; padding: .6rem 1.25rem;
    border-radius: .75rem; text-decoration: none; border: none; cursor: pointer;
    transition: background .15s;
  }
  .btn-primary { background: #4f46e5; color: #fff; }
  .btn-primary:hover { background: #4338ca; }
  .btn-ghost { background: rgba(255,255,255,.07); color: rgba(255,255,255,.6); }
  .btn-ghost:hover { background: rgba(255,255,255,.12); }

  .gira-logo {
    width: 40px; height: 40px; border-radius: .625rem;
    background: linear-gradient(135deg, #f59e0b, #d97706);
    display: flex; align-items: center; justify-content: center;
    font-size: .9rem; font-weight: 900; color: #fff;
    margin: 0 auto 1.5rem;
  }
  .powered { font-size: .65rem; color: rgba(255,255,255,.2); margin-top: 1.5rem; letter-spacing: .1em; text-transform: uppercase; }
</style>
</head>
<body>

<div class="card <?= $valid ? 'valid' : 'invalid' ?>">
  <div class="gira-logo">G</div>

  <?php if ($valid): ?>
    <div class="icon">✅</div>
    <h1 class="status-title">Certificate Verified</h1>
    <p class="status-sub">This certificate is authentic and was issued by GIRA Institute.</p>

    <div class="badge">
      <span>✓</span> Authentic Certificate
    </div>

    <div class="details">
      <?php foreach ([
        ['Student',     $cert['full_name']],
        ['Course',      $cert['course_title']],
        ['Issued',      $issued],
        ['Certificate', $cert['certificate_number']],
        $cert['category_name'] ? ['Category', $cert['category_name']] : null,
        $cert['course_level']  ? ['Level',    $cert['course_level']]  : null,
      ] as $row):
        if (!$row) continue; ?>
        <div class="detail-row">
          <span class="detail-label"><?= $row[0] ?></span>
          <span class="detail-value <?= $row[0] === 'Certificate' ? 'mono' : '' ?>"><?= htmlspecialchars($row[1]) ?></span>
        </div>
      <?php endforeach; ?>
    </div>

    <div class="actions">
      <a href="../index.php" class="btn btn-ghost">← Home</a>
      <a href="../courses.php" class="btn btn-primary">Browse Courses</a>
    </div>

  <?php else: ?>
    <div class="icon">❌</div>
    <h1 class="status-title">Certificate Not Found</h1>
    <p class="status-sub">
      <?= $cert_number
        ? 'No valid certificate found for <strong style="color:rgba(255,255,255,.6)">' . htmlspecialchars($cert_number) . '</strong>. It may be invalid or revoked.'
        : 'No certificate number was provided.' ?>
    </p>
    <div class="actions">
      <a href="../index.php" class="btn btn-ghost">← Home</a>
      <a href="../courses.php" class="btn btn-primary">Browse Courses</a>
    </div>
  <?php endif; ?>

  <p class="powered">Global Institute of Research &amp; Advisory</p>
</div>

</body>
</html>
