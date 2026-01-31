<!--
FEES MANAGEMENT MODULE - FRONTEND COMPONENTS
Vue 3 + Inertia.js Components
Copy each component to: resources/js/Pages/Fees/
-->

<!-- ============================================================================
1. StudentsList.vue - Display list of students
============================================================================ -->
<template>
  <div class="space-y-6">
    <div class="flex justify-between items-center">
      <h1 class="text-3xl font-bold text-gray-900">Students</h1>
      <Link href="/fees/students/create" class="btn btn-primary">
        Add Student
      </Link>
    </div>

    <!-- Search and Filter -->
    <div class="bg-white rounded-lg shadow p-4">
      <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <input
          v-model="filters.search"
          type="text"
          placeholder="Search by name or admission number..."
          class="input input-bordered w-full"
          @input="applyFilters"
        />
        <select
          v-model="filters.status"
          class="input input-bordered w-full"
          @change="applyFilters"
        >
          <option value="">All Status</option>
          <option value="active">Active</option>
          <option value="inactive">Inactive</option>
          <option value="graduated">Graduated</option>
        </select>
        <button @click="resetFilters" class="btn btn-outline">Reset</button>
      </div>
    </div>

    <!-- Students Table -->
    <div class="bg-white rounded-lg shadow overflow-hidden">
      <table class="w-full">
        <thead class="bg-gray-100 border-b">
          <tr>
            <th class="px-6 py-3 text-left text-sm font-semibold">Admission #</th>
            <th class="px-6 py-3 text-left text-sm font-semibold">Name</th>
            <th class="px-6 py-3 text-left text-sm font-semibold">Email</th>
            <th class="px-6 py-3 text-left text-sm font-semibold">Balance</th>
            <th class="px-6 py-3 text-left text-sm font-semibold">Status</th>
            <th class="px-6 py-3 text-left text-sm font-semibold">Actions</th>
          </tr>
        </thead>
        <tbody class="divide-y">
          <tr v-for="student in students.data" :key="student.id" class="hover:bg-gray-50">
            <td class="px-6 py-4 text-sm">{{ student.admission_number }}</td>
            <td class="px-6 py-4 text-sm font-medium">{{ student.full_name }}</td>
            <td class="px-6 py-4 text-sm">{{ student.email }}</td>
            <td class="px-6 py-4 text-sm">
              <span class="font-semibold" :class="student.balance?.outstanding_balance > 0 ? 'text-red-600' : 'text-green-600'">
                KES {{ student.balance?.outstanding_balance.toFixed(2) }}
              </span>
            </td>
            <td class="px-6 py-4 text-sm">
              <span :class="`badge ${getStatusClass(student.status)}`">
                {{ student.status }}
              </span>
            </td>
            <td class="px-6 py-4 text-sm space-x-2">
              <Link :href="`/fees/students/${student.id}`" class="btn btn-sm btn-ghost">
                View
              </Link>
              <Link :href="`/fees/students/${student.id}/edit`" class="btn btn-sm btn-ghost">
                Edit
              </Link>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- Pagination -->
    <Pagination :links="students.links" />
  </div>
</template>

<script setup>
import { ref } from 'vue'
import { Link, usePage } from '@inertiajs/vue3'
import Pagination from '@/Components/Pagination.vue'

defineProps({
  students: Object,
})

const filters = ref({
  search: '',
  status: '',
})

const applyFilters = () => {
  // Implement filtering logic
}

const resetFilters = () => {
  filters.value = { search: '', status: '' }
  applyFilters()
}

const getStatusClass = (status) => {
  const classes = {
    active: 'badge-success',
    inactive: 'badge-warning',
    graduated: 'badge-info',
    suspended: 'badge-error',
  }
  return classes[status] || 'badge-default'
}
</script>

