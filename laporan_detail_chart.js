document.addEventListener('DOMContentLoaded', function() {
    const testData = window.testDataFromPHP; // Access global variable
    console.log('Test Data for Chart:', testData); // Added console.log
    const ctx = document.getElementById('hasilChart');

    if (!testData || !ctx) {
        return;
    }

    if (testData.test_type === 'RMIB') {
        const labels = [
            'Outdoor', 'Mechanical', 'Computational', 'Scientific', 'Persuasive', 'Artistic', 
            'Literary', 'Musical', 'Social Service', 'Clerical', 'Practical', 'Medical'
        ];
        
        const scores = labels.map(label => {
            // Data skor sekarang ada di dalam sub-key 'skor_akhir'
            const originalScore = (testData.skor_akhir && testData.skor_akhir[label]) ? testData.skor_akhir[label] : 0;
            return 13 - originalScore; // RMIB: skor lebih rendah lebih baik
        });

        new Chart(ctx, {
            type: 'radar',
            data: {
                labels: labels,
                datasets: [{
                    label: 'Tingkat Minat (Ranking)',
                    data: scores,
                    backgroundColor: 'rgba(0, 123, 255, 0.2)',
                    borderColor: 'rgba(0, 123, 255, 1)',
                    borderWidth: 2,
                    pointBackgroundColor: 'rgba(0, 123, 255, 1)',
                    pointBorderColor: '#fff',
                    pointHoverBackgroundColor: '#fff',
                    pointHoverBorderColor: 'rgba(0, 123, 255, 1)'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                scales: {
                    r: {
                        angleLines: { display: true },
                        suggestedMin: 0,
                        suggestedMax: 12,
                        ticks: { stepSize: 2 },
                        pointLabels: { font: { size: 12 } }
                    }
                },
                plugins: {
                    legend: { position: 'top' }
                }
            }
        });
    } else if (testData.test_type === 'HOLLAND' && testData.skor) {
        const labels = Object.keys(testData.skor);
        const scores = Object.values(testData.skor);

        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [{
                    label: 'Skor Kategori Minat',
                    data: scores,
                    backgroundColor: [
                        'rgba(255, 99, 132, 0.5)', // R
                        'rgba(54, 162, 235, 0.5)', // I
                        'rgba(255, 206, 86, 0.5)', // A
                        'rgba(75, 192, 192, 0.5)', // S
                        'rgba(153, 102, 255, 0.5)',// E
                        'rgba(255, 159, 64, 0.5)'  // C
                    ],
                    borderColor: [
                        'rgba(255, 99, 132, 1)',
                        'rgba(54, 162, 235, 1)',
                        'rgba(255, 206, 86, 1)',
                        'rgba(75, 192, 192, 1)',
                        'rgba(153, 102, 255, 1)',
                        'rgba(255, 159, 64, 1)'
                    ],
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    title: { display: true, text: 'Skor Profil Minat Holland' }
                },
                scales: {
                    x: {
                        beginAtZero: true
                    }
                }
            }
        });
    } else if (testData.test_type === 'IQ') { // Check for IQ type first
        if (testData.skor_iq !== null && typeof testData.skor_iq === 'number') { // Then check if skor_iq is valid
            new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: ['Skor IQ'],
                    datasets: [{
                        label: 'Skor IQ',
                        data: [testData.skor_iq],
                        backgroundColor: ['rgba(54, 162, 235, 0.5)'],
                        borderColor: ['rgba(54, 162, 235, 1)'],
                        borderWidth: 1,
                        barThickness: 100
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        title: { display: true, text: 'Estimasi Skor IQ' }
                    },
                    scales: {
                        y: {
                            beginAtZero: false,
                            min: 40, // Rentang skor IQ umumnya
                            max: 160,
                            ticks: { stepSize: 20 }
                        },
                        x: {
                            grid: { display: false }
                        }
                    }
                }
            });
        } else {
            ctx.parentElement.innerHTML = '<p style="text-align:center; color:#888;">Skor IQ tidak dapat ditentukan. Pastikan data norma IQ tersedia untuk rentang usia dan jumlah benar ini.</p>';
        }
    } else if (testData.test_type === 'GAYA_BELAJAR' && testData.detail_skor) {
        const labels = Object.keys(testData.detail_skor);
        const scores = Object.values(testData.detail_skor);

        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [{
                    label: 'Skor Gaya Belajar',
                    data: scores,
                    backgroundColor: [
                        'rgba(255, 99, 132, 0.5)',
                        'rgba(54, 162, 235, 0.5)',
                        'rgba(255, 206, 86, 0.5)'
                    ],
                    borderColor: [
                        'rgba(255, 99, 132, 1)',
                        'rgba(54, 162, 235, 1)',
                        'rgba(255, 206, 86, 1)'
                    ],
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    title: { display: true, text: 'Skor Gaya Belajar' }
                },
                scales: {
                    y: {
                        beginAtZero: true
                    }
                }
            }
        });
    } else {
        if (testData.test_type) {
            ctx.parentElement.innerHTML = '<p style="text-align:center; color:#888;">Representasi visual untuk tipe tes "' + testData.test_type + '" belum tersedia.</p>';
        } else {
            ctx.parentElement.innerHTML = '<p style="text-align:center; color:#888;">Tidak ada representasi visual untuk tipe tes ini.</p>';
        }
    }
});