document.addEventListener('DOMContentLoaded', function() {
    const testTypeFilter = document.getElementById('testTypeFilter');
    const tableBody = document.querySelector('.table tbody');
    const tableHeaders = document.querySelectorAll('.table thead th');

    let sortDirection = {};

    // Event Listener for testTypeFilter to submit the form on change
    if (testTypeFilter) {
        testTypeFilter.addEventListener('change', function() {
            this.form.submit(); // Submit the form when the filter changes
        });
    }

    if (tableHeaders.length > 0 && tableBody) {
        tableHeaders.forEach((header, index) => {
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

                while (tableBody.firstChild) {
                    tableBody.removeChild(tableBody.firstChild);
                }
                rows.forEach(row => tableBody.appendChild(row));
            });
        });
    }
});