<!-- ============================================================================
2. StudentDetail.vue - Show student details and balance
============================================================================ -->
<template>
  <div class="space-y-6">
    <div class="flex justify-between items-center">
      <h1 class="text-3xl font-bold text-gray-900">{{ student.full_name }}</h1>
      <Link :href="`/fees/students/${student.id}/edit`" class="btn btn-primary">
        Edit Student
      </Link>
    </div>

    <!-- Student Info Card -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
      <div class="bg-white rounded-lg shadow p-6">
        <h2 class="text-lg font-semibold mb-4">Student Information</h2>
        <div class="space-y-3">
          <div>
            <label class="text-sm text-gray-600">Admission Number</label>
            <p class="font-medium">{{ student.admission_number }}</p>
          </div>
          <div>
            <label class="text-sm text-gray-600">Email</label>
            <p class="font-medium">{{ student.email }}</p>
          </div>
          <div>
            <label class="text-sm text-gray-600">Phone</label>
            <p class="font-medium">{{ student.phone }}</p>
          </div>
          <div>
            <label class="text-sm text-gray-600">Status</label>
            <p class="font-medium">
              <span :class="`badge ${getStatusClass(student.status)}`">
                {{ student.status }}
              </span>
            </p>
          </div>
        </div>
      </div>

      <!-- Balance Summary -->
      <div class="bg-white rounded-lg shadow p-6">
        <h2 class="text-lg font-semibold mb-4">Balance Summary</h2>
        <div class="space-y-4">
          <div class="flex justify-between items-center pb-3 border-b">
            <span class="text-gray-600">Total Fees</span>
            <span class="font-semibold">KES {{ balance.total_fees.toFixed(2) }}</span>
          </div>
          <div class="flex justify-between items-center pb-3 border-b">
            <span class="text-gray-600">Total Paid</span>
            <span class="font-semibold text-green-600">KES {{ balance.total_paid.toFixed(2) }}</span>
          </div>
          <div class="flex justify-between items-center pb-3 border-b">
            <span class="text-gray-600">Waivers</span>
            <span class="font-semibold">KES {{ balance.waivers.toFixed(2) }}</span>
          </div>
          <div class="flex justify-between items-center pt-2">
            <span class="text-lg font-semibold">Outstanding Balance</span>
            <span class="text-2xl font-bold text-red-600">
              KES {{ balance.outstanding_balance.toFixed(2) }}
            </span>
          </div>
          <div class="mt-4">
            <div class="flex justify-between text-sm mb-2">
              <span>Payment Progress</span>
              <span>{{ balance.payment_percentage }}%</span>
            </div>
            <div class="w-full bg-gray-200 rounded-full h-2">
              <div
                class="bg-green-500 h-2 rounded-full"
                :style="{ width: balance.payment_percentage + '%' }"
              ></div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Tabs -->
    <div class="tabs tabs-bordered">
      <input
        type="radio"
        name="student_tabs"
        class="tab"
        label="Invoices"
        checked
      />
      <div class="tab-content p-4">
        <InvoicesList :invoices="student.invoices" :student-id="student.id" />
      </div>

      <input
        type="radio"
        name="student_tabs"
        class="tab"
        label="Payments"
      />
      <div class="tab-content p-4">
        <PaymentsList :payments="student.payments" />
      </div>

      <input
        type="radio"
        name="student_tabs"
        class="tab"
        label="Payment Plans"
      />
      <div class="tab-content p-4">
        <PaymentPlansList :plans="student.paymentPlans" :student-id="student.id" />
      </div>

      <input
        type="radio"
        name="student_tabs"
        class="tab"
        label="Waivers"
      />
      <div class="tab-content p-4">
        <WaiversList :waivers="student.feeWaivers" :student-id="student.id" />
      </div>
    </div>
  </div>
</template>

<script setup>
import { Link } from '@inertiajs/vue3'
import InvoicesList from './InvoicesList.vue'
import PaymentsList from './PaymentsList.vue'
import PaymentPlansList from './PaymentPlansList.vue'
import WaiversList from './WaiversList.vue'

defineProps({
  student: Object,
  balance: Object,
})

const getStatusClass = (status) => {
  const classes = {
    active: 'badge-success',
    inactive: 'badge-warning',
    graduated: 'badge-info',
    suspended: 'badge-error',
  }
  return classes[status] || 'badge-default'
}
</script>

<!-- ============================================================================
3. InvoicesList.vue - Display student invoices
============================================================================ -->
<template>
  <div class="space-y-4">
    <div class="flex justify-between items-center mb-4">
      <h3 class="text-lg font-semibold">Invoices</h3>
      <Link
        :href="`/fees/invoices/create?student_id=${studentId}`"
        class="btn btn-sm btn-primary"
      >
        Create Invoice
      </Link>
    </div>

    <div v-if="invoices.length === 0" class="text-center py-8 text-gray-500">
      No invoices found
    </div>

    <div v-else class="space-y-3">
      <div
        v-for="invoice in invoices"
        :key="invoice.id"
        class="bg-white rounded-lg shadow p-4 flex justify-between items-center hover:shadow-md transition"
      >
        <div>
          <p class="font-semibold">{{ invoice.invoice_number }}</p>
          <p class="text-sm text-gray-600">
            Due: {{ formatDate(invoice.due_date) }}
          </p>
        </div>
        <div class="text-right">
          <p class="font-semibold">KES {{ invoice.amount.toFixed(2) }}</p>
          <span :class="`badge ${getStatusClass(invoice.status)}`">
            {{ invoice.status }}
          </span>
        </div>
        <Link :href="`/fees/invoices/${invoice.id}`" class="btn btn-sm btn-ghost">
          View
        </Link>
      </div>
    </div>
  </div>
