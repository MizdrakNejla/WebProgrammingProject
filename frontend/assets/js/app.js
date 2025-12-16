$(document).ready(function () {
    var app = $.spapp({
        defaultView: "home",
        templateDir: "views/"
    });

    app.route({
        view: "home",
        load: "home.html"
    });

    app.route({
        view: "games",
        load: "games.html",
        onCreate: function() {
            if (typeof GameService !== 'undefined' && GameService.init) {
                GameService.init();
            }
        }
    });

    app.route({
        view: "about_us",
        load: "about_us.html"
    });

    app.route({
        view: "form",
        load: "form.html",
        onCreate: function() {
            if (typeof UserService !== 'undefined') {
                UserService.init();
            }
        }
    });

    app.route({
        view: "register",
        load: "register.html",
        onCreate: function() {
            if (typeof UserService !== 'undefined') {
                UserService.init();
            }
        }
    });

    app.route({
        view: "admin",
        load: "admin.html",
        onCreate: function() {
            if (typeof UserService !== 'undefined' && UserService.isAdmin) {
                if (!UserService.isAdmin()) {
                    toastr.error("Access denied. Admin privileges required.");
                    window.location.hash = '#home';
                    return false; 
                }
            } else {
                toastr.error("Please login first.");
                window.location.hash = '#home';
                return false;
            }
            setTimeout(function() {
                if (typeof AdminService !== 'undefined' && AdminService.init) {
                    AdminService.init();
                }
            }, 100);
        },
        onDestroy: function() {
            if (typeof AdminService !== 'undefined' && AdminService.destroy) {
                AdminService.destroy();
            }
        }
    });

    app.run();
    
    setTimeout(function() {
        if (typeof UserService !== 'undefined' && UserService.updateNavMenu) {
            UserService.updateNavMenu();
        }
    }, 300);
});

