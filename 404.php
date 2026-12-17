<?php
require_once 'includes/helpers.php';
http_response_code(404);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1.0">
  <title>Page Not Found — PediaCare Clinic</title>
  <link rel="stylesheet" href="assets/css/style.css">
  <style>
    body { background:var(--bg); display:flex; align-items:center; justify-content:center; min-height:100vh; }
    .error-box { text-align:center; max-width:480px; padding:40px 20px; }
    .error-code { font-size:120px; font-weight:900; color:var(--primary); line-height:1; font-family:'Quicksand',sans-serif; }
    .error-emoji { font-size:64px; margin:16px 0; }
    h1 { font-size:28px; font-weight:900; color:var(--text); margin-bottom:10px; }
    p { color:var(--text-muted); font-size:15px; line-height:1.7; margin-bottom:28px; }
  </style>
</head>
<body>
  <div class="error-box">
    <div class="error-code">404</div>
    <div class="error-emoji">🏥</div>
    <h1>Page Not Found</h1>
    <p>Oops! The page you're looking for doesn't exist or has been moved. Let's get you back on track.</p>
    <div style="display:flex;gap:12px;justify-content:center;flex-wrap:wrap;">
      <a href="index.php" class="btn btn-primary">🏠 Go Home</a>
      <a href="auth/parent-login.php" class="btn btn-ghost">🔑 Login</a>
    </div>
  </div>
</body>
</html>
