'''import axios from 'axios'

window.axios = axios

window.axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest'

// Add CSRF token to all requests
const token = document.head.querySelector('meta[name="csrf-token"]')
if (token) {
  window.axios.defaults.headers.common['X-CSRF-TOKEN'] = token.content
} else {
  console.error('CSRF token not found')
}

// Add authorization header if token exists
const authToken = localStorage.getItem('auth_token')
if (authToken) {
  window.axios.defaults.headers.common['Authorization'] = `Bearer ${authToken}`
}

// Response interceptor for handling 401 errors
window.axios.interceptors.response.use(
  response => response,
  error => {
    if (error.response?.status === 401) {
      localStorage.removeItem('auth_token')
      window.location.href = '/login'
    }
    return Promise.reject(error)
  }
)
'''
