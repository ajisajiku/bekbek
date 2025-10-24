document.addEventListener('DOMContentLoaded', function() {
    const selectUser = document.getElementById('select-user');
    console.log('selectUser element:', selectUser); // Debugging line
    const testSelectionSection = document.getElementById('test-selection-section');
    const selectedUserIdInput = document.getElementById('selected-user-id');
    const testListContainer = document.getElementById('test-list-container');

    // Function to fetch all users and populate the dropdown
    function populateUserDropdown() {
        fetch('ajax_get_all_users.php')
            .then(response => response.json())
            .then(users => {
                selectUser.innerHTML = '<option value="">-- Pilih Pengguna --</option>'; // Reset dropdown
                users.forEach(user => {
                    const option = document.createElement('option');
                    option.value = user.id;
                    option.textContent = `${user.nama} (${user.email})`;
                    selectUser.appendChild(option);
                });
            })
            .catch(error => {
                console.error('Error fetching users:', error);
                selectUser.innerHTML = '<option value="">Gagal memuat pengguna</option>';
            });
    }

    // Populate dropdown on page load
    populateUserDropdown();

    // Event listener for dropdown change
    selectUser.addEventListener('change', function() {
        const selectedUserId = this.value;
        if (selectedUserId) {
            selectedUserIdInput.value = selectedUserId;
            fetchUserTests(selectedUserId);
        } else {
            // No user selected, clear test list and hide section
            testListContainer.innerHTML = '<p>Pilih seorang pengguna untuk melihat daftar tes yang telah diselesaikan.</p>';
            testSelectionSection.style.display = 'none';
            selectedUserIdInput.value = '';
        }
    });

    function fetchUserTests(userId) {
        testListContainer.innerHTML = '<p>Memuat daftar tes...</p>';
        testSelectionSection.style.display = 'block';

        fetch(`ajax_get_user_tests.php?user_id=${encodeURIComponent(userId)}`)
            .then(response => response.json())
            .then(tests => {
                if (tests.length > 0) {
                    let tableHtml = `
                        <table class="test-selection-table">
                            <thead>
                                <tr>
                                    <th>Pilih</th>
                                    <th>Nama Tes</th>
                                    <th>Tanggal Selesai</th>
                                </tr>
                            </thead>
                            <tbody>
                    `;
                    tests.forEach(test => {
                        tableHtml += `
                            <tr>
                                <td><input type="checkbox" name="session_ids[]" value="${test.session_id}"></td>
                                <td>${test.nama_tes}</td>
                                <td>${test.tanggal_selesai}</td>
                            </tr>
                        `;
                    });
                    tableHtml += `
                            </tbody>
                        </table>
                    `;
                    testListContainer.innerHTML = tableHtml;
                } else {
                    testListContainer.innerHTML = '<p>Pengguna ini belum menyelesaikan tes apapun.</p>';
                }
            })
            .catch(error => {
                console.error('Error fetching user tests:', error);
                testListContainer.innerHTML = '<p>Terjadi kesalahan saat memuat daftar tes.</p>';
            });
    }
});