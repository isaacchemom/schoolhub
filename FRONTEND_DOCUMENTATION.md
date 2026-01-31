# Frontend Documentation - SchoolHub Vue.js + Inertia.js

## Overview

The SchoolHub frontend is built with **Vue 3**, **Inertia.js**, and **Tailwind CSS**. It provides a modern, responsive user interface for managing students, fees, invoices, payments, and exams.

## Project Structure

```
resources/
├── js/
│   ├── app.js                 # Main entry point
│   ├── bootstrap.js           # Axios configuration
│   ├── pwa-init.js           # PWA initialization
│   ├── Layouts/
│   │   └── MainLayout.vue     # Main layout wrapper
│   ├── Components/
│   │   ├── NavLink.vue        # Navigation link component
│   │   ├── Button.vue         # Reusable button
│   │   ├── Modal.vue          # Modal dialog
│   │   ├── Alert.vue          # Alert component
│   │   └── Pagination.vue     # Pagination component
│   └── Pages/
│       ├── Dashboard.vue      # Dashboard page
│       ├── Students/
│       │   ├── Index.vue      # Students list
│       │   ├── Create.vue     # Create student
│       │   └── Edit.vue       # Edit student
│       ├── Invoices/
│       │   ├── Index.vue      # Invoices list
│       │   ├── Create.vue     # Create invoice
│       │   └── View.vue       # View invoice
│       ├── Payments/
│       │   ├── Index.vue      # Payments list
│       │   ├── Create.vue     # Record payment
│       │   └── View.vue       # View payment
│       ├── Exams/
│       │   ├── Index.vue      # Exams list
│       │   ├── Create.vue     # Schedule exam
│       │   └── Marks.vue      # Record marks
│       ├── Reports/
│       │   ├── Index.vue      # Reports dashboard
│       │   ├── FeesCollection.vue
│       │   ├── StudentPerformance.vue
│       │   └── ExamAnalysis.vue
│       └── Auth/
│           ├── Login.vue      # Login page
│           ├── Register.vue   # Registration
│           └── ForgotPassword.vue
├── css/
│   └── app.css               # Tailwind CSS
└── views/
    └── app.blade.php         # HTML template
```

## Layout System

### MainLayout.vue

The main layout component provides:
- **Navigation Bar** - Top navigation with menu links
- **User Menu** - Profile and logout options
- **Mobile Menu** - Responsive menu for mobile devices
- **Footer** - Footer with links
- **Slot** - Content area for pages

```vue
<template>
  <MainLayout>
    <!-- Page content goes here -->
  </MainLayout>
</template>
```

## Page Components

### Students Module

#### Students/Index.vue
Displays a list of all students with:
- Search functionality
- Filtering by class and status
- Pagination
- Quick actions (View, Edit, Delete)

**Features:**
```javascript
- Real-time search
- Multiple filters
- Responsive table
- Bulk actions support
- Balance display
```

#### Students/Create.vue
Form to add a new student with:
- Personal information fields
- Academic information
- Guardian information
- Form validation
- Error handling

**Form Sections:**
```
1. Personal Information
   - First/Last Name
   - Email, Phone
   - Date of Birth, Gender

2. Academic Information
   - Admission Number
   - Admission Date
   - Class, Stream

3. Guardian Information
   - Guardian Name
   - Contact Details
   - Relationship
```

### Invoices Module

#### Invoices/Index.vue
Displays all invoices with:
- Summary cards (Total, Paid, Unpaid, Overdue)
- Advanced filtering
- Invoice status tracking
- PDF download option

**Summary Metrics:**
```javascript
- Total Invoices
- Total Paid Amount
- Total Unpaid Amount
- Total Overdue Amount
```

### Payments Module

#### Payments/Index.vue
Tracks all payments with:
- Payment summary cards
- Payment method filtering
- Status tracking
- Transaction details

**Payment Methods Supported:**
```javascript
- M-Pesa
- Bank Transfer
- Cash
- Cheque
```

### Exams Module

#### Exams/Index.vue
Manages exams with:
- Exam listing
- Status tracking (Active, Published, Closed)
- Term filtering
- Quick access to marks recording

## Components

### NavLink.vue
Navigation link component with active state highlighting.

```vue
<NavLink href="/dashboard" :active="route().current('dashboard')">
  Dashboard
</NavLink>
```

### Button Styles

The application uses Tailwind CSS classes for styling:

```css
/* Primary Button */
.btn-primary {
  @apply bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded;
}

/* Secondary Button */
.btn-secondary {
  @apply bg-gray-600 hover:bg-gray-700 text-white font-bold py-2 px-4 rounded;
}

/* Danger Button */
.btn-danger {
  @apply bg-red-600 hover:bg-red-700 text-white font-bold py-2 px-4 rounded;
}

/* Form Input */
.form-input {
  @apply w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent;
}

/* Form Label */
.form-label {
  @apply block text-sm font-medium text-gray-700 mb-2;
}

/* Table Header */
.table-header {
  @apply px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider;
}

/* Table Cell */
.table-cell {
  @apply px-6 py-4 whitespace-nowrap text-sm text-gray-900;
}
```

## State Management

The application uses Vue 3 Composition API with:
- `ref()` for reactive state
- `computed()` for derived state
- `onMounted()` for lifecycle hooks

