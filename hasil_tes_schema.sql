CREATE TABLE hasil_tes (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_test_id INT NOT NULL,
    hasil_json TEXT NOT NULL,
    tanggal_analisis TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_test_id) REFERENCES user_tests(id) ON DELETE CASCADE
);
