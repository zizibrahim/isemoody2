jQuery(document).ready(function ($) {
    function loadClarity() {

        (function(c,l,a,r,i,t,y){
            c[a]=c[a]||function(){(c[a].q=c[a].q||[]).push(arguments)};
            t=l.createElement(r);t.defer=1;t.src="https://www.clarity.ms/tag/"+i;
            y=l.getElementsByTagName(r)[0];y.parentNode.insertBefore(t,y);
        })(window, document, "clarity", "script", "of9e5n0eo6");

        // Mark Clarity as loaded for this session
        sessionStorage.setItem('clarityLoaded', 'true');

        // Identify the user
        if (typeof clarity === "function") {
            // Set the identifier as the site URL
            var identifier = window.location.origin; // or use window.location.href for full URL

            // Use the identifier to identify the user
            clarity("identify", identifier);

            // Set additional user attributes if available
            if (ETCPFclarity && ETCPFclarity.userInfo) {
                clarity("set", {
                    "user_name": ETCPFclarity.userInfo.name,
                    "user_email": ETCPFclarity.userInfo.email
                });
            }
        }
    }

    // Load Clarity when the document is ready
    loadClarity();
});