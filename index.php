<?php
session_start();
$is_logged_in = isset($_SESSION['user_id']);
$panel_url = $is_logged_in ? 'app/dashboard.php' : 'app/login.php';
$panel_label = $is_logged_in ? 'Go to Dashboard' : 'Admin Login';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AquaSync — Smart Automatic Water Refilling &amp; Monitoring System</title>
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='%230284c7'><path d='M12 2.69l5.66 5.66a8 8 0 1 1-11.31 0z'/></svg>">
    <link rel="stylesheet" href="app/bootstrap5/css/bootstrap.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="app/css/landing.css?v=<?= filemtime(__DIR__ . '/app/css/landing.css') ?>">
</head>
<body>

    <!-- NAVBAR -->
    <nav class="site-navbar py-3">
        <div class="container d-flex align-items-center justify-content-between gap-3">
            <a href="index.php" class="d-flex align-items-center gap-2 text-decoration-none">
                <span class="brand-logo-box">
                    <svg viewBox="0 0 24 24"><path d="M12 2.69l5.66 5.66a8 8 0 1 1-11.31 0z"/></svg>
                </span>
                <div>
                    <div class="fw-bold text-dark lh-1" style="font-size: 1.15rem;">AquaSync</div>
                    <small class="text-muted" style="font-size: 0.72rem;">Smart Auto Refilling System</small>
                </div>
            </a>

            <div class="d-none d-md-flex align-items-center gap-4">
                <a href="#features" class="nav-link-clean">Features</a>
                <a href="#how-it-works" class="nav-link-clean">How It Works</a>
                <a href="#architecture" class="nav-link-clean">Architecture</a>
            </div>
        </div>
    </nav>

    <!-- HERO SECTION -->
    <section class="hero-section">
        <div class="container">
            <div class="row align-items-center justify-content-center">
                <div class="col-12 col-lg-9 mx-auto text-center">
                    <div class="hero-pill">
                        <span class="pulse-dot"></span>
                        ESP32 IoT Water Station Telemetry
                    </div>
                    <h1 class="hero-heading">
                        Automated Water <span>Refilling &amp; Monitoring</span> Made Effortless
                    </h1>
                    <p class="hero-lead mx-auto">
                        AquaSync continuously tracks reservoir water levels with an ESP32 water level sensor, automatically controls the refill pump using hysteresis thresholds, and delivers real-time analytics and audit logs.
                    </p>
                    <div class="d-flex flex-wrap justify-content-center gap-3">
                        <a href="app/login.php" class="btn-cta-primary px-4 py-3">
                            Open System Panel
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
                        </a>
                        <a href="#how-it-works" class="btn-cta-outline px-4 py-3">
                            See How It Works
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- FEATURES SECTION -->
    <section id="features" class="py-5 my-4">
        <div class="container">
            <div class="text-center mx-auto mb-5" style="max-width: 640px;">
                <div class="section-kicker">Core Capabilities</div>
                <h2 class="section-heading">Built for Reliable Water Station Automation</h2>
                <p class="text-muted mb-0">Every hardware reading, relay switch, and threshold update is synchronized between the ESP32 controller and web dashboard.</p>
            </div>

            <div class="row g-4">
                <div class="col-12 col-md-6 col-lg-4">
                    <div class="feature-card">
                        <div class="feature-icon">
                            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M12 2.69l5.66 5.66a8 8 0 1 1-11.31 0z"></path>
                            </svg>
                        </div>
                        <h5 class="feature-title">Real-Time Level Sensing</h5>
                        <p class="text-muted small mb-0">Ultrasonic sensor readings are transmitted by the ESP32 every 3 seconds and reflected live on the dashboard via AJAX polling.</p>
                    </div>
                </div>

                <div class="col-12 col-md-6 col-lg-4">
                    <div class="feature-card">
                        <div class="feature-icon">
                            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"></polygon>
                            </svg>
                        </div>
                        <h5 class="feature-title">Automatic Hysteresis Pump</h5>
                        <p class="text-muted small mb-0">Prevents rapid relay chatter by turning the pump ON at the minimum threshold (10%–60%) and cutting OFF at the maximum limit (80%–90%).</p>
                    </div>
                </div>

                <div class="col-12 col-md-6 col-lg-4">
                    <div class="feature-card">
                        <div class="feature-icon">
                            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <line x1="18" y1="20" x2="18" y2="10"></line>
                                <line x1="12" y1="20" x2="12" y2="4"></line>
                                <line x1="6" y1="20" x2="6" y2="14"></line>
                            </svg>
                        </div>
                        <h5 class="feature-title">24-Hour Analytics &amp; Reports</h5>
                        <p class="text-muted small mb-0">Visualize 24-hour water level curves and hourly refill distribution, export CSV archives, or print clean summary reports.</p>
                    </div>
                </div>

                <div class="col-12 col-md-6 col-lg-4">
                    <div class="feature-card">
                        <div class="feature-icon">
                            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                                <polyline points="14 2 14 8 20 8"></polyline>
                                <line x1="16" y1="13" x2="8" y2="13"></line>
                                <line x1="16" y1="17" x2="8" y2="17"></line>
                            </svg>
                        </div>
                        <h5 class="feature-title">Pump Logs &amp; Audit Trail</h5>
                        <p class="text-muted small mb-0">Every pump ON/OFF event is recorded with timestamps, water percentage, and event descriptions for full operational traceability.</p>
                    </div>
                </div>

                <div class="col-12 col-md-6 col-lg-4">
                    <div class="feature-card">
                        <div class="feature-icon">
                            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <line x1="4" y1="21" x2="4" y2="14"></line>
                                <line x1="4" y1="10" x2="4" y2="3"></line>
                                <line x1="12" y1="21" x2="12" y2="12"></line>
                                <line x1="12" y1="8" x2="12" y2="3"></line>
                                <line x1="20" y1="21" x2="20" y2="16"></line>
                                <line x1="20" y1="12" x2="20" y2="3"></line>
                            </svg>
                        </div>
                        <h5 class="feature-title">Remote Threshold Tuning</h5>
                        <p class="text-muted small mb-0">Adjust minimum and maximum refill thresholds directly from the Settings tab; the ESP32 fetches updated limits automatically.</p>
                    </div>
                </div>

                <div class="col-12 col-md-6 col-lg-4">
                    <div class="feature-card">
                        <div class="feature-icon">
                            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                            </svg>
                        </div>
                        <h5 class="feature-title">Role-Based Access Control</h5>
                        <p class="text-muted small mb-0">Protected administrator panel with Master and Admin roles for managing station credentials and system permissions safely.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- HOW IT WORKS -->
    <section id="how-it-works" class="workflow-section py-5">
        <div class="container py-3">
            <div class="text-center mx-auto mb-5" style="max-width: 620px;">
                <div class="section-kicker">Automation Cycle</div>
                <h2 class="section-heading">How AquaSync Works</h2>
                <p class="text-muted mb-0">From ultrasonic sensing in the tank to real-time visualization on your browser.</p>
            </div>

            <div class="row g-4">
                <div class="col-12 col-sm-6 col-lg-3">
                    <div class="step-card">
                        <span class="step-number">STEP 01</span>
                        <h5 class="feature-title">Measure Tank Level</h5>
                        <p class="text-muted small mb-0">The ultrasonic sensor measures distance to the water surface and computes the exact tank percentage.</p>
                    </div>
                </div>
                <div class="col-12 col-sm-6 col-lg-3">
                    <div class="step-card">
                        <span class="step-number">STEP 02</span>
                        <h5 class="feature-title">Sync Thresholds</h5>
                        <p class="text-muted small mb-0">ESP32 fetches the configured Min and Max thresholds from the database API over HTTPS.</p>
                    </div>
                </div>
                <div class="col-12 col-sm-6 col-lg-3">
                    <div class="step-card">
                        <span class="step-number">STEP 03</span>
                        <h5 class="feature-title">Auto Relay Control</h5>
                        <p class="text-muted small mb-0">If level drops to Min, the relay switches the water pump ON; once it reaches Max, it turns OFF.</p>
                    </div>
                </div>
                <div class="col-12 col-sm-6 col-lg-3">
                    <div class="step-card">
                        <span class="step-number">STEP 04</span>
                        <h5 class="feature-title">Log &amp; Visualize</h5>
                        <p class="text-muted small mb-0">Readings and pump actions are stored in MySQL and streamed to the Dashboard, Pump Logs, and Reports.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- SYSTEM ARCHITECTURE -->
    <section id="architecture" class="py-5 my-3">
        <div class="container">
            <div class="text-center mx-auto mb-4" style="max-width: 600px;">
                <div class="section-kicker">System Stack</div>
                <h2 class="section-heading">Hardware &amp; Software Architecture</h2>
            </div>

            <div class="row g-3 justify-content-center">
                <div class="col-6 col-md-4 col-lg-2"><div class="tech-badge">ESP32 Wi-Fi</div></div>
                <div class="col-6 col-md-4 col-lg-2"><div class="tech-badge">WATER LEVEL SENSOR</div></div>
                <div class="col-6 col-md-4 col-lg-2"><div class="tech-badge">MOSFET &amp; PUMP</div></div>
                <div class="col-6 col-md-4 col-lg-2"><div class="tech-badge">PHP REST API</div></div>
                <div class="col-6 col-md-4 col-lg-2"><div class="tech-badge">MySQL Database</div></div>
                <div class="col-6 col-md-4 col-lg-2"><div class="tech-badge">AJAX + Chart.js</div></div>
            </div>
        </div>
    </section>

    <!-- FOOTER -->
    <footer class="site-footer">
        <div class="container">
            <div class="row align-items-center justify-content-between g-4 pb-4 border-bottom border-secondary border-opacity-25">
                <div class="col-12">
                    <div class="d-flex align-items-center gap-2 mb-2">
                        <span class="brand-logo-box" style="width: 34px; height: 34px;">
                            <svg viewBox="0 0 24 24" style="width: 18px; height: 18px;"><path d="M12 2.69l5.66 5.66a8 8 0 1 1-11.31 0z"/></svg>
                        </span>
                        <span class="fw-bold text-white fs-5">AquaSync</span>
                    </div>
                    <p class="small mb-0 text-secondary">Automated Water Refilling &amp; Monitoring System powered by ESP32 and real-time web telemetry.</p>
                </div>
            </div>
            <div class="d-flex flex-wrap justify-content-between align-items-center pt-3 small text-secondary">
                <span>&copy; <?= date('Y') ?> AquaSync Water Station System.</span>
                <span>Automated Refill Controller</span>
            </div>
        </div>
    </footer>

    <script src="app/bootstrap5/js/bootstrap.bundle.min.js"></script>
</body>
</html>
