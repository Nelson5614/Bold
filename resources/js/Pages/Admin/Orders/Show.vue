<template>
  <AdminLayout>
    <div class="container mx-auto px-4 py-8">
      <!-- Header -->
      <div class="flex justify-between items-center mb-6">
        <div>
          <h1 class="text-2xl sm:text-3xl font-semibold tracking-tight text-gray-900 dark:text-white">Order Details</h1>
          <p class="text-gray-600 dark:text-gray-400">View order information and items</p>
        </div>
        <Link
          :href="route('admin.orders.index')"
          class="bg-gray-900/40 hover:bg-gray-700 text-white px-4 py-2 rounded-lg flex items-center"
        >
          <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
          </svg>
          Back to Orders
        </Link>
      </div>

      <div v-if="$page.props.flash.success" class="mb-6 rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ $page.props.flash.success }}</div>

      <!-- Order Information -->
      <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Order Details -->
        <div class="lg:col-span-2">
          <div class="bg-white dark:bg-gray-800 rounded-2xl ring-1 ring-gray-900/5">
            <div class="p-6">
              <h2 class="text-xl font-semibold text-gray-900 dark:text-white mb-4">Order Information</h2>
              
              <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                  <h3 class="text-lg font-medium text-gray-900 dark:text-white mb-4">General Information</h3>
                  <dl class="space-y-2">
                    <div>
                      <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">Order ID</dt>
                      <dd class="text-sm text-gray-900 dark:text-white">#{{ order.id }}</dd>
                    </div>
                    <div>
                      <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">Status</dt>
                      <dd>
                        <span
                          :class="getStatusClass(order.status)"
                          class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium"
                        >
                          {{ order.status.replace(/_/g, ' ').replace(/^\w/, (c) => c.toUpperCase()) }}
                        </span>
                      </dd>
                    </div>
                    <div>
                      <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">Total Amount</dt>
                      <dd class="text-sm text-gray-900 dark:text-white">{{ formatCurrency(parseFloat(order.total)) }}</dd>
                    </div>
                    <div>
                      <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">Session ID</dt>
                      <dd class="text-sm text-gray-900 dark:text-white">{{ order.session_id }}</dd>
                    </div>
                    <div>
                      <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">Created At</dt>
                      <dd class="text-sm text-gray-900 dark:text-white">{{ new Date(order.created_at).toLocaleDateString() }}</dd>
                    </div>
                  </dl>
                </div>

                <div>
                  <h3 class="text-lg font-medium text-gray-900 dark:text-white mb-4">Customer Information</h3>
                  <dl class="space-y-2">
                    <div>
                      <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">Customer Name</dt>
                      <dd class="text-sm text-gray-900 dark:text-white">{{ order.created_by?.name || 'Unknown' }}</dd>
                    </div>
                    <div>
                      <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">Email</dt>
                      <dd class="text-sm text-gray-900 dark:text-white">{{ order.created_by?.email || '' }}</dd>
                    </div>
                    <div>
                      <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">Customer ID</dt>
                      <dd class="text-sm text-gray-900 dark:text-white">{{ order.created_by?.id || 'N/A' }}</dd>
                    </div>
                  </dl>
                </div>
              </div>

              <!-- Shipping Address -->
              <div class="mt-6">
                <h3 class="text-lg font-medium text-gray-900 dark:text-white mb-4">Shipping Address</h3>
                <div class="bg-gray-50 dark:bg-gray-700 p-4 rounded-lg">
                  <div v-if="order.user_address" class="text-sm text-gray-900 dark:text-white">
                    <p>{{ order.user_address.address }}</p>
                    <p>{{ order.user_address.city }}, {{ order.user_address.state }} {{ order.user_address.zip }}</p>
                    <p>{{ order.user_address.country }}</p>
                  </div>
                  <p v-else class="text-sm text-gray-500 dark:text-gray-400">No shipping address available</p>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Actions -->
        <div class="space-y-6">
          <!-- Card payment (iVeri) -->
          <div v-if="order.payment" class="bg-white rounded-2xl ring-1 ring-gray-900/5 p-6">
            <div class="flex items-center justify-between gap-3 mb-4">
              <h3 class="text-lg font-medium text-gray-900">Card payment</h3>
              <span class="rounded-full px-2.5 py-0.5 text-xs font-medium" :class="paymentBadge[order.payment.status] ?? 'bg-gray-100 text-gray-700'">
                {{ paymentLabel[order.payment.status] ?? order.payment.status }}
              </span>
            </div>
            <dl class="space-y-2 text-sm">
              <div class="flex justify-between gap-4"><dt class="text-gray-500">Reference</dt><dd class="font-mono text-xs">{{ order.payment.transaction_id }}</dd></div>
              <div class="flex justify-between gap-4"><dt class="text-gray-500">Amount</dt><dd>{{ formatCurrency(order.payment.amount) }}</dd></div>
              <template v-if="result">
                <div v-if="result.lite_transactionindex" class="flex justify-between gap-4"><dt class="text-gray-500">iVeri transaction</dt><dd class="font-mono text-xs break-all text-right">{{ result.lite_transactionindex }}</dd></div>
                <div v-if="result.lite_order_authorisationcode" class="flex justify-between gap-4"><dt class="text-gray-500">Auth code</dt><dd class="font-mono text-xs">{{ result.lite_order_authorisationcode }}</dd></div>
                <div v-if="result.lite_result_description" class="flex justify-between gap-4"><dt class="text-gray-500">Bank says</dt><dd class="text-right">{{ result.lite_result_description }}</dd></div>
              </template>
            </dl>
            <p v-if="order.payment.error_message" class="mt-4 rounded-xl bg-amber-50 px-3 py-2 text-xs text-amber-800">{{ order.payment.error_message }}</p>

            <div v-if="order.payment.status === 'awaiting_confirmation'" class="mt-5 border-t border-gray-100 pt-5">
              <p class="text-xs text-gray-500 mb-3">
                Find reference <span class="font-mono">{{ order.payment.transaction_id }}</span> in iVeri BackOffice. Confirm only if it shows as approved for {{ formatPaymentAmount(order.payment) }}.
              </p>
              <div class="grid grid-cols-2 gap-2">
                <button type="button" class="rounded-xl bg-gray-900 px-3 py-2 text-sm font-medium text-white hover:bg-black" @click="confirmPayment">Confirm payment</button>
                <button type="button" class="rounded-xl px-3 py-2 text-sm font-medium text-red-700 ring-1 ring-red-200 hover:bg-red-50" @click="rejectPayment">Reject</button>
              </div>
            </div>
          </div>

          <div class="bg-white dark:bg-gray-800 rounded-2xl ring-1 ring-gray-900/5">
            <div class="p-6">
              <h3 class="text-lg font-medium text-gray-900 dark:text-white mb-4">Actions</h3>
              <div class="space-y-3">
                <Link
                  :href="route('admin.orders.edit', order.id)"
                  class="w-full inline-flex justify-center items-center px-4 py-2 border border-gray-300 dark:border-gray-600 shadow-sm text-sm font-medium rounded-xl text-gray-700 dark:text-gray-300 bg-white dark:bg-gray-700 hover:bg-gray-50 dark:hover:bg-gray-600"
                >
                  <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                  </svg>
                  Edit Order
                </Link>
                <button
                  @click="deleteOrder"
                  class="w-full inline-flex justify-center items-center px-4 py-2 border border-transparent text-sm font-medium rounded-xl text-white bg-red-600 hover:bg-red-700"
                >
                  <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                  </svg>
                  Delete Order
                </button>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Order Items -->
      <div class="mt-6">
        <div class="bg-white dark:bg-gray-800 rounded-2xl ring-1 ring-gray-900/5">
          <div class="p-6">
            <h2 class="text-xl font-semibold text-gray-900 dark:text-white mb-4">Order Items</h2>
            
            <div v-if="order.items && order.items.length > 0">
              <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                  <thead class="bg-gray-50 dark:bg-gray-700">
                    <tr>
                      <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                        Product
                      </th>
                      <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                        Quantity
                      </th>
                      <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                        Price
                      </th>
                      <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                        Total
                      </th>
                    </tr>
                  </thead>
                  <tbody class="bg-white divide-y divide-gray-200 dark:bg-gray-800 dark:divide-gray-700">
                    <tr v-for="item in order.items" :key="item.id" class="hover:bg-gray-50 dark:hover:bg-gray-700">
                      <td class="px-6 py-4 whitespace-nowrap">
                        <div class="text-sm font-medium text-gray-900 dark:text-white">{{ item.product?.title || 'Unknown Product' }}</div>
                        <div class="text-sm text-gray-500 dark:text-gray-400">{{ item.variant_label || '' }}</div>
                      </td>
                      <td class="px-6 py-4 whitespace-nowrap">
                        <div class="text-sm text-gray-900 dark:text-white">{{ item.quantity }}</div>
                      </td>
                      <td class="px-6 py-4 whitespace-nowrap">
                        <div class="text-sm text-gray-900 dark:text-white">{{ formatCurrency(parseFloat(item.unit_price)) }}</div>
                      </td>
                      <td class="px-6 py-4 whitespace-nowrap">
                        <div class="text-sm font-medium text-gray-900 dark:text-white">{{ formatCurrency(parseFloat(item.unit_price) * item.quantity) }}</div>
                      </td>
                    </tr>
                  </tbody>
                </table>
              </div>
            </div>
            <div v-else class="text-center py-8">
              <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4" />
              </svg>
              <h3 class="mt-2 text-sm font-medium text-gray-900 dark:text-white">No items</h3>
              <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">This order doesn't have any items yet.</p>
            </div>
          </div>
        </div>
      </div>
    </div>
  </AdminLayout>
