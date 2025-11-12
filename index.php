<?php
require_once __DIR__ . '/backend/includes/bootstrap.php';
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Malvar Bat Cave Café | Reservation Portal</title>
    <link rel="stylesheet" href="assets/css/styles.css">
    <link rel="icon" href="assets/images/favicon.png" type="image/png">
</head>

<body>
    <header>
        <div class="wrapper">
            <nav class="nav">
                <div class="brand">
                    <span class="brand-logo" aria-hidden="true">
                        <svg viewBox="0 0 24 24">
                            <path d="M12 2c-2.3 4-7 7.6-7 11.5 0 3.5 2.5 6.5 7 8.5 4.5-2 7-5 7-8.5C19 9.6 14.3 6 12 2zm0 4.5c1.8 2.7 5 5.2 5 7.7 0 2.4-1.6 4.5-5 6-3.4-1.5-5-3.6-5-6 0-2.5 3.2-5 5-7.7z" />
                        </svg>
                    </span>
                    <div>
                        <strong>Malvar Bat Cave Café</strong>
                        <small style="display: block; color: var(--text-muted);">Late-night study haven</small>
                    </div>
                </div>
                <div class="nav-links">
                    <a href="#reserve">Reserve</a>
                    <a href="#about">Experience</a>
                    <a href="#menu">Menu</a>
                    <a href="#check-reservation">Check Booking</a>
                    <a href="backend/admin/login.php">Admin</a>
                </div>
            </nav>
        </div>
    </header>

    <main>
        <section class="wrapper hero" id="reserve">
            <div class="hero-copy">
                <div class="badge">Open 1:00 PM – 1:00 AM • Daily</div>
                <h1>Book Your Cozy Cave Booth</h1>
                <p>Reserve a study pod or function nook in our late-night sanctuary. Soft neon glows, ambient cave textures, and bat-inspired motifs set the mood for deep focus or intimate gatherings.</p>
                <div class="status-chip pending" id="maintenanceWarning" data-status="<?php echo $GLOBALS['system_online'] ? 'online' : 'offline'; ?>">
                    <span aria-hidden="true">●</span>
                    <?php echo $GLOBALS['system_online'] ? 'Accepting reservations' : 'Maintenance in progress'; ?>
                </div>
                <div class="card" style="margin-top: 1.5rem;">
                    <h3>Need help?</h3>
                    <p>For walk-ins, please approach the barista counter. Admins can accommodate real-time slot creation and approval.</p>
                </div>
            </div>

            <div class="form-card">
                <h2>
                    Reserve A Slot
                    <span class="status-chip pending">
                        <span aria-hidden="true">🦇</span>
                        Pending Admin Approval
                    </span>
                </h2>
                <form id="reservationForm" enctype="multipart/form-data" novalidate>
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="full_name">Full name</label>
                            <input type="text" name="full_name" id="full_name" placeholder="Juan Dela Cruz" required>
                        </div>

                        <div class="form-group">
                            <label for="reservation_date">Reservation date</label>
                            <input type="date" name="reservation_date" id="reservation_date" required>
                        </div>

                        <div class="form-group">
                            <label for="start_time">Start time</label>
                            <input type="text" name="start_time" id="start_time" placeholder="1:30 PM" required>
                            <small style="color: var(--text-muted);">Operating hours: 1:00 PM – 1:00 AM</small>
                        </div>

                        <div class="form-group">
                            <label for="duration">Duration (hours)</label>
                            <select name="duration" id="duration" required>
                                <option value="" disabled selected>Select hours</option>
                                <?php foreach (range(1, 12) as $hour): ?>
                                    <option value="<?php echo $hour; ?>"><?php echo $hour; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="purpose">Purpose</label>
                            <select name="purpose" id="purpose" required>
                                <option value="Study">Study</option>
                                <option value="Function">Function</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="persons">Number of persons</label>
                            <input type="number" name="persons" id="persons" min="1" max="20" value="1" required>
                        </div>

                        <div class="form-group full">
                            <label>Equipment add-ons</label>
                            <div class="equipment-options">
                                <label><input type="checkbox" name="projector" value="1"> Projector (₱150/hr)</label>
                                <label><input type="checkbox" name="speaker" value="1"> Speaker & Mic (₱150/hr)</label>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="student_id">Student ID</label>
                            <input type="text" name="student_id" id="student_id" required>
                        </div>

                        <div class="form-group">
                            <label for="email">Email</label>
                            <input type="email" name="email" id="email" placeholder="hello@studentmail.com" required>
                        </div>

                        <div class="form-group">
                            <label for="phone">Phone number</label>
                            <input type="text" name="phone" id="phone" placeholder="09XXXXXXXXX" required>
                        </div>

                        <div class="form-group full">
                            <label for="message">Additional notes (optional)</label>
                            <textarea name="message" id="message" rows="3" placeholder="Requests, accessibility needs, etc."></textarea>
                        </div>

                        <div class="form-group full">
                            <label>Math captcha</label>
                            <div class="math-captcha">
                                <span id="mathCaptchaQuestion" aria-hidden="true">0 + 0 = ?</span>
                                <input type="number" id="mathCaptchaAnswer" name="captcha_answer" placeholder="?" required>
                            </div>
                        </div>
                    </div>

                    <div class="actions">
                        <button class="btn btn-outline" id="calculateBtn" type="button">Calculate Estimate</button>
                        <button class="btn btn-primary" id="submitBtn" type="submit">Submit Reservation</button>
                    </div>

                    <div class="alert" id="formAlert" role="alert" aria-live="polite"></div>
                </form>

                <div class="cost-breakdown" id="costBreakdown">
                    <h3>Estimated Cost</h3>
                    <ul id="costBreakdownList"></ul>
                    <p><strong>Total:</strong> <span id="costBreakdownTotal">₱0.00</span></p>
                    <p><strong>Downpayment (50%):</strong> <span id="downpaymentTotal">₱0.00</span></p>
                    <p style="color: var(--text-muted); font-size: 0.9rem;">Pay ₱<span id="downpaymentTotalDisplay">0.00</span> via GCash 09XX-XXX-XXXX (Malvar Bat Cave Café). Upload proof through the confirmation link.</p>
                </div>
            </div>
        </section>

        <section class="wrapper sections" id="about">
            <div class="card">
                <h3>Why Night Owls Love The Cave</h3>
                <div class="features-grid">
                    <div class="feature-item">
                        <span class="status-chip">Ambient Cave Lighting</span>
                        <h4>Soft neon glow</h4>
                        <p>Gliding accent lights mimic cave skylines, tuned for focus without glare.</p>
                    </div>
                    <div class="feature-item">
                        <span class="status-chip">Study Pods</span>
                        <h4>Acoustic nooks</h4>
                        <p>Rounded booths with custom diffuser panels keep noise low and comfort high.</p>
                    </div>
                    <div class="feature-item">
                        <span class="status-chip">Bat-Inspired Aesthetics</span>
                        <h4>Subtle motifs</h4>
                        <p>Metallic bat silhouettes and cave textures add character without distraction.</p>
                    </div>
                    <div class="feature-item">
                        <span class="status-chip">All-Night Fuel</span>
                        <h4>Signature brews</h4>
                        <p>Curated coffee and midnight snacks keep your team energized.</p>
                    </div>
                </div>
            </div>

            <div class="card">
                <h3>Reservation Timeline</h3>
                <div class="timeline">
                    <div class="timeline-item">
                        <div class="timeline-icon">1</div>
                        <div class="timeline-content">
                            <h4>Submit Reservation</h4>
                            <p>Send your details and receive an email with a reference code.</p>
                        </div>
                    </div>
                    <div class="timeline-item">
                        <div class="timeline-icon">2</div>
                        <div class="timeline-content">
                            <h4>Pay Downpayment</h4>
                            <p>Transfer 50% via GCash and upload your receipt through the link.</p>
                        </div>
                    </div>
                    <div class="timeline-item" data-conflict="warning">
                        <div class="timeline-icon">3</div>
                        <div class="timeline-content">
                            <h4>Admin Review</h4>
                            <p>Admins verify payment, check overlaps, and approve or reach out.</p>
                        </div>
                    </div>
                    <div class="timeline-item">
                        <div class="timeline-icon">4</div>
                        <div class="timeline-content">
                            <h4>Enjoy Your Slot</h4>
                            <p>Arrive on time. Slots expire after 30 minutes for no-shows.</p>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="wrapper sections" id="menu">
            <div class="card">
                <h3>Sample Midnight Menu</h3>
                <p>Order ahead or on-site. Toggle by category to see what's brewing.</p>
                <div class="table-filter" id="menuFilters">
                    <button type="button" class="active" data-category="all">All</button>
                    <button type="button" data-category="Specialty Coffee">Specialty Coffee</button>
                    <button type="button" data-category="Pastries">Pastries</button>
                    <button type="button" data-category="Snacks">Snacks</button>
                </div>
                <table class="menu-table" id="menuTable">
                    <thead>
                        <tr>
                            <th>Category</th>
                            <th>Item</th>
                            <th>Price (₱)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr data-category="Specialty Coffee">
                            <td>Specialty Coffee</td>
                            <td>The Bat Brew</td>
                            <td>120</td>
                        </tr>
                        <tr data-category="Specialty Coffee">
                            <td>Specialty Coffee</td>
                            <td>Midnight Mocha</td>
                            <td>135</td>
                        </tr>
                        <tr data-category="Pastries">
                            <td>Pastries</td>
                            <td>Red Velvet Muffin</td>
                            <td>65</td>
                        </tr>
                        <tr data-category="Snacks">
                            <td>Snacks</td>
                            <td>Nachos Grande</td>
                            <td>180</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>

        <section class="wrapper sections" id="gallery">
            <div class="card">
                <h3>Visual Moodboard</h3>
                <p>Curated inspirations for Malvar Bat Cave Café. Free to use from Unsplash & Pexels.</p>
                <div class="image-gallery">
                    <figure class="gallery-item">
                        <img src="https://images.unsplash.com/photo-1517248135467-4c7edcad34c4?auto=format&fit=crop&w=900&q=80" alt="Cozy cafe with warm lighting">
                    </figure>
                    <figure class="gallery-item">
                        <img src="https://images.unsplash.com/photo-1524230572899-a752b3835840?auto=format&fit=crop&w=900&q=80" alt="Study desks with neon lights">
                    </figure>
                    <figure class="gallery-item">
                        <img src="https://images.unsplash.com/photo-1500530855697-b586d89ba3ee?auto=format&fit=crop&w=900&q=80" alt="Ambient lighting with dark tones">
                    </figure>
                    <figure class="gallery-item">
                        <img src="https://images.unsplash.com/photo-1616628182506-4cbef00bd04d?auto=format&fit=crop&w=900&q=80" alt="Warm snacks and coffee">
                    </figure>
                </div>
            </div>
        </section>

        <section class="wrapper sections" id="check-reservation">
            <div class="card">
                <h3>Check My Reservation</h3>
                <p>Lost the email? No worries—retrieve your booking with your email and reference code.</p>
                <form class="form-inline" action="check_reservation.php" method="get">
                    <input type="email" name="email" placeholder="you@studentmail.com" required>
                    <input type="text" name="reference" placeholder="Reference Code" required>
                    <button class="btn btn-outline" type="submit">Lookup</button>
                </form>
                <p style="color: var(--text-muted); margin-top: 1rem;">Need to cancel? If your reservation starts in more than 3 hours, you can cancel from your booking page.</p>
                <div class="countdown" id="cancelCountdown">Loading cancel window…</div>
            </div>
        </section>

        <section class="wrapper cta">
            <h2>Plan Your Late-Night Session</h2>
            <p>Ready for a bat-cave study night or an intimate function? Reserve now and we’ll handle the rest.</p>
            <a href="#reserve" class="btn btn-primary">Reserve A Pod</a>
        </section>
    </main>

    <footer class="footer">
        <div class="wrapper">
            <div class="footer-grid">
                <div>
                    <h4 style="font-family: 'Poppins', sans-serif;">Malvar Bat Cave Café</h4>
                    <p>Brgy. Malvar, Batangas City</p>
                    <p>Operating Hours: 1:00 PM – 1:00 AM</p>
                </div>
                <div>
                    <h4 style="font-family: 'Poppins', sans-serif;">Policies</h4>
                    <ul>
                        <li>Arrive within 30 minutes</li>
                        <li>Reschedule ≥24 hrs prior</li>
                        <li>Downpayment refundable per policy</li>
                        <li>Function bookings exclusive</li>
                    </ul>
                </div>
                <div>
                    <h4 style="font-family: 'Poppins', sans-serif;">Contact</h4>
                    <ul>
                        <li>GCash: 09XX-XXX-XXXX</li>
                        <li>Email: cavecafe@malvar.ph</li>
                        <li>Instagram: @malvarbatcavecafe</li>
                    </ul>
                </div>
            </div>
            <div class="footer-bottom">© <?php echo date('Y'); ?> Malvar Bat Cave Café. Designed for nocturnal learners.</div>
        </div>
    </footer>

    <script src="assets/js/main.js" defer></script>
    <script src="assets/js/menu-filter.js" defer></script>
</body>

</html>

