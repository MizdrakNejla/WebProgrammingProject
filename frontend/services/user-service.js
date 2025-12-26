var UserService = {
    init: function () {
        console.log("UserService.init() called");
        
        if (localStorage.getItem("user_token")) {
            this.updateNavMenu();
        }
        
        $(document).off('submit', '#login-form').on('submit', '#login-form', function(e) {
            e.preventDefault();
            console.log("Login form submitted");
            
            var form = $(this);
            var email = form.find('input[name="email"]').val();
            var password = form.find('input[name="password"]').val();
            
            console.log("Login attempt - Email:", email, "Password:", password ? "***" : "empty");
            
            if (email && password) {
                UserService.login({email: email, password: password});
            } else {
                toastr.error('Please fill in all fields');
            }
        });

        $(document).off('submit', '#registerForm').on('submit', '#registerForm', function(e) {
            e.preventDefault();
            console.log("=== REGISTER FORM SUBMITTED ===");
            
            var $form = $(this);
            var formElement = this;
            
            var username = $form.find('#username').val();
            var email = $form.find('#email').val();
            var password = $form.find('#password').val();
            var confirmPassword = $form.find('#confirmPassword').val();
            var dob = $form.find('#dob').val();
            var referral = $form.find('#game').val();
            var bio = $form.find('#bio').val();
            
            console.log("Using $form.find() - Values:", {
                username: username,
                email: email,
                password: password ? "***" : "EMPTY",
                confirmPassword: confirmPassword ? "***" : "EMPTY",
                dob: dob,
                referral: referral,
                bio: bio
            });
            
            if (!email || !password) {
                console.log("Empty values with $form.find(), trying direct selectors...");
                
                username = $('#username').val();
                email = $('#email').val();
                password = $('#password').val();
                confirmPassword = $('#confirmPassword').val();
                dob = $('#dob').val();
                referral = $('#game').val();
                bio = $('#bio').val();
                
                console.log("Using direct $() - Values:", {
                    username: username,
                    email: email,
                    password: password ? "***" : "EMPTY"
                });
            }
            
            if (!email || !password) {
                console.log("Still empty, trying pure JS...");
                
                username = document.getElementById('username')?.value;
                email = document.getElementById('email')?.value;
                password = document.getElementById('password')?.value;
                confirmPassword = document.getElementById('confirmPassword')?.value;
                dob = document.getElementById('dob')?.value;
                referral = document.getElementById('game')?.value;
                bio = document.getElementById('bio')?.value;
                
                console.log("Using document.getElementById() - Values:", {
                    username: username,
                    email: email,
                    password: password ? "***" : "EMPTY"
                });
            }
            
            if (!email || !password) {
                console.log("Still empty, trying querySelector on form element...");
                
                username = formElement.querySelector('#username')?.value;
                email = formElement.querySelector('#email')?.value;
                password = formElement.querySelector('#password')?.value;
                confirmPassword = formElement.querySelector('#confirmPassword')?.value;
                dob = formElement.querySelector('#dob')?.value;
                referral = formElement.querySelector('#game')?.value;
                bio = formElement.querySelector('#bio')?.value;
                
                console.log("Using formElement.querySelector() - Values:", {
                    username: username,
                    email: email,
                    password: password ? "***" : "EMPTY"
                });
            }
            
            let errors = [];
            
            if (!username || username.trim() === '') {
                errors.push('Username is required');
            } else if (!ValidationService.validateUsername(username)) {
                errors.push('Username must be 3-20 characters (letters, numbers, underscore)');
            }
            
            if (!email || email.trim() === '') {
                errors.push('Email is required');
            } else if (!ValidationService.validateEmail(email)) {
                errors.push('Please enter a valid email address');
            }
            
            if (!password || password.trim() === '') {
                errors.push('Password is required');
            } else if (!ValidationService.validatePassword(password)) {
                errors.push('Password must be at least 8 characters with uppercase, lowercase and number');
            }

            if (password !== confirmPassword) {
                errors.push('Passwords do not match');
            }

            if (!dob || dob.trim() === '') {
                errors.push('Date of birth is required');
            } else if (!ValidationService.validateAge(dob)) {
                errors.push('You must be at least 18 years old');
            }
            
            if (errors.length > 0) {
                console.log("Validation errors:", errors);
                errors.forEach(error => toastr.error(error));
                return;
            }
            
            console.log("All validations passed, calling UserService.register()");
            
            UserService.register({
                username: username,
                email: email,
                password: password,
                dob: dob,
                referral: referral,
                bio: bio
            });
        });
        
        $(document).off('click', '#logout-link').on('click', '#logout-link', function(e) {
            e.preventDefault();
            console.log("Logout clicked");
            UserService.logout();
        });
        
        console.log("UserService.init() completed - all event handlers attached");
    },

    login: function (data) {
        console.log("UserService.login() called with email:", data.email);
        
        var btn = $('#login-form button');
        if (btn.length) {
            var originalText = btn.text();
            btn.text('Loading...').prop('disabled', true);
        }
        
        $.ajax({
            url: Constants.PROJECT_BASE_URL + "auth/login",
            type: "POST",
            data: JSON.stringify(data),
            contentType: "application/json",
            dataType: "json",
            success: function (response) {
                console.log("Login API success:", response);
                
                if (btn.length) {
                    btn.text(originalText).prop('disabled', false);
                }
                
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
                console.log("User data saved to localStorage:", userData);
                
                toastr.success("Welcome, " + userData.username + "!");
                
                UserService.updateNavMenu();
                window.location.hash = "#home";
                
                setTimeout(function() {
                    location.reload();
                }, 500);
            },
            error: function (xhr, status, error) {
                console.error("Login API error:", {
                    status: xhr.status,
                    statusText: xhr.statusText,
                    response: xhr.responseJSON || xhr.responseText,
                    error: error
                });
                
                if (btn.length) {
                    btn.text(originalText).prop('disabled', false);
                }
                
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
        console.log("=== UserService.register() CALLED ===");
        console.log("Register data:", {
            username: data.username,
            email: data.email,
            password: data.password ? "***" : "EMPTY",
            dob: data.dob
        });
        
        var btn = $('#registerForm button[type="submit"]');
        var originalText = '';
        if (btn.length) {
            originalText = btn.text();
            btn.text('Registering...').prop('disabled', true);
            console.log("Button found, disabling it");
        } else {
            console.log("Register button NOT found!");
        }
        
        $.ajax({
            url: Constants.PROJECT_BASE_URL + "auth/register",
            type: "POST",
            data: JSON.stringify({
                username: data.username,
                email: data.email,
                password: data.password,
                dob: data.dob,
                referral: data.referral || '',
                bio: data.bio || ''
            }),
            contentType: "application/json",
            success: function(response) {
                console.log("=== REGISTER API SUCCESS ===");
                console.log("Response:", response);
                
                if (btn.length && originalText) {
                    btn.text(originalText).prop('disabled', false);
                    console.log("Button re-enabled");
                }
                
                toastr.success("Registration successful! Please login.");
                
                $('#registerForm')[0].reset();
                console.log("Form reset");
                
                window.location.hash = "#form";
                console.log("Redirected to #form");
            },
            error: function(xhr) {
                console.error("=== REGISTER API ERROR ===");
                console.error("Status:", xhr.status, xhr.statusText);
                console.error("Response:", xhr.responseJSON || xhr.responseText);
                
                if (btn.length && originalText) {
                    btn.text(originalText).prop('disabled', false);
                    console.log("Button re-enabled after error");
                }
                
                if (xhr.responseJSON && xhr.responseJSON.error) {
                    toastr.error(xhr.responseJSON.error);
                } else if (xhr.responseJSON && xhr.responseJSON.message) {
                    toastr.error(xhr.responseJSON.message);
                } else if (xhr.status === 0) {
                    toastr.error("Cannot connect to server. Check backend URL: " + Constants.PROJECT_BASE_URL);
                } else {
                    toastr.error("Registration failed. Status: " + xhr.status);
                }
            }
        });
    },

    logout: function () {
        console.log("UserService.logout() called");
        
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
            if (!token) {
                console.log("No token found, not admin");
                return false;
            }
            
            var userData = localStorage.getItem("user_data");
            if (!userData) {
                console.log("No user data found, not admin");
                return false;
            }
            
            var user = JSON.parse(userData);
            var isAdmin = user && user.role === "admin";
            console.log("isAdmin check:", isAdmin, "User role:", user?.role);
            return isAdmin;
        } catch(e) {
            console.error("Error checking admin status:", e);
            return false;
        }
    },

    updateNavMenu: function () {
        console.log("UserService.updateNavMenu() called");
        
        var nav = $(".nav-links");
        if (!nav.length) {
            console.log("Nav element (.nav-links) NOT found!");
            return;
        }
        
        var token = localStorage.getItem("user_token");
        console.log("Token in localStorage:", token ? "EXISTS" : "NOT FOUND");
        
        if (token) {
            try {
                var user = JSON.parse(localStorage.getItem("user_data"));
                var username = user ? user.username : 'User';
                
                console.log("User data:", user);
                console.log("Username for menu:", username);
                
                var menu = `
                    <a href="#home">Home</a>
                    <a href="#about_us">About Us</a>
                    <a href="#games">Games</a>
                `;
                
                if (user && user.role === "admin") {
                    console.log("User is admin, adding admin link");
                    menu += `<a href="#admin">Admin</a>`;
                }
                
                menu += `<a href="#" id="logout-link" style="cursor: pointer;">Logout (${username})</a>`;
                
                nav.html(menu);
                console.log("Nav menu updated (logged in version)");
                
            } catch(e) {
                console.error("Error updating nav menu:", e);
                this.showDefaultMenu();
            }
        } else {
            console.log("No token, showing default menu");
            this.showDefaultMenu();
        }
    },
    
    showDefaultMenu: function() {
        console.log("Showing default menu (not logged in)");
        $(".nav-links").html(`
            <a href="#home">Home</a>
            <a href="#about_us">About Us</a>
            <a href="#games">Games</a>
            <a href="#form">Login</a>
        `);
    }
};

$(document).ready(function() {
    console.log("=== DOCUMENT READY ===");
    console.log("Constants.PROJECT_BASE_URL:", Constants.PROJECT_BASE_URL);
    
    UserService.init();
    
    if (localStorage.getItem("user_token")) {
        console.log("Found token on page load, updating menu");
        UserService.updateNavMenu();
    } else {
        console.log("No token found on page load");
    }
    
    $(window).on('hashchange', function() {
        console.log("Hash changed to:", window.location.hash);
        setTimeout(function() {
            UserService.updateNavMenu();
        }, 50);
    });
    
    setTimeout(function() {
        console.log("Fallback initialization after 1 second");
        UserService.updateNavMenu();
    }, 1000);
});