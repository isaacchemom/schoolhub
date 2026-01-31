'''/**
 * SchoolHub Service Worker
 * Handles offline functionality, caching, and background sync
 */

const CACHE_VERSION = 'v1.0.0';
const CACHE_NAME = `schoolhub-${CACHE_VERSION}`;
const RUNTIME_CACHE = `schoolhub-runtime-${CACHE_VERSION}`;
const IMAGE_CACHE = `schoolhub-images-${CACHE_VERSION}`;
const API_CACHE = `schoolhub-api-${CACHE_VERSION}`;

// Files to cache on install
const STATIC_ASSETS = [
  '/',
  '/index.html',
  '/css/app.css',
  '/js/app.js',
  '/manifest.json',
  '/offline.html',
  '/images/logo.png',
  '/images/icon-192x192.png',
  '/images/icon-512x512.png'
];

// Install event - cache static assets
self.addEventListener('install', (event) => {
  console.log('Service Worker installing...');
  
  event.waitUntil(
    caches.open(CACHE_NAME)
      .then((cache) => {
        console.log('Caching static assets');
        return cache.addAll(STATIC_ASSETS);
      })
      .then(() => self.skipWaiting())
  );
});

// Activate event - clean up old caches
self.addEventListener('activate', (event) => {
  console.log('Service Worker activating...');
  
  event.waitUntil(
    caches.keys().then((cacheNames) => {
      return Promise.all(
        cacheNames.map((cacheName) => {
          if (cacheName !== CACHE_NAME && 
              cacheName !== RUNTIME_CACHE && 
              cacheName !== IMAGE_CACHE &&
              cacheName !== API_CACHE) {
            console.log('Deleting old cache:', cacheName);
            return caches.delete(cacheName);
          }
        })
      );
    }).then(() => self.clients.claim())
  );
});

// Fetch event - implement caching strategies
self.addEventListener('fetch', (event) => {
  const { request } = event;
  const url = new URL(request.url);

  // Skip non-GET requests
  if (request.method !== 'GET') {
    return;
  }

  // API requests - Network first, fallback to cache
  if (url.pathname.startsWith('/api/')) {
    event.respondWith(networkFirstStrategy(request, API_CACHE));
    return;
  }

  // Image requests - Cache first, fallback to network
  if (request.destination === 'image') {
    event.respondWith(cacheFirstStrategy(request, IMAGE_CACHE));
    return;
  }

  // HTML requests - Network first, fallback to cache
  if (request.destination === 'document') {
    event.respondWith(networkFirstStrategy(request, RUNTIME_CACHE));
    return;
  }

  // CSS, JS, and other assets - Cache first, fallback to network
  event.respondWith(cacheFirstStrategy(request, RUNTIME_CACHE));
});

/**
 * Cache first strategy
 * Try cache first, fall back to network
 */
function cacheFirstStrategy(request, cacheName) {
  return caches.match(request)
    .then((response) => {
      if (response) {
        return response;
      }

      return fetch(request)
        .then((response) => {
          // Don't cache non-successful responses
          if (!response || response.status !== 200 || response.type === 'error') {
            return response;
          }

          // Clone the response
          const responseToCache = response.clone();

          caches.open(cacheName)
            .then((cache) => {
              cache.put(request, responseToCache);
            });

          return response;
        })
        .catch(() => {
          // Return offline page for document requests
          if (request.destination === 'document') {
            return caches.match('/offline.html');
          }

          // Return a placeholder response for other requests
          return new Response('Offline - Resource not available', {
            status: 503,
            statusText: 'Service Unavailable',
            headers: new Headers({
              'Content-Type': 'text/plain'
            })
          });
        });
    });
}

/**
 * Network first strategy
 * Try network first, fall back to cache
 */
function networkFirstStrategy(request, cacheName) {
  return fetch(request)
    .then((response) => {
      // Don't cache non-successful responses
      if (!response || response.status !== 200) {
        return response;
      }

      // Clone the response
      const responseToCache = response.clone();

      caches.open(cacheName)
        .then((cache) => {
          cache.put(request, responseToCache);
        });

      return response;
    })
    .catch(() => {
      // Try to return cached response
      return caches.match(request)
        .then((response) => {
          if (response) {
            return response;
          }

          // Return offline page for document requests
          if (request.destination === 'document') {
            return caches.match('/offline.html');
          }

          // Return a placeholder response
          return new Response('Offline - Resource not available', {
            status: 503,
            statusText: 'Service Unavailable',
            headers: new Headers({
              'Content-Type': 'text/plain'
            })
          });
        });
    });
}

// Background Sync - Sync pending payments when back online
self.addEventListener('sync', (event) => {
  if (event.tag === 'sync-payments') {
    event.waitUntil(syncPendingPayments());
  }

  if (event.tag === 'sync-marks') {
    event.waitUntil(syncPendingMarks());
  }
});

/**
 * Sync pending payments
 */
async function syncPendingPayments() {
  try {
    const db = await openDatabase();
    const pendingPayments = await getAllFromStore(db, 'pending-payments');

    for (const payment of pendingPayments) {
      try {
        const response = await fetch('/api/payments', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'Authorization': `Bearer ${await getStoredToken()}`
          },
          body: JSON.stringify(payment)
        });

        if (response.ok) {
          await deleteFromStore(db, 'pending-payments', payment.id);
          
          // Notify user
          await notifyUser('Payment Synced', {
            body: `Payment of ${payment.amount} has been synced successfully`,
            icon: '/images/icon-192x192.png'
          });
        }
      } catch (error) {
        console.error('Error syncing payment:', error);
      }
    }
  } catch (error) {
    console.error('Error in syncPendingPayments:', error);
  }
}

/**
 * Sync pending marks
 */
async function syncPendingMarks() {
  try {
    const db = await openDatabase();
    const pendingMarks = await getAllFromStore(db, 'pending-marks');

    for (const mark of pendingMarks) {
      try {
        const response = await fetch('/api/marks', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'Authorization': `Bearer ${await getStoredToken()}`
          },
          body: JSON.stringify(mark)
        });

        if (response.ok) {
          await deleteFromStore(db, 'pending-marks', mark.id);
          
          // Notify user
          await notifyUser('Marks Synced', {
            body: 'Marks have been synced successfully',
            icon: '/images/icon-192x192.png'
          });
        }
      } catch (error) {
        console.error('Error syncing marks:', error);
      }
    }
  } catch (error) {
    console.error('Error in syncPendingMarks:', error);
  }
}

// Push notifications
self.addEventListener('push', (event) => {
  const data = event.data ? event.data.json() : {};

  const options = {
    body: data.body || 'New notification',
    icon: '/images/icon-192x192.png',
    badge: '/images/badge-72x72.png',
    tag: data.tag || 'schoolhub-notification',
    requireInteraction: data.requireInteraction || false,
    data: data.data || {}
  };

  event.waitUntil(
    self.registration.showNotification(data.title || 'SchoolHub', options)
  );
});

// Handle notification clicks
self.addEventListener('notificationclick', (event) => {
  event.notification.close();

  const urlToOpen = event.notification.data.url || '/';

  event.waitUntil(
    clients.matchAll({
      type: 'window',
      includeUncontrolled: true
    }).then((clientList) => {
      // Check if the app is already open
      for (let i = 0; i < clientList.length; i++) {
        const client = clientList[i];
        if (client.url === urlToOpen && 'focus' in client) {
          return client.focus();
        }
      }

      // Open new window if not already open
      if (clients.openWindow) {
        return clients.openWindow(urlToOpen);
      }
    })
  );
});

// IndexedDB helpers
function openDatabase() {
  return new Promise((resolve, reject) => {
    const request = indexedDB.open('SchoolHub', 1);

    request.onerror = () => reject(request.error);
    request.onsuccess = () => resolve(request.result);

    request.onupgradeneeded = (event) => {
      const db = event.target.result;

      if (!db.objectStoreNames.contains('pending-payments')) {
        db.createObjectStore('pending-payments', { keyPath: 'id' });
      }

      if (!db.objectStoreNames.contains('pending-marks')) {
        db.createObjectStore('pending-marks', { keyPath: 'id' });
      }

      if (!db.objectStoreNames.contains('sync-data')) {
        db.createObjectStore('sync-data', { keyPath: 'key' });
      }
    };
  });
}

function getAllFromStore(db, storeName) {
  return new Promise((resolve, reject) => {
    const transaction = db.transaction(storeName, 'readonly');
    const store = transaction.objectStore(storeName);
    const request = store.getAll();

    request.onerror = () => reject(request.error);
    request.onsuccess = () => resolve(request.result);
  });
}

function deleteFromStore(db, storeName, key) {
  return new Promise((resolve, reject) => {
    const transaction = db.transaction(storeName, 'readwrite');
    const store = transaction.objectStore(storeName);
    const request = store.delete(key);

    request.onerror = () => reject(request.error);
    request.onsuccess = () => resolve();
  });
}

async function getStoredToken() {
  const db = await openDatabase();
  return new Promise((resolve) => {
    const transaction = db.transaction('sync-data', 'readonly');
    const store = transaction.objectStore('sync-data');
    const request = store.get('auth-token');

    request.onsuccess = () => {
      resolve(request.result ? request.result.value : null);
    };
  });
}

function notifyUser(title, options) {
  return self.registration.showNotification(title, options);
}

// Message handling from clients
self.addEventListener('message', (event) => {
  if (event.data && event.data.type === 'SKIP_WAITING') {
    self.skipWaiting();
  }

  if (event.data && event.data.type === 'STORE_TOKEN') {
    storeToken(event.data.token);
  }

  if (event.data && event.data.type === 'SYNC_PENDING') {
    self.registration.sync.register('sync-payments');
    self.registration.sync.register('sync-marks');
  }
});

async function storeToken(token) {
  try {
    const db = await openDatabase();
    const transaction = db.transaction('sync-data', 'readwrite');
    const store = transaction.objectStore('sync-data');
    
    store.put({
      key: 'auth-token',
      value: token
    });
  } catch (error) {
    console.error('Error storing token:', error);
  }
}

console.log('Service Worker loaded');'''
