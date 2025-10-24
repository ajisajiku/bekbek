document.addEventListener('DOMContentLoaded', function() {
    const tableBody = document.querySelector('table tbody'); // Target the main token list table
    const tableHeaders = document.querySelectorAll('table thead th');

    let sortDirection = {};

    // Event Listeners for Table Headers (Sorting)
    if (tableHeaders.length > 0 && tableBody) {
        tableHeaders.forEach((header, index) => {
            // Exclude the "Aksi" column from sorting if it's the last one
            if (header.textContent.trim().toLowerCase() === 'aksi') {
                return;
            }

            header.style.cursor = 'pointer';
            header.addEventListener('click', () => {
                const currentDirection = sortDirection[index] === 'asc' ? 'desc' : 'asc';
                sortDirection[index] = currentDirection;

                const rows = Array.from(tableBody.querySelectorAll('tr'));

                rows.sort((rowA, rowB) => {
                    const cellA = rowA.children[index].textContent.trim().toLowerCase();
                    const cellB = rowB.children[index].textContent.trim().toLowerCase();

                    if (cellA < cellB) {
                        return currentDirection === 'asc' ? -1 : 1;
                    }
                    if (cellA > cellB) {
                        return currentDirection === 'asc' ? 1 : -1;
                    }
                    return 0;
                });

                // Clear existing rows and append sorted ones
                while (tableBody.firstChild) {
                    tableBody.removeChild(tableBody.firstChild);
                }
                rows.forEach(row => tableBody.appendChild(row));
            });
        });
    }
});

// Function to copy token to clipboard (from existing HTML)
function copyToClipboard(text) {
    navigator.clipboard.writeText(text).then(function() {
        alert("Kode Token '" + text + "' berhasil disalin!");
    }, function(err) {
        console.error('Gagal menyalin teks: ', err);
        alert('Gagal menyalin kode token.');
    });
}