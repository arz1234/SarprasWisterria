<?php
require_once '../src/config/database.php';

// Fetch active hero images
$heroQuery = "SELECT * FROM hero_images WHERE is_active = 1 ORDER BY display_order ASC";
$heroResult = $conn->query($heroQuery);
$heroImages = [];
if ($heroResult) {
    while ($row = $heroResult->fetch_assoc()) {
        $heroImages[] = $row;
    }
}

// Fetch featured equipment
$featuredQuery = "
    SELECT e.*, c.name as category_name, fe.display_order
    FROM featured_equipment fe
    JOIN equipment e ON fe.equipment_id = e.id
    JOIN categories c ON e.category_id = c.id
    WHERE fe.is_active = 1
    ORDER BY fe.display_order ASC
    LIMIT 6
";
$featuredResult = $conn->query($featuredQuery);
$featuredEquipment = [];
if ($featuredResult) {
    while ($row = $featuredResult->fetch_assoc()) {
        $featuredEquipment[] = $row;
    }
}

// Fetch statistics
$statsQuery = "
    SELECT 
        (SELECT COUNT(*) FROM equipment) as total_equipment,
        (SELECT COUNT(*) FROM borrowings WHERE status = 'approved' OR status = 'active') as active_borrowings,
        (SELECT COUNT(*) FROM users WHERE role = 'user') as total_users,
        (SELECT COUNT(*) FROM equipment WHERE current_condition = 'baik') as good_condition
";
$statsResult = $conn->query($statsQuery);
$stats = $statsResult->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SarprasONE - Sistem Manajemen Sarana & Prasarana Sekolah</title>
    <link rel="stylesheet" href="css/landing.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>

