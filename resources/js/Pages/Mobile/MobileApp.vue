'''<template>
  <div class="mobile-app" :class="{ 'offline-mode': !isOnline }">
    <!-- Status Bar -->
    <div v-if="!isOnline" class="status-bar offline">
      <i class="fas fa-wifi-slash"></i>
      <span>Offline Mode - Changes will sync when online</span>
    </div>

    <!-- Header -->
    <header class="mobile-header">
      <div class="header-content">
        <h1 class="app-title">SchoolHub</h1>
        <div class="header-actions">
          <button @click="toggleMenu" class="menu-toggle">
            <i class="fas fa-bars"></i>
          </button>
        </div>
      </div>
    </header>

    <!-- Navigation -->
    <nav class="mobile-nav" :class="{ open: menuOpen }">
      <div class="nav-header">
        <h2>Menu</h2>
        <button @click="toggleMenu" class="close-btn">
          <i class="fas fa-times"></i>
        </button>
      </div>

      <ul class="nav-list">
        <li>
          <router-link to="/dashboard" @click="toggleMenu">
            <i class="fas fa-home"></i>
            <span>Dashboard</span>
          </router-link>
        </li>
        <li>
          <router-link to="/fees" @click="toggleMenu">
            <i class="fas fa-receipt"></i>
            <span>Fees</span>
          </router-link>
        </li>
        <li>
          <router-link to="/payments" @click="toggleMenu">
            <i class="fas fa-credit-card"></i>
            <span>Payments</span>
          </router-link>
        </li>
        <li>
          <router-link to="/marks" @click="toggleMenu">
            <i class="fas fa-chart-bar"></i>
            <span>Marks</span>
          </router-link>
        </li>
        <li>
          <router-link to="/report-cards" @click="toggleMenu">
            <i class="fas fa-file-alt"></i>
            <span>Report Cards</span>
          </router-link>
        </li>
        <li>
          <router-link to="/profile" @click="toggleMenu">
            <i class="fas fa-user"></i>
            <span>Profile</span>
          </router-link>
        </li>
        <li>
          <a href="#" @click.prevent="logout">
            <i class="fas fa-sign-out-alt"></i>
            <span>Logout</span>
          </a>
        </li>
      </ul>
    </nav>

    <!-- Main Content -->
    <main class="mobile-content">
      <slot></slot>
    </main>

    <!-- Bottom Navigation -->
    <nav class="bottom-nav">
      <router-link to="/dashboard" class="nav-item">
        <i class="fas fa-home"></i>
        <span>Home</span>
      </router-link>
      <router-link to="/fees" class="nav-item">
        <i class="fas fa-receipt"></i>
        <span>Fees</span>
      </router-link>
      <router-link to="/payments" class="nav-item">
        <i class="fas fa-credit-card"></i>
        <span>Pay</span>
      </router-link>
      <router-link to="/marks" class="nav-item">
        <i class="fas fa-chart-bar"></i>
        <span>Marks</span>
      </router-link>
      <router-link to="/profile" class="nav-item">
        <i class="fas fa-user"></i>
        <span>Profile</span>
      </router-link>
    </nav>

    <!-- Install Prompt -->
    <div v-if="showInstallPrompt" class="install-prompt">
      <div class="install-prompt-content">
        <h3>Install SchoolHub</h3>
        <p>Add SchoolHub to your home screen for quick access and offline use</p>
        <div class="install-prompt-actions">
          <button @click="installApp" class="btn btn-primary">Install</button>
          <button @click="dismissInstallPrompt" class="btn btn-secondary">Not Now</button>
        </div>
      </div>
    </div>

    <!-- Sync Status -->
    <div v-if="syncStatus" class="sync-status" :class="syncStatus.type">
      <i :class="syncStatus.icon"></i>
      <span>{{ syncStatus.message }}</span>
    </div>
  </div>
</template>

<script>
import { ref, onMounted, onUnmounted } from 'vue';

export default {
  name: 'MobileApp',
  setup() {
    const menuOpen = ref(false);
    const isOnline = ref(navigator.onLine);
    const showInstallPrompt = ref(false);
    const syncStatus = ref(null);
    let deferredPrompt = null;

    const toggleMenu = () => {
      menuOpen.value = !menuOpen.value;
    };

    const installApp = async () => {
      if (deferredPrompt) {
        deferredPrompt.prompt();
        const { outcome } = await deferredPrompt.userChoice;
        if (outcome === 'accepted') {
          showInstallPrompt.value = false;
        }
      }
    };

    const dismissInstallPrompt = () => {
      showInstallPrompt.value = false;
      localStorage.setItem('install-prompt-dismissed', 'true');
    };

    const logout = async () => {
      // Implement logout logic
      localStorage.removeItem('auth_token');
      window.location.href = '/login';
    };

    const handleOnline = () => {
      isOnline.value = true;
      syncStatus.value = {
        type: 'success',
        icon: 'fas fa-check-circle',
        message: 'Back online - syncing data...'
      };
      setTimeout(() => {
        syncStatus.value = null;
      }, 3000);
    };

    const handleOffline = () => {
      isOnline.value = false;
      syncStatus.value = {
        type: 'warning',
        icon: 'fas fa-wifi-slash',
        message: 'You are offline'
      };
    };

    onMounted(() => {
      // Handle install prompt
      window.addEventListener('beforeinstallprompt', (e) => {
        e.preventDefault();
        deferredPrompt = e;
        
        if (!localStorage.getItem('install-prompt-dismissed')) {
          showInstallPrompt.value = true;
        }
      });

      // Handle online/offline
      window.addEventListener('online', handleOnline);
      window.addEventListener('offline', handleOffline);

      // Close menu when clicking outside
      document.addEventListener('click', (e) => {
        if (!e.target.closest('.mobile-nav') && !e.target.closest('.menu-toggle')) {
          menuOpen.value = false;
        }
      });
    });

    onUnmounted(() => {
      window.removeEventListener('online', handleOnline);
      window.removeEventListener('offline', handleOffline);
    });

    return {
      menuOpen,
      isOnline,
      showInstallPrompt,
      syncStatus,
      toggleMenu,
      installApp,
      dismissInstallPrompt,
      logout
    };
  }
};
</script>

<style scoped>
.mobile-app {
  display: flex;
  flex-direction: column;
  height: 100vh;
  background: #f5f5f5;
  overflow: hidden;
}

.status-bar {
  padding: 8px 16px;
  background: #ff9800;
  color: white;
  font-size: 12px;
  display: flex;
  align-items: center;
  gap: 8px;
}

.status-bar.offline {
  background: #d32f2f;
}

.mobile-header {
  background: white;
  border-bottom: 1px solid #e0e0e0;
  padding: 12px 16px;
  position: sticky;
  top: 0;
  z-index: 100;
  box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.header-content {
  display: flex;
  justify-content: space-between;
  align-items: center;
}

.app-title {
  margin: 0;
  font-size: 20px;
  font-weight: 600;
  color: #2196F3;
}

.menu-toggle {
  background: none;
  border: none;
  font-size: 20px;
  cursor: pointer;
  color: #333;
  padding: 8px;
}

.mobile-nav {
  position: fixed;
  left: -100%;
  top: 0;
  width: 80%;
  max-width: 300px;
  height: 100vh;
  background: white;
  transition: left 0.3s ease;
  z-index: 200;
  overflow-y: auto;
  box-shadow: 2px 0 8px rgba(0,0,0,0.2);
}

.mobile-nav.open {
  left: 0;
}

.nav-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 16px;
  border-bottom: 1px solid #e0e0e0;
}

.nav-header h2 {
  margin: 0;
  font-size: 18px;
}

.close-btn {
  background: none;
  border: none;
  font-size: 24px;
  cursor: pointer;
  color: #333;
}

.nav-list {
  list-style: none;
  padding: 0;
  margin: 0;
}

.nav-list li {
  border-bottom: 1px solid #f0f0f0;
}

.nav-list a {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 16px;
  color: #333;
  text-decoration: none;
  transition: background 0.2s;
}

.nav-list a:active,
.nav-list a.router-link-active {
  background: #f5f5f5;
  color: #2196F3;
}

.nav-list i {
  width: 24px;
  text-align: center;
}

.mobile-content {
  flex: 1;
  overflow-y: auto;
  padding-bottom: 60px;
}

.bottom-nav {
  position: fixed;
  bottom: 0;
  left: 0;
  right: 0;
  background: white;
  border-top: 1px solid #e0e0e0;
  display: flex;
  justify-content: space-around;
  z-index: 100;
  box-shadow: 0 -2px 4px rgba(0,0,0,0.1);
}

.nav-item {
  flex: 1;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  padding: 8px;
  color: #666;
  text-decoration: none;
  font-size: 12px;
  transition: color 0.2s;
}

.nav-item i {
  font-size: 24px;
  margin-bottom: 4px;
}

.nav-item.router-link-active {
  color: #2196F3;
}

.install-prompt {
  position: fixed;
  bottom: 70px;
  left: 16px;
  right: 16px;
  background: white;
  border-radius: 8px;
  padding: 16px;
  box-shadow: 0 4px 12px rgba(0,0,0,0.15);
  z-index: 150;
  animation: slideUp 0.3s ease;
}

@keyframes slideUp {
  from {
    transform: translateY(100%);
    opacity: 0;
  }
  to {
    transform: translateY(0);
    opacity: 1;
  }
}

.install-prompt-content h3 {
  margin: 0 0 8px 0;
  font-size: 16px;
  color: #333;
}

.install-prompt-content p {
  margin: 0 0 12px 0;
  font-size: 14px;
  color: #666;
}

.install-prompt-actions {
  display: flex;
  gap: 8px;
}

.btn {
  flex: 1;
  padding: 10px;
  border: none;
  border-radius: 4px;
  cursor: pointer;
  font-weight: 500;
  font-size: 14px;
  transition: all 0.2s;
}

.btn-primary {
  background: #2196F3;
  color: white;
}

.btn-primary:active {
  background: #1976D2;
}

.btn-secondary {
  background: #f0f0f0;
  color: #333;
}

.btn-secondary:active {
  background: #e0e0e0;
}

.sync-status {
  position: fixed;
  bottom: 70px;
  left: 16px;
  right: 16px;
  padding: 12px 16px;
  border-radius: 4px;
  display: flex;
  align-items: center;
  gap: 8px;
  font-size: 14px;
  animation: slideUp 0.3s ease;
}

.sync-status.success {
  background: #4CAF50;
  color: white;
}

.sync-status.warning {
  background: #ff9800;
  color: white;
}

.sync-status.error {
  background: #d32f2f;
  color: white;
}

.sync-status i {
  font-size: 16px;
}

/* Responsive */
@media (max-width: 480px) {
  .mobile-nav {
    width: 100%;
    max-width: none;
  }

  .app-title {
    font-size: 18px;
  }
}

/* Safe area support for notched devices */
@supports (padding: max(0px)) {
  .mobile-header {
    padding-top: max(12px, env(safe-area-inset-top));
    padding-left: max(16px, env(safe-area-inset-left));
    padding-right: max(16px, env(safe-area-inset-right));
  }

  .bottom-nav {
    padding-bottom: max(0px, env(safe-area-inset-bottom));
  }

  .mobile-content {
    padding-bottom: calc(60px + max(0px, env(safe-area-inset-bottom)));
  }
}
</style>'''
