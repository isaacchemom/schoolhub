'''<template>
  <MainLayout>
    <div class="space-y-6">
      <!-- Header -->
      <div class="flex justify-between items-center">
        <div>
          <h1 class="text-3xl font-bold text-gray-900">Invoices</h1>
          <p class="mt-2 text-gray-600">Manage student fee invoices</p>
        </div>
        <Link href="/invoices/create" class="btn-primary">
          + Create Invoice
        </Link>
      </div>

      <!-- Summary Cards -->
      <div class="grid grid-cols-1 md:grid-cols-4 gap-6">
        <div class="bg-white rounded-lg shadow p-6">
          <div class="flex items-center justify-between">
            <div>
              <p class="text-gray-600 text-sm">Total Invoices</p>
              <p class="text-2xl font-bold text-gray-900">{{ summary.total }}</p>
            </div>
            <div class="text-blue-500 text-3xl">📄</div>
          </div>
        </div>

        <div class="bg-white rounded-lg shadow p-6">
          <div class="flex items-center justify-between">
            <div>
              <p class="text-gray-600 text-sm">Paid</p>
              <p class="text-2xl font-bold text-green-600">KES {{ formatCurrency(summary.paid) }}</p>
            </div>
            <div class="text-green-500 text-3xl">✓</div>
          </div>
        </div>

        <div class="bg-white rounded-lg shadow p-6">
          <div class="flex items-center justify-between">
            <div>
              <p class="text-gray-600 text-sm">Unpaid</p>
              <p class="text-2xl font-bold text-yellow-600">KES {{ formatCurrency(summary.unpaid) }}</p>
            </div>
            <div class="text-yellow-500 text-3xl">⏳</div>
          </div>
        </div>

        <div class="bg-white rounded-lg shadow p-6">
          <div class="flex items-center justify-between">
            <div>
              <p class="text-gray-600 text-sm">Overdue</p>
              <p class="text-2xl font-bold text-red-600">KES {{ formatCurrency(summary.overdue) }}</p>
            </div>
            <div class="text-red-500 text-3xl">⚠️</div>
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
              placeholder="Invoice # or student name..."
              class="form-input"
              @input="filterInvoices"
            />
          </div>
          <div>
            <label class="form-label">Status</label>
            <select v-model="statusFilter" class="form-input" @change="filterInvoices">
              <option value="">All Status</option>
              <option value="paid">Paid</option>
              <option value="unpaid">Unpaid</option>
              <option value="overdue">Overdue</option>
            </select>
          </div>
          <div>
            <label class="form-label">Date Range</label>
            <select v-model="dateFilter" class="form-input" @change="filterInvoices">
              <option value="">All Dates</option>
              <option value="today">Today</option>
              <option value="week">This Week</option>
              <option value="month">This Month</option>
              <option value="year">This Year</option>
            </select>
          </div>
          <div class="flex items-end">
            <button @click="resetFilters" class="btn-secondary w-full">
              Reset
            </button>
          </div>
        </div>
      </div>

      <!-- Invoices Table -->
      <div class="bg-white rounded-lg shadow overflow-hidden">
        <div v-if="loading" class="p-6 text-center text-gray-500">
          <div class="inline-block animate-spin rounded-full h-8 w-8 border-b-2 border-blue-600"></div>
          <p class="mt-2">Loading invoices...</p>
        </div>

        <div v-else-if="filteredInvoices.length === 0" class="p-6 text-center text-gray-500">
          <p>No invoices found.</p>
        </div>

        <table v-else class="w-full">
          <thead class="bg-gray-50 border-b border-gray-200">
            <tr>
              <th class="table-header">Invoice #</th>
              <th class="table-header">Student</th>
              <th class="table-header">Amount</th>
              <th class="table-header">Paid</th>
              <th class="table-header">Balance</th>
              <th class="table-header">Due Date</th>
              <th class="table-header">Status</th>
              <th class="table-header">Actions</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-gray-200">
            <tr v-for="invoice in filteredInvoices" :key="invoice.id" class="hover:bg-gray-50">
              <td class="table-cell font-medium">{{ invoice.invoice_number }}</td>
              <td class="table-cell">{{ invoice.student?.first_name }} {{ invoice.student?.last_name }}</td>
              <td class="table-cell">KES {{ formatCurrency(invoice.amount) }}</td>
              <td class="table-cell">KES {{ formatCurrency(invoice.paid_amount) }}</td>
              <td class="table-cell font-medium">
                <span :class="[
                  invoice.balance > 0 ? 'text-red-600' : 'text-green-600'
                ]">
                  KES {{ formatCurrency(invoice.balance) }}
                </span>
              </td>
              <td class="table-cell">{{ formatDate(invoice.due_date) }}</td>
              <td class="table-cell">
                <span
                  :class="[
                    'px-2 py-1 text-xs rounded-full font-medium',
                    invoice.status === 'paid'
                      ? 'bg-green-100 text-green-800'
                      : invoice.status === 'unpaid'
                      ? 'bg-yellow-100 text-yellow-800'
                      : 'bg-red-100 text-red-800'
                  ]"
                >
                  {{ invoice.status }}
                </span>
              </td>
              <td class="table-cell space-x-2">
                <Link :href="`/invoices/${invoice.id}`" class="text-blue-600 hover:text-blue-900 text-sm">
                  View
                </Link>
                <button @click="downloadPdf(invoice.id)" class="text-green-600 hover:text-green-900 text-sm">
                  PDF
                </button>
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

const invoices = ref([])
const loading = ref(true)
const searchQuery = ref('')
const statusFilter = ref('')
const dateFilter = ref('')

const summary = computed(() => {
  return {
    total: invoices.value.length,
    paid: invoices.value
      .filter(i => i.status === 'paid')
      .reduce((sum, i) => sum + parseFloat(i.amount), 0),
    unpaid: invoices.value
      .filter(i => i.status === 'unpaid')
      .reduce((sum, i) => sum + parseFloat(i.balance), 0),
    overdue: invoices.value
      .filter(i => i.status === 'overdue')
      .reduce((sum, i) => sum + parseFloat(i.balance), 0),
  }
})

const filteredInvoices = computed(() => {
  return invoices.value.filter(invoice => {
    const matchesSearch = !searchQuery.value ||
      invoice.invoice_number.includes(searchQuery.value) ||
      invoice.student?.first_name.toLowerCase().includes(searchQuery.value.toLowerCase()) ||
      invoice.student?.last_name.toLowerCase().includes(searchQuery.value.toLowerCase())

    const matchesStatus = !statusFilter.value || invoice.status === statusFilter.value

    return matchesSearch && matchesStatus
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
  })
}

const filterInvoices = () => {
  // Filtering is done in computed property
}

const resetFilters = () => {
  searchQuery.value = ''
  statusFilter.value = ''
  dateFilter.value = ''
}

const downloadPdf = async (invoiceId) => {
  try {
    const response = await axios.get(`/api/invoices/${invoiceId}/pdf`, {
      responseType: 'blob',
    })
    const url = window.URL.createObjectURL(new Blob([response.data]))
    const link = document.createElement('a')
    link.href = url
    link.setAttribute('download', `invoice-${invoiceId}.pdf`)
    document.body.appendChild(link)
    link.click()
    link.parentElement.removeChild(link)
  } catch (error) {
    alert('Error downloading PDF: ' + error.message)
  }
}

onMounted(async () => {
  try {
    const response = await axios.get('/api/invoices')
    invoices.value = response.data.data || response.data
  } catch (error) {
    console.error('Error fetching invoices:', error)
  } finally {
    loading.value = false
  }
})
</script>
'''
