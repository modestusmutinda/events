<?php require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/header.php'; ?>

<main>
    <section class="hero">
        <div class="hero-content">
            <h1>Creating unforgettable <span>experiences</span> easily.</h1>
            <p>EventMaster simplifies how you organize, manage, and discover events. From seamless registrations to automated reminders, we handle the logistics so you can focus on the experience.</p>
            <a href="login.php" class="btn" style="font-size: 1.125rem; padding: 1rem 2rem;">Get Started Now &rarr;</a>
            <a href="#features" class="btn btn-secondary" style="margin-left: 1rem; font-size: 1.125rem; padding: 1rem 2rem;">Learn More</a>
        </div>
        <div class="hero-image">
            <img src="https://images.unsplash.com/photo-1540575467063-178a50c2df87?ixlib=rb-4.0.3&auto=format&fit=crop&w=1000&q=80" alt="Audience at a conference">
        </div>
    </section>

    <section id="features" class="features">
        <div class="features-container">
            <div class="features-header">
                <h2>Everything you need to succeed</h2>
                <p>Powerful features that help organizers save time and give attendees a seamless experience from start to finish.</p>
            </div>
            <div class="features-grid">
                <div class="feature-card">
                    <div class="feature-icon">
                        <ion-icon name="calendar-outline"></ion-icon>
                    </div>
                    <h3>Smart Scheduling</h3>
                    <p>Set precise event times, manage capacities, and display an intuitive calendar for all participants to browse.</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon">
                        <ion-icon name="people-outline"></ion-icon>
                    </div>
                    <h3>Automated Registrations</h3>
                    <p>Participants can join with a single click. We automatically enforce maximum participant limits to prevent overbooking.</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon">
                        <ion-icon name="mail-unread-outline"></ion-icon>
                    </div>
                    <h3>Instant Notifications</h3>
                    <p>Keep everyone loop with automated confirmation emails, daily cron reminders, and on-demand manual alerts.</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon">
                        <ion-icon name="document-text-outline"></ion-icon>
                    </div>
                    <h3>PDF Reporting</h3>
                    <p>Instantly generate and download comprehensive PDF reports of event attendance and participants data.</p>
                </div>
            </div>
        </div>
    </section>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
