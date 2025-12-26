var UserService = {
    init: function () {
        if (localStorage.getItem("user_token")) {
            this.updateNavMenu();
        }
        
        $(document).off('submit', '#login-form').on('submit', '#login-form', function(e) {
            e.preventDefault();
            
            var email = $(this).find('input[name="email"]').val();
            var password = $(this).find('input[name="password"]').val();
            
            if (email && password) {
                UserService.login({email: email, password: password});
            } else {
                toastr.error('Please fill in all fields');
            }
        });

        $(document).off('submit', '#registerForm').on('submit', '#registerForm', function(e) {
            e.preventDefault();
            
            const username = $('#username').val();
            const email = $('#email').val();
            const password = $('#password').val();
            const confirmPassword = $('#confirmPassword').val();
            const dob = $('#dob').val();
            
            console.log("Register form submitted with:", {username, email});
            
            let errors = [];
            
            if (!ValidationService.validateUsername(username)) {
                errors.push('Username must be 3-20 characters (letters, numbers, underscore)');
            }
            
            if (!ValidationService.validateEmail(email)) {
                errors.push('Please enter a valid email address');
            }
            
            if (!ValidationService.validatePassword(password)) {
                errors.push('Password must be at least 8 characters with uppercase, lowercase and number');
            }

            if (password !== confirmPassword) {
                 errors.push('Passwords do not match');
            }

            if (!ValidationService.validateAge(dob)) {
                errors.push('You must be at least 18 years old');
            }
            
            if (errors.length > 0) {
                errors.forEach(error => toastr.error(error));
                return;
            }
            
            UserService.register({
                username: username,
                email: email,
                password: password,
                dob: dob,
                referral: $('#game').val(),
                bio: $('#bio').val()
            });
        });
        
        $(document).off('click', '#logout-link').on('click', '#logout-link', function(e) {
            e.preventDefault();
            UserService.logout();
        });
    },

    login: function (data) {
        var btn = $('#login-form button');
        if (btn.length) {
            btn.text('Loading...').prop('disabled', true);
        }
        
        console.log("Logging in with:", data.email);
        
        $.ajax({
            url: Constants.PROJECT_BASE_URL + "auth/login",
            type: "POST",
            data: JSON.stringify(data),
            contentType: "application/json",
            dataType: "json",
            success: function (response) {
                if (btn.length) {
                    btn.text('Login').prop('disabled', false);
                }
                
                console.log("Login response:", response);
                
                let token = null;
                let userData = null;
                
                if (response.data && response.data.token) {
                    token = response.data.token;
                    
                    userData = {
                        id: response.data.id || response.data.user_id,
                        email: response.data.email,
                        username: response.data.username || response.data.email,
                        role: response.data.role || 'user'
                    };
                }
                else if (response.token) {
                    token = response.token;
                }
                else {
                    toastr.error("Login failed - no token received");
                    return;
                }
                
                localStorage.setItem("user_token", token);
                
                if (!userData && response.data) {
                    userData = {
                        id: response.data.id || response.data.user_id,
                        email: response.data.email,
                        username: response.data.username || response.data.email,
                        role: response.data.role || 'user'
                    };
                }
                
                if (!userData && token) {
                    try {
                        const parts = token.split('.');
                        if (parts.length === 3) {
                            const payload = JSON.parse(atob(parts[1]));                            
                            if (payload.user) {
                                userData = {
                                    id: payload.user.user_id || payload.user.id,
                                    email: payload.user.email,
                                    username: payload.user.username || payload.user.email,
                                    role: payload.user.role || 'user'
                                };
                            }
                        }
                    } catch(e) {
                        console.warn("Could not decode token:", e);
                    }
                }
                
                if (!userData) {
                    userData = {
                        id: 1,
                        email: data.email,
                        username: data.email.split('@')[0],
                        role: data.email.includes('admin') ? 'admin' : 'user'
                    };
                }
                
                localStorage.setItem("user_data", JSON.stringify(userData));
                console.log("Saved user data:", userData);
                
                toastr.success("Welcome, " + userData.username + "!");
                
                UserService.updateNavMenu();
                window.location.hash = "#home";
                
                setTimeout(function() {
                    location.reload();
                }, 500);
            },
            error: function (xhr, status, error) {
                if (btn.length) {
                    btn.text('Login').prop('disabled', false);
                }
                
                console.error("Login error:", xhr.responseJSON || xhr.responseText);
                
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    toastr.error(xhr.responseJSON.message);
                } else if (xhr.status === 0) {
                    toastr.error("Cannot connect to server. Check if backend is running.");
                } else if (xhr.responseJSON && xhr.responseJSON.error) {
                    toastr.error(xhr.responseJSON.error);
                } else {
                    toastr.error("Login failed: " + xhr.statusText);
                }
            }
        });
    },

    register: function(data) {        
        console.log("Registering user:", data.username, data.email);
        
        var btn = $('#registerForm button[type="submit"]');
        if (btn.length) {
            var originalText = btn.text();
            btn.text('Registering...').prop('disabled', true);
        }
        
        $.ajax({
            url: Constants.PROJECT_BASE_URL + "auth/register",
            type: "POST",
            data: JSON.stringify({
                username: data.username,
                email: data.email,
                password: data.password,
                dob: data.dob,
                referral: data.referral,
                bio: data.bio
            }),
            contentType: "application/json",
            success: function(response) {
                console.log("Register success:", response);
                
                if (btn.length) {
                    btn.text(originalText).prop('disabled', false);
                }
                
                toastr.success("Registration successful! Please login.");
                window.location.hash = "#form";
                
                $('#registerForm')[0].reset();
            },
            error: function(xhr) {
                console.error("Register error:", xhr.responseJSON || xhr.responseText);
                
                if (btn.length) {
                    btn.text(originalText).prop('disabled', false);
                }
                
                if (xhr.responseJSON && xhr.responseJSON.error) {
                    toastr.error(xhr.responseJSON.error);
                } else if (xhr.responseJSON && xhr.responseJSON.message) {
                    toastr.error(xhr.responseJSON.message);
                } else if (xhr.status === 0) {
                    toastr.error("Cannot connect to server. Check backend URL.");
                } else {
                    toastr.error("Registration failed. Status: " + xhr.status);
                }
            }
        });
    },

    logout: function () {
        localStorage.removeItem("user_token");
        localStorage.removeItem("user_data");
        
        toastr.info("Logged out successfully");
        
        setTimeout(function() {
            UserService.updateNavMenu();
            window.location.hash = "#home";
            setTimeout(function() {
                location.reload();
            }, 100);
        }, 200);
    },

    isAdmin: function() {
        try {
            var token = localStorage.getItem("user_token");
            if (!token) return false;
            
            var userData = localStorage.getItem("user_data");
            if (!userData) return false;
            
            var user = JSON.parse(userData);
            return user && user.role === "admin";
        } catch(e) {
            console.error("Error checking admin status:", e);
            return false;
        }
    },

    updateNavMenu: function () {
        var nav = $(".nav-links");
        if (!nav.length) {
            console.log("Nav element not found");
            return;
        }
        
        var token = localStorage.getItem("user_token");
        
        if (token) {
            try {
                var user = JSON.parse(localStorage.getItem("user_data"));
                var username = user ? user.username : 'User';
                
                var menu = `
                    <a href="#home">Home</a>
                    <a href="#about_us">About Us</a>
                    <a href="#games">Games</a>
                `;
                
                if (user && user.role === "admin") {
                    menu += `<a href="#admin">Admin</a>`;
                }
                
                menu += `<a href="#" id="logout-link" style="cursor: pointer;">Logout (${username})</a>`;
                
                nav.html(menu);
                
                $('#logout-link').off('click').on('click', function(e) {
                    e.preventDefault();
                    UserService.logout();
                });
            } catch(e) {
                console.error("Error updating nav menu:", e);
                this.showDefaultMenu();
            }
        } else {
            this.showDefaultMenu();
        }
    },
    
    showDefaultMenu: function() {
        $(".nav-links").html(`
            <a href="#home">Home</a>
            <a href="#about_us">About Us</a>
            <a href="#games">Games</a>
            <a href="#form">Login</a>
        `);
    }
};

$(document).ready(function() {
    UserService.init();
    
    if (localStorage.getItem("user_token")) {
        UserService.updateNavMenu();
    }
    
    $(window).on('hashchange', function() {
        console.log("Hash changed to:", window.location.hash);
        
        setTimeout(function() {
            UserService.updateNavMenu();
        }, 50);
    });
    
    setTimeout(function() {
        UserService.updateNavMenu();
    }, 1000);
});