'''/**
 * SchoolHub PWA Initialization
 * Registers service worker, handles installation prompts, and manages offline state
 */

class SchoolHubPWA {
  constructor() {
    this.deferredPrompt = null;
    this.isOnline = navigator.onLine;
    this.serviceWorkerRegistration = null;
    this.db = null;
    this.init();
  }

  /**
   * Initialize PWA
   */
  async init() {
    console.log('Initializing SchoolHub PWA...');

    // Register service worker
    await this.registerServiceWorker();

    // Initialize IndexedDB
    await this.initializeDatabase();

    // Setup event listeners
    this.setupEventListeners();

    // Check if app is installable
    this.checkInstallability();

    // Setup offline detection
    this.setupOfflineDetection();

    // Request notification permission
    this.requestNotificationPermission();

    console.log('SchoolHub PWA initialized');
  }

  /**
   * Register Service Worker
   */
  async registerServiceWorker() {
    if (!('serviceWorker' in navigator)) {
      console.warn('Service Workers not supported');
      return;
    }

    try {
      const registration = await navigator.serviceWorker.register('/service-worker.js', {
        scope: '/',
        updateViaCache: 'none'
      });

      this.serviceWorkerRegistration = registration;
      console.log('Service Worker registered:', registration);

      // Check for updates periodically
      setInterval(() => {
        registration.update();
      }, 60000); // Check every minute

      // Handle updates
      registration.addEventListener('updatefound', () => {
        const newWorker = registration.installing;

        newWorker.addEventListener('statechange', () => {
          if (newWorker.state === 'installed' && navigator.serviceWorker.controller) {
            // New service worker available
            this.showUpdatePrompt();
          }
        });
      });

      // Store auth token in service worker
      const token = this.getAuthToken();
      if (token) {
        this.postMessageToServiceWorker({
          type: 'STORE_TOKEN',
          token: token
        });
      }
    } catch (error) {
      console.error('Service Worker registration failed:', error);
    }
  }

  /**
   * Initialize IndexedDB
   */
  async initializeDatabase() {
    return new Promise((resolve, reject) => {
      const request = indexedDB.open('SchoolHub', 1);

      request.onerror = () => {
        console.error('IndexedDB error:', request.error);
        reject(request.error);
      };

      request.onsuccess = () => {
        this.db = request.result;
        console.log('IndexedDB initialized');
        resolve();
      };

      request.onupgradeneeded = (event) => {
        const db = event.target.result;

        // Create object stores
        const stores = [
          'pending-payments',
          'pending-marks',
          'sync-data',
          'student-cache',
          'invoice-cache',
          'exam-cache'
        ];

        stores.forEach(storeName => {
          if (!db.objectStoreNames.contains(storeName)) {
            db.createObjectStore(storeName, { keyPath: 'id' });
          }
        });
      };
    });
  }

  /**
   * Setup event listeners
   */
  setupEventListeners() {
    // Handle beforeinstallprompt
    window.addEventListener('beforeinstallprompt', (e) => {
      e.preventDefault();
      this.deferredPrompt = e;
      this.showInstallPrompt();
    });

    // Handle app installed
    window.addEventListener('appinstalled', () => {
      console.log('SchoolHub app installed');
      this.deferredPrompt = null;
      this.hideInstallPrompt();
      this.showInstalledNotification();
    });

    // Handle display mode change
    window.addEventListener('orientationchange', () => {
      this.handleOrientationChange();
    });

    // Handle visibility change
    document.addEventListener('visibilitychange', () => {
      if (document.hidden) {
        this.handleAppBackground();
      } else {
        this.handleAppForeground();
      }
    });
  }

  /**
   * Check if app is installable
   */
  checkInstallability() {
    // Check if running in standalone mode
    const isStandalone = window.navigator.standalone === true ||
                        window.matchMedia('(display-mode: standalone)').matches ||
                        window.matchMedia('(display-mode: fullscreen)').matches;

    if (isStandalone) {
      document.body.classList.add('pwa-installed');
      console.log('App is running in standalone mode');
    }
  }

  /**
   * Setup offline detection
   */
  setupOfflineDetection() {
    window.addEventListener('online', () => {
      this.isOnline = true;
      document.body.classList.remove('offline');
      this.handleOnline();
      console.log('App is online');
    });

    window.addEventListener('offline', () => {
      this.isOnline = false;
      document.body.classList.add('offline');
      this.handleOffline();
      console.log('App is offline');
    });
  }

  /**
   * Request notification permission
   */
  async requestNotificationPermission() {
    if (!('Notification' in window)) {
      console.warn('Notifications not supported');
      return;
    }

    if (Notification.permission === 'granted') {
      return;
    }

    if (Notification.permission !== 'denied') {
      try {
        const permission = await Notification.requestPermission();
        if (permission === 'granted') {
          console.log('Notification permission granted');
          this.subscribeToPushNotifications();
        }
      } catch (error) {
        console.error('Error requesting notification permission:', error);
      }
    }
  }

  /**
   * Subscribe to push notifications
   */
  async subscribeToPushNotifications() {
    if (!this.serviceWorkerRegistration) {
      return;
    }

    try {
      const subscription = await this.serviceWorkerRegistration.pushManager.getSubscription();

      if (subscription) {
        console.log('Already subscribed to push notifications');
        return;
      }

      // Get VAPID public key from server
      const response = await fetch('/api/push/vapid-key');
      const { vapidPublicKey } = await response.json();

      const newSubscription = await this.serviceWorkerRegistration.pushManager.subscribe({
        userVisibleOnly: true,
        applicationServerKey: this.urlBase64ToUint8Array(vapidPublicKey)
      });

      // Send subscription to server
      await fetch('/api/push/subscribe', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Authorization': `Bearer ${this.getAuthToken()}`
        },
        body: JSON.stringify(newSubscription)
      });

      console.log('Subscribed to push notifications');
    } catch (error) {
      console.error('Error subscribing to push notifications:', error);
    }
  }

  /**
   * Show install prompt
   */
  showInstallPrompt() {
    const installButton = document.getElementById('install-app-btn');

    if (installButton) {
      installButton.style.display = 'block';
      installButton.addEventListener('click', () => {
        this.installApp();
      });
    }

    // Show banner
    this.showInstallBanner();
  }

  /**
   * Hide install prompt
   */
  hideInstallPrompt() {
    const installButton = document.getElementById('install-app-btn');
    if (installButton) {
      installButton.style.display = 'none';
    }

    const installBanner = document.getElementById('install-banner');
    if (installBanner) {
      installBanner.style.display = 'none';
    }
  }

  /**
   * Install app
   */
  async installApp() {
    if (!this.deferredPrompt) {
      return;
    }

    this.deferredPrompt.prompt();
    const { outcome } = await this.deferredPrompt.userChoice;

    if (outcome === 'accepted') {
      console.log('User accepted install prompt');
    } else {
      console.log('User dismissed install prompt');
    }

    this.deferredPrompt = null;
  }

  /**
   * Show install banner
   */
  showInstallBanner() {
    const banner = document.createElement('div');
    banner.id = 'install-banner';
    banner.className = 'install-banner';
    banner.innerHTML = `
      <div class="install-banner-content">
        <div class="install-banner-text">
          <h3>Install SchoolHub</h3>
          <p>Add SchoolHub to your home screen for quick access</p>
        </div>
        <button id="install-app-btn" class="install-banner-btn">Install</button>
        <button class="install-banner-close" onclick="this.parentElement.parentElement.style.display='none'">×</button>
      </div>
    `;

    document.body.appendChild(banner);
  }

  /**
   * Show installed notification
   */
  showInstalledNotification() {
    if ('Notification' in window && Notification.permission === 'granted') {
      new Notification('SchoolHub Installed', {
        body: 'App installed successfully. You can now use it offline!',
        icon: '/images/icon-192x192.png',
        badge: '/images/badge-72x72.png'
      });
    }
  }

  /**
   * Show update prompt
   */
  showUpdatePrompt() {
    const updateBanner = document.createElement('div');
    updateBanner.className = 'update-banner';
    updateBanner.innerHTML = `
      <div class="update-banner-content">
        <p>A new version of SchoolHub is available</p>
        <button class="update-btn" onclick="location.reload()">Update Now</button>
        <button class="update-btn-dismiss" onclick="this.parentElement.parentElement.style.display='none'">Later</button>
      </div>
    `;

    document.body.appendChild(updateBanner);
  }

  /**
   * Handle app going online
   */
  async handleOnline() {
    console.log('App is back online');

    // Sync pending data
    this.syncPendingData();

    // Show notification
    if ('Notification' in window && Notification.permission === 'granted') {
      new Notification('Back Online', {
        body: 'Syncing your data...',
        icon: '/images/icon-192x192.png'
      });
    }
  }

  /**
   * Handle app going offline
   */
  handleOffline() {
    console.log('App is offline');

    // Show notification
    if ('Notification' in window && Notification.permission === 'granted') {
      new Notification('Offline Mode', {
        body: 'You are offline. Changes will be synced when you are back online.',
        icon: '/images/icon-192x192.png'
      });
    }
  }

  /**
   * Sync pending data
   */
  async syncPendingData() {
    if (!this.serviceWorkerRegistration) {
      return;
    }

    try {
      await this.serviceWorkerRegistration.sync.register('sync-payments');
      await this.serviceWorkerRegistration.sync.register('sync-marks');
      console.log('Sync registered');
    } catch (error) {
      console.error('Error registering sync:', error);
    }
  }

  /**
   * Handle orientation change
   */
  handleOrientationChange() {
    const orientation = window.innerHeight > window.innerWidth ? 'portrait' : 'landscape';
    document.body.setAttribute('data-orientation', orientation);
    console.log('Orientation changed to:', orientation);
  }

  /**
   * Handle app going to background
   */
  handleAppBackground() {
    console.log('App moved to background');
    // Save state, pause animations, etc.
  }

  /**
   * Handle app coming to foreground
   */
  handleAppForeground() {
    console.log('App moved to foreground');
    // Restore state, resume animations, etc.
  }

  /**
   * Post message to service worker
   */
  postMessageToServiceWorker(message) {
    if (navigator.serviceWorker.controller) {
      navigator.serviceWorker.controller.postMessage(message);
    }
  }

  /**
   * Get auth token from localStorage
   */
  getAuthToken() {
    return localStorage.getItem('auth_token');
  }

  /**
   * Store data in IndexedDB
   */
  async storeData(storeName, data) {
    return new Promise((resolve, reject) => {
      const transaction = this.db.transaction(storeName, 'readwrite');
      const store = transaction.objectStore(storeName);
      const request = store.put(data);

      request.onerror = () => reject(request.error);
      request.onsuccess = () => resolve(request.result);
    });
  }

  /**
   * Get data from IndexedDB
   */
  async getData(storeName, key) {
    return new Promise((resolve, reject) => {
      const transaction = this.db.transaction(storeName, 'readonly');
      const store = transaction.objectStore(storeName);
      const request = store.get(key);

      request.onerror = () => reject(request.error);
      request.onsuccess = () => resolve(request.result);
    });
  }

  /**
   * Convert VAPID key
   */
  urlBase64ToUint8Array(base64String) {
    const padding = '='.repeat((4 - base64String.length % 4) % 4);
    const base64 = (base64String + padding)
      .replace(/\\-/g, '+')
      .replace(/_/g, '/');

    const rawData = window.atob(base64);
    const outputArray = new Uint8Array(rawData.length);

    for (let i = 0; i < rawData.length; ++i) {
      outputArray[i] = rawData.charCodeAt(i);
    }

    return outputArray;
  }
}

// Initialize PWA when DOM is ready
if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', () => {
    window.schoolhubPWA = new SchoolHubPWA();
  });
} else {
  window.schoolhubPWA = new SchoolHubPWA();
}

// Export for use in other modules
if (typeof module !== 'undefined' && module.exports) {
  module.exports = SchoolHubPWA;
}'''
