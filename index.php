<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>PediaCare Clinic — Pediatric Appointment Management</title>
  <link rel="stylesheet" href="assets/css/style.css">
  <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>🏥</text></svg>">
  <style>
    .departments-section{padding:80px;background:var(--bg);}
    .departments-section h2{text-align:center;font-size:36px;font-weight:900;margin-bottom:8px;}
    .departments-section .section-sub{text-align:center;color:var(--text-muted);margin-bottom:48px;font-size:16px;}
    .dept-showcase{display:grid;grid-template-columns:repeat(5,1fr);gap:20px;}
    .dept-showcase-card{background:var(--surface);border-radius:var(--radius);padding:28px 20px;text-align:center;border:1px solid var(--border-light);box-shadow:var(--shadow-card);transition:var(--transition);}
    .dept-showcase-card:hover{transform:translateY(-6px);box-shadow:var(--shadow);}
    .dept-showcase-card .d-icon{font-size:40px;margin-bottom:14px;}
    .dept-showcase-card h3{font-size:15px;font-weight:800;color:var(--text);}
    .dept-showcase-card p{font-size:13px;color:var(--text-muted);margin-top:6px;line-height:1.6;}
    .cta-section{padding:80px;background:linear-gradient(160deg,var(--primary) 0%,var(--teal) 100%);text-align:center;color:white;}
    .cta-section h2{font-size:40px;font-weight:900;margin-bottom:12px;}
    .cta-section p{font-size:17px;opacity:0.9;margin-bottom:36px;}
    .cta-section .btn-primary{background:white;color:var(--primary);box-shadow:0 4px 20px rgba(0,0,0,0.15);}
    .cta-section .btn-outline{border-color:white;color:white;}
    .cta-section .btn-outline:hover{background:white;color:var(--primary);}
    .footer{background:var(--text);color:rgba(255,255,255,0.7);padding:40px 80px;display:grid;grid-template-columns:2fr 1fr 1fr;gap:40px;}
    .footer h4{color:white;font-size:16px;font-weight:800;margin-bottom:14px;}
    .footer a{color:rgba(255,255,255,0.6);display:block;margin-bottom:8px;font-size:14px;}
    .footer a:hover{color:white;}
    .footer-bottom{background:rgba(0,0,0,0.2);text-align:center;padding:16px;font-size:13px;color:rgba(255,255,255,0.5);}
    .portal-cards{display:grid;grid-template-columns:repeat(3,1fr);gap:20px;margin-top:40px;}
    .portal-card{background:rgba(255,255,255,0.1);border:1px solid rgba(255,255,255,0.2);border-radius:var(--radius);padding:24px;backdrop-filter:blur(8px);transition:var(--transition);}
    .portal-card:hover{background:rgba(255,255,255,0.2);transform:translateY(-4px);}
    .portal-card .p-icon{font-size:36px;margin-bottom:12px;}
    .portal-card h3{font-size:18px;font-weight:800;color:white;margin-bottom:6px;}
    .portal-card p{font-size:14px;color:rgba(255,255,255,0.8);margin-bottom:16px;line-height:1.6;}
    @media(max-width:768px){.dept-showcase,.portal-cards{grid-template-columns:1fr 1fr;}.footer{grid-template-columns:1fr;padding:40px 24px;}.departments-section,.features-section,.cta-section{padding:60px 24px;}}
  </style>
</head>
<body>
<?php
require_once 'includes/helpers.php';
startSession();
?>

<!-- Navigation -->
<nav class="landing-nav">
  <div style="display:flex;align-items:center;gap:10px;">
    <div style="width:38px;height:38px;background:linear-gradient(135deg,var(--primary),var(--teal));border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:18px;color:white;">🏥</div>
    <div>
      <div style="font-family:'Quicksand',sans-serif;font-weight:700;font-size:18px;color:var(--text);">PediaCare</div>
      <div style="font-size:11px;color:var(--text-muted);font-weight:600;">Pediatric Clinic</div>
    </div>
  </div>
  <div style="display:flex;gap:24px;align-items:center;">
    <a href="#features" style="font-size:14px;font-weight:600;color:var(--text-muted);">Features</a>
    <a href="#departments" style="font-size:14px;font-weight:600;color:var(--text-muted);">Departments</a>
    <a href="auth/parent-login.php" class="btn btn-outline btn-sm">Login</a>
    <a href="auth/parent-register.php" class="btn btn-primary btn-sm">Register</a>
  </div>