</template>

<script setup>
import { Link } from '@inertiajs/vue3'

defineProps({
  invoices: Array,
  studentId: Number,
})

const formatDate = (date) => {
  return new Date(date).toLocaleDateString()
}

const getStatusClass = (status) => {
  const classes = {
    draft: 'badge-default',
    sent: 'badge-info',
    partial: 'badge-warning',
    paid: 'badge-success',
    overdue: 'badge-error',
    cancelled: 'badge-ghost',
  }
  return classes[status] || 'badge-default'
}
</script>

<!-- ============================================================================
4. PaymentForm.vue - Create/record payments
============================================================================ -->
<template>
  <div class="bg-white rounded-lg shadow p-6">
    <h2 class="text-2xl font-bold mb-6">Record Payment</h2>

    <form @submit.prevent="submitPayment" class="space-y-4">
      <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <!-- Student Selection -->
        <div>
          <label class="label">
            <span class="label-text font-semibold">Student</span>
          </label>
          <select
            v-model="form.student_id"
            class="input input-bordered w-full"
            required
          >
            <option value="">Select Student</option>
            <option v-for="student in students" :key="student.id" :value="student.id">
              {{ student.full_name }} ({{ student.admission_number }})
            </option>
          </select>
          <span v-if="errors.student_id" class="text-red-600 text-sm">
            {{ errors.student_id }}
          </span>
        </div>

        <!-- Amount -->
        <div>
          <label class="label">
            <span class="label-text font-semibold">Amount</span>
          </label>
          <input
            v-model="form.amount"
            type="number"
            step="0.01"
            class="input input-bordered w-full"
            required
          />
          <span v-if="errors.amount" class="text-red-600 text-sm">
            {{ errors.amount }}
          </span>
        </div>

        <!-- Payment Method -->
        <div>
          <label class="label">
            <span class="label-text font-semibold">Payment Method</span>
          </label>
          <select v-model="form.payment_method" class="input input-bordered w-full" required>
            <option value="m-pesa">M-Pesa</option>
            <option value="bank_transfer">Bank Transfer</option>
            <option value="cash">Cash</option>
            <option value="check">Check</option>
            <option value="online">Online</option>
          </select>
        </div>

        <!-- Payment Date -->
        <div>
          <label class="label">
            <span class="label-text font-semibold">Payment Date</span>
          </label>
          <input
            v-model="form.payment_date"
            type="datetime-local"
            class="input input-bordered w-full"
            required
          />
        </div>
      </div>

      <!-- Invoice Selection (Optional) -->
      <div>
        <label class="label">
          <span class="label-text font-semibold">Invoice (Optional)</span>
        </label>
        <select v-model="form.invoice_id" class="input input-bordered w-full">
          <option value="">Select Invoice</option>
          <option v-for="invoice in invoices" :key="invoice.id" :value="invoice.id">
            {{ invoice.invoice_number }} - KES {{ invoice.amount }}
          </option>
        </select>
      </div>

      <!-- Notes -->
      <div>
        <label class="label">
          <span class="label-text font-semibold">Notes</span>
        </label>
        <textarea
          v-model="form.notes"
          class="textarea textarea-bordered w-full"
          rows="3"
        ></textarea>
      </div>

      <!-- Submit -->
      <div class="flex gap-2 pt-4">
        <button type="submit" class="btn btn-primary" :disabled="loading">
          <span v-if="loading" class="loading loading-spinner"></span>
          {{ loading ? 'Processing...' : 'Record Payment' }}
        </button>
        <Link href="/fees/payments" class="btn btn-ghost">Cancel</Link>
      </div>
    </form>
  </div>
</template>

<script setup>
import { ref, reactive } from 'vue'
import { Link, useForm } from '@inertiajs/vue3'

defineProps({
  students: Array,
  invoices: Array,
})

const loading = ref(false)
const errors = reactive({})

const form = useForm({
  student_id: '',
  amount: '',
  payment_method: 'm-pesa',
  payment_date: new Date().toISOString().slice(0, 16),
  invoice_id: '',
  notes: '',
})

const submitPayment = async () => {
  loading.value = true
  form.post('/api/payments', {
    onError: (errors) => {
      Object.assign(errors, errors)
    },
    onFinish: () => {
      loading.value = false
    },
  })
}
</script>

