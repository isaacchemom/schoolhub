'''<template>
  <div class="min-h-screen bg-gray-100">
    <!-- Navigation -->
    <nav class="bg-white shadow-lg">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between items-center h-16">
          <!-- Logo -->
          <Link href="/dashboard" class="flex items-center">
            <span class="text-2xl font-bold text-blue-600">SchoolHub</span>
          </Link>

          <!-- Desktop Menu -->
          <div class="hidden md:flex space-x-8">
            <NavLink href="/dashboard" :active="route().current('dashboard')">
              Dashboard
            </NavLink>
            <NavLink href="/students" :active="route().current('students.*')">
              Students
            </NavLink>
            <NavLink href="/fees" :active="route().current('fees.*')">
              Fees
            </NavLink>
            <NavLink href="/invoices" :active="route().current('invoices.*')">
              Invoices
            </NavLink>
            <NavLink href="/payments" :active="route().current('payments.*')">
              Payments
            </NavLink>
            <NavLink href="/exams" :active="route().current('exams.*')">
              Exams
            </NavLink>
            <NavLink href="/reports" :active="route().current('reports.*')">
              Reports
            </NavLink>
          </div>

          <!-- User Menu -->
          <div class="flex items-center space-x-4">
            <button @click="toggleNotifications" class="relative text-gray-600 hover:text-gray-900">
              <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
              </svg>
              <span v-if="notifications.length > 0" class="absolute top-0 right-0 inline-flex items-center justify-center px-2 py-1 text-xs font-bold leading-none text-white transform translate-x-1/2 -translate-y-1/2 bg-red-600 rounded-full">
                {{ notifications.length }}
              </span>
            </button>

            <div class="relative">
              <button @click="toggleUserMenu" class="flex items-center text-gray-600 hover:text-gray-900">
                <span class="mr-2">{{ user.name }}</span>
                <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                  <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                </svg>
              </button>

              <!-- User Dropdown -->
              <div v-if="userMenuOpen" class="absolute right-0 mt-2 w-48 bg-white rounded-lg shadow-xl z-50">
                <Link href="/settings/profile" class="block px-4 py-2 text-gray-700 hover:bg-gray-100">
                  Profile Settings
                </Link>
                <Link href="/settings/school" class="block px-4 py-2 text-gray-700 hover:bg-gray-100">
                  School Settings
                </Link>
                <hr class="my-2" />
                <form @submit.prevent="logout">
                  <button type="submit" class="w-full text-left px-4 py-2 text-gray-700 hover:bg-gray-100">
                    Logout
                  </button>
                </form>
              </div>
            </div>
          </div>

          <!-- Mobile Menu Button -->
          <button @click="toggleMobileMenu" class="md:hidden text-gray-600">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
            </svg>
          </button>
        </div>

        <!-- Mobile Menu -->
        <div v-if="mobileMenuOpen" class="md:hidden pb-4 space-y-2">
          <Link href="/dashboard" class="block px-4 py-2 text-gray-700 hover:bg-gray-100 rounded">
            Dashboard
          </Link>
          <Link href="/students" class="block px-4 py-2 text-gray-700 hover:bg-gray-100 rounded">
            Students
          </Link>
          <Link href="/fees" class="block px-4 py-2 text-gray-700 hover:bg-gray-100 rounded">
            Fees
          </Link>
          <Link href="/invoices" class="block px-4 py-2 text-gray-700 hover:bg-gray-100 rounded">
            Invoices
          </Link>
          <Link href="/payments" class="block px-4 py-2 text-gray-700 hover:bg-gray-100 rounded">
            Payments
          </Link>
          <Link href="/exams" class="block px-4 py-2 text-gray-700 hover:bg-gray-100 rounded">
            Exams
          </Link>
          <Link href="/reports" class="block px-4 py-2 text-gray-700 hover:bg-gray-100 rounded">
            Reports
          </Link>
        </div>
      </div>
    </nav>

    <!-- Main Content -->
    <main class="max-w-7xl mx-auto py-6 sm:px-6 lg:px-8">
      <slot />
    </main>

    <!-- Footer -->
    <footer class="bg-white border-t border-gray-200 mt-12">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-8">
          <div>
            <h3 class="text-lg font-semibold text-gray-900">SchoolHub</h3>
            <p class="mt-2 text-sm text-gray-600">School Management System</p>
          </div>
          <div>
            <h4 class="text-sm font-semibold text-gray-900">Product</h4>
            <ul class="mt-4 space-y-2 text-sm text-gray-600">
              <li><a href="#" class="hover:text-gray-900">Features</a></li>
              <li><a href="#" class="hover:text-gray-900">Pricing</a></li>
              <li><a href="#" class="hover:text-gray-900">Security</a></li>
            </ul>
          </div>
          <div>
            <h4 class="text-sm font-semibold text-gray-900">Support</h4>
            <ul class="mt-4 space-y-2 text-sm text-gray-600">
              <li><a href="#" class="hover:text-gray-900">Documentation</a></li>
              <li><a href="#" class="hover:text-gray-900">Contact</a></li>
              <li><a href="#" class="hover:text-gray-900">FAQ</a></li>
            </ul>
          </div>
          <div>
            <h4 class="text-sm font-semibold text-gray-900">Legal</h4>
            <ul class="mt-4 space-y-2 text-sm text-gray-600">
              <li><a href="#" class="hover:text-gray-900">Privacy</a></li>
              <li><a href="#" class="hover:text-gray-900">Terms</a></li>
              <li><a href="#" class="hover:text-gray-900">Cookies</a></li>
            </ul>
          </div>
        </div>
        <div class="border-t border-gray-200 mt-8 pt-8 text-center text-sm text-gray-600">
          <p>&copy; 2024 SchoolHub. All rights reserved.</p>
        </div>
      </div>
    </footer>
  </div>
</template>

<script setup>
import { ref, computed } from 'vue'
import { Link, router, usePage } from '@inertiajs/vue3'
import NavLink from '@/Components/NavLink.vue'

const page = usePage()
const user = computed(() => page.props.auth.user)

const mobileMenuOpen = ref(false)
const userMenuOpen = ref(false)
const notificationsOpen = ref(false)
const notifications = ref([])

const toggleMobileMenu = () => {
  mobileMenuOpen.value = !mobileMenuOpen.value
}

const toggleUserMenu = () => {
  userMenuOpen.value = !userMenuOpen.value
}

const toggleNotifications = () => {
  notificationsOpen.value = !notificationsOpen.value
}

const logout = () => {
  router.post('/logout')
}
</script>
'''
