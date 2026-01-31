'''<template>
  <div class="admin-dashboard">
    <!-- Header -->
    <div class="dashboard-header">
      <h1>Admin Dashboard</h1>
      <div class="header-actions">
        <button @click="refreshData" class="btn btn-secondary">
          <i class="fas fa-sync"></i> Refresh
        </button>
      </div>
    </div>

    <!-- Key Metrics -->
    <div class="metrics-grid">
      <div class="metric-card">
        <div class="metric-icon" style="background: #4CAF50;">
          <i class="fas fa-building"></i>
        </div>
        <div class="metric-content">
          <h3>Total Tenants</h3>
          <p class="metric-value">{{ stats.totalTenants }}</p>
          <small>{{ stats.activeTenants }} active</small>
        </div>
      </div>

      <div class="metric-card">
        <div class="metric-icon" style="background: #2196F3;">
          <i class="fas fa-users"></i>
        </div>
        <div class="metric-content">
          <h3>Total Students</h3>
          <p class="metric-value">{{ stats.totalStudents }}</p>
          <small>Across all schools</small>
        </div>
      </div>

      <div class="metric-card">
        <div class="metric-icon" style="background: #FF9800;">
          <i class="fas fa-dollar-sign"></i>
        </div>
        <div class="metric-content">
          <h3>Monthly Revenue</h3>
          <p class="metric-value">${{ stats.monthlyRevenue }}</p>
          <small>From subscriptions</small>
        </div>
      </div>

      <div class="metric-card">
        <div class="metric-icon" style="background: #9C27B0;">
          <i class="fas fa-credit-card"></i>
        </div>
        <div class="metric-content">
          <h3>Pending Payments</h3>
          <p class="metric-value">{{ stats.pendingPayments }}</p>
          <small>Awaiting reconciliation</small>
        </div>
      </div>
    </div>

    <!-- Tabs -->
    <div class="tabs">
      <button 
        v-for="tab in tabs" 
        :key="tab"
        @click="activeTab = tab"
        :class="['tab-btn', { active: activeTab === tab }]"
      >
        {{ tab }}
      </button>
    </div>

    <!-- Tab Content -->
    <div class="tab-content">
      <!-- Tenants Tab -->
      <div v-if="activeTab === 'Tenants'" class="tab-pane">
        <div class="section-header">
          <h2>Manage Tenants</h2>
          <button @click="showNewTenantModal = true" class="btn btn-primary">
            <i class="fas fa-plus"></i> New Tenant
          </button>
        </div>

        <table class="data-table">
          <thead>
            <tr>
              <th>School Name</th>
              <th>Subdomain</th>
              <th>Plan</th>
              <th>Status</th>
              <th>Students</th>
              <th>Subscription</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="tenant in tenants" :key="tenant.id">
              <td>{{ tenant.name }}</td>
              <td><code>{{ tenant.slug }}.schoolhub.io</code></td>
              <td>{{ tenant.subscription_plan?.name }}</td>
              <td>
                <span :class="['badge', `badge-${tenant.status}`]">
                  {{ tenant.status }}
                </span>
              </td>
              <td>{{ tenant.students_count }}</td>
              <td>
                <span :class="['badge', `badge-${tenant.subscription_status}`]">
                  {{ tenant.subscription_status }}
                </span>
              </td>
              <td>
                <button @click="editTenant(tenant)" class="btn-small btn-info">
                  Edit
                </button>
                <button @click="viewTenantDetails(tenant)" class="btn-small btn-secondary">
                  View
                </button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Subscriptions Tab -->
      <div v-if="activeTab === 'Subscriptions'" class="tab-pane">
        <div class="section-header">
          <h2>Subscription Management</h2>
        </div>

        <div class="subscription-stats">
          <div class="stat-box">
            <h4>Active Subscriptions</h4>
            <p class="stat-value">{{ subscriptionStats.active }}</p>
          </div>
          <div class="stat-box">
            <h4>Past Due</h4>
            <p class="stat-value">{{ subscriptionStats.pastDue }}</p>
          </div>
          <div class="stat-box">
            <h4>Canceled</h4>
            <p class="stat-value">{{ subscriptionStats.canceled }}</p>
          </div>
          <div class="stat-box">
            <h4>Trials</h4>
            <p class="stat-value">{{ subscriptionStats.trials }}</p>
          </div>
        </div>

        <table class="data-table">
          <thead>
            <tr>
              <th>School</th>
              <th>Plan</th>
              <th>Status</th>
              <th>Current Period</th>
              <th>Next Billing</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="sub in subscriptions" :key="sub.id">
              <td>{{ sub.tenant?.name }}</td>
              <td>{{ sub.plan?.name }}</td>
              <td>
                <span :class="['badge', `badge-${sub.status}`]">
                  {{ sub.status }}
                </span>
              </td>
              <td>
                {{ formatDate(sub.current_period_start) }} - {{ formatDate(sub.current_period_end) }}
              </td>
              <td>{{ formatDate(sub.current_period_end) }}</td>
              <td>
                <button @click="manageSubscription(sub)" class="btn-small btn-primary">
                  Manage
                </button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Invoices Tab -->
      <div v-if="activeTab === 'Invoices'" class="tab-pane">
        <div class="section-header">
          <h2>Platform Invoices</h2>
        </div>

        <div class="filter-bar">
          <select v-model="invoiceFilter.status" class="form-control">
            <option value="">All Status</option>
            <option value="paid">Paid</option>
            <option value="open">Open</option>
            <option value="past_due">Past Due</option>
          </select>
          <input 
            v-model="invoiceFilter.search" 
            type="text" 
            placeholder="Search invoice..." 
            class="form-control"
          >
        </div>

        <table class="data-table">
          <thead>
            <tr>
              <th>Invoice #</th>
              <th>School</th>
              <th>Amount</th>
              <th>Status</th>
              <th>Issued Date</th>
              <th>Due Date</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="invoice in filteredInvoices" :key="invoice.id">
              <td>{{ invoice.invoice_number }}</td>
              <td>{{ invoice.tenant?.name }}</td>
              <td>${{ invoice.amount }}</td>
              <td>
                <span :class="['badge', `badge-${invoice.status}`]">
                  {{ invoice.status }}
                </span>
              </td>
              <td>{{ formatDate(invoice.issued_date) }}</td>
              <td>{{ formatDate(invoice.due_date) }}</td>
              <td>
                <button @click="viewInvoice(invoice)" class="btn-small btn-info">
                  View
                </button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Analytics Tab -->
      <div v-if="activeTab === 'Analytics'" class="tab-pane">
        <div class="section-header">
          <h2>Platform Analytics</h2>
        </div>

        <div class="analytics-grid">
          <div class="chart-container">
            <h3>Revenue Trend</h3>
            <canvas id="revenueChart"></canvas>
          </div>

          <div class="chart-container">
            <h3>Tenant Growth</h3>
            <canvas id="tenantChart"></canvas>
          </div>

          <div class="chart-container">
            <h3>Subscription Distribution</h3>
            <canvas id="subscriptionChart"></canvas>
          </div>

          <div class="chart-container">
            <h3>Feature Usage</h3>
            <canvas id="featureChart"></canvas>
          </div>
        </div>
      </div>
    </div>

    <!-- New Tenant Modal -->
    <div v-if="showNewTenantModal" class="modal">
      <div class="modal-content">
        <div class="modal-header">
          <h2>Create New Tenant</h2>
          <button @click="showNewTenantModal = false" class="close-btn">&times;</button>
        </div>

        <form @submit.prevent="createTenant" class="form">
          <div class="form-group">
            <label>School Name</label>
            <input v-model="newTenant.name" type="text" required class="form-control">
          </div>

          <div class="form-group">
            <label>Subdomain</label>
            <input v-model="newTenant.slug" type="text" required class="form-control">
            <small>{{ newTenant.slug }}.schoolhub.io</small>
          </div>

          <div class="form-group">
            <label>Admin Email</label>
            <input v-model="newTenant.admin_email" type="email" required class="form-control">
          </div>

          <div class="form-group">
            <label>Subscription Plan</label>
            <select v-model="newTenant.plan_id" required class="form-control">
              <option value="">Select Plan</option>
              <option v-for="plan in plans" :key="plan.id" :value="plan.id">
                {{ plan.name }} - ${{ plan.price_monthly }}/month
              </option>
            </select>
          </div>

          <div class="form-actions">
            <button type="submit" class="btn btn-primary">Create Tenant</button>
            <button type="button" @click="showNewTenantModal = false" class="btn btn-secondary">
              Cancel
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
</template>

<script>
export default {
  name: 'AdminDashboard',
  data() {
    return {
      activeTab: 'Tenants',
      tabs: ['Tenants', 'Subscriptions', 'Invoices', 'Analytics'],
      
      stats: {
        totalTenants: 0,
        activeTenants: 0,
        totalStudents: 0,
        monthlyRevenue: 0,
        pendingPayments: 0,
      },

      tenants: [],
      subscriptions: [],
      invoices: [],
      plans: [],

      subscriptionStats: {
        active: 0,
        pastDue: 0,
        canceled: 0,
        trials: 0,
      },

      invoiceFilter: {
        status: '',
        search: '',
      },

      showNewTenantModal: false,
      newTenant: {
        name: '',
        slug: '',
        admin_email: '',
        plan_id: '',
      },
    };
  },

  computed: {
    filteredInvoices() {
      return this.invoices.filter(invoice => {
        const statusMatch = !this.invoiceFilter.status || invoice.status === this.invoiceFilter.status;
        const searchMatch = !this.invoiceFilter.search || 
          invoice.invoice_number.includes(this.invoiceFilter.search) ||
          invoice.tenant?.name.toLowerCase().includes(this.invoiceFilter.search.toLowerCase());
        
        return statusMatch && searchMatch;
      });
    },
  },

  methods: {
    async loadDashboardData() {
      try {
        const response = await fetch('/api/admin/dashboard', {
          headers: {
            'Authorization': `Bearer ${this.$page.props.auth.token}`,
          },
        });

        const data = await response.json();
        this.stats = data.stats;
        this.tenants = data.tenants;
        this.subscriptions = data.subscriptions;
        this.invoices = data.invoices;
        this.plans = data.plans;
        this.subscriptionStats = data.subscriptionStats;
      } catch (error) {
        console.error('Error loading dashboard data:', error);
      }
    },

    async createTenant() {
      try {
        const response = await fetch('/api/admin/tenants', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'Authorization': `Bearer ${this.$page.props.auth.token}`,
          },
          body: JSON.stringify(this.newTenant),
        });

        if (response.ok) {
          this.showNewTenantModal = false;
          this.loadDashboardData();
          alert('Tenant created successfully!');
        } else {
          alert('Error creating tenant');
        }
      } catch (error) {
        console.error('Error creating tenant:', error);
      }
    },

    editTenant(tenant) {
      // Navigate to edit tenant page
      window.location.href = `/admin/tenants/${tenant.id}/edit`;
    },

    viewTenantDetails(tenant) {
      // Navigate to tenant details page
      window.location.href = `/admin/tenants/${tenant.id}`;
    },

    manageSubscription(subscription) {
      // Navigate to subscription management page
      window.location.href = `/admin/subscriptions/${subscription.id}`;
    },

    viewInvoice(invoice) {
      // Navigate to invoice details page
      window.location.href = `/admin/invoices/${invoice.id}`;
    },

    refreshData() {
      this.loadDashboardData();
    },

    formatDate(date) {
      return new Date(date).toLocaleDateString();
    },
  },

  mounted() {
    this.loadDashboardData();
  },
};
</script>

<style scoped>
.admin-dashboard {
  padding: 20px;
  background: #f5f5f5;
}

.dashboard-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 30px;
}

.dashboard-header h1 {
  margin: 0;
  font-size: 28px;
  color: #333;
}

.metrics-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
  gap: 20px;
  margin-bottom: 30px;
}

.metric-card {
  background: white;
  border-radius: 8px;
  padding: 20px;
  display: flex;
  align-items: center;
  gap: 15px;
  box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.metric-icon {
  width: 60px;
  height: 60px;
  border-radius: 8px;
  display: flex;
  align-items: center;
  justify-content: center;
  color: white;
  font-size: 24px;
}

.metric-content h3 {
  margin: 0 0 5px 0;
  font-size: 14px;
  color: #666;
  font-weight: 500;
}

.metric-value {
  margin: 0;
  font-size: 28px;
  font-weight: bold;
  color: #333;
}

.metric-content small {
  color: #999;
  font-size: 12px;
}

.tabs {
  display: flex;
  gap: 10px;
  margin-bottom: 20px;
  border-bottom: 2px solid #ddd;
}

.tab-btn {
  padding: 12px 20px;
  background: none;
  border: none;
  cursor: pointer;
  font-size: 14px;
  font-weight: 500;
  color: #666;
  border-bottom: 3px solid transparent;
  transition: all 0.3s;
}

.tab-btn.active {
  color: #2196F3;
  border-bottom-color: #2196F3;
}

.tab-content {
  background: white;
  border-radius: 8px;
  padding: 20px;
  box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.section-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 20px;
}

.section-header h2 {
  margin: 0;
  font-size: 20px;
  color: #333;
}

.data-table {
  width: 100%;
  border-collapse: collapse;
}

.data-table thead {
  background: #f9f9f9;
}

.data-table th {
  padding: 12px;
  text-align: left;
  font-weight: 600;
  color: #333;
  border-bottom: 2px solid #ddd;
}

.data-table td {
  padding: 12px;
  border-bottom: 1px solid #eee;
}

.badge {
  display: inline-block;
  padding: 4px 8px;
  border-radius: 4px;
  font-size: 12px;
  font-weight: 500;
}

.badge-active {
  background: #c8e6c9;
  color: #2e7d32;
}

.badge-trial {
  background: #fff9c4;
  color: #f57f17;
}

.badge-suspended {
  background: #ffccbc;
  color: #d84315;
}

.badge-canceled {
  background: #f5f5f5;
  color: #666;
}

.btn-small {
  padding: 6px 12px;
  margin-right: 5px;
  border: none;
  border-radius: 4px;
  cursor: pointer;
  font-size: 12px;
  font-weight: 500;
}

.btn-info {
  background: #2196F3;
  color: white;
}

.btn-secondary {
  background: #757575;
  color: white;
}

.modal {
  position: fixed;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  background: rgba(0,0,0,0.5);
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 1000;
}

.modal-content {
  background: white;
  border-radius: 8px;
  width: 90%;
  max-width: 500px;
  max-height: 90vh;
  overflow-y: auto;
}

.modal-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 20px;
  border-bottom: 1px solid #eee;
}

.modal-header h2 {
  margin: 0;
  font-size: 20px;
}

.close-btn {
  background: none;
  border: none;
  font-size: 24px;
  cursor: pointer;
  color: #666;
}

.form {
  padding: 20px;
}

.form-group {
  margin-bottom: 15px;
}

.form-group label {
  display: block;
  margin-bottom: 5px;
  font-weight: 500;
  color: #333;
}

.form-control {
  width: 100%;
  padding: 10px;
  border: 1px solid #ddd;
  border-radius: 4px;
  font-size: 14px;
}

.form-actions {
  display: flex;
  gap: 10px;
  justify-content: flex-end;
  margin-top: 20px;
}

.btn {
  padding: 10px 20px;
  border: none;
  border-radius: 4px;
  cursor: pointer;
  font-weight: 500;
  transition: all 0.3s;
}

.btn-primary {
  background: #2196F3;
  color: white;
}

.btn-primary:hover {
  background: #1976D2;
}

.btn-secondary {
  background: #757575;
  color: white;
}

.analytics-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
  gap: 20px;
}

.chart-container {
  background: #f9f9f9;
  border-radius: 8px;
  padding: 15px;
}

.chart-container h3 {
  margin-top: 0;
  font-size: 16px;
  color: #333;
}
</style>'''