</template>

<script setup>
import AdminLayout from '@/Pages/Components/AdminLAyout.vue';
import { Link, router } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({
  order: Object
});

const result = computed(() => props.order.payment?.callback_data ?? null);
const paymentLabel = {
  pending: 'Not paid yet',
  awaiting_confirmation: 'Check in BackOffice',
  success: 'Paid',
  failed: 'Failed',
  rejected: 'Rejected',
  cancelled: 'Abandoned',
};
const paymentBadge = {
  awaiting_confirmation: 'bg-amber-100 text-amber-800',
  success: 'bg-emerald-100 text-emerald-800',
  failed: 'bg-red-100 text-red-700',
  rejected: 'bg-red-100 text-red-700',
};

const confirmPayment = () => {
  if (confirm('Confirm this payment? Only do this if iVeri BackOffice shows it as approved.')) {
    router.post(route('admin.orders.payment.confirm', props.order.id), {}, { preserveScroll: true });
  }
};
const rejectPayment = () => {
  if (confirm('Reject this payment and cancel the order?')) {
    router.post(route('admin.orders.payment.reject', props.order.id), {}, { preserveScroll: true });
  }
};

const formatCurrency = (amount) => {
  return new Intl.NumberFormat('en-LS', {
    style: 'currency',
    currency: 'LSL',
    minimumFractionDigits: 0
  }).format(amount || 0);
};

// In the currency the card was charged in (what BackOffice shows), not the store's display currency
const formatPaymentAmount = (payment) => {
  return new Intl.NumberFormat('en-ZA', {
    style: 'currency',
    currency: payment.currency || 'LSL',
    minimumFractionDigits: 2
  }).format(payment.amount || 0);
};

const getStatusClass = (status) => {
  const classes = {
    pending: 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900 dark:text-yellow-200',
    processing: 'bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-200',
    completed: 'bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200',
    cancelled: 'bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-200',
    awaiting_confirmation: 'bg-amber-100 text-amber-800',
    paid: 'bg-emerald-100 text-emerald-800',
  };
  return classes[status] || 'bg-gray-100 text-gray-800 dark:bg-gray-900 dark:text-gray-200';
};

const deleteOrder = () => {
  if (confirm('Are you sure you want to delete this order? This action cannot be undone.')) {
    router.delete(route('admin.orders.destroy', props.order.id));
  }
};
</script>
