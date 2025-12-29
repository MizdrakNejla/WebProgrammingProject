let Constants = {
    getBaseUrl: function() {
        const currentHost = window.location.hostname;
        const currentProtocol = window.location.protocol;
        
        if (currentHost.includes('ondigitalocean.app') || 
            currentHost.includes('casino-frontend')) {
            return "https://casino-backend-45xj6.ondigitalocean.app/";
        }
        else if (currentHost === 'localhost' || 
                 currentHost === '127.0.0.1' ||
                 currentHost === '') {
            return "http://localhost/web/backend/";
        }
        else {
            return currentProtocol + "//" + currentHost + "/backend/";
        }
    },
    
    USER_ROLE: "user",
    ADMIN_ROLE: "admin"
};
Constants.PROJECT_BASE_URL = Constants.getBaseUrl();
