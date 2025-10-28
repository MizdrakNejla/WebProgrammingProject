$(document).ready(function () {
    var app = $.spapp({
        defaultView: "home", // which view loads first
        templateDir: "views/" // where view files are stored
    });

    // define routes for each view
    app.route({
        view: "home",
        load: "home.html"
    });

    app.route({
        view: "games",
        load: "games.html"
    });

    app.route({
        view: "about_us",
        load: "about_us.html"
    });

    app.route({
        view: "form",
        load: "form.html"
    });

    app.route({
        view: "register",
        load: "register.html"
    });

    app.run();
});