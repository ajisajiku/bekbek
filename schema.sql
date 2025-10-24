CREATE TABLE subtests (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nama_subtes VARCHAR(255) NOT NULL,
    instruksi TEXT,
    urutan INT
);

CREATE TABLE questions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    subtest_id INT,
    soal_text TEXT,
    soal_gambar VARCHAR(255),
    urutan INT,
    FOREIGN KEY (subtest_id) REFERENCES subtests(id) ON DELETE CASCADE
);

CREATE TABLE answers (
    id INT PRIMARY KEY AUTO_INCREMENT,
    question_id INT,
    jawaban_text TEXT NOT NULL,
    is_correct BOOLEAN NOT NULL,
    FOREIGN KEY (question_id) REFERENCES questions(id) ON DELETE CASCADE
);