</nav>

<!-- Hero -->
<section class="landing-hero">
  <div class="hero-content">
    <div class="hero-badge">🏥 Trusted Pediatric Care Since 2010</div>
    <h1 class="hero-title">
      Caring for Your <span>Little Ones</span> with Expert Hands
    </h1>
    <p class="hero-desc">PediaCare makes it easy to book appointments, manage your child's health records, and connect with specialist doctors — all in one place.</p>
    <div class="hero-actions">
      <a href="auth/parent-register.php" class="btn btn-primary btn-lg">Get Started Free</a>
      <a href="auth/parent-login.php" class="btn btn-ghost btn-lg">Sign In</a>
    </div>
    <div style="margin-top:32px;display:flex;gap:32px;">
      <div style="text-align:center;"><div style="font-size:24px;font-weight:900;color:var(--primary);">500+</div><div style="font-size:12px;color:var(--text-muted);font-weight:600;">Happy Patients</div></div>
      <div style="text-align:center;"><div style="font-size:24px;font-weight:900;color:var(--secondary);">6</div><div style="font-size:12px;color:var(--text-muted);font-weight:600;">Specialist Doctors</div></div>
      <div style="text-align:center;"><div style="font-size:24px;font-weight:900;color:var(--accent-warm);">5</div><div style="font-size:12px;color:var(--text-muted);font-weight:600;">Departments</div></div>
      <div style="text-align:center;"><div style="font-size:24px;font-weight:900;color:var(--purple);">4.9⭐</div><div style="font-size:12px;color:var(--text-muted);font-weight:600;">Rating</div></div>
    </div>
  </div>
  <div class="hero-visual">
    <div class="hero-card-grid">
      <div class="mini-card" style="grid-column:span 2;display:flex;align-items:center;gap:14px;text-align:left;">
        <div style="width:48px;height:48px;background:linear-gradient(135deg,var(--secondary),#48BB78);border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:22px;flex-shrink:0;">✅</div>
        <div><h4>Appointment Confirmed!</h4><p>Dr. Sarah Mitchell — Tomorrow 10:30 AM</p></div>
      </div>
      <div class="mini-card"><div class="mini-icon">👶</div><h4>Child Profiles</h4><p>Manage all health records</p></div>
      <div class="mini-card"><div class="mini-icon">📅</div><h4>Easy Booking</h4><p>Pick slots instantly</p></div>
      <div class="mini-card"><div class="mini-icon">🤖</div><h4>AI Assistant</h4><p>24/7 smart chatbot</p></div>
      <div class="mini-card"><div class="mini-icon">🔔</div><h4>Reminders</h4><p>Never miss a visit</p></div>
    </div>
  </div>
</section>

<!-- Features -->
<section class="features-section" id="features">
  <h2>Everything You Need</h2>
  <p class="section-sub">Powerful features designed to make pediatric healthcare management simple and stress-free.</p>
  <div class="features-grid">
    <div class="feature-card">
      <div class="f-icon">📅</div>
      <h3>Smart Appointment Booking</h3>
      <p>Browse available time slots in real-time, select your preferred doctor and department, and confirm your booking instantly.</p>
    </div>
    <div class="feature-card">
      <div class="f-icon">👶</div>
      <h3>Child Health Profiles</h3>
      <p>Maintain complete health records for each child — including medical history, allergies, medications, and uploaded health images.</p>
    </div>
    <div class="feature-card">
      <div class="f-icon">🔔</div>
      <h3>Smart Notifications</h3>
      <p>Receive instant confirmations, appointment reminders, and updates directly through the platform.</p>
    </div>
    <div class="feature-card">
      <div class="f-icon">👨‍⚕️</div>
      <h3>Doctor Dashboard</h3>
      <p>Doctors access their full schedule, patient records, and can add clinical notes for comprehensive patient care.</p>
    </div>
    <div class="feature-card">
      <div class="f-icon">🚨</div>
      <h3>Urgent Appointment Support</h3>
      <p>Need immediate care? Flag your appointment as urgent with a reason, and the clinic will prioritize your case.</p>
    </div>
    <div class="feature-card">
      <div class="f-icon">🤖</div>
      <h3>AI Chatbot Assistant</h3>
      <p>Our intelligent PediaBot is available around the clock to help you navigate the system, answer questions, and guide bookings.</p>
    </div>
  </div>
