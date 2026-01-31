'''<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="description" content="SchoolHub - Complete School Management System with Fees and Exams">
    <meta name="theme-color" content="#2196F3">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="SchoolHub">
    <meta name="application-name" content="SchoolHub">
    
    <!-- PWA Icons -->
    <link rel="icon" type="image/png" sizes="192x192" href="/images/icon-192x192.png">
    <link rel="icon" type="image/png" sizes="512x512" href="/images/icon-512x512.png">
    <link rel="apple-touch-icon" href="/images/icon-192x192.png">
    <link rel="manifest" href="/manifest.json">
    
    <!-- iOS Specific -->
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="SchoolHub">
    <link rel="apple-touch-startup-image" href="/images/splash-screen.png">
    
    <!-- Android Specific -->
    <meta name="theme-color" content="#2196F3">
    <meta name="mobile-web-app-capable" content="yes">
    
    <!-- Security -->
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <meta name="referrer" content="strict-origin-when-cross-origin">
    <meta http-equiv="Content-Security-Policy" content="default-src 'self'; script-src 'self' 'unsafe-inline' 'unsafe-eval'; style-src 'self' 'unsafe-inline'; img-src 'self' data: https:; font-src 'self' data:; connect-src 'self' https:;">
    
    <!-- Preload critical resources -->
    <link rel="preload" href="/css/app.css" as="style">
    <link rel="preload" href="/js/app.js" as="script">
    <link rel="preload" href="/fonts/inter.woff2" as="font" type="font/woff2" crossorigin>
    
    <!-- DNS Prefetch -->
    <link rel="dns-prefetch" href="https://cdn.jsdelivr.net">
    <link rel="dns-prefetch" href="https://fonts.googleapis.com">
    
    <!-- Styles -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="/css/app.css">
    
    <!-- Inertia -->
    @routes
    @vite(['resources/js/app.js', "resources/js/Pages/{$page['component']}.vue"])
</head>
<body>
    <div id="app" data-page="{{ json_encode($page) }}"></div>

    <!-- Offline Page -->
    <div id="offline-page" style="display: none; padding: 20px; text-align: center;">
        <h1>You are Offline</h1>
        <p>SchoolHub is available offline. Some features may be limited.</p>
        <p>Your changes will be synced when you're back online.</p>
    </div>

    <!-- Scripts -->
    <script>
        // Check if offline
        if (!navigator.onLine) {
            document.getElementById('app').style.display = 'none';
            document.getElementById('offline-page').style.display = 'block';
        }

        // Handle online/offline
        window.addEventListener('online', () => {
            document.getElementById('app').style.display = 'block';
            document.getElementById('offline-page').style.display = 'none';
        });

        window.addEventListener('offline', () => {
            document.getElementById('app').style.display = 'none';
            document.getElementById('offline-page').style.display = 'block';
        });
    </script>

    <!-- PWA Initialization -->
    <script src="/js/pwa-init.js"></script>

    <!-- Service Worker Registration -->
    <script>
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', () => {
                navigator.serviceWorker.register('/service-worker.js', {
                    scope: '/',
                    updateViaCache: 'none'
                }).then((registration) => {
                    console.log('Service Worker registered:', registration);
                }).catch((error) => {
                    console.error('Service Worker registration failed:', error);
                });
            });
        }
    </script>

    <!-- Analytics (optional) -->
    <script>
        // Add your analytics code here
        // Example: Google Analytics, Mixpanel, etc.
    </script>
</body>
</html>'''
