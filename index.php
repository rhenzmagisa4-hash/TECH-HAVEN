<?php
    
session_start();
if (isset($_SESSION["user"])) {
   header("Location: product.php");
    
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tech Haven - A Safe Place for your Computers</title>
    <link rel="icon" href="photos/logo.png" type="image/png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="styles/base.css">
    <link rel="stylesheet" href="styles/index.css">
</head>
<body>

    <header class="site-header">
        <nav class="container site-nav">
            <a href="#home" class="logo-brand">
                <img src="photos/logo2.png" 
                     alt="Tech Haven Logo"
                     onerror="this.src='https://placehold.co/40x40/E53935/FFFFFF?text=TH'; this.onerror=null;">
                <span>TECH HAVEN</span>
            </a>
            
            <input type="checkbox" id="menu-toggle" class="menu-toggle">
            
            <div class="nav-links">
                <a href="#home">Home</a>
                <a href="#services">Services</a>
                <a href="#about">About</a>
                <a href="#contact">Contact</a>
                <a href="login.php" class="nav-link-secondary">Log In</a>
                <a href="register.php" class="nav-link-primary btn">Sign Up</a>
            </div>
            
            <div class="mobile-menu-btn">
                <label for="menu-toggle" aria-label="Open menu">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16m-7 6h7"></path></svg>
                </label>
            </div>
        </nav>
    </header>

    <main>
        <section id="home" class="hero-section">
            <div class="container">
                <img src="photos/logo2.png" 
                     alt="Tech Haven Logo"
                     onerror="this.src='https://placehold.co/192x192/E53935/FFFFFF?text=TECH+HAVEN'; this.onerror=null;">
                
                <h1>TECH HAVEN</h1>
                
                <p>A Safe Place for your Computers.</p>
                
                <a href="#services" class="cta-button">
                    Explore Services
                </a>
                <a href="register.php" class="cta-button cta-secondary">
                    Create Account
                </a>
            </div>
        </section>

        <section id="services" class="services-section">
            <div class="container">
                <h2 class="section-title">Our Services</h2>
                <div class="services-grid">
                    <div class="service-card">
                        <i class="fas fa-laptop-medical"></i>
                        <h3>Device Repair</h3>
                        <p>
                            From cracked screens to battery replacements, our certified technicians can fix all major brands of phones, tablets, and laptops.
                        </p>
                    </div>
                    <div class="service-card">
                        <i class="fas fa-fan"></i>
                        <h3>PC Maintenance</h3>
                        <p>
                            Keep your systems running smoothly. We offer virus removal, software updates, hardware cleaning, and performance optimization.
                        </p>
                    </div>
                    <div class="service-card">
                        <i class="fas fa-headphones"></i>
                        <h3>Tech Accessories</h3>
                        <p>
                            Find the perfect gear. We stock a wide range of high-quality chargers, cases, screen protectors, headphones, and more.
                        </sp>
                    </div>
                </div>
            </div>
        </section>

        <section id="about" class="about-section">
            <div class="container about-content">
                <h2 class="section-title">About Tech Haven</h2>
                <p>
                    Tech Haven is your one-stop shop for all technology needs. We believe in providing fast, reliable, and affordable service. Our team of expert technicians is passionate about technology and dedicated to helping you get the most out of your devices. We're not just a repair shop; we're your partners in tech.
                </p>
            </div>
        </section>

        <section id="contact" class="contact-section">
            <div class="container contact-container">
                <h2 class="section-title">Get In Touch</h2>
                <form class="contact-form" action="#contact" method="POST">
                    <div>
                        <label for="name">Name</label>
                        <input type="text" id="name" name="name" class="form-input" placeholder="Your Name" required>
                    </div>
                    <div>
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" class="form-input" placeholder="your.email@example.com" required>
                    </div>
                    <div>
                        <label for="message">Message</label>
                        <textarea id="message" name="message" rows="5" class="form-input" placeholder="How can we help you today?" required></textarea>
                    </div>
                    <div class="form-submit-wrapper">
                        <button type="submit" class="form-submit-btn">
                            Send Message
                        </button>
                    </div>
                </form>
            </div>
        </section>
    </main>

    <footer class="site-footer">
        <div class="container">
            <p>&copy; 2025 Tech Haven. All Rights Reserved.</p>
        </div>
    </footer>

    </body>
</html>