function copyToClipboard(text) {
    navigator.clipboard.writeText(text).then(function() {
        alert('Kode Token \'' + text + '\' berhasil disalin!');
    }, function(err) {
        console.error('Gagal menyalin teks: ', err);
        alert('Gagal menyalin kode token.');
    });
}