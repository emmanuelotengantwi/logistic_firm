<?php

require_once __DIR__ . '/includes/auth.php';

$user = current_user($pdo);

if ($user) {
    redirect(user_dashboard_path($user));
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>NAKS LOGISTICS | Smart Freight & Warehouse Solutions</title>
  <meta name="description" content="Modern logistics platform for air and sea freight, China warehouse intake, real-time shipment visibility, and customer portals." />
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;700;800&family=Sora:wght@600;700;800&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="/logistic_firm/styles.css" />
</head>
<body>
  <div class="topbar">
    <div class="container topbar-inner">
      <p>Email: info@nakslogistics.com</p>
      <p>Call: +233 00 000 0000</p>
      <p>Mon - Sat: 8:00 AM - 7:00 PM</p>
    </div>
  </div>

  <header class="site-header">
    <div class="container nav-wrap">
      <a href="/logistic_firm/index.php" class="logo">NAKS<span>LOGISTICS</span></a>

      <button class="menu-toggle" id="menuToggle" aria-expanded="false" aria-controls="siteNav" aria-label="Toggle navigation">
        <span></span><span></span><span></span>
      </button>

      <nav class="nav-links" id="siteNav">
        <a href="#home">Home</a>
        <a href="#services">Services</a>
        <a href="#process">Process</a>
        <a href="#portal">Portal</a>
        <a href="#contact">Contact</a>
      </nav>

      <div class="nav-cta">
        <a href="/logistic_firm/login.php" class="btn btn-sm btn-ghost">Login</a>
        <a href="/logistic_firm/signup.php" class="btn btn-sm">Create Account</a>
      </div>
    </div>
  </header>

  <main>
    <section class="hero section" id="home">
      <div class="container hero-grid">
        <div class="hero-copy">
          <p class="eyebrow">Modern Logistics Platform</p>
          <h1>Fast Freight. Clear Tracking. Better Control.</h1>
          <p>
            Run air and sea shipments with confidence. NAKS LOGISTICS gives you smart intake updates,
            customer shipping marks, and real-time visibility from warehouse to destination.
          </p>
          <div class="hero-actions">
            <a href="/logistic_firm/signup.php" class="btn">Start Shipping</a>
            <a href="/logistic_firm/login.php" class="btn btn-outline">Open Portal</a>
          </div>

          <div class="hero-metrics">
            <article>
              <strong>98.7%</strong>
              <span>On-time processing</span>
            </article>
            <article>
              <strong>24h</strong>
              <span>Warehouse confirmation</span>
            </article>
            <article>
              <strong>50k+</strong>
              <span>Packages managed</span>
            </article>
          </div>
        </div>

        <aside class="hero-panel">
          <h2>Live Operations Snapshot</h2>
          <ul>
            <li><span>Inbound items today</span><strong>216</strong></li>
            <li><span>Shipments in transit</span><strong>384</strong></li>
            <li><span>Customs clearance queue</span><strong>19</strong></li>
          </ul>
          <a class="text-link" href="/logistic_firm/signup.php">Get your shipping mark</a>
        </aside>
      </div>
    </section>

    <section class="section trust-strip">
      <div class="container trust-grid">
        <div><strong>China Warehouse Intake</strong><span>Structured receiving updates</span></div>
        <div><strong>User + Admin Dashboards</strong><span>Role-based workflow control</span></div>
        <div><strong>Air & Sea Fee Engine</strong><span>KG/CBM auto calculations</span></div>
      </div>
    </section>

    <section class="section" id="services">
      <div class="container">
        <div class="section-head">
          <p class="eyebrow">Core Services</p>
          <h2>Built for Ecommerce, SMEs, and Import Businesses</h2>
        </div>

        <div class="card-grid">
          <article class="card">
            <h3>Air Freight (KG)</h3>
            <p>Priority cargo movement with weight-based pricing and faster turnaround for urgent goods.</p>
          </article>
          <article class="card">
            <h3>Sea Freight (CBM)</h3>
            <p>Cost-efficient bulk shipping with CBM-based billing and scheduled consolidation cycles.</p>
          </article>
          <article class="card">
            <h3>Warehouse Receiving</h3>
            <p>Agent intake records include tracking code, receive date, ETA, CTN, CBM/KG and status.</p>
          </article>
          <article class="card">
            <h3>Customer Portal</h3>
            <p>Users monitor received goods, goods in transit, completed shipments, invoices and receipts.</p>
          </article>
        </div>
      </div>
    </section>

    <section class="section process" id="process">
      <div class="container">
        <div class="section-head">
          <p class="eyebrow">How It Works</p>
          <h2>Simple, Transparent Shipment Flow</h2>
        </div>

        <div class="steps-grid">
          <article class="step">
            <span class="step-no">01</span>
            <h3>Create Account</h3>
            <p>User signs up and receives unique Air and Sea shipping marks.</p>
          </article>
          <article class="step">
            <span class="step-no">02</span>
            <h3>Supplier Ships to China Warehouse</h3>
            <p>User copies warehouse address and mark into 1688/Taobao supplier checkout.</p>
          </article>
          <article class="step">
            <span class="step-no">03</span>
            <h3>Admin Logs and Updates</h3>
            <p>Warehouse team keys item details. User portal updates instantly with shipment status.</p>
          </article>
        </div>
      </div>
    </section>

    <section class="section portal" id="portal">
      <div class="container split-grid">
        <div>
          <p class="eyebrow">Portal Experience</p>
          <h2>Everything Your Customers Need In One Dashboard</h2>
          <ul class="check-list">
            <li>Shipment counters: Total, In Transit, Completed</li>
            <li>Recent shipment table with print receipt action</li>
            <li>Tracking lookup, payments, wallet, and invoice views</li>
            <li>Copy-ready warehouse address for supplier checkout</li>
          </ul>
          <div class="hero-actions">
            <a href="/logistic_firm/signup.php" class="btn">Try User Portal</a>
            <a href="/logistic_firm/login.php" class="btn btn-outline dark-outline">Admin Login</a>
          </div>
        </div>

        <aside class="why-box">
          <h3>Why Teams Choose NAKS</h3>
          <div class="why-item">
            <strong>Operational Clarity</strong>
            <p>Standardized intake records reduce manual confusion and support faster updates.</p>
          </div>
          <div class="why-item">
            <strong>Data-Driven Pricing</strong>
            <p>Built-in KG and CBM logic keeps shipping fee calculations predictable.</p>
          </div>
          <div class="why-item">
            <strong>Scalable Workflow</strong>
            <p>Add users, receive more goods, and keep dashboards organized as volume grows.</p>
          </div>
        </aside>
      </div>
    </section>

    <section class="section contact" id="contact">
      <div class="container contact-grid">
        <div>
          <p class="eyebrow">Get Started</p>
          <h2>Request a Logistics Plan</h2>
          <p>Tell us your shipping route and product type. Our team will respond with a tailored process.</p>
          <div class="contact-meta">
            <p><strong>Location:</strong> Accra, Ghana</p>
            <p><strong>Email:</strong> info@nakslogistics.com</p>
            <p><strong>Phone:</strong> +233 00 000 0000</p>
          </div>
        </div>

        <form class="contact-form" id="quoteForm">
          <label>
            Full Name
            <input type="text" name="name" required />
          </label>
          <label>
            Business Email
            <input type="email" name="email" required />
          </label>
          <label>
            Shipment Details
            <textarea name="message" rows="4" required></textarea>
          </label>
          <button type="submit" class="btn">Send Request</button>
          <p id="formMessage" class="form-message" aria-live="polite"></p>
        </form>
      </div>
    </section>
  </main>

  <footer class="site-footer">
    <div class="container footer-grid">
      <div>
        <a class="logo" href="/logistic_firm/index.php">NAKS<span>LOGISTICS</span></a>
        <p>Modern freight and warehouse management for growing businesses.</p>
      </div>
      <div>
        <h3>Company</h3>
        <a href="#services">Services</a>
        <a href="#process">How It Works</a>
        <a href="#contact">Contact</a>
      </div>
      <div>
        <h3>Portal</h3>
        <a href="/logistic_firm/login.php">Login</a>
        <a href="/logistic_firm/signup.php">Create Account</a>
      </div>
    </div>
    <div class="container footer-bottom">
      <p>&copy; <span id="year"></span> NAKS LOGISTICS. All rights reserved.</p>
    </div>
  </footer>

  <script src="/logistic_firm/script.js"></script>
</body>
</html>
