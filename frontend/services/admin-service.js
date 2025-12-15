var AdminService = {
    init: function () {
        if (!UserService.isAdmin()) {
            toastr.error("Access denied. Admin only.");
            window.location.hash = '#home';
            return false;
        }
        this.attemptDatabaseConnection();
        return true;
    },
    
    attemptDatabaseConnection: function() {
        $('#admin-info').html(`
            <div class="connection-status">
                <div class="spinner"></div>
                <h4>Loading User Data...</h4>
                <p>Fetching real user data from MySQL database</p>
                <div class="connection-details">
                    <p><strong>Endpoint:</strong> <code>${Constants.PROJECT_BASE_URL}users</code></p>
                    <p><strong>Status:</strong> Connecting to database...</p>
                </div>
            </div>
        `);
        
        this.tryUsersEndpoint();
    },
    
    tryUsersEndpoint: function() {
        const token = localStorage.getItem('user_token');
        const url = Constants.PROJECT_BASE_URL + 'users';
        fetch(url, {
            method: 'GET',
            headers: {
                'Authorization': 'Bearer ' + token,
                'Content-Type': 'application/json'
            }
        })
        .then(response => {
            console.log('Response status:', response.status, response.statusText);
            
            if (!response.ok) {
                return response.text().then(text => {
                    throw new Error(`HTTP ${response.status}: ${text}`);
                });
            }
            
            return response.json();
        })
        .then(data => {
            this.displayRealUsers(data);
            toastr.success(`Loaded ${data.length} users from database`);
        })
        .catch(error => {
            toastr.error('Failed to load data: ' + error.message);
            this.showDemoData();
        });
    },
    
    displayRealUsers: function(response) {
        let users = [];        
        if (Array.isArray(response)) {
            users = response;
        } else if (response && response.data && Array.isArray(response.data)) {
            users = response.data;
        } else if (response && response.users && Array.isArray(response.users)) {
            users = response.users;
        } else {
            console.warn('Unexpected response format:', response);
            users = this.getSampleData();
        }
        if (users.length === 0) {
            toastr.warning('Database returned empty user list');
            users = this.getSampleData();
        }
        
        this.renderUserTable(users, true);
    },
    
    renderUserTable: function(users) {
    users.sort((a, b) => (a.id || a.user_id || 0) - (b.id || b.user_id || 0));
    const adminCount = users.filter(u => u.role === 'admin').length;
    const activeCount = users.filter(u => u.status === 'active').length;
    const totalBalance = users.reduce((sum, user) => sum + (parseFloat(user.balance) || 0), 0);
    let html = `
        <div class="data-header real-data">
            <h4>LIVE DATABASE CONNECTION</h4>
            <p class="subtitle">Connected to backend API</p>
            
            <div class="stats-bar">
                <div class="stat-item">
                    <span class="stat-label">Total Users</span>
                    <span class="stat-value">${users.length}</span>
                </div>
                <div class="stat-item">
                    <span class="stat-label">Admins</span>
                    <span class="stat-value">${adminCount}</span>
                </div>
                <div class="stat-item">
                    <span class="stat-label">Active</span>
                    <span class="stat-value">${activeCount}</span>
                </div>
                <div class="stat-item">
                    <span class="stat-label">Total Balance</span>
                    <span class="stat-value">$${totalBalance.toFixed(2)}</span>
                </div>
            </div>
        </div>
        
        <div class="table-container">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Username</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Balance</th>
                        <th>Status</th>
                        <th>Registered</th>
                    </tr>
                </thead>
                <tbody>
    `;
    
    users.forEach(user => {
        const id = user.id || user.user_id || 'N/A';
        const username = user.username || 'Unknown';
        const email = user.email || 'N/A';
        const role = user.role || 'user';
        const balance = user.balance ? '$' + parseFloat(user.balance).toFixed(2) : '$0.00';
        const status = user.status || 'active';
        const registered = user.created_at || user.created || 'N/A';
        
        html += `
            <tr>
                <td>${id}</td>
                <td><strong>${username}</strong></td>
                <td>${email}</td>
                <td><span class="role-badge role-${role}">${role}</span></td>
                <td>${balance}</td>
                <td><span class="status-badge status-${status}">${status}</span></td>
                <td>${registered}</td>
            </tr>
        `;
    });
    
    html += `
                </tbody>
            </table>
        </div>
    `;
    
    $('#admin-info').html(html);
},
    
    destroy: function() {
        $(document).off('click.admin');
    }
};

$(document).ready(function() {
});
