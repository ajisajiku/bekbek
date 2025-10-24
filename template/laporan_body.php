<?php
// This file is included by lihat_hasil.php, which already sets $page_title and includes template/header.php
// So, we only need to include the footer at the end.

require_once 'template/header.php';
?>

        <div class="laporan-card-wrapper">
        <?php if ($error_message): ?>
            <div class="card"><div class="card-body error-message"><?php echo htmlspecialchars($error_message); ?></div></div>
        <?php elseif ($user_test_info && $hasil_tes): ?>

            <div class="card">
                <div class="card-header"><h2>
                    <?php 
                        if ($test_type === 'IQ') echo 'Laporan Hasil Tes Kecerdasan (IQ)';
                        elseif ($test_type === 'RMIB') echo 'Laporan Hasil Tes Minat Bakat (RMIB)';
                        elseif ($test_type === 'HOLLAND') echo 'Laporan Hasil Tes Minat Karir (Holland)';
                        else echo 'Laporan Hasil Tes';
                    ?>
                </h2></div>
                <div class="card-body">
                    <div class="biodata-section">
                        <?php
                            $usia_saat_tes = '-';
                            if (!empty($user_test_info['tanggal_lahir_peserta']) && !empty($user_test_info['tanggal_mulai'])) {
                                $birthDate = new DateTime($user_test_info['tanggal_lahir_peserta']);
                                $testDate = new DateTime($user_test_info['tanggal_mulai']);
                                $usia_saat_tes = $testDate->diff($birthDate)->y . ' tahun';
                            }
                            $total_waktu = '-';
                            if (!empty($user_test_info['tanggal_mulai']) && !empty($user_test_info['tanggal_selesai'])) {
                                $startTime = new DateTime($user_test_info['tanggal_mulai']);
                                $endTime = new DateTime($user_test_info['tanggal_selesai']);
                                $duration = $startTime->diff($endTime);
                                $waktu_string = '';
                                if ($duration->h > 0) $waktu_string .= $duration->h . ' jam ';
                                if ($duration->i > 0) $waktu_string .= $duration->i . ' menit ';
                                if ($duration->s > 0) $waktu_string .= $duration->s . ' detik';
                                $total_waktu = trim($waktu_string) ?: '-';
                            }
                        ?>
                        <p><strong>Nama Peserta:</strong> <?php echo htmlspecialchars($user_test_info['nama_peserta']); ?></p>
                        <p><strong>Jenis Kelamin:</strong> <?php echo htmlspecialchars(ucfirst($user_test_info['jenis_kelamin_peserta'] ?? '-')); ?></p>
                        <p><strong>Usia Saat Tes:</strong> <?php echo htmlspecialchars($usia_saat_tes); ?></p>
                        <p><strong>Info Tambahan:</strong> <?php echo htmlspecialchars($user_test_info['info_tambahan'] ?? '-'); ?></p>
                        <p><strong>Tanggal Tes:</strong> <?php echo htmlspecialchars(date('d F Y', strtotime($user_test_info['tanggal_mulai']))); ?></p>
                        <p><strong>Total Waktu:</strong> <?php echo htmlspecialchars($total_waktu); ?></p>
                    </div>
                </div>
            </div>

            <?php if ($test_type === 'IQ'): ?>
            <div class="card">
                <div class="card-body hasil-utama">
                    <p>Berdasarkan analisis, estimasi skor IQ peserta adalah:</p>
                    <div class="hasil-skor"><?php echo htmlspecialchars($hasil_tes['skor_iq']); ?></div>
                    <p class="interpretasi">Kategori: <strong><?php echo getInterpretasiIQ($hasil_tes['skor_iq']); ?></strong></p>
                    <div style="font-size: 0.9em; color: #666; margin-top: 15px;">
                        (Jumlah Benar: <?php echo htmlspecialchars($hasil_tes['jumlah_benar']); ?> dari <?php echo htmlspecialchars($hasil_tes['total_soal']); ?> soal, berdasarkan norma kelompok umur <?php echo htmlspecialchars($hasil_tes['rentang_umur_terdeteksi']); ?>)
                    </div>
                </div>
            </div>
            <?php elseif ($test_type === 'HOLLAND'): ?>
            <div class="card">
                <div class="card-body hasil-utama">
                    <p>Berdasarkan preferensi Anda, 3 tipe kepribadian yang paling dominan adalah:</p>
                    <div class="hasil-skor"><?php echo htmlspecialchars($hasil_tes['kode_holland']); ?></div>
                </div>
            </div>
            <?php endif; ?>

            <?php if ($test_type === 'GAYA_BELAJAR' && !empty($gaya_belajar_utama)):
            $skor_visual = $hasil_tes['skor_visual'] ?? 0;
            $skor_auditori = $hasil_tes['skor_auditori'] ?? 0;
            $skor_kinestetik = $hasil_tes['skor_kinestetik'] ?? 0;
            ?>
            <div class="card">
                <div class="card-body hasil-utama">
                    <p>Gaya belajar dominan Anda adalah:</p>
                    <div class="hasil-skor" style="font-size: 2.2em; margin-bottom: 20px;"><?php echo htmlspecialchars($gaya_belajar_utama); ?></div>
                    <div class="deskripsi-item" style="text-align: left;">
                        <h4 style="text-align: center; margin-bottom: 10px;">Deskripsi</h4>
                        <p><?php echo nl2br(htmlspecialchars($deskripsi_gaya_belajar)); ?></p>
                    </div>
                    <div style="font-size: 0.9em; color: #666; margin-top: 25px; text-align: center;">
                        (Skor Rinci: Visual: <?php echo $skor_visual; ?>, Auditori: <?php echo $skor_auditori; ?>, Kinestetik: <?php echo $skor_kinestetik; ?>)
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <div class="card">
                <div class="card-header"><h3>Representasi Visual Hasil Tes</h3></div>
                <div class="card-body">
                    <?php if ($test_type === 'RMIB'): ?>
                        <div class="rmib-chart-container">
                            <canvas id="hasilChart"></canvas>
                        </div>
                    <?php else: ?>
                        <canvas id="hasilChart"></canvas>
                    <?php endif; ?>
                </div>
            </div>

            <?php if ($test_type === 'RMIB' && !empty($deskripsi_top_3_rmib)): ?>
            <div class="card">
                <div class="card-header"><h3>Deskripsi Tiga Minat Teratas</h3></div>
                <div class="card-body">
                    <p style="font-size: 0.9em; color: #6c757d; margin-top: -10px; margin-bottom: 20px;">Berdasarkan jawaban Anda, minat Anda paling menonjol pada tiga area berikut. Ini menunjukkan preferensi dan ketertarikan yang kuat pada aktivitas-aktivitas yang terkait dengan bidang-bidang ini.</p>
                    <?php foreach ($deskripsi_top_3_rmib as $index => $item): ?>
                        <div class="deskripsi-item">
                            <h4><?php echo ($index + 1) . '. ' . htmlspecialchars($item['kategori']); ?></h4>
                            <p><?php echo nl2br(htmlspecialchars($item['deskripsi'])); ?></p>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>

            <?php if ($test_type === 'RMIB' && !empty($deskripsi_bottom_3_rmib)): ?>
            <div class="card">
                <div class="card-header"><h3 style="color: #dc3545;">Tiga Minat Paling Tidak Disukai</h3></div>
                <div class="card-body">
                    <p style="font-size: 0.9em; color: #6c757d; margin-top: -10px; margin-bottom: 20px;">Minat dalam area-area berikut cenderung paling rendah. Ini bukan berarti ketidakmampuan, namun lebih kepada kurangnya preferensi atau ketertarikan pada aktivitas terkait.</p>
                    <?php foreach ($deskripsi_bottom_3_rmib as $index => $item): ?>
                        <div class="deskripsi-item">
                            <h4 style="color: #c82333;"><?php echo ($index + 1) . '. ' . htmlspecialchars($item['kategori']); ?></h4>
                            <p><?php echo nl2br(htmlspecialchars($item['deskripsi'])); ?></p>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>

            <?php if ($test_type === 'HOLLAND' && !empty($deskripsi_kode_holland)): ?>
            <div class="card">
                <div class="card-header"><h3>Interpretasi Kode Holland Anda (<?php echo htmlspecialchars($hasil_tes['kode_holland']); ?>)</h3></div>
                <div class="card-body">
                    <div class="deskripsi-item">
                        <?php echo $deskripsi_kode_holland; ?>
                    </div>
                </div>
            </div>
            <?php endif; ?>

        <?php endif; ?>
        </div>

        <div style="text-align: center;" class="action-buttons">
            <a href="laporan_tes.php" class="action-link">Kembali ke Laporan</a>
            <button onclick="window.print();" class="action-link print-button">Cetak Laporan</button>
        </div>

    <script>
        // Define a global variable to pass PHP data to JavaScript
        window.testDataFromPHP = <?php echo json_encode($hasil_tes); ?>;
    </script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="laporan_detail_chart.js"></script>
<?php
require_once 'template/footer.php';
?>