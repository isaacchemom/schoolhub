'''<template>
  <MainLayout>
    <div class="space-y-6">
      <!-- Header -->
      <div class="flex justify-between items-center">
        <div>
          <h1 class="text-3xl font-bold text-gray-900">Students</h1>
          <p class="mt-2 text-gray-600">Manage all students in your school</p>
        </div>
        <Link href="/students/create" class="btn-primary">
          + Add Student
        </Link>
      </div>

      <!-- Filters -->
      <div class="bg-white rounded-lg shadow p-6">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
          <div>
            <label class="form-label">Search</label>
            <input
              v-model="searchQuery"
              type="text"
              placeholder="Name or admission number..."
              class="form-input"
              @input="filterStudents"
            />
          </div>
          <div>
            <label class="form-label">Class</label>
            <select v-model="classFilter" class="form-input" @change="filterStudents">
              <option value="">All Classes</option>
              <option value="Form 1">Form 1</option>
              <option value="Form 2">Form 2</option>
              <option value="Form 3">Form 3</option>
              <option value="Form 4">Form 4</option>
            </select>
          </div>
          <div>
            <label class="form-label">Status</label>
            <select v-model="statusFilter" class="form-input" @change="filterStudents">
              <option value="">All Status</option>
              <option value="active">Active</option>
              <option value="inactive">Inactive</option>
              <option value="graduated">Graduated</option>
            </select>
          </div>
          <div class="flex items-end">
            <button @click="resetFilters" class="btn-secondary w-full">
              Reset Filters
            </button>
          </div>
        </div>
      </div>

      <!-- Students Table -->
      <div class="bg-white rounded-lg shadow overflow-hidden">
        <div v-if="loading" class="p-6 text-center text-gray-500">
          <div class="inline-block animate-spin rounded-full h-8 w-8 border-b-2 border-blue-600"></div>
          <p class="mt-2">Loading students...</p>
        </div>

        <div v-else-if="filteredStudents.length === 0" class="p-6 text-center text-gray-500">
          <p>No students found. <Link href="/students/create" class="text-blue-600 hover:text-blue-900">Create one now</Link></p>
        </div>

        <table v-else class="w-full">
          <thead class="bg-gray-50 border-b border-gray-200">
            <tr>
              <th class="table-header">Admission #</th>
              <th class="table-header">Name</th>
              <th class="table-header">Class</th>
              <th class="table-header">Email</th>
              <th class="table-header">Phone</th>
              <th class="table-header">Status</th>
              <th class="table-header">Balance</th>
              <th class="table-header">Actions</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-gray-200">
            <tr v-for="student in filteredStudents" :key="student.id" class="hover:bg-gray-50">
              <td class="table-cell font-medium">{{ student.admission_number }}</td>
              <td class="table-cell">{{ student.first_name }} {{ student.last_name }}</td>
              <td class="table-cell">{{ student.class }}</td>
              <td class="table-cell">{{ student.email }}</td>
              <td class="table-cell">{{ student.phone }}</td>
              <td class="table-cell">
                <span
                  :class="[
                    'px-2 py-1 text-xs rounded-full font-medium',
                    student.status === 'active'
                      ? 'bg-green-100 text-green-800'
                      : 'bg-red-100 text-red-800'
                  ]"
                >
                  {{ student.status }}
                </span>
              </td>
              <td class="table-cell">
                <span :class="[
                  'font-medium',
                  student.balance > 0 ? 'text-red-600' : 'text-green-600'
                ]">
                  KES {{ formatCurrency(student.balance) }}
                </span>
              </td>
              <td class="table-cell space-x-2">
                <Link :href="`/students/${student.id}`" class="text-blue-600 hover:text-blue-900 text-sm">
                  View
                </Link>
                <Link :href="`/students/${student.id}/edit`" class="text-green-600 hover:text-green-900 text-sm">
                  Edit
                </Link>
                <button @click="deleteStudent(student.id)" class="text-red-600 hover:text-red-900 text-sm">
                  Delete
                </button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Pagination -->
      <div v-if="totalPages > 1" class="flex justify-center items-center space-x-2">
        <button
          @click="previousPage"
          :disabled="currentPage === 1"
          class="px-4 py-2 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50 disabled:opacity-50"
        >
          Previous
        </button>
        <span class="text-gray-700">
          Page {{ currentPage }} of {{ totalPages }}
        </span>
        <button
          @click="nextPage"
          :disabled="currentPage === totalPages"
          class="px-4 py-2 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50 disabled:opacity-50"
        >
          Next
        </button>
      </div>
    </div>
  </MainLayout>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import MainLayout from '@/Layouts/MainLayout.vue'
import axios from 'axios'

const students = ref([])
const loading = ref(true)
const searchQuery = ref('')
const classFilter = ref('')
const statusFilter = ref('')
const currentPage = ref(1)
const itemsPerPage = ref(10)

const filteredStudents = computed(() => {
  return students.value.filter(student => {
    const matchesSearch = !searchQuery.value ||
      student.first_name.toLowerCase().includes(searchQuery.value.toLowerCase()) ||
      student.last_name.toLowerCase().includes(searchQuery.value.toLowerCase()) ||
      student.admission_number.includes(searchQuery.value)

    const matchesClass = !classFilter.value || student.class === classFilter.value
    const matchesStatus = !statusFilter.value || student.status === statusFilter.value

    return matchesSearch && matchesClass && matchesStatus
  })
})

const totalPages = computed(() => {
  return Math.ceil(filteredStudents.value.length / itemsPerPage.value)
})

const paginatedStudents = computed(() => {
  const start = (currentPage.value - 1) * itemsPerPage.value
  const end = start + itemsPerPage.value
  return filteredStudents.value.slice(start, end)
})

const formatCurrency = (value) => {
  return new Intl.NumberFormat('en-US', {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2,
  }).format(value)
}

const filterStudents = () => {
  currentPage.value = 1
}

const resetFilters = () => {
  searchQuery.value = ''
  classFilter.value = ''
  statusFilter.value = ''
  currentPage.value = 1
}

const nextPage = () => {
  if (currentPage.value < totalPages.value) {
    currentPage.value++
  }
}

const previousPage = () => {
  if (currentPage.value > 1) {
    currentPage.value--
  }
}

const deleteStudent = async (studentId) => {
  if (confirm('Are you sure you want to delete this student?')) {
    try {
      await axios.delete(`/api/students/${studentId}`)
      students.value = students.value.filter(s => s.id !== studentId)
    } catch (error) {
      alert('Error deleting student: ' + error.message)
    }
  }
}

onMounted(async () => {
  try {
    const response = await axios.get('/api/students')
    students.value = response.data.data || response.data
  } catch (error) {
    console.error('Error fetching students:', error)
  } finally {
    loading.value = false
  }
})
</script>
'''
