document.addEventListener('DOMContentLoaded', function() {
    const hargaSatuanElement = document.getElementById('harga_satuan');
    const jumlahTokenInput = document.getElementById('jumlah_token');
    const totalHargaElement = document.getElementById('total_harga');

    // Remove non-numeric characters from hargaSatuan for calculation
    const hargaSatuan = parseFloat(hargaSatuanElement.innerText.replace(/[^0-9,-]+/g, "").replace(',', '.'));

    function hitungTotalHarga() {
        const jumlahToken = parseInt(jumlahTokenInput.value);
        if (!isNaN(jumlahToken) && jumlahToken >= 1) {
            const totalHarga = hargaSatuan * jumlahToken;
            totalHargaElement.innerText = totalHarga.toLocaleString('id-ID');
        } else {
            totalHargaElement.innerText = '0';
        }
    }

    jumlahTokenInput.addEventListener('input', hitungTotalHarga);

    // Hitung total harga saat halaman pertama kali dimuat
    hitungTotalHarga();
});