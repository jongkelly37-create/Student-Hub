document.addEventListener('DOMContentLoaded', async () => {
    const authToken = localStorage.getItem('studentHubToken') || localStorage.getItem('token');
    const currentUserJson = localStorage.getItem('currentUser');
    const currentUser = currentUserJson ? JSON.parse(currentUserJson) : null;

    if (!authToken || !currentUser) {
        window.location.href = 'login.html';
        return;
    }

    if (currentUser.role !== 'admin') {
        showNotification('Administrator access required', 'error');
        window.location.href = 'dashboard.html';
        return;
    }

    const totalUsersEl = document.getElementById('totalUsers');
    const verifiedUsersEl = document.getElementById('verifiedUsers');
    const onlineUsersEl = document.getElementById('onlineUsers');
    const verificationRateEl = document.getElementById('verificationRate');
    const usersTableBody = document.getElementById('usersTableBody');
    const searchInput = document.getElementById('adminSearch');
    const roleFilter = document.getElementById('roleFilter');
    const searchButton = document.getElementById('searchUsersButton');
    const prevPageButton = document.getElementById('prevPageButton');
    const nextPageButton = document.getElementById('nextPageButton');

    let currentPage = 1;
    let currentSearch = '';
    let currentRole = '';

    searchButton.addEventListener('click', () => {
        currentSearch = searchInput.value.trim();
        currentRole = roleFilter.value;
        currentPage = 1;
        loadUsers();
    });

    prevPageButton.addEventListener('click', () => {
        if (currentPage > 1) {
            currentPage -= 1;
            loadUsers();
        }
    });

    nextPageButton.addEventListener('click', () => {
        currentPage += 1;
        loadUsers();
    });

    await loadStats();
    await loadUsers();

    async function loadStats() {
        try {
            const response = await api.getAdminStats();
            if (response && response.success && response.data) {
                totalUsersEl.textContent = response.data.totalUsers || 0;
                verifiedUsersEl.textContent = response.data.verifiedUsers || 0;
                onlineUsersEl.textContent = response.data.onlineUsers || 0;
                verificationRateEl.textContent = response.data.verificationRate ? `${response.data.verificationRate}%` : '0%';
            }
        } catch (error) {
            console.error('Admin stats error:', error);
            showNotification('Failed to load admin statistics', 'error');
        }
    }

    async function loadUsers() {
        usersTableBody.innerHTML = '<tr><td colspan="6">Loading users...</td></tr>';

        try {
            const filters = {};
            if (currentSearch) filters.search = currentSearch;
            if (currentRole) filters.role = currentRole;

            const response = await api.getAdminUsers(currentPage, 10, filters);
            if (!response || !response.success) {
                throw new Error(response?.message || 'Could not load users');
            }

            const users = response.data || [];
            usersTableBody.innerHTML = '';

            if (!users.length) {
                usersTableBody.innerHTML = '<tr><td colspan="6">No users found.</td></tr>';
            } else {
                users.forEach(user => {
                    const row = document.createElement('tr');
                    row.innerHTML = `
                        <td>${user.name || '—'}</td>
                        <td>${user.email || '—'}</td>
                        <td>${user.school || '—'}</td>
                        <td>${user.role || 'user'}</td>
                        <td>${new Date(user.createdAt).toLocaleDateString()}</td>
                        <td>
                            <div class="admin-action">
                                <button class="role-button" data-user-id="${user._id}" data-user-role="${user.role || 'user'}">Change Role</button>
                                <button class="delete-button" data-user-id="${user._id}">Delete</button>
                            </div>
                        </td>
                    `;
                    usersTableBody.appendChild(row);
                });

                usersTableBody.querySelectorAll('.role-button').forEach(button => {
                    button.addEventListener('click', async () => {
                        const userId = button.dataset.userId;
                        const currentRole = button.dataset.userRole || 'user';
                        const nextRole = getNextRole(currentRole);
                        try {
                            const updateResult = await api.updateUser(userId, { role: nextRole });
                            if (updateResult && updateResult.success) {
                                showNotification(`Role updated to ${nextRole}`, 'success');
                                await loadUsers();
                            } else {
                                throw new Error(updateResult?.message || 'Role update failed');
                            }
                        } catch (err) {
                            console.error('Role update error:', err);
                            showNotification('Unable to update role', 'error');
                        }
                    });
                });

                usersTableBody.querySelectorAll('.delete-button').forEach(button => {
                    button.addEventListener('click', async () => {
                        const userId = button.dataset.userId;
                        if (!confirm('Delete this user? This action cannot be undone.')) {
                            return;
                        }
                        try {
                            const deleteResult = await api.deleteUser(userId);
                            if (deleteResult && deleteResult.success) {
                                showNotification('User deleted successfully', 'success');
                                await loadUsers();
                            } else {
                                throw new Error(deleteResult?.message || 'Delete failed');
                            }
                        } catch (err) {
                            console.error('Delete user error:', err);
                            showNotification('Unable to delete user', 'error');
                        }
                    });
                });

                prevPageButton.disabled = !response.pagination?.hasPrev;
                nextPageButton.disabled = !response.pagination?.hasNext;
            }
        } catch (error) {
            console.error('Admin users error:', error);
            usersTableBody.innerHTML = '<tr><td colspan="6">Failed to load users.</td></tr>';
        }
    }

    function getNextRole(currentRole) {
        const order = ['user', 'moderator', 'admin'];
        const index = order.indexOf(currentRole.toLowerCase());
        return order[(index + 1) % order.length];
    }
});
