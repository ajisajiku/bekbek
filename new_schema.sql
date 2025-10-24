-- Tabel users
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama_lengkap VARCHAR(255) NOT NULL,
    email VARCHAR(255) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('pasien_individu', 'klien_institusi', 'admin_eureka') NOT NULL
);

-- Tabel tests
CREATE TABLE tests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama_tes VARCHAR(255) NOT NULL,
    deskripsi_singkat TEXT,
    harga_token DECIMAL(10, 2) NOT NULL
);

-- Tabel tokens
CREATE TABLE tokens (
    id INT AUTO_INCREMENT PRIMARY KEY,
    token_code VARCHAR(255) UNIQUE NOT NULL,
    test_id INT NOT NULL,
    pembeli_user_id INT NOT NULL,
    status ENUM('tersedia', 'terpakai') NOT NULL,
    tanggal_pembelian DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (test_id) REFERENCES tests(id),
    FOREIGN KEY (pembeli_user_id) REFERENCES users(id)
);

-- ALTER TABLE queries untuk menambahkan test_id
ALTER TABLE subtests
ADD COLUMN test_id INT,
ADD CONSTRAINT fk_subtests_test_id
FOREIGN KEY (test_id) REFERENCES tests(id);

ALTER TABLE questions
ADD COLUMN test_id INT,
ADD CONSTRAINT fk_questions_test_id
FOREIGN KEY (test_id) REFERENCES tests(id);

ALTER TABLE answers
ADD COLUMN test_id INT,
ADD CONSTRAINT fk_answers_test_id
FOREIGN KEY (test_id) REFERENCES tests(id);
