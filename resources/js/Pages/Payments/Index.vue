'''<template>
  <MainLayout>
    <div class="space-y-6">
      <!-- Header -->
      <div class="flex justify-between items-center">
        <div>
          <h1 class="text-3xl font-bold text-gray-900">Payments</h1>
          <p class="mt-2 text-gray-600">Track all student payments</p>
        </div>
        <Link href="/payments/create" class="btn-primary">
          + Record Payment
        </Link>
      </div>

      <!-- Summary Cards -->
      <div class="grid grid-cols-1 md:grid-cols-4 gap-6">
        <div class="bg-white rounded-lg shadow p-6">
          <div class="flex items-center justify-between">
            <div>
              <p class="text-gray-600 text-sm">Total Payments</p>
              <p class="text-2xl font-bold text-gray-900">{{ summary.count }}</p>
            </div>
            <div class="text-blue-500 text-3xl">💳</div>
          </div>
        </div>

        <div class="bg-white rounded-lg shadow p-6">
          <div class="flex items-center justify-between">
            <div>
              <p class="text-gray-600 text-sm">Total Amount</p>
              <p class="text-2xl font-bold text-green-600">KES {{ formatCurrency(summary.total) }}</p>
            </div>
            <div class="text-green-500 text-3xl">💰</div>
          </div>
        </div>

        <div class="bg-white rounded-lg shadow p-6">
          <div class="flex items-center justify-between">
            <div>
              <p class="text-gray-600 text-sm">M-Pesa</p>
              <p class="text-2xl font-bold text-purple-600">KES {{ formatCurrency(summary.mpesa) }}</p>
            </div>
            <div class="text-purple-500 text-3xl">📱</div>
          </div>
        </div>

        <div class="bg-white rounded-lg shadow p-6">
          <div class="flex items-center justify-between">
            <div>
              <p class="text-gray-600 text-sm">Bank Transfers</p>
              <p class="text-2xl font-bold text-blue-600">KES {{ formatCurrency(summary.bank) }}</p>
            </div>
            <div class="text-blue-500 text-3xl">🏦</div>
          </div>
        </div>
      </div>

      <!-- Filters -->
      <div class="bg-white rounded-lg shadow p-6">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
          <div>
            <label class="form-label">Search</label>
            <input
              v-model="searchQuery"
              type="text"
              placeholder="Student name or transaction ID..."
              class="form-input"
              @input="filterPayments"
            />
          </div>
          <div>
            <label class="form-label">Payment Method</label>
            <select v-model="methodFilter" class="form-input" @change="filterPayments">
              <option value="">All Methods</option>
              <option value="mpesa">M-Pesa</option>
              <option value="bank">Bank Transfer</option>
              <option value="cash">Cash</option>
              <option value="cheque">Cheque</option>
            </select>
          </div>
          <div>
            <label class="form-label">Status</label>
            <select v-model="statusFilter" class="form-input" @change="filterPayments">
              <option value="">All Status</option>
              <option value="completed">Completed</option>
              <option value="pending">Pending</option>
              <option value="failed">Failed</option>
            </select>
          </div>
          <div class="flex items-end">
            <button @click="resetFilters" class="btn-secondary w-full">
              Reset
            </button>
          </div>
        </div>
      </div>

      <!-- Payments Table -->
      <div class="bg-white rounded-lg shadow overflow-hidden">
        <div v-if="loading" class="p-6 text-center text-gray-500">
          <div class="inline-block animate-spin rounded-full h-8 w-8 border-b-2 border-blue-600"></div>
          <p class="mt-2">Loading payments...</p>
        </div>

        <div v-else-if="filteredPayments.length === 0" class="p-6 text-center text-gray-500">
          <p>No payments found.</p>
        </div>

        <table v-else class="w-full">
          <thead class="bg-gray-50 border-b border-gray-200">
            <tr>
              <th class="table-header">Transaction ID</th>
              <th class="table-header">Student</th>
              <th class="table-header">Amount</th>
              <th class="table-header">Method</th>
              <th class="table-header">Date</th>
              <th class="table-header">Status</th>
              <th class="table-header">Actions</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-gray-200">
            <tr v-for="payment in filteredPayments" :key="payment.id" class="hover:bg-gray-50">
              <td class="table-cell font-medium">{{ payment.transaction_id }}</td>
              <td class="table-cell">{{ payment.student?.first_name }} {{ payment.student?.last_name }}</td>
              <td class="table-cell font-medium">KES {{ formatCurrency(payment.amount) }}</td>
              <td class="table-cell">
                <span class="px-2 py-1 bg-gray-100 text-gray-800 text-xs rounded">
                  {{ getPaymentMethodDisplay(payment) }}
                </span>
              </td>
              <td class="table-cell">{{ formatDate(payment.payment_date) }}</td>
              <td class="table-cell">
                <span
                  :class="[
                    'px-2 py-1 text-xs rounded-full font-medium',
                    payment.status === 'completed'
                      ? 'bg-green-100 text-green-800'
                      : payment.status === 'pending'
                      ? 'bg-yellow-100 text-yellow-800'
                      : 'bg-red-100 text-red-800'
                  ]"
                >
                  {{ payment.status }}
                </span>
              </td>
              <td class="table-cell space-x-2">
                <Link :href="`/payments/${payment.id}`" class="text-blue-600 hover:text-blue-900 text-sm">
                  View
                </Link>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </MainLayout>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import { Link } from '@inertiajs/vue3'
import MainLayout from '@/Layouts/MainLayout.vue'
import axios from 'axios'

const payments = ref([])
const loading = ref(true)
const searchQuery = ref('')
const methodFilter = ref('')
const statusFilter = ref('')

const summary = computed(() => {
  return {
    count: payments.value.length,
    total: payments.value.reduce((sum, p) => sum + parseFloat(p.amount), 0),
    mpesa: payments.value
      .filter(p => p.metadata?.gateway === 'mpesa')
      .reduce((sum, p) => sum + parseFloat(p.amount), 0),
    bank: payments.value
      .filter(p => p.metadata?.gateway === 'bank')
      .reduce((sum, p) => sum + parseFloat(p.amount), 0),
  }
})

const filteredPayments = computed(() => {
  return payments.value.filter(payment => {
    const matchesSearch = !searchQuery.value ||
      payment.transaction_id.includes(searchQuery.value) ||
      payment.student?.first_name.toLowerCase().includes(searchQuery.value.toLowerCase()) ||
      payment.student?.last_name.toLowerCase().includes(searchQuery.value.toLowerCase())

    const matchesMethod = !methodFilter.value || payment.metadata?.gateway === methodFilter.value
    const matchesStatus = !statusFilter.value || payment.status === statusFilter.value

    return matchesSearch && matchesMethod && matchesStatus
  })
})

const formatCurrency = (value) => {
  return new Intl.NumberFormat('en-US', {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2,
  }).format(value)
}

const formatDate = (date) => {
  return new Date(date).toLocaleDateString('en-US', {
    year: 'numeric',
    month: 'short',
    day: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
  })
}

const getPaymentMethodDisplay = (payment) => {
  const gateway = payment.metadata?.gateway || 'unknown'
  return {
    mpesa: 'M-Pesa',
    bank: 'Bank Transfer',
    cash: 'Cash',
    cheque: 'Cheque',
  }[gateway] || gateway
}

const filterPayments = () => {
  // Filtering is done in computed property
}

const resetFilters = () => {
  searchQuery.value = ''
  methodFilter.value = ''
  statusFilter.value = ''
}

onMounted(async () => {
  try {
    const response = await axios.get('/api/payments')
    payments.value = response.data.data || response.data
  } catch (error) {
    console.error('Error fetching payments:', error)
  } finally {
    loading.value = false
  }
})
</script>
'''