```javascript
const students = ref([])
const loading = ref(true)
const searchQuery = ref('')

const filteredStudents = computed(() => {
  return students.value.filter(student => {
    // Filter logic
  })
})

onMounted(async () => {
  // Load data
})
```

## API Integration

All API calls use **Axios** configured in `bootstrap.js`:

```javascript
// GET request
const response = await axios.get('/api/students')

// POST request
const response = await axios.post('/api/students', formData)

// PUT request
const response = await axios.put(`/api/students/${id}`, formData)

// DELETE request
const response = await axios.delete(`/api/students/${id}`)
```

## Form Handling

Forms use Inertia.js `useForm()` hook for submission:

```javascript
import { useForm } from '@inertiajs/vue3'

const form = useForm({
  first_name: '',
  last_name: '',
  email: '',
})

const submit = () => {
  form.post('/api/students', {
    onSuccess: () => {
      // Handle success
    },
    onError: (errors) => {
      // Handle errors
    },
  })
}
```

## Routing

Routes are defined in `routes/web.php` and accessed via Inertia:

```javascript
import { Link, router } from '@inertiajs/vue3'

// Navigate using Link component
<Link href="/students">Students</Link>

// Navigate using router
router.visit('/students')
router.post('/logout')
```

## Data Formatting

### Currency Formatting

```javascript
const formatCurrency = (value) => {
  return new Intl.NumberFormat('en-US', {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2,
  }).format(value)
}

// Usage
{{ formatCurrency(1000) }} // Output: 1,000.00
```

### Date Formatting

```javascript
const formatDate = (date) => {
  return new Date(date).toLocaleDateString('en-US', {
    year: 'numeric',
    month: 'short',
    day: 'numeric',
  })
}

// Usage
{{ formatDate(invoice.due_date) }} // Output: Jan 31, 2024
```

## Responsive Design

The application is fully responsive using Tailwind CSS breakpoints:

```vue
<!-- Hidden on mobile, visible on desktop -->
<div class="hidden md:flex">
  Desktop content
</div>

<!-- Visible on mobile, hidden on desktop -->
<div class="md:hidden">
  Mobile content
</div>

<!-- Responsive grid -->
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
  <!-- Content -->
</div>
```

## PWA Features

The frontend includes PWA support:

1. **Service Worker Registration** - Handles offline functionality
2. **Web App Manifest** - Enables installation on home screen
3. **Offline Support** - Core pages work without internet

```javascript
// PWA initialization in app.js
if ('serviceWorker' in navigator) {
  window.addEventListener('load', () => {
    navigator.serviceWorker.register('/service-worker.js')
  })
}
```

## Performance Optimization

### Code Splitting
Pages are lazy-loaded using dynamic imports:

```javascript
const Dashboard = defineAsyncComponent(() => 
  import('@/Pages/Dashboard.vue')
)
```

### Image Optimization
Images should be optimized before use:
- Use WebP format when possible
- Implement lazy loading for images
- Use responsive image sizes

### Caching
- Browser caching via Service Worker
- API response caching with Axios
- Local storage for user preferences

## Accessibility

The application follows WCAG guidelines:

- Semantic HTML elements
- ARIA labels for interactive elements
- Keyboard navigation support
- Color contrast compliance
- Focus indicators

```vue
<!-- Semantic form -->
<form @submit.prevent="submit">
  <label for="email" class="form-label">Email</label>
  <input id="email" type="email" class="form-input" />
</form>
```

## Error Handling

Global error handling with Axios interceptors:

```javascript
axios.interceptors.response.use(
  response => response,
  error => {
    if (error.response?.status === 401) {
      // Handle unauthorized
      router.visit('/login')
    }
    return Promise.reject(error)
  }
)
```

## Testing

Component testing with Vue Test Utils:

```javascript
import { mount } from '@vue/test-utils'
import StudentIndex from '@/Pages/Students/Index.vue'

describe('StudentIndex', () => {
  it('renders student list', () => {
    const wrapper = mount(StudentIndex)
    expect(wrapper.find('table').exists()).toBe(true)
  })
})
```

## Build and Deployment

### Development

```bash
npm install
npm run dev
```

### Production Build

```bash
npm run build
```

### Deployment

The built assets are in `public/build/` and should be deployed with the Laravel application.

## Browser Support

- Chrome (latest)
- Firefox (latest)
- Safari (latest)
- Edge (latest)
- Mobile browsers (iOS Safari, Chrome Mobile)

## Troubleshooting

### Common Issues

**1. Components not rendering**
- Check if component is imported correctly
- Verify component name matches file name
- Check for syntax errors in template

**2. API calls failing**
- Verify API endpoint URL
- Check CSRF token in headers
- Review browser console for errors

**3. Styling not applied**
- Ensure Tailwind CSS is compiled
- Check class names are correct
- Clear browser cache

**4. Routing issues**
- Verify route is defined in `routes/web.php`
- Check Link href matches route
- Review Inertia middleware setup

## Resources

- [Vue 3 Documentation](https://vuejs.org/)
- [Inertia.js Documentation](https://inertiajs.com/)
- [Tailwind CSS Documentation](https://tailwindcss.com/)
- [Axios Documentation](https://axios-http.com/)
'''
