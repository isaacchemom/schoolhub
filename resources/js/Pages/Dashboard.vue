'''<template>
  <MainLayout>
    <div class="space-y-6">
      <!-- Welcome Section -->
      <div class="bg-gradient-to-r from-blue-600 to-blue-800 rounded-lg shadow-lg p-8 text-white">
        <h1 class="text-3xl font-bold">Welcome back, {{ user.name }}!</h1>
        <p class="mt-2 text-blue-100">Here's what's happening with your school today</p>
      </div>

      <!-- Key Metrics -->
      <div class="grid grid-cols-1 md:grid-cols-4 gap-6">
        <div class="bg-white rounded-lg shadow p-6 hover:shadow-lg transition">
          <div class="flex items-center justify-between">
            <div>
              <p class="text-gray-600 text-sm font-medium">Total Students</p>
              <p class="text-3xl font-bold text-gray-900 mt-2">{{ metrics.totalStudents }}</p>
              <p class="text-green-600 text-xs mt-2">↑ 12% from last month</p>
            </div>
            <div class="text-4xl">👥</div>
          </div>
        </div>

        <div class="bg-white rounded-lg shadow p-6 hover:shadow-lg transition">
          <div class="flex items-center justify-between">
            <div>
              <p class="text-gray-600 text-sm font-medium">Total Revenue</p>
              <p class="text-3xl font-bold text-green-600 mt-2">KES {{ formatCurrency(metrics.totalRevenue) }}</p>
              <p class="text-green-600 text-xs mt-2">↑ 8% from last month</p>
            </div>
            <div class="text-4xl">💰</div>
          </div>
        </div>

        <div class="bg-white rounded-lg shadow p-6 hover:shadow-lg transition">
          <div class="flex items-center justify-between">
            <div>
              <p class="text-gray-600 text-sm font-medium">Outstanding Balance</p>
              <p class="text-3xl font-bold text-red-600 mt-2">KES {{ formatCurrency(metrics.outstandingBalance) }}</p>
              <p class="text-red-600 text-xs mt-2">↑ 5% from last month</p>
            </div>
            <div class="text-4xl">⚠️</div>
          </div>
        </div>

        <div class="bg-white rounded-lg shadow p-6 hover:shadow-lg transition">
          <div class="flex items-center justify-between">
            <div>
              <p class="text-gray-600 text-sm font-medium">Pending Invoices</p>
              <p class="text-3xl font-bold text-yellow-600 mt-2">{{ metrics.pendingInvoices }}</p>
              <p class="text-yellow-600 text-xs mt-2">Awaiting payment</p>
            </div>
            <div class="text-4xl">📋</div>
          </div>
        </div>
      </div>

      <!-- Charts Section -->
      <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="bg-white rounded-lg shadow p-6">
          <h2 class="text-lg font-semibold text-gray-900 mb-4">Revenue Trend (Last 6 Months)</h2>
          <div class="h-64 bg-gray-50 rounded flex items-center justify-center">
            <p class="text-gray-500">Chart will display here</p>
          </div>
        </div>

        <div class="bg-white rounded-lg shadow p-6">
          <h2 class="text-lg font-semibold text-gray-900 mb-4">Payment Methods</h2>
          <div class="space-y-4">
            <div class="flex items-center justify-between">
              <div class="flex items-center space-x-3">
                <div class="w-3 h-3 bg-purple-600 rounded-full"></div>
                <span class="text-gray-700">M-Pesa</span>
              </div>
              <div class="text-right">
                <p class="font-semibold text-gray-900">KES {{ formatCurrency(paymentMethods.mpesa) }}</p>
                <p class="text-xs text-gray-500">{{ paymentMethods.mpesaPercent }}%</p>
              </div>
            </div>
            <div class="flex items-center justify-between">
              <div class="flex items-center space-x-3">
                <div class="w-3 h-3 bg-blue-600 rounded-full"></div>
                <span class="text-gray-700">Bank Transfer</span>
              </div>
              <div class="text-right">
                <p class="font-semibold text-gray-900">KES {{ formatCurrency(paymentMethods.bank) }}</p>
                <p class="text-xs text-gray-500">{{ paymentMethods.bankPercent }}%</p>
              </div>
            </div>
            <div class="flex items-center justify-between">
              <div class="flex items-center space-x-3">
                <div class="w-3 h-3 bg-green-600 rounded-full"></div>
                <span class="text-gray-700">Cash</span>
              </div>
              <div class="text-right">
                <p class="font-semibold text-gray-900">KES {{ formatCurrency(paymentMethods.cash) }}</p>
                <p class="text-xs text-gray-500">{{ paymentMethods.cashPercent }}%</p>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Recent Activities -->
      <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="bg-white rounded-lg shadow p-6">
          <h2 class="text-lg font-semibold text-gray-900 mb-4">Recent Payments</h2>
          <div v-if="recentPayments.length === 0" class="text-center text-gray-500 py-8">
            <p>No recent payments</p>
          </div>
          <div v-else class="space-y-4">
            <div v-for="payment in recentPayments" :key="payment.id" class="flex items-center justify-between pb-4 border-b border-gray-200 last:border-b-0">
              <div>
                <p class="font-medium text-gray-900">{{ payment.student }}</p>
                <p class="text-xs text-gray-500">{{ formatDate(payment.payment_date) }}</p>
              </div>
              <p class="font-semibold text-green-600">+KES {{ formatCurrency(payment.amount) }}</p>
            </div>
          </div>
        </div>

        <div class="bg-white rounded-lg shadow p-6">
          <h2 class="text-lg font-semibold text-gray-900 mb-4">Top Outstanding Balances</h2>
          <div v-if="topStudents.length === 0" class="text-center text-gray-500 py-8">
            <p>No outstanding balances</p>
          </div>
          <div v-else class="space-y-4">
            <div v-for="(student, index) in topStudents" :key="student.id" class="flex items-center justify-between pb-4 border-b border-gray-200 last:border-b-0">
              <div class="flex items-center space-x-3">
                <div class="w-8 h-8 bg-red-100 rounded-full flex items-center justify-center text-red-600 font-bold text-sm">
                  {{ index + 1 }}
                </div>
                <div>
                  <p class="font-medium text-gray-900">{{ student.name }}</p>
                  <p class="text-xs text-gray-500">{{ student.class }}</p>
                </div>
              </div>
              <p class="font-semibold text-red-600">KES {{ formatCurrency(student.balance) }}</p>
            </div>
          </div>
        </div>
      </div>

      <!-- Quick Actions -->
      <div class="bg-white rounded-lg shadow p-6">
        <h2 class="text-lg font-semibold text-gray-900 mb-4">Quick Actions</h2>
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
          <Link href="/students/create" class="p-4 border border-gray-200 rounded-lg hover:bg-gray-50 transition text-center">
            <div class="text-2xl mb-2">➕</div>
            <p class="text-sm font-medium text-gray-900">Add Student</p>
          </Link>
          <Link href="/invoices/create" class="p-4 border border-gray-200 rounded-lg hover:bg-gray-50 transition text-center">
            <div class="text-2xl mb-2">📄</div>
            <p class="text-sm font-medium text-gray-900">Create Invoice</p>
          </Link>
          <Link href="/payments/create" class="p-4 border border-gray-200 rounded-lg hover:bg-gray-50 transition text-center">
            <div class="text-2xl mb-2">💳</div>
            <p class="text-sm font-medium text-gray-900">Record Payment</p>
          </Link>
          <Link href="/exams/create" class="p-4 border border-gray-200 rounded-lg hover:bg-gray-50 transition text-center">
            <div class="text-2xl mb-2">📚</div>
            <p class="text-sm font-medium text-gray-900">Schedule Exam</p>
          </Link>
        </div>
      </div>
    </div>
  </MainLayout>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { Link } from '@inertiajs/vue3'
import axios from 'axios'

const stats = ref({
  total_students: 0,
  total_revenue: 0,
  pending_invoices: 0,
  exams_this_month: 0,
})

onMounted(async () => {
  try {
    const response = await axios.get('/api/dashboard/stats')
    stats.value = response.data.stats
  } catch (error) {
    console.error('Error fetching stats:', error)
  }
})
</script>
'''