</section>

<!-- Departments -->
<section class="departments-section" id="departments">
  <h2>Our Departments</h2>
  <p class="section-sub">Specialized care for every aspect of your child's health.</p>
  <div class="dept-showcase">
    <div class="dept-showcase-card"><div class="d-icon">🍼</div><h3>Pediatrics</h3><p>Comprehensive general care for children from birth through adolescence.</p></div>
    <div class="dept-showcase-card"><div class="d-icon">👂</div><h3>ENT</h3><p>Ear, nose, and throat specialist care for children of all ages.</p></div>
    <div class="dept-showcase-card"><div class="d-icon">🦷</div><h3>Dental</h3><p>Gentle, fun dental care to build healthy habits from an early age.</p></div>
    <div class="dept-showcase-card"><div class="d-icon">🦴</div><h3>Orthopedic</h3><p>Expert bone, joint, and muscle care for growing children.</p></div>
    <div class="dept-showcase-card"><div class="d-icon">🌸</div><h3>Dermatology</h3><p>Skin condition diagnosis and treatment for infants, children, and teens.</p></div>
  </div>
</section>

<!-- CTA / Portals -->
<section class="cta-section">
  <h2>Choose Your Portal</h2>
  <p>Access the system through your dedicated portal — tailored for your role.</p>
  <div class="portal-cards">
    <div class="portal-card">
      <div class="p-icon">👪</div>
      <h3>Parent Portal</h3>
      <p>Manage your children's profiles, book appointments, and track health records.</p>
      <a href="auth/parent-login.php" class="btn btn-outline" style="border-color:rgba(255,255,255,0.6);color:white;display:inline-flex;">Login as Parent →</a>
    </div>
    <div class="portal-card">
      <div class="p-icon">👨‍⚕️</div>
      <h3>Doctor Portal</h3>
      <p>View your schedule, patient appointments, and add medical notes securely.</p>
      <a href="auth/doctor-login.php" class="btn btn-outline" style="border-color:rgba(255,255,255,0.6);color:white;display:inline-flex;">Login as Doctor →</a>
    </div>
    <div class="portal-card">
      <div class="p-icon">⚙️</div>
      <h3>Admin Portal</h3>
      <p>Manage the entire clinic — appointments, doctors, schedules, and more.</p>
      <a href="auth/admin-login.php" class="btn btn-outline" style="border-color:rgba(255,255,255,0.6);color:white;display:inline-flex;">Login as Admin →</a>
    </div>
  </div>
</section>

<!-- Footer -->
<footer class="footer">
  <div>
    <div style="display:flex;align-items:center;gap:10px;margin-bottom:16px;">
      <div style="width:36px;height:36px;background:linear-gradient(135deg,var(--primary),var(--teal));border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:16px;color:white;">🏥</div>
      <span style="color:white;font-family:'Quicksand',sans-serif;font-size:18px;font-weight:700;">PediaCare Clinic</span>
    </div>
    <p style="font-size:14px;line-height:1.7;max-width:280px;">Providing compassionate, expert pediatric healthcare to families since 2010.</p>
    <div style="margin-top:16px;font-size:13px;">📍 123 Health Ave, Medical District<br>📞 +1 (555) 123-4567<br>📧 info@pediacare.com</div>
  </div>
  <div>
    <h4>Quick Links</h4>
    <a href="auth/parent-register.php">Register as Parent</a>
    <a href="auth/parent-login.php">Parent Login</a>
    <a href="auth/doctor-login.php">Doctor Login</a>
    <a href="auth/admin-login.php">Admin Login</a>
  </div>
  <div>
    <h4>Departments</h4>
    <a href="#">Pediatrics</a>
    <a href="#">ENT</a>
    <a href="#">Dental</a>
    <a href="#">Orthopedic</a>
    <a href="#">Dermatology</a>
  </div>
</footer>
<div class="footer-bottom">© <?= date('Y') ?> PediaCare Clinic. Built with ❤️ for children's health.</div>

<!-- PediaBot AI Chatbot (injected by chatbot.js) -->
<script src="assets/js/main.js"></script>
<script src="assets/js/chatbot.js"></script>
</body>
</html>
