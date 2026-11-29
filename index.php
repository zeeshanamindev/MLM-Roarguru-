<?php
// =============================================
//  START SESSION & CONNECT DATABASE
// =============================================
session_start();

// ✅ CORRECT PATH: db.php is in userp folder
include 'userp/db.php';

// =============================================
//  FETCH ALL ACTIVE BOOKS
// =============================================
$allBooks = $con->query("SELECT * FROM books WHERE is_active = 1 ORDER BY plan_amount, display_order");
$groupedBooks = [];
if ($allBooks) {
    while ($book = $allBooks->fetch_assoc()) {
        $plan = (int)$book['plan_amount'];
        if (!isset($groupedBooks[$plan])) {
            $groupedBooks[$plan] = [];
        }
        $groupedBooks[$plan][] = $book;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MST AI HELP - Learn, Build & Grow</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700;800;900&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            background: #ffffff;
            overflow-x: hidden;
        }

        /* ===== ROARGURU THEME COLORS ===== */
        :root {
            --primary: #2c7a6e;
            --primary-dark: #1a4d44;
            --secondary: #4ecdc4;
            --orange: #e67e22;
            --gold: #f39c12;
            --dark: #1a1a2e;
            --light-bg: #f8f9fa;
        }

        /* ===== NAVBAR ===== */
        .navbar-custom {
            background: rgba(255, 255, 255, 0.98);
            backdrop-filter: blur(10px);
            padding: 10px 0;
            box-shadow: 0 2px 20px rgba(0,0,0,0.08);
            position: fixed;
            width: 100%;
            top: 0;
            z-index: 1000;
            transition: all 0.3s ease;
        }
        .navbar-custom .brand {
            font-size: 24px;
            font-weight: 900;
            color: var(--dark);
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .navbar-custom .brand img {
            height: 40px;
        }
        .navbar-custom .brand .brand-text {
            color: var(--dark);
        }
        .navbar-custom .brand .brand-text span {
            color: var(--orange);
        }
        .navbar-custom .brand .tagline {
            font-size: 10px;
            color: #888;
            font-weight: 400;
            letter-spacing: 1px;
            display: block;
            margin-top: -2px;
        }
        .navbar-custom .nav-link {
            font-weight: 600;
            color: #333;
            transition: 0.3s;
            padding: 8px 16px !important;
            font-size: 14px;
            letter-spacing: 0.3px;
        }
        .navbar-custom .nav-link:hover {
            color: var(--orange);
        }
        .navbar-custom .nav-link.active {
            color: var(--orange);
        }
        .btn-nav {
            background: linear-gradient(135deg, var(--orange), #d35400);
            color: white;
            border: none;
            padding: 8px 25px;
            border-radius: 25px;
            font-weight: 700;
            transition: 0.3s;
            font-size: 14px;
            text-decoration:none;
        }
        .btn-nav:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(230, 126, 34, 0.4);
            color: white;
        }
        .btn-outline-nav {
            background: transparent;
            color: var(--dark);
            border: 2px solid var(--dark);
            padding: 6px 22px;
            border-radius: 25px;
            font-weight: 600;
            transition: 0.3s;
            font-size: 14px;
            text-decoration: none;
        }
        .btn-outline-nav:hover {
            background: var(--dark);
            color: white;
        }

        /* ===== HERO SECTION ===== */
        .hero-section {
            padding: 130px 0 80px;
            background: linear-gradient(135deg, #f8f9fa 0%, #e8f8f5 100%);
            position: relative;
            overflow: hidden;
        }
        .hero-section::before {
            content: '';
            position: absolute;
            top: -30%;
            right: -10%;
            width: 500px;
            height: 500px;
            background: radial-gradient(circle, rgba(230,126,34,0.06) 0%, transparent 70%);
            border-radius: 50%;
        }
        .hero-section .hero-badge {
            display: inline-block;
            background: rgba(230, 126, 34, 0.1);
            color: var(--orange);
            padding: 6px 20px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 700;
            margin-bottom: 20px;
            letter-spacing: 1px;
        }
        .hero-section .hero-title {
            font-size: 48px;
            font-weight: 900;
            line-height: 1.1;
            color: var(--dark);
        }
        .hero-section .hero-title span {
            color: var(--orange);
        }
        .hero-section .hero-title .highlight {
            color: var(--primary);
        }
        .hero-section .hero-sub {
            font-size: 18px;
            color: #555;
            margin-top: 20px;
            max-width: 500px;
            line-height: 1.8;
        }
        .hero-image img {
            max-width: 100%;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.08);
        }

        /* ===== HOW IT WORKS ===== */
        .how-section {
            padding: 80px 0;
            background: #ffffff;
        }
        .how-section .section-title {
            font-size: 36px;
            font-weight: 800;
            color: var(--dark);
            text-align: center;
        }
        .how-section .section-title span {
            color: var(--orange);
        }
        .how-section .section-sub {
            text-align: center;
            color: #888;
            margin-bottom: 50px;
            font-size: 18px;
        }
        .step-card {
            text-align: center;
            padding: 30px 20px;
            border-radius: 16px;
            transition: all 0.3s ease;
            background: #f8f9fa;
            border: 1px solid #eef2f7;
            position: relative;
        }
        .step-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 40px rgba(0,0,0,0.06);
            border-color: var(--orange);
        }
        .step-card .step-number {
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, var(--orange), #d35400);
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 15px;
            font-size: 24px;
            font-weight: 800;
        }
        .step-card .step-title {
            font-size: 18px;
            font-weight: 700;
            color: var(--dark);
        }
        .step-card .step-desc {
            font-size: 14px;
            color: #666;
            margin-top: 8px;
        }

        /* ===== BOOKS SECTION ===== */
        .books-section {
            padding: 80px 0;
            background: linear-gradient(135deg, #f8f9fa 0%, #e8f8f5 100%);
        }
        .books-section .section-title {
            font-size: 36px;
            font-weight: 800;
            color: var(--dark);
            text-align: center;
        }
        .books-section .section-title span {
            color: var(--orange);
        }
        .books-section .section-sub {
            text-align: center;
            color: #888;
            margin-bottom: 50px;
            font-size: 18px;
        }

        .book-card {
            background: white;
            border-radius: 20px;
            padding: 30px 25px;
            box-shadow: 0 5px 30px rgba(0,0,0,0.06);
            transition: all 0.4s ease;
            border: 1px solid #f0f4f8;
            height: 100%;
            text-align: center;
            position: relative;
            overflow: hidden;
        }
        .book-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 20px 60px rgba(230,126,34,0.12);
            border-color: var(--orange);
        }
        .book-card .book-img {
            width: 100%;
            max-height: 180px;
            object-fit: cover;
            border-radius: 12px;
            margin-bottom: 15px;
        }
        .book-card .book-title {
            font-size: 20px;
            font-weight: 700;
            color: var(--dark);
        }
        .book-card .book-desc {
            font-size: 14px;
            color: #666;
            margin: 8px 0;
        }
        .book-card .book-price {
            font-size: 28px;
            font-weight: 800;
            color: var(--orange);
        }
        .book-card .book-price small {
            font-size: 14px;
            font-weight: 400;
            color: #888;
            text-decoration: line-through;
            margin-left: 8px;
        }
        .book-card .book-rating {
            color: var(--gold);
            font-size: 14px;
            margin: 8px 0;
        }
        .book-card .btn-enroll {
            background: linear-gradient(135deg, var(--orange), #d35400);
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 25px;
            font-weight: 700;
            width: 100%;
            transition: 0.3s;
            margin-top: 10px;
        }
        .book-card .btn-enroll:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(230, 126, 34, 0.3);
            color: white;
        }
        .book-card .popular-badge {
            position: absolute;
            top: 15px;
            right: 15px;
            background: var(--orange);
            color: white;
            padding: 3px 14px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 700;
        }

        /* ===== CTA SECTION ===== */
        .cta-section {
            padding: 60px 0;
            background: linear-gradient(135deg, var(--dark), #2c3e50);
            color: white;
            text-align: center;
        }
        .cta-section .btn-cta {
            background: linear-gradient(135deg, var(--orange), #d35400);
            color: white;
            border: none;
            padding: 14px 40px;
            border-radius: 30px;
            font-weight: 700;
            font-size: 18px;
            transition: 0.3s;
        }
        .cta-section .btn-cta:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 30px rgba(230,126,34,0.3);
            color: white;
        }

        /* ===== FOOTER ===== */
        .footer {
            background: var(--dark);
            color: white;
            padding: 40px 0;
        }
        .footer .footer-brand {
            font-size: 24px;
            font-weight: 800;
            color: var(--orange);
        }
        .footer .footer-brand img {
            height: 35px;
        }
        .footer .footer-text {
            color: #aaa;
            font-size: 14px;
        }
        .footer a {
            color: #aaa;
            text-decoration: none;
            transition: 0.3s;
            font-size: 14px;
        }
        .footer a:hover {
            color: var(--orange);
        }
        .footer .social-icon {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: rgba(255,255,255,0.05);
            display: flex;
            align-items: center;
            justify-content: center;
            transition: 0.3s;
        }
        .footer .social-icon:hover {
            background: var(--orange);
        }
        .footer .social-icon:hover i {
            color: white;
        }
        .footer .social-icon i {
            color: #aaa;
            font-size: 18px;
        }

        /* ===== RESPONSIVE ===== */
        @media (max-width: 992px) {
            .hero-section .hero-title {
                font-size: 36px;
            }
            .hero-section {
                padding: 120px 0 60px;
            }
        }

        @media (max-width: 576px) {
            .hero-section .hero-title {
                font-size: 28px;
            }
            .hero-section .hero-sub {
                font-size: 16px;
            }
            .books-section .section-title {
                font-size: 28px;
            }
            .book-card .book-price {
                font-size: 22px;
            }
            .navbar-custom .brand {
                font-size: 18px;
            }
            .navbar-custom .brand img {
                height: 30px;
            }
        }

        /* Scrollbar */
        ::-webkit-scrollbar { width: 8px; }
        ::-webkit-scrollbar-track { background: #f0f4f8; }
        ::-webkit-scrollbar-thumb { background: var(--orange); border-radius: 10px; }
    </style>
</head>
<body>

<!-- ============================================= -->
<!--  NAVBAR -->
<!-- ============================================= -->
<nav class="navbar-custom">
    <div class="container d-flex justify-content-between align-items-center">
        <a href="index.php" class="brand">
            <img src="images/roarguru_imgg.png" alt="Roarguru">
            <div>
                <!-- <span class="brand-text">MST <span>AI HELP</span></span> -->
                <!-- <span class="tagline">BEST PRODUCTS. BEST PRICES.</span> -->
            </div>
        </a>
        <div class="d-flex align-items-center gap-2">
            <a href="#books" class="nav-link d-none d-md-inline">Books</a>
            <a href="#how" class="nav-link d-none d-md-inline">How It Works</a>
            <a href="#faq" class="nav-link d-none d-md-inline">FAQ</a>
            <a href="#contact" class="nav-link d-none d-md-inline">Contact</a>
            <a href="login.php" class="nav-link d-none d-md-inline">Login</a>
            <a href="userp/register.php" class="btn-nav">
                <i class="bi bi-box-arrow-in-right me-1"></i> Register
            </a>
        </div>
    </div>
</nav>

<!-- ============================================= -->
<!--  HERO SECTION -->
<!-- ============================================= -->
<section class="hero-section">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-6">
                <div class="hero-badge">
                    <i class="bi bi-rocket-takeoff me-1"></i> BEST PRODUCTS. BEST PRICES.
                </div>
                <h1 class="hero-title">
                    Think <span>Rich.</span><br>
                    Build <span class="highlight">Big.</span><br>
                    Market <span>Smart.</span>
                </h1>
                <p class="hero-sub">
                    A comprehensive guide for entrepreneurs, creators, and anyone ready to build wealth on their own terms.
                </p>
                <div class="d-flex gap-3 mt-4 flex-wrap">
                    <a href="#books" class="btn btn-lg px-4" style="background: linear-gradient(135deg, var(--orange), #d35400); color: white; border: none; border-radius: 30px;">
                        <i class="bi bi-book me-2"></i> Explore Books
                    </a>
                    <a href="register.php" class="btn btn-lg px-4" style="background: transparent; color: var(--dark); border: 2px solid var(--dark); border-radius: 30px;">
                        <i class="bi bi-person-plus me-2"></i> Enroll Now
                    </a>
                </div>
                <div class="d-flex gap-4 mt-4">
                    <div>
                        <span class="fw-bold text-success fs-4">50+</span>
                        <span class="text-muted d-block">Students</span>
                    </div>
                    <div>
                        <span class="fw-bold text-warning fs-4">4.8</span>
                        <span class="text-muted d-block">★ Reviews</span>
                    </div>
                    <div>
                        <span class="fw-bold text-success fs-4">10+</span>
                        <span class="text-muted d-block">Books</span>
                    </div>
                </div>
            </div>
            <div class="col-lg-6 mt-4 mt-lg-0">
                <div class="hero-image">
                    <img src="https://placehold.co/600x400/1a4d44/white?text=Think+Rich+Build+Big" alt="Hero" class="img-fluid">
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ============================================= -->
<!--  HOW IT WORKS SECTION -->
<!-- ============================================= -->
<section class="how-section" id="how">
    <div class="container">
        <h2 class="section-title">How It <span>Works</span></h2>
        <p class="section-sub">Simple steps to make a difference</p>

        <div class="row g-4">
            <div class="col-lg-3 col-md-6">
                <div class="step-card">
                    <div class="step-number">1</div>
                    <h5 class="step-title">Register</h5>
                    <p class="step-desc">Create your account in seconds.</p>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="step-card">
                    <div class="step-number">2</div>
                    <h5 class="step-title">Choose Plan</h5>
                    <p class="step-desc">Pick a donation plan that suits you.</p>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="step-card">
                    <div class="step-number">3</div>
                    <h5 class="step-title">Donate</h5>
                    <p class="step-desc">Secure payment via multiple options.</p>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="step-card">
                    <div class="step-number">4</div>
                    <h5 class="step-title">Track Impact</h5>
                    <p class="step-desc">See your contribution in action.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ============================================= -->
<!--  BOOKS SECTION (3 Books - 399, 599, 999) -->
<!-- ============================================= -->
<!-- ============================================= -->
<!--  4. BOOKS SECTION - ENROLL NOW WITH PLAN -->
<!-- ============================================= -->


<section class="books-section" id="books">
        <div class="container">
            <h2 class="section-title">📚 Featured <span>Books</span></h2>
            <p class="section-sub">Master AI, Automation & Business with our expert guides</p>

            <div class="row g-4">
                <?php if (!empty($groupedBooks)): ?>
                    <?php foreach ($groupedBooks as $plan => $books): 
                        $book = $books[0];
                        $planColors = [399 => '#28a745', 599 => '#f39c12', 999 => '#6f42c1'];
                        $defaultColor = '#2c7a6e';
                    ?>
                    <div class="col-lg-4 col-md-6">
                        <div class="book-card">
                            <span class="popular-badge" style="background: <?= $planColors[$plan] ?? $defaultColor ?>;">
                                ₹<?= number_format($plan) ?> Plan
                            </span>
                            <img src="images/<?= htmlspecialchars($book['book_image'] ?? 'book_default.jpeg') ?>" alt="<?= htmlspecialchars($book['book_name']) ?>" class="book-img">
                            <h5 class="book-title"><?= htmlspecialchars($book['book_name']) ?></h5>
                            <p class="book-desc"><?= htmlspecialchars($book['book_description']) ?></p>
                            <div class="book-rating">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <i class="bi bi-star<?= $i <= floor($book['rating']) ? '-fill' : ($i - $book['rating'] < 1 ? '-half' : '') ?>"></i>
                                <?php endfor; ?>
                                <span class="text-muted ms-1"><?= number_format($book['rating'], 1) ?></span>
                            </div>
                            <div class="book-price">₹<?= number_format($plan) ?></div>
                            <a href="userp/register.php?plan=<?= $plan ?>" class="btn-enroll">Enroll Now →</a>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="col-12 text-center py-5">
                        <i class="bi bi-book display-3 d-block mb-3 text-muted"></i>
                        <h5 class="text-muted">No books available yet</h5>
                        <p class="text-muted">Check back later for new releases</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>

<!-- ============================================= -->
<!--  CTA SECTION -->
<!-- ============================================= -->
<section class="cta-section">
    <div class="container">
        <h2 class="display-5 fw-bold">Ready to Transform Your Life?</h2>
        <p class="opacity-75 fs-5">Join thousands of students already building their future</p>
        <a href="userp/register.php" class="btn-cta" style="text-decoration:none;">
            <i class="bi bi-box-arrow-in-right me-2"></i> Get Started Now
        </a>
    </div>
</section>

<!-- ============================================= -->
<!--  FOOTER -->
<!-- ============================================= -->
<footer class="footer">
    <div class="container">
        <div class="row">
            <div class="col-lg-4 mb-3">
                <h4 class="footer-brand">
                    <img src="images/roarguru_imgg.png" alt="Roarguru" style="height: 35px; margin-right: 10px;">
                    
                </h4>
                <p class="footer-text">Empowering individuals with knowledge, skills & financial freedom.</p>
                <p class="footer-text" style="color: var(--orange); font-weight: 600;">BEST PRODUCTS. BEST PRICES.</p>
            </div>
            <div class="col-lg-2 mb-3">
                <h6 class="text-white fw-bold">Quick Links</h6>
                <div><a href="#books">Books</a></div>
                <div><a href="#how">How It Works</a></div>
                <div><a href="userp/register.php">Register</a></div>
                <div><a href="mst_admin/login.php">Admin Login</a></div>
            </div>
            <div class="col-lg-3 mb-3">
                <h6 class="text-white fw-bold">Contact</h6>
                <div><a href="mailto:info@mstaihelp.live">info@mstaihelp.live</a></div>
                <div><a href="#">+91 9999999999</a></div>
            </div>
            <div class="col-lg-3 mb-3">
                <h6 class="text-white fw-bold">Follow Us</h6>
                <div class="d-flex gap-2">
                    <a href="#" class="social-icon"><i class="bi bi-facebook"></i></a>
                    <a href="#" class="social-icon"><i class="bi bi-instagram"></i></a>
                    <a href="#" class="social-icon"><i class="bi bi-youtube"></i></a>
                    <a href="#" class="social-icon"><i class="bi bi-linkedin"></i></a>
                    <a href="#" class="social-icon"><i class="bi bi-twitter-x"></i></a>
                </div>
            </div>
        </div>
        <hr class="border-secondary">
        <p class="text-center footer-text mb-0">&copy; <?= date('Y') ?> Roarguru. All rights reserved. | Roarguru Solutions</p>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // =============================================
    //  SMOOTH SCROLL
    // =============================================
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function (e) {
            e.preventDefault();
            const target = document.querySelector(this.getAttribute('href'));
            if (target) {
                target.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        });
    });

    // =============================================
    //  NAVBAR SCROLL EFFECT
    // =============================================
    window.addEventListener('scroll', function() {
        const navbar = document.querySelector('.navbar-custom');
        if (window.scrollY > 50) {
            navbar.style.boxShadow = '0 2px 30px rgba(0,0,0,0.1)';
        } else {
            navbar.style.boxShadow = '0 2px 20px rgba(0,0,0,0.05)';
        }
    });
</script>

</body>
</html>