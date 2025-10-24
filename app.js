document.addEventListener('DOMContentLoaded', () => {
    const kontenTes = document.getElementById('konten-tes');
    const navBtn = document.getElementById('navBtn');

    let dataTes = [];
    let jawabanPasien = [];
    let subtesSekarang = 0;
    let soalSekarang = 0;
    let statusTes = 'instruksi';

    // Dideklarasikan di scope yang lebih tinggi agar bisa diakses
    window.handleHollandAnswer = handleHollandAnswer;

    navBtn.addEventListener('click', handleNavigasi);

    (async () => {
        await mulaiTes();
    })();

    async function mulaiTes() {
        try {
            const response = await fetch('get_test_data.php');
            if (!response.ok) throw new Error(`HTTP error! status: ${response.status}`);
            dataTes = await response.json();

            if (!dataTes || dataTes.length === 0) throw new Error('Data tes tidak valid.');

            const progressResponse = await fetch('get_test_progress.php');
            if (!progressResponse.ok) throw new Error(`HTTP error! status: ${progressResponse.status}`);
            const progressData = await progressResponse.json();

            if (!progressData.error) {
                subtesSekarang = progressData.subtesSekarang;
                soalSekarang = progressData.soalSekarang;
                jawabanPasien = progressData.jawabanPasien;
                statusTes = (subtesSekarang > 0 || soalSekarang > 0) ? 'mengerjakan' : 'instruksi';
            } else {
                statusTes = 'instruksi';
            }

            tampilkanKonten();
        } catch (error) {
            console.error('Error saat fetch atau memproses data tes:', error);
            kontenTes.innerHTML = `<p style="color: red;">Gagal memuat data tes. Coba lagi nanti.</p>`;
        }
    }

    function tampilkanKonten() {
        const subtes = dataTes[subtesSekarang];

        if (statusTes === 'instruksi') {
            const gambarInstruksi = subtes.instruksi_gambar ? `<img src="${subtes.instruksi_gambar}" alt="Gambar Instruksi" style="max-width: 100%; border-radius: 5px; margin-bottom: 15px;">` : '';
            kontenTes.innerHTML = `
                <h2>${subtes.nama_subtes}</h2><hr>
                <h4>Instruksi:</h4>
                ${gambarInstruksi}
                <p>${subtes.instruksi}</p>
            `;
            navBtn.textContent = 'Mulai Mengerjakan';
            navBtn.style.display = 'inline-block'; // Pastikan tombol navigasi utama terlihat
            return;
        }

        if (statusTes === 'mengerjakan') {
            if (!subtes || !subtes.questions || subtes.questions.length === 0) {
                subtesSekarang++;
                soalSekarang = 0;
                if (subtesSekarang >= dataTes.length) {
                    selesaikanTes();
                } else {
                    statusTes = 'instruksi';
                    tampilkanKonten();
                }
                return;
            }

            const soal = subtes.questions[soalSekarang];
            let htmlJawaban = '';

            const isGayaBelajar = subtes.nama_tes && subtes.nama_tes.toLowerCase().includes('gaya belajar');
            const isRmib = subtes.nama_tes && subtes.nama_tes.toLowerCase().includes('rmib');
            const isHolland = subtes.nama_tes && subtes.nama_tes.toLowerCase().includes('holland');

            if (isRmib) {
                try {
                    const choices = JSON.parse(soal.choices_json);
                    htmlJawaban += '<p>Seret dan lepas untuk mengurutkan pekerjaan dari yang paling Anda sukai (atas) hingga yang paling tidak Anda sukai (bawah).</p>';
                    htmlJawaban += '<ol id="rmib-sortable-list" class="rmib-list">';
                    for (const key in choices) {
                        htmlJawaban += `<li class="rmib-item" data-job-key="${key}">${choices[key]}</li>`;
                    }
                    htmlJawaban += '</ol>';
                } catch (e) {
                    console.error("Gagal parse RMIB choices_json:", e);
                    htmlJawaban = "<p style='color: red;'>Error: Gagal memuat pilihan jawaban.</p>";
                }
            } else if (isGayaBelajar) {
                const options = [
                    { label: '1', value: 1 },
                    { label: '2', value: 2 },
                    { label: '3', value: 3 }
                ];
                options.forEach(option => {
                    htmlJawaban += `
                        <label class="pilihan-jawaban">
                            <input type="radio" name="jawaban" value="${option.value}">
                            <span>${option.label}</span>
                        </label>
                    `;
                });
            } else if (isHolland) {
                htmlJawaban = `
                    <div style="text-align: center; margin-top: 20px;">
                        <button style="padding: 10px 30px; font-size: 16px; cursor: pointer; margin: 0 10px; background-color: #28a745; color: white; border: none; border-radius: 5px;" onclick="handleHollandAnswer('Ya')">Ya</button>
                        <button style="padding: 10px 30px; font-size: 16px; cursor: pointer; margin: 0 10px; background-color: #dc3545; color: white; border: none; border-radius: 5px;" onclick="handleHollandAnswer('Tidak')">Tidak</button>
                    </div>
                `;
            } else {
                const labels = ['A', 'B', 'C', 'D', 'E', 'F'];
                const inputType = (subtes.id === 2) ? 'checkbox' : 'radio';
                const inputName = (inputType === 'checkbox') ? 'jawaban[]' : 'jawaban';

                soal.answers.forEach((jawaban, index) => {
                    if (jawaban.jawaban_text) {
                        htmlJawaban += `
                            <label class="pilihan-jawaban">
                                <input type="${inputType}" name="${inputName}" value="${jawaban.id}">
                                <span><strong>${labels[index]}.</strong> ${jawaban.jawaban_text}</span>
                            </label>
                        `;
                    }
                });
            }

            kontenTes.innerHTML = `
                <h4>Subtes: ${subtes.nama_subtes} (Soal ${soalSekarang + 1} dari ${subtes.questions.length})</h4>
                ${soal.soal_gambar ? `<img src="${soal.soal_gambar}" alt="Gambar Soal" style="max-width: 100%; border-radius: 5px; margin-bottom: 15px;">` : ''}
                <p style="font-weight: bold; text-align: center; font-size: 1.2em;">${soal.soal_text}</p>
                <div class="semua-jawaban">${htmlJawaban}</div>
            `;
            
            // Atur visibilitas tombol navigasi utama
            if (isHolland) {
                navBtn.style.display = 'none';
            } else {
                navBtn.style.display = 'inline-block';
                navBtn.textContent = 'Selanjutnya';
            }

            if (isRmib) {
                const sortableList = document.getElementById('rmib-sortable-list');
                if (sortableList) {
                    new Sortable(sortableList, { animation: 150 });
                }
            }
        }
    }

    function handleNavigasi() {
        if (statusTes === 'instruksi') {
            statusTes = 'mengerjakan';
            tampilkanKonten();
            return;
        }

        if (statusTes === 'mengerjakan') {
            if (!catatJawaban()) {
                return;
            }

            soalSekarang++;
            saveProgress();

            if (soalSekarang >= dataTes[subtesSekarang].questions.length) {
                subtesSekarang++;
                soalSekarang = 0;
                statusTes = (subtesSekarang >= dataTes.length) ? 'selesai' : 'instruksi';
            }

            if (statusTes === 'selesai') {
                selesaikanTes();
            } else {
                tampilkanKonten();
            }
        }
    }

    function handleHollandAnswer(pilihan) {
        const soal = dataTes[subtesSekarang].questions[soalSekarang];

        // 1. Catat Jawaban
        jawabanPasien = jawabanPasien.filter(j => j.question_id !== soal.id);
        jawabanPasien.push({
            question_id: soal.id,
            jawaban: pilihan
        });

        // 2. Navigasi ke soal berikutnya
        soalSekarang++;
        saveProgress();

        if (soalSekarang >= dataTes[subtesSekarang].questions.length) {
            subtesSekarang++;
            soalSekarang = 0;
            statusTes = (subtesSekarang >= dataTes.length) ? 'selesai' : 'instruksi';
        }

        if (statusTes === 'selesai') {
            selesaikanTes();
        } else {
            tampilkanKonten();
        }
    }

    function catatJawaban() {
        const subtes = dataTes[subtesSekarang];
        const soal = subtes.questions[soalSekarang];
        const isGayaBelajar = subtes.nama_tes && subtes.nama_tes.toLowerCase().includes('gaya belajar');
        const isRmib = subtes.nama_tes && subtes.nama_tes.toLowerCase().includes('rmib');
        const isHolland = subtes.nama_tes && subtes.nama_tes.toLowerCase().includes('holland');

        if (isHolland) {
            // Jawaban sudah dicatat oleh handleHollandAnswer, jadi kita hanya perlu lanjut
            return true;
        }

        if (isRmib) {
            const rankedItems = document.querySelectorAll('#rmib-sortable-list li');
            if (rankedItems.length === 0) {
                alert('Gagal membaca daftar pekerjaan. Tidak dapat melanjutkan.');
                return false;
            }
            const rankings = {};
            rankedItems.forEach((item, index) => {
                rankings[item.dataset.jobKey] = index + 1;
            });

            jawabanPasien = jawabanPasien.filter(j => j.question_id !== soal.id);
            jawabanPasien.push({
                question_id: soal.id,
                rmib_rankings: rankings
            });
        } else if (isGayaBelajar) {
            const selectedRadio = document.querySelector('input[name="jawaban"]:checked');
            if (!selectedRadio) {
                alert('Silakan pilih salah satu opsi.');
                return false;
            }
            jawabanPasien = jawabanPasien.filter(j => j.question_id !== soal.id);
            jawabanPasien.push({
                question_id: soal.id,
                score: parseInt(selectedRadio.value)
            });
        } else {
            const inputType = (subtes.id === 2) ? 'checkbox' : 'radio';
            let selectedAnswers = [];
            if (inputType === 'radio') {
                const selectedRadio = document.querySelector('input[name="jawaban"]:checked');
                if (!selectedRadio) {
                    alert('Silakan pilih salah satu jawaban.');
                    return false;
                }
                selectedAnswers.push(parseInt(selectedRadio.value));
            } else {
                const selectedCheckboxes = document.querySelectorAll('input[name="jawaban[]"]:checked');
                if (selectedCheckboxes.length === 0) {
                    alert('Silakan pilih setidaknya satu jawaban.');
                    return false;
                }
                selectedCheckboxes.forEach(checkbox => selectedAnswers.push(parseInt(checkbox.value)));
            }
            jawabanPasien = jawabanPasien.filter(j => j.question_id !== soal.id);
            jawabanPasien.push({
                question_id: soal.id,
                answer_ids: selectedAnswers
            });
        }
        return true;
    }

    async function selesaikanTes() {
        if (!window.confirm('Semua sub-tes telah dikerjakan. Kumpulkan jawaban Anda?')) {
            subtesSekarang = dataTes.length - 1;
            soalSekarang = dataTes[subtesSekarang].questions.length - 1;
            statusTes = 'mengerjakan';
            tampilkanKonten();
            return;
        }

        kontenTes.innerHTML = `<h2>Tes Selesai!</h2><p>Jawaban Anda sedang diproses...</p>`;
        navBtn.style.display = 'none';

        await saveProgress();

        try {
            const finalisasiResponse = await fetch('proses_hasil_tes.php', { method: 'POST' });
            if (!finalisasiResponse.ok) {
                const errorText = await finalisasiResponse.text();
                throw new Error(`Server Error (${finalisasiResponse.status}): ${errorText}`);
            }
            const finalisasiResult = await finalisasiResponse.json();
            if (!finalisasiResult.success) {
                throw new Error(finalisasiResult.message || 'Proses di server gagal tanpa pesan spesifik.');
            }
            alert('Tes selesai! Anda akan dialihkan ke dashboard.');
            window.location.href = 'index.php';
        } catch (error) {
            console.error('Error saat finalisasi tes:', error);
            alert('Terjadi kesalahan saat menyelesaikan tes.\n\nDetail: ' + error.message + '\n\nJawaban Anda sudah tersimpan, silakan hubungi administrator.');
        }
    }

    async function saveProgress() {
        try {
            const response = await fetch('save_test_progress.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `subtesSekarang=${subtesSekarang}&soalSekarang=${soalSekarang}&jawabanTerakhir=${JSON.stringify(jawabanPasien)}`
            });
            const result = await response.json();
            if (!result.success) console.warn('Gagal menyimpan progres:', result.message);
            else console.log('Progres berhasil disimpan.');
        } catch (error) {
            console.error('Error saat menyimpan progres:', error);
        }
    }
});