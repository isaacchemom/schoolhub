'''<template>
  <MainLayout>
    <div class="max-w-2xl mx-auto">
      <div class="bg-white rounded-lg shadow p-6">
        <h1 class="text-2xl font-bold text-gray-900 mb-6">Add New Student</h1>

        <form @submit.prevent="submitForm" class="space-y-6">
          <!-- Personal Information -->
          <div class="border-b border-gray-200 pb-6">
            <h2 class="text-lg font-semibold text-gray-900 mb-4">Personal Information</h2>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
              <div>
                <label class="form-label">First Name *</label>
                <input
                  v-model="form.first_name"
                  type="text"
                  class="form-input"
                  required
                />
                <span v-if="errors.first_name" class="text-red-600 text-sm">{{ errors.first_name }}</span>
              </div>

              <div>
                <label class="form-label">Last Name *</label>
                <input
                  v-model="form.last_name"
                  type="text"
                  class="form-input"
                  required
                />
                <span v-if="errors.last_name" class="text-red-600 text-sm">{{ errors.last_name }}</span>
              </div>

              <div>
                <label class="form-label">Email</label>
                <input
                  v-model="form.email"
                  type="email"
                  class="form-input"
                />
                <span v-if="errors.email" class="text-red-600 text-sm">{{ errors.email }}</span>
              </div>

              <div>
                <label class="form-label">Phone</label>
                <input
                  v-model="form.phone"
                  type="tel"
                  class="form-input"
                />
                <span v-if="errors.phone" class="text-red-600 text-sm">{{ errors.phone }}</span>
              </div>

              <div>
                <label class="form-label">Date of Birth</label>
                <input
                  v-model="form.date_of_birth"
                  type="date"
                  class="form-input"
                />
                <span v-if="errors.date_of_birth" class="text-red-600 text-sm">{{ errors.date_of_birth }}</span>
              </div>

              <div>
                <label class="form-label">Gender</label>
                <select v-model="form.gender" class="form-input">
                  <option value="">Select Gender</option>
                  <option value="male">Male</option>
                  <option value="female">Female</option>
                  <option value="other">Other</option>
                </select>
              </div>
            </div>
          </div>

          <!-- Academic Information -->
          <div class="border-b border-gray-200 pb-6">
            <h2 class="text-lg font-semibold text-gray-900 mb-4">Academic Information</h2>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
              <div>
                <label class="form-label">Admission Number *</label>
                <input
                  v-model="form.admission_number"
                  type="text"
                  class="form-input"
                  required
                />
                <span v-if="errors.admission_number" class="text-red-600 text-sm">{{ errors.admission_number }}</span>
              </div>

              <div>
                <label class="form-label">Admission Date *</label>
                <input
                  v-model="form.admission_date"
                  type="date"
                  class="form-input"
                  required
                />
                <span v-if="errors.admission_date" class="text-red-600 text-sm">{{ errors.admission_date }}</span>
              </div>

              <div>
                <label class="form-label">Class *</label>
                <select v-model="form.class" class="form-input" required>
                  <option value="">Select Class</option>
                  <option value="Form 1">Form 1</option>
                  <option value="Form 2">Form 2</option>
                  <option value="Form 3">Form 3</option>
                  <option value="Form 4">Form 4</option>
                </select>
                <span v-if="errors.class" class="text-red-600 text-sm">{{ errors.class }}</span>
              </div>

              <div>
                <label class="form-label">Stream</label>
                <input
                  v-model="form.stream"
                  type="text"
                  placeholder="e.g., A, B, C"
                  class="form-input"
                />
              </div>
            </div>
          </div>

          <!-- Guardian Information -->
          <div class="border-b border-gray-200 pb-6">
            <h2 class="text-lg font-semibold text-gray-900 mb-4">Guardian Information</h2>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
              <div>
                <label class="form-label">Guardian Name</label>
                <input
                  v-model="form.guardian_name"
                  type="text"
                  class="form-input"
                />
              </div>

              <div>
                <label class="form-label">Guardian Phone</label>
                <input
                  v-model="form.guardian_phone"
                  type="tel"
                  class="form-input"
                />
              </div>

              <div>
                <label class="form-label">Guardian Email</label>
                <input
                  v-model="form.guardian_email"
                  type="email"
                  class="form-input"
                />
              </div>

              <div>
                <label class="form-label">Relationship</label>
                <select v-model="form.guardian_relationship" class="form-input">
                  <option value="">Select Relationship</option>
                  <option value="parent">Parent</option>
                  <option value="guardian">Guardian</option>
                  <option value="other">Other</option>
                </select>
              </div>
            </div>
          </div>

          <!-- Status -->
          <div>
            <label class="form-label">Status</label>
            <select v-model="form.status" class="form-input">
              <option value="active">Active</option>
              <option value="inactive">Inactive</option>
            </select>
          </div>

          <!-- Form Actions -->
          <div class="flex justify-end space-x-4 pt-6 border-t border-gray-200">
            <Link href="/students" class="btn-secondary">
              Cancel
            </Link>
            <button type="submit" :disabled="submitting" class="btn-primary">
              {{ submitting ? 'Creating...' : 'Create Student' }}
            </button>
          </div>
        </form>
      </div>
    </div>
  </MainLayout>
</template>

<script setup>
import { ref } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import MainLayout from '@/Layouts/MainLayout.vue'
import axios from 'axios'

const form = ref({
  first_name: '',
  last_name: '',
  email: '',
  phone: '',
  date_of_birth: '',
  gender: '',
  admission_number: '',
  admission_date: '',
  class: '',
  stream: '',
  guardian_name: '',
  guardian_phone: '',
  guardian_email: '',
  guardian_relationship: '',
  status: 'active',
})

const errors = ref({})
const submitting = ref(false)

const submitForm = async () => {
  submitting.value = true
  errors.value = {}

  try {
    const response = await axios.post('/api/students', form.value)
    router.visit('/students')
  } catch (error) {
    if (error.response?.data?.errors) {
      errors.value = error.response.data.errors
    } else {
      alert('Error creating student: ' + error.message)
    }
  } finally {
    submitting.value = false
  }
}
</script>
'''