<body>
    <!-- HERO SECTION -->
    <section class="hero-section">
        <div class="hero-slider">
            <?php if (!empty($heroImages)): ?>
                <?php foreach ($heroImages as $index => $hero): ?>
                    <div class="hero-slide <?php echo $index === 0 ? 'active' : ''; ?>">
                        <img src="<?php echo htmlspecialchars($hero['image_path']); ?>" alt="Hero Image">
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <!-- Default hero image -->
                <div class="hero-slide active">
                    <img src="https://images.unsplash.com/photo-1497366216548-37526070297c?w=1920" alt="Default Hero">
                </div>
            <?php endif; ?>
        </div>

        <div class="hero-overlay"></div>

        <div class="hero-content">
            <h1>
                <?php echo !empty($heroImages) ? htmlspecialchars($heroImages[0]['title']) : 'Sistem Manajemen Sarana & Prasarana'; ?>
            </h1>
            <p>
                <?php echo !empty($heroImages) ? htmlspecialchars($heroImages[0]['subtitle']) : 'Kelola aset sekolah dengan mudah, efisien, dan terorganisir'; ?>
            </p>

            <div class="hero-search">
                <form action="user/browse.php" method="GET" class="search-box">
                    <input type="text" name="search" placeholder="Cari peralatan yang Anda butuhkan...">
                    <button type="submit"><i class="fas fa-search"></i> Cari</button>
                </form>
            </div>
        </div>
    </section>

    <!-- FEATURES SECTION -->
    <section class="features-section">
        <div class="container">
            <div class="section-title">
                <h2>Mengapa Memilih SarprasONE?</h2>
                <p>Solusi lengkap untuk manajemen sarana dan prasarana sekolah Anda</p>
            </div>

            <div class="features-grid">
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-box"></i>
                    </div>
                    <h3>Manajemen Peralatan</h3>
                    <p>Kelola inventaris peralatan sekolah dengan sistem yang terorganisir dan mudah diakses</p>
                </div>

                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-clipboard-check"></i>
                    </div>
                    <h3>Peminjaman Praktis</h3>
                    <p>Ajukan peminjaman kapan saja dengan proses approval yang cepat dan transparan</p>
                </div>

                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-tools"></i>
                    </div>
                    <h3>Maintenance Terjadwal</h3>
                    <p>Jadwal pemeliharaan otomatis untuk menjaga kondisi peralatan tetap prima</p>
                </div>

                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-chart-line"></i>
                    </div>
                    <h3>Analitik & Laporan</h3>
                    <p>Dashboard analitik lengkap untuk monitoring dan pengambilan keputusan</p>
                </div>
            </div>
        </div>
    </section>

    <!-- FEATURED EQUIPMENT SECTION -->
    <section class="equipment-section">
        <div class="container">
            <div class="section-title">
                <h2>Peralatan Unggulan</h2>
                <p>Lihat koleksi peralatan yang tersedia untuk dipinjam</p>
            </div>

            <div class="equipment-grid">
                <?php if (!empty($featuredEquipment)): ?>
                    <?php foreach ($featuredEquipment as $equipment): ?>
                        <div class="equipment-card">
                            <div class="equipment-image">
                                <?php if ($equipment['image']): ?>
                                    <img src="<?php echo htmlspecialchars($equipment['image']); ?>"
                                        alt="<?php echo htmlspecialchars($equipment['name']); ?>">
                                <?php else: ?>
                                    <img src="https://via.placeholder.com/400x300?text=<?php echo urlencode($equipment['name']); ?>"
                                        alt="<?php echo htmlspecialchars($equipment['name']); ?>">
                                <?php endif; ?>

                                <span class="equipment-badge <?php echo $equipment['current_condition']; ?>">
                                    <?php
                                    $conditionLabels = [
                                        'baik' => 'Tersedia',
                                        'rusak_ringan' => 'Rusak Ringan',
                                        'rusak_berat' => 'Rusak Berat',
                                        'maintenance' => 'Maintenance',
                                        'hilang' => 'Hilang'
                                    ];
                                    echo $conditionLabels[$equipment['current_condition']] ?? 'Unknown';
                                    ?>
                                </span>
                            </div>

                            <div class="equipment-content">
                                <div class="equipment-category">
                                    <?php echo htmlspecialchars($equipment['category_name']); ?>
                                </div>
                                <h3>
                                    <?php echo htmlspecialchars($equipment['name']); ?>
                                </h3>
                                <p class="equipment-code">Kode:
                                    <?php echo htmlspecialchars($equipment['code']); ?>
                                </p>

                                <div class="equipment-meta">
                                    <div class="equipment-location">
                                        <i class="fas fa-map-marker-alt"></i>
                                        <span>
                                            <?php echo htmlspecialchars($equipment['location']); ?>
                                        </span>
                                    </div>
                                    <div class="equipment-stock">
                                        <i class="fas fa-cubes"></i>
                                        <?php echo $equipment['stock']; ?> Unit
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <!-- Placeholder cards -->
                    <?php for ($i = 0; $i < 6; $i++): ?>
                        <div class="equipment-card">
                            <div class="equipment-image">
                                <img src="https://via.placeholder.com/400x300?text=Equipment+<?php echo $i + 1; ?>"
                                    alt="Equipment">
                                <span class="equipment-badge">Tersedia</span>
                            </div>
                            <div class="equipment-content">
                                <div class="equipment-category">Kategori</div>
                                <h3>Peralatan
                                    <?php echo $i + 1; ?>
                                </h3>
                                <p class="equipment-code">Kode: EQ-00
                                    <?php echo $i + 1; ?>
                                </p>
                                <div class="equipment-meta">
                                    <div class="equipment-location">
                                        <i class="fas fa-map-marker-alt"></i>
                                        <span>Lokasi</span>
                                    </div>
                                    <div class="equipment-stock">
                                        <i class="fas fa-cubes"></i> 10 Unit
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endfor; ?>
                <?php endif; ?>
            </div>

            <div style="text-align: center; margin-top: 40px;">
                <a href="user/browse.php" class="btn btn-primary">Lihat Semua Peralatan <i
                        class="fas fa-arrow-right"></i></a>
            </div>
        </div>
    </section>

    <!-- STATISTICS SECTION -->
    <section class="stats-section">
        <div class="container">
            <div class="stats-grid">
                <div class="stat-item">
                    <div class="stat-number">
                        <?php echo number_format($stats['total_equipment'] ?? 0); ?>
                    </div>
                    <div class="stat-label">Total Peralatan</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number">
                        <?php echo number_format($stats['active_borrowings'] ?? 0); ?>
                    </div>
                    <div class="stat-label">Peminjaman Aktif</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number">
                        <?php echo number_format($stats['total_users'] ?? 0); ?>
                    </div>
                    <div class="stat-label">Pengguna Terdaftar</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number">
                        <?php echo number_format($stats['good_condition'] ?? 0); ?>
                    </div>
                    <div class="stat-label">Kondisi Baik</div>
                </div>
            </div>
        </div>
    </section>

    <!-- CTA SECTION -->
    <section class="cta-section">
        <div class="container">
            <h2>Siap Memulai?</h2>
            <p>Bergabunglah dengan SarprasONE dan kelola sarana prasarana sekolah dengan lebih efisien</p>

            <div class="cta-buttons">
                <a href="register.php" class="btn btn-primary">Daftar Sekarang</a>
                <a href="login.php" class="btn btn-outline">Login</a>
            </div>
        </div>
    </section>

    <!-- FOOTER -->
    <footer class="footer">
        <div class="container">
            <div class="footer-content">
                <div class="footer-section">
                    <h3>SarprasONE</h3>
                    <p>Sistem Manajemen Sarana & Prasarana Sekolah yang modern, efisien, dan mudah digunakan.</p>
                </div>

                <div class="footer-section">
                    <h3>Quick Links</h3>
                    <p><a href="user/browse.php">Browse Peralatan</a></p>
                    <p><a href="login.php">Login</a></p>
                    <p><a href="register.php">Register</a></p>
                </div>

                <div class="footer-section">
                    <h3>Kontak</h3>
                    <p><i class="fas fa-envelope"></i> info@sarprasone.sch.id</p>
                    <p><i class="fas fa-phone"></i> (021) 1234-5678</p>
                    <p><i class="fas fa-map-marker-alt"></i> Jakarta, Indonesia</p>
                </div>

                <div class="footer-section">
                    <h3>Follow Us</h3>
                    <p>
                        <a href="#"><i class="fab fa-facebook"></i> Facebook</a><br>
                        <a href="#"><i class="fab fa-instagram"></i> Instagram</a><br>
                        <a href="#"><i class="fab fa-twitter"></i> Twitter</a>
                    </p>
                </div>
            </div>

            <div class="footer-bottom">
                <p>&copy;
                    <?php echo date('Y'); ?> SarprasONE. All rights reserved.
                </p>
            </div>
        </div>
    </footer>

    <script>
        // Hero Slider
        let currentSlide = 0;
        const slides = document.querySelectorAll('.hero-slide');

        function nextSlide() {
            if (slides.length > 1) {
                slides[currentSlide].classList.remove('active');
                currentSlide = (currentSlide + 1) % slides.length;
                slides[currentSlide].classList.add('active');
            }
        }

        // Auto slide every 5 seconds
        if (slides.length > 1) {
            setInterval(nextSlide, 5000);
        }

        // Smooth scroll for anchor links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth'
                    });
                }
            });
        });
    </script>
</body>

</html>