<!-- ============================================================================
5. FinancialDashboard.vue - Overview dashboard
============================================================================ -->
<template>
  <div class="space-y-6">
    <h1 class="text-3xl font-bold text-gray-900">Fees Management Dashboard</h1>

    <!-- Key Metrics -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
      <div class="bg-white rounded-lg shadow p-6">
        <p class="text-gray-600 text-sm">Total Students</p>
        <p class="text-3xl font-bold text-blue-600">{{ metrics.totalStudents }}</p>
      </div>

      <div class="bg-white rounded-lg shadow p-6">
        <p class="text-gray-600 text-sm">Total Fees</p>
        <p class="text-3xl font-bold text-green-600">
          KES {{ metrics.totalFees.toFixed(2) }}
        </p>
      </div>

      <div class="bg-white rounded-lg shadow p-6">
        <p class="text-gray-600 text-sm">Total Collected</p>
        <p class="text-3xl font-bold text-green-600">
          KES {{ metrics.totalCollected.toFixed(2) }}
        </p>
      </div>

      <div class="bg-white rounded-lg shadow p-6">
        <p class="text-gray-600 text-sm">Outstanding Balance</p>
        <p class="text-3xl font-bold text-red-600">
          KES {{ metrics.outstandingBalance.toFixed(2) }}
        </p>
      </div>
    </div>

    <!-- Charts Row -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
      <!-- Payment Status Chart -->
      <div class="bg-white rounded-lg shadow p-6">
        <h2 class="text-lg font-semibold mb-4">Payment Status Distribution</h2>
        <canvas id="paymentStatusChart"></canvas>
      </div>

      <!-- Collection Trend Chart -->
      <div class="bg-white rounded-lg shadow p-6">
        <h2 class="text-lg font-semibold mb-4">Collection Trend</h2>
        <canvas id="collectionTrendChart"></canvas>
      </div>
    </div>

    <!-- Recent Payments -->
    <div class="bg-white rounded-lg shadow p-6">
      <h2 class="text-lg font-semibold mb-4">Recent Payments</h2>
      <table class="w-full">
        <thead class="bg-gray-100 border-b">
          <tr>
            <th class="px-4 py-2 text-left text-sm font-semibold">Student</th>
            <th class="px-4 py-2 text-left text-sm font-semibold">Amount</th>
            <th class="px-4 py-2 text-left text-sm font-semibold">Method</th>
            <th class="px-4 py-2 text-left text-sm font-semibold">Date</th>
            <th class="px-4 py-2 text-left text-sm font-semibold">Status</th>
          </tr>
        </thead>
        <tbody class="divide-y">
          <tr v-for="payment in recentPayments" :key="payment.id" class="hover:bg-gray-50">
            <td class="px-4 py-2 text-sm">{{ payment.student.full_name }}</td>
            <td class="px-4 py-2 text-sm font-semibold">KES {{ payment.amount.toFixed(2) }}</td>
            <td class="px-4 py-2 text-sm">{{ payment.payment_method }}</td>
            <td class="px-4 py-2 text-sm">{{ formatDate(payment.payment_date) }}</td>
            <td class="px-4 py-2 text-sm">
              <span :class="`badge ${getStatusClass(payment.status)}`">
                {{ payment.status }}
              </span>
            </td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import Chart from 'chart.js/auto'

defineProps({
  metrics: Object,
  recentPayments: Array,
})

onMounted(() => {
  // Initialize charts
  initializeCharts()
})

const initializeCharts = () => {
  // Payment Status Chart
  const statusCtx = document.getElementById('paymentStatusChart')
  if (statusCtx) {
    new Chart(statusCtx, {
      type: 'doughnut',
      data: {
        labels: ['Paid', 'Partial', 'Pending', 'Overdue'],
        datasets: [{
          data: [45, 20, 25, 10],
          backgroundColor: ['#10b981', '#f59e0b', '#3b82f6', '#ef4444'],
        }],
      },
    })
  }

  // Collection Trend Chart
  const trendCtx = document.getElementById('collectionTrendChart')
  if (trendCtx) {
    new Chart(trendCtx, {
      type: 'line',
      data: {
        labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun'],
        datasets: [{
          label: 'Collections',
          data: [12000, 19000, 15000, 25000, 22000, 30000],
          borderColor: '#3b82f6',
          backgroundColor: 'rgba(59, 130, 246, 0.1)',
          tension: 0.4,
        }],
      },
    })
  }
}

const formatDate = (date) => {
  return new Date(date).toLocaleDateString()
}

const getStatusClass = (status) => {
  const classes = {
    pending: 'badge-warning',
    confirmed: 'badge-info',
    reconciled: 'badge-success',
    failed: 'badge-error',
  }
  return classes[status] || 'badge-default'
}
</script>
