<?php

require_once __DIR__ . '/includes/auth.php';

$user = current_user($pdo);

function wants_json_response(): bool
{
    $accept = (string) ($_SERVER['HTTP_ACCEPT'] ?? '');
    $xrw = (string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '');

    return stripos($accept, 'application/json') !== false || $xrw === 'fetch';
}

function csrf_token(): string
{
    if (!isset($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token']) || $_SESSION['csrf_token'] === '') {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function verify_csrf_token(string $token): bool
{
    $stored = (string) ($_SESSION['csrf_token'] ?? '');
    if ($stored === '' || $token === '') {
        return false;
    }

    return hash_equals($stored, $token);
}

$contactResponse = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['name'], $_POST['email'], $_POST['message'])) {
    $name = trim((string) ($_POST['name'] ?? ''));
    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    $message = trim((string) ($_POST['message'] ?? ''));
    $honeypot = trim((string) ($_POST['website'] ?? ''));
    $token = (string) ($_POST['csrf_token'] ?? '');

    if (!verify_csrf_token($token)) {
        $contactResponse = ['ok' => false, 'message' => 'Your session expired. Please refresh the page and try again.'];
    } elseif ($honeypot !== '') {
        // Likely bot submission: pretend success and do not store.
        $contactResponse = ['ok' => true, 'message' => 'Thanks — we received your request and will respond shortly.'];
    } elseif ($name === '' || $email === '' || $message === '') {
        $contactResponse = ['ok' => false, 'message' => 'Please fill in your name, email, and shipment details.'];
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $contactResponse = ['ok' => false, 'message' => 'Please enter a valid email address.'];
    } elseif (strlen($message) < 10) {
        $contactResponse = ['ok' => false, 'message' => 'Please add a bit more detail about your shipment (at least 10 characters).'];
    } else {
        $payload = [
            'created_at' => gmdate('c'),
            'name' => $name,
            'email' => $email,
            'message' => $message,
            'ip' => (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
            'user_agent' => substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 300),
            'page' => (string) ($_SERVER['REQUEST_URI'] ?? ''),
        ];

        $filePath = __DIR__ . '/data/quote_requests.jsonl';
        file_put_contents(
            $filePath,
            json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . PHP_EOL,
            FILE_APPEND | LOCK_EX
        );

        $contactResponse = ['ok' => true, 'message' => 'Thanks — your request is in. We’ll email you with a tailored logistics plan and quote.'];
    }

    if (wants_json_response()) {
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode($contactResponse, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }
}

if ($user && $_SERVER['REQUEST_METHOD'] === 'GET') {
    redirect(user_dashboard_path($user));
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Amooksco Logistic | Your Goods Are In Trusted Hands</title>
  <meta name="description" content="Your goods are in trusted hands. Amooksco Logistic delivers premier air and sea freight, China warehouse intake, real-time shipment tracking and customer portals." />
  <meta name="theme-color" content="#1d2756" />
  <meta property="og:title" content="Amooksco Logistic | Delivering on time" />
  <meta property="og:description" content="Premier air and sea freight, China warehouse intake, and real-time shipment tracking with customer portals." />
  <meta property="og:type" content="website" />
  <meta property="og:image" content="/logistic_firm/assets/amooksco.jpeg" />
  <meta property="og:url" content="/logistic_firm/index.php" />
  <meta name="twitter:card" content="summary_large_image" />
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Onest:wght@400;500;600;700;800&family=Instrument+Sans:ital,wght@0,400;0,500;0,600;0,700;1,400&display=swap" rel="stylesheet" />
  <link rel="icon" href="/logistic_firm/assets/amooksco.jpeg" />
  <link rel="stylesheet" href="/logistic_firm/styles.css" />
</head>
<body>

  <a class="skip-link" href="#main">Skip to content</a>

	  <!-- HEADER -->
		  <header class="site-header" id="siteHeader">
		    <div class="container nav-wrap">
		      <a href="/logistic_firm/index.php" class="logo logo--header">
	        <img src="/logistic_firm/assets/amooksco.jpeg" alt="Amooksco Logistic logo" class="logo-img" />
	        <span class="logo-text">AMOOKSCO <span class="logo-accent">LOGISTIC</span></span>
	      </a>

      <button class="menu-toggle" id="menuToggle" aria-expanded="false" aria-controls="siteNav" aria-label="Toggle navigation">
        <span></span><span></span><span></span>
      </button>

	      <nav class="nav-links" id="siteNav" aria-label="Primary">
	        <a href="#home">Home</a>
	        <a href="#services">Services</a>
	        <a href="#process">How It Works</a>
	        <a href="#features">Why Amooksco</a>
	        <a href="#contact">Contact</a>
	        <a href="/logistic_firm/login.php">Shipment Tracking</a>
	      </nav>

      <div class="nav-right">
        <span class="nav-phone">+233 00 000 0000</span>
        <a href="#contact" class="nav-msg">Message Us</a>
        <a href="/logistic_firm/login.php" class="btn btn-gold btn-sm">Customer Portal</a>
      </div>
	    </div>
	  </header>

	  <main id="main">

    <!-- HERO -->
    <section class="hero section" id="home">
      <div class="container hero-grid">
        <div class="hero-copy">
          <p class="eyebrow">DELIVERING YOUR DREAMS</p>
          <h1>Delivering<br>on time.</h1>
          <p class="hero-sub">Your Premier Partner in International Logistics. We understand that the success of your business hinges on reliable, efficient, and cost-effective logistics operations.</p>
          <div class="hero-actions">
            <a href="/logistic_firm/signup.php" class="btn btn-gold">Get a Free Quote</a>
            <a href="#contact" class="hero-text-link">GET IN TOUCH <span class="hero-arrow">&#8594;</span></a>
          </div>
        </div>

        <div class="hero-visual">
          <div class="hex-cluster">
            <div class="hex hex-1">
              <div class="hex-inner">
                <svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M22 2L11 13"/><path d="M22 2L15 22 11 13 2 9l20-7z"/></svg>
                <span class="hex-label">Shipping</span>
              </div>
            </div>
            <div class="hex hex-2">
              <div class="hex-inner">
                <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="1" y="3" width="15" height="13"/><path d="M16 8h4l3 3v5h-7V8z"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg>
                <span class="hex-label">Inventory</span>
              </div>
            </div>
            <div class="hex hex-3">
              <div class="hex-inner">
                <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0118 0z"/><circle cx="12" cy="10" r="3"/></svg>
                <span class="hex-label">Delivery</span>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- ABOUT -->
    <section class="section about-section" id="about">
      <div class="container about-grid">
        <div class="about-left">
          <p class="eyebrow">— ABOUT US</p>
          <h2>Affordable and Reliable Logistics Solutions</h2>
        </div>
        <div class="about-right">
          <p>At Amooksco Logistic, our mission is to deliver exceptional international logistics services by providing comprehensive, tailored solutions. We aim to enhance the productivity and profitability of our clients — importers, exporters, and partners — while driving our organisation's success.</p>
          <div class="about-actions">
            <a href="#services" class="btn btn-gold">Our Solutions</a>
            <a href="/logistic_firm/signup.php" class="btn btn-outline-navy">
              <span style="font-size:1.1em">+</span> Ship with Us
            </a>
          </div>
        </div>
      </div>
    </section>

    <!-- SERVICES -->
    <section class="section services-section" id="services">
      <div class="container services-grid">
        <div class="services-left">
          <div class="services-banner">
            <p class="services-banner-text">WE LEAD<br>FREIGHT<br>FORWARDING.</p>
            <div class="services-globe">
              <svg viewBox="0 0 100 100" fill="none" xmlns="http://www.w3.org/2000/svg" width="160" height="160" opacity="0.25">
                <circle cx="50" cy="50" r="46" stroke="white" stroke-width="2"/>
                <ellipse cx="50" cy="50" rx="20" ry="46" stroke="white" stroke-width="1.5"/>
                <line x1="4" y1="50" x2="96" y2="50" stroke="white" stroke-width="1.5"/>
                <line x1="50" y1="4" x2="50" y2="96" stroke="white" stroke-width="1.5"/>
                <path d="M4 30 Q50 38 96 30" stroke="white" stroke-width="1"/>
                <path d="M4 70 Q50 62 96 70" stroke="white" stroke-width="1"/>
              </svg>
              <div class="services-plane-icon">
                <svg width="64" height="64" viewBox="0 0 24 24" fill="white" xmlns="http://www.w3.org/2000/svg"><path d="M21 16v-2l-8-5V3.5c0-.83-.67-1.5-1.5-1.5S10 2.67 10 3.5V9l-8 5v2l8-2.5V19l-2 1.5V22l3.5-1 3.5 1v-1.5L13 19v-5.5l8 2.5z"/></svg>
              </div>
            </div>
          </div>
        </div>

        <div class="services-right">
          <p class="eyebrow">— SERVICES</p>
          <h2>We assure <em>fast and secure</em><br>logistics solutions for you.</h2>

          <div class="accordion" id="servicesAccordion">
            <div class="accordion-item">
              <button class="accordion-btn" aria-expanded="false">
                Air Freight Service
                <span class="acc-icon">+</span>
              </button>
              <div class="accordion-body">
                <p>Priority cargo movement by air with weight-based (KG) pricing and fast turnaround for urgent goods. Ideal for time-sensitive imports from China and Asia.</p>
              </div>
            </div>
            <div class="accordion-item">
              <button class="accordion-btn" aria-expanded="false">
                Sea Freight Forwarding
                <span class="acc-icon">+</span>
              </button>
              <div class="accordion-body">
                <p>Cost-efficient bulk shipping by sea with CBM-based billing and scheduled consolidation cycles. Perfect for large volume orders at competitive rates.</p>
              </div>
            </div>
            <div class="accordion-item">
              <button class="accordion-btn" aria-expanded="false">
                Warehouse Receiving
                <span class="acc-icon">+</span>
              </button>
              <div class="accordion-body">
                <p>Structured China warehouse intake with full records: tracking code, receive date, ETA, CTN, CBM/KG, and live status updates on your customer portal.</p>
              </div>
            </div>
            <div class="accordion-item">
              <button class="accordion-btn" aria-expanded="false">
                Customer Portal Access
                <span class="acc-icon">+</span>
              </button>
              <div class="accordion-body">
                <p>Full-featured dashboard to monitor shipments, check invoices, manage wallet top-ups, request pickups, lodge complaints, and print receipts.</p>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- PROCESS STEPS -->
    <section class="process-section" id="process">
      <div class="container">
        <div class="process-bar">
          <div class="process-step">
            <span class="step-num">1</span>
            <span class="step-label">Receive Shipment and Orders</span>
          </div>
          <span class="step-arrow">&#8250;</span>
          <div class="process-step">
            <span class="step-num">2</span>
            <span class="step-label">Processing &amp; Transportation</span>
          </div>
          <span class="step-arrow">&#8250;</span>
          <div class="process-step">
            <span class="step-num">3</span>
            <span class="step-label">Delivery to Destinations</span>
          </div>
        </div>
      </div>
    </section>

    <!-- TESTIMONIALS -->
    <section class="testimonials-section" id="testimonials">
      <div class="container testimonials-layout">
        <div class="testimonials-copy">
          <p class="eyebrow eyebrow-gold">— TESTIMONIALS</p>
          <h2>Let's read user reviews.</h2>

          <div class="testimonial-slider" id="testimonialSlider">
            <div class="testimonial-slide active">
              <blockquote>"Amooksco Logistic transformed our supply chain with their groupage services from China. The cost savings and timely deliveries were impressive. Their team's expertise made importing seamless, and the real-time tracking via the secured portal gave us peace of mind. Highly recommend."</blockquote>
              <cite>Kwame Asante &nbsp;&mdash;&nbsp; CEO, Accra Imports Ltd</cite>
            </div>
            <div class="testimonial-slide">
              <blockquote>"Reliable, fast, and professional. Amooksco handled our sea freight from Guangzhou to Tema with zero delays. Their warehouse receiving system kept us updated at every stage of the journey."</blockquote>
              <cite>Ama Boateng &nbsp;&mdash;&nbsp; Operations Manager, FadoMart Ghana</cite>
            </div>
            <div class="testimonial-slide">
              <blockquote>"The customer portal is incredibly easy to use. I can see all my shipments, download invoices, and track packages in real time. Best logistics partner we have worked with in Ghana."</blockquote>
              <cite>Kofi Mensah &nbsp;&mdash;&nbsp; Director, G-YAQ Imports &amp; Wholesale</cite>
            </div>
          </div>

          <div class="testimonial-nav">
            <button class="tnav-btn" id="tPrev" aria-label="Previous">&#8592;</button>
            <div class="tnav-dots" id="tDots"></div>
            <button class="tnav-btn" id="tNext" aria-label="Next">&#8594;</button>
          </div>
        </div>
      </div>
    </section>

    <!-- MARQUEE -->
    <div class="marquee-section">
      <div class="marquee-track">
        <div class="marquee-inner" aria-hidden="true">
          <span>KodeCentury</span>
          <span class="marquee-dot">&#9679;</span>
          <span>FadoMart GH</span>
          <span class="marquee-dot">&#9679;</span>
          <span>G-YAQ Imports</span>
          <span class="marquee-dot">&#9679;</span>
          <span>Bags &amp; Bottles GH</span>
          <span class="marquee-dot">&#9679;</span>
          <span>Isef Techno</span>
          <span class="marquee-dot">&#9679;</span>
          <span>Accra Imports Ltd</span>
          <span class="marquee-dot">&#9679;</span>
          <span>AfroBiz Traders</span>
          <span class="marquee-dot">&#9679;</span>
          <span>GoldCoast Supply</span>
          <span class="marquee-dot">&#9679;</span>
          <!-- duplicate for seamless loop -->
          <span>KodeCentury</span>
          <span class="marquee-dot">&#9679;</span>
          <span>FadoMart GH</span>
          <span class="marquee-dot">&#9679;</span>
          <span>G-YAQ Imports</span>
          <span class="marquee-dot">&#9679;</span>
          <span>Bags &amp; Bottles GH</span>
          <span class="marquee-dot">&#9679;</span>
          <span>Isef Techno</span>
          <span class="marquee-dot">&#9679;</span>
          <span>Accra Imports Ltd</span>
          <span class="marquee-dot">&#9679;</span>
          <span>AfroBiz Traders</span>
          <span class="marquee-dot">&#9679;</span>
          <span>GoldCoast Supply</span>
          <span class="marquee-dot">&#9679;</span>
        </div>
      </div>
    </div>

    <!-- FEATURES -->
    <section class="section features-section" id="features">
      <div class="container">
        <div class="features-head">
          <div class="features-head-left">
            <p class="eyebrow">— OUR FEATURES</p>
            <h2>Why customers choose <span class="underline-gold">Amooksco</span></h2>
          </div>
          <p class="features-head-right">We aim to keep customer satisfaction at the highest level with our fast deliveries, wide transportation network, customs clearance management, technological solutions and customised services.</p>
        </div>

        <div class="features-grid">
          <article class="feature-card">
            <div class="feature-icon">
              <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 15s1-1 4-1 5 2 8 2 4-1 4-1V3s-1 1-4 1-5-2-8-2-4 1-4 1z"/><line x1="4" y1="22" x2="4" y2="15"/></svg>
            </div>
            <h3>Customer-Centric Solutions</h3>
            <p>Tailored logistics services to meet unique individual and business needs.</p>
          </article>
          <article class="feature-card">
            <div class="feature-icon">
              <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0110 0v4"/></svg>
            </div>
            <h3>Innovative Technology</h3>
            <p>Cutting-edge tools to streamline and enhance supply chain efficiency.</p>
          </article>
          <article class="feature-card">
            <div class="feature-icon">
              <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 000 7h5a3.5 3.5 0 010 7H6"/></svg>
            </div>
            <h3>Competitive Pricing</h3>
            <p>Cost-effective solutions through strategic partnerships, maximising your bottom line.</p>
          </article>
          <article class="feature-card">
            <div class="feature-icon">
              <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg>
            </div>
            <h3>Reliable Service 24/7</h3>
            <p>Fast, dependable logistics with a focus on customer satisfaction and service quality.</p>
          </article>
        </div>
      </div>
    </section>

    <!-- CREATIVE APPROACH -->
    <section class="section approach-section" id="approach">
      <div class="container approach-grid">
        <div class="approach-copy">
          <p class="eyebrow">— CREATIVE APPROACH</p>
          <h2>Your Premier Partner in International Logistics.</h2>
          <p>Founded in Ghana, West Africa, Amooksco Logistic has years of experience in freight forwarding and procurement. With a strong focus on the Asian market and a commitment to serving clients across Africa, we pride ourselves on delivering fast, affordable, and reliable logistics solutions. Our dedicated team ensures every client receives personalised, efficient service tailored to their needs.</p>
          <ul class="check-list">
            <li>Packaging and Storage</li>
            <li>Worldwide Transport</li>
            <li>Door-to-Door Delivery</li>
          </ul>
          <a href="#services" class="btn btn-gold approach-cta">Our Solutions</a>
        </div>
        <div class="approach-visual">
          <div class="approach-img">
            <div class="approach-badge">
              <strong>50k+</strong>
              <span>Packages Managed</span>
            </div>
            <div class="approach-stats">
              <div>
                <strong>98.7%</strong>
                <span>On-time Rate</span>
              </div>
              <div>
                <strong>24h</strong>
                <span>Intake Confirmation</span>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- FAQ -->
    <section class="section faq-section" id="faq">
      <div class="container faq-wrap">
        <div class="faq-head">
          <p class="eyebrow">— FAQ</p>
          <h2>Frequently Asked Questions</h2>
        </div>
        <div class="accordion" id="faqAccordion">
          <div class="accordion-item">
            <button class="accordion-btn" aria-expanded="false">
              How do I get my shipping mark?
              <span class="acc-icon">+</span>
            </button>
            <div class="accordion-body">
              <p>Simply create a free account on our portal. Once registered, you will automatically receive a unique Air shipping mark and Sea shipping mark. Use these as your name/reference when sending goods to our China warehouse.</p>
            </div>
          </div>
          <div class="accordion-item">
            <button class="accordion-btn" aria-expanded="false">
              What is the difference between Air and Sea freight?
              <span class="acc-icon">+</span>
            </button>
            <div class="accordion-body">
              <p>Air freight is priced per kilogram (KG) and is faster — ideal for urgent or lightweight goods. Sea freight is priced per cubic metre (CBM) and is more economical for large, heavy, or bulk shipments.</p>
            </div>
          </div>
          <div class="accordion-item">
            <button class="accordion-btn" aria-expanded="false">
              How can I track my shipment?
              <span class="acc-icon">+</span>
            </button>
            <div class="accordion-body">
              <p>Log into your customer portal and navigate to "My Shipment" or "Track your Shipment." You can filter by status (received, in-transit, completed) and view all details in real time.</p>
            </div>
          </div>
          <div class="accordion-item">
            <button class="accordion-btn" aria-expanded="false">
              How long does delivery take?
              <span class="acc-icon">+</span>
            </button>
            <div class="accordion-body">
              <p>Air freight typically takes 7–14 days from China to Ghana. Sea freight usually takes 30–45 days depending on consolidation schedules and customs clearance. Your ETA will be visible on your dashboard once your goods are received.</p>
            </div>
          </div>
          <div class="accordion-item">
            <button class="accordion-btn" aria-expanded="false">
              How do I pay for my shipment?
              <span class="acc-icon">+</span>
            </button>
            <div class="accordion-body">
              <p>Payments are managed through your wallet in the customer portal. You can top up your wallet balance and shipping fees will be applied once your goods arrive. A full invoice and receipt is available for download.</p>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- CONTACT / CTA -->
    <section class="section contact-section" id="contact">
      <div class="container contact-grid">
        <div class="contact-copy">
          <p class="eyebrow">— GET STARTED</p>
          <h2>Request a Logistics Plan</h2>
          <p>Tell us your shipping route and product type. Our team will respond with a tailored process and competitive quote.</p>
	          <ul class="contact-meta">
            <li>
              <span class="contact-icon">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0118 0z"/><circle cx="12" cy="10" r="3"/></svg>
              </span>
              <span><strong>Location:</strong> Accra, Ghana</span>
            </li>
            <li>
              <span class="contact-icon">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
              </span>
              <span><strong>Email:</strong> info@amooksco.com</span>
            </li>
            <li>
              <span class="contact-icon">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 16.92v3a2 2 0 01-2.18 2 19.79 19.79 0 01-8.63-3.07A19.5 19.5 0 013.95 12a19.79 19.79 0 01-3.07-8.67A2 2 0 012.85 1.18h3a2 2 0 012 1.72c.127.96.361 1.903.7 2.81a2 2 0 01-.45 2.11L7.09 8.91a16 16 0 006 6l1.27-1.27a2 2 0 012.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0121.5 16h1.42z"/></svg>
              </span>
              <span><strong>Phone:</strong> +233 00 000 0000</span>
	            </li>
	          </ul>

	        </div>

	        <form class="contact-form" id="quoteForm" method="post" action="/logistic_firm/index.php#contact">
	          <input type="hidden" name="csrf_token" value="<?= esc(csrf_token()) ?>" />
	          <div class="hp-field-wrap" aria-hidden="true">
	            <label>
	              Website
	              <input type="text" name="website" tabindex="-1" autocomplete="off" />
	            </label>
	          </div>
	          <label>
	            Full Name
	            <input type="text" name="name" placeholder="Your full name" autocomplete="name" required />
	          </label>
	          <label>
	            Business Email
	            <input type="email" name="email" placeholder="you@company.com" autocomplete="email" required />
	          </label>
	          <label>
	            Shipment Details
	            <textarea name="message" rows="4" placeholder="Describe your shipment route, product type, and volume..." required></textarea>
	          </label>
	          <button type="submit" class="btn btn-gold">Send Request</button>
	          <p
	            id="formMessage"
	            class="form-message<?= $contactResponse ? ($contactResponse['ok'] ? ' is-success' : ' is-error') : '' ?>"
	            aria-live="polite"
	          ><?= $contactResponse ? esc((string) $contactResponse['message']) : '' ?></p>
	        </form>
	      </div>
	    </section>

  </main>

  <!-- FOOTER -->
  <footer class="site-footer">
    <div class="container footer-grid">
	      <div class="footer-brand">
	        <a class="logo logo--footer" href="/logistic_firm/index.php">
	          <img src="/logistic_firm/assets/amooksco.jpeg" alt="Amooksco Logistic logo" class="logo-img" />
	          <span class="logo-text">AMOOKSCO <span class="logo-accent">LOGISTIC</span></span>
	        </a>
	        <p>Modern freight and warehouse management for growing businesses across Africa.</p>
	      </div>
      <div>
        <h4>Company</h4>
        <a href="#about">About Us</a>
        <a href="#services">Services</a>
        <a href="#process">How It Works</a>
        <a href="#faq">FAQ</a>
        <a href="#contact">Contact</a>
      </div>
      <div>
        <h4>Portal</h4>
        <a href="/logistic_firm/login.php">Login</a>
        <a href="/logistic_firm/signup.php">Create Account</a>
        <a href="/logistic_firm/login.php">Track Shipment</a>
      </div>
      <div>
        <h4>Contact</h4>
        <p>+233 00 000 0000</p>
        <p>info@amooksco.com</p>
        <p>Accra, Ghana</p>
      </div>
    </div>
    <div class="footer-bottom">
      <div class="container footer-bottom-inner">
        <p>&copy; <span id="year"></span> Amooksco Logistic. All rights reserved.</p>
      </div>
    </div>
  </footer>

  <script src="/logistic_firm/script.js"></script>
</body>
</html>
