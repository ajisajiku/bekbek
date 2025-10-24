CREATE TABLE pembelian (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    test_id INT NOT NULL,
    jumlah_pembayaran INT NOT NULL,
    kode_unik INT(3) NOT NULL,
    total_transfer INT NOT NULL,
    bukti_transfer VARCHAR(255) NULL,
    status ENUM('pending', 'menunggu_konfirmasi', 'berhasil', 'gagal') NOT NULL,
    tanggal_dibuat TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (test_id) REFERENCES tests(id)
);
