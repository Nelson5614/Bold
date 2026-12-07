<template>
  <AdminLayout>
    <Head title="Dashboard" />

    <!-- Greeting -->
    <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4 mb-8">
      <div>
        <h1 class="text-2xl sm:text-3xl font-semibold tracking-tight">{{ greeting }}, {{ firstName }}</h1>
        <p class="mt-1 text-sm text-gray-500">Here's how Bold Couture is doing today.</p>
      </div>
      <div class="flex gap-2">
        <Link :href="route('admin.orders.index')" class="rounded-xl bg-white px-4 py-2 text-sm font-medium text-gray-700 ring-1 ring-gray-200 hover:ring-gray-300 transition">
          View orders
        </Link>
      </div>
    </div>

    <!-- KPI cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 mb-6">
      <div class="relative overflow-hidden rounded-2xl bg-gray-900 p-6 text-white">
        <div class="absolute -right-6 -top-6 h-28 w-28 rounded-full bg-white/5" />
        <div class="absolute -right-2 bottom-0 h-16 w-16 rounded-full bg-white/5" />
        <p class="text-sm text-gray-300">Revenue this month</p>
        <p class="mt-3 text-3xl font-semibold tracking-tight">{{ formatMoney(statistics.revenueThisMonth) }}</p>
        <p class="mt-2 text-xs text-gray-400">{{ formatMoney(yearRevenue) }} so far this year</p>
      </div>

      <div v-for="card in kpis" :key="card.label" class="rounded-2xl bg-white p-6 ring-1 ring-gray-900/5">
        <div class="flex items-center justify-between">
          <p class="text-sm text-gray-500">{{ card.label }}</p>
          <span class="flex h-9 w-9 items-center justify-center rounded-xl" :class="card.tint">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" :d="card.icon" /></svg>
          </span>
        </div>
        <p class="mt-3 text-3xl font-semibold tracking-tight">{{ card.value }}</p>
        <p class="mt-2 text-xs text-gray-400">{{ card.hint }}</p>
      </div>
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-4 mb-6">
      <!-- Revenue chart -->
      <div class="xl:col-span-2 rounded-2xl bg-white p-6 ring-1 ring-gray-900/5">
        <div class="flex items-start justify-between mb-6">
          <div>
            <h2 class="font-semibold">Revenue</h2>
            <p class="text-sm text-gray-500">Completed orders, {{ currentYear }}</p>
          </div>
          <p class="text-sm font-medium">{{ formatMoney(yearRevenue) }}</p>
        </div>
        <div class="flex h-56 items-end gap-2 sm:gap-3">
          <div v-for="(revenue, index) in monthlyRevenue" :key="index" class="group flex h-full flex-1 flex-col items-center gap-2">
            <div class="relative flex w-full flex-1 items-end">
              <div
                class="w-full rounded-lg transition-colors"
                :class="index === currentMonth ? 'bg-gray-900' : 'bg-gray-200 group-hover:bg-gray-300'"
                :style="{ height: Math.max((Number(revenue) / maxRevenue) * 100, 3) + '%' }"
              />
              <span class="pointer-events-none absolute -top-8 left-1/2 -translate-x-1/2 whitespace-nowrap rounded-lg bg-gray-900 px-2 py-1 text-xs text-white opacity-0 transition group-hover:opacity-100">
                {{ formatMoney(revenue) }}
              </span>
            </div>
            <span class="text-[11px]" :class="index === currentMonth ? 'font-semibold text-gray-900' : 'text-gray-400'">{{ months[index] }}</span>
          </div>
        </div>
      </div>

      <!-- Order status -->
      <div class="rounded-2xl bg-white p-6 ring-1 ring-gray-900/5">
        <div class="mb-6">
          <h2 class="font-semibold">Order status</h2>
          <p class="text-sm text-gray-500">{{ totalStatusOrders }} orders in total</p>
        </div>
        <ul class="space-y-5">
          <li v-for="(count, status) in orderStatusCounts" :key="status">
            <div class="flex items-center justify-between text-sm mb-2">
              <span class="flex items-center gap-2 capitalize text-gray-700">
                <span class="h-2 w-2 rounded-full" :class="statusStyles(status).dot" />
                {{ status }}
              </span>
              <span class="font-medium">{{ count }}</span>
            </div>
            <div class="h-1.5 rounded-full bg-gray-100">
              <div class="h-1.5 rounded-full transition-all" :class="statusStyles(status).dot" :style="{ width: percentOf(count) + '%' }" />
            </div>
          </li>
        </ul>
      </div>
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-2 gap-4 mb-6">
      <!-- Recent orders -->
      <div class="rounded-2xl bg-white ring-1 ring-gray-900/5">
        <div class="flex items-center justify-between px-6 pt-6 pb-4">
          <div>
            <h2 class="font-semibold">Recent orders</h2>
            <p class="text-sm text-gray-500">Last 7 days</p>
          </div>
          <Link :href="route('admin.orders.index')" class="text-sm font-medium text-gray-500 hover:text-gray-900">View all →</Link>
        </div>
        <ul v-if="recentOrders.length > 0" class="divide-y divide-gray-100">
          <li v-for="order in recentOrders" :key="order.id">
            <Link :href="route('admin.orders.show', order.id)" class="flex items-center gap-4 px-6 py-3.5 hover:bg-gray-50 transition-colors">
              <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-gray-100 text-xs font-semibold text-gray-600">
                {{ (order.user?.name || '?').charAt(0).toUpperCase() }}
              </span>
              <div class="min-w-0 flex-1">
                <p class="text-sm font-medium truncate">{{ order.user ? order.user.name : 'Guest' }}</p>
                <p class="text-xs text-gray-400">Order #{{ order.id }} · {{ formatDate(order.created_at) }}</p>
              </div>
              <div class="text-right">
                <p class="text-sm font-medium">{{ formatMoney(order.total) }}</p>
                <span class="mt-0.5 inline-block rounded-full px-2 py-0.5 text-[11px] font-medium capitalize" :class="statusStyles(order.status).pill">
                  {{ order.status }}
                </span>
              </div>
            </Link>
          </li>
        </ul>
        <p v-else class="px-6 pb-8 pt-4 text-center text-sm text-gray-400">No orders in the last 7 days</p>
      </div>

      <!-- Low stock -->
      <div class="rounded-2xl bg-white ring-1 ring-gray-900/5">
        <div class="flex items-center justify-between px-6 pt-6 pb-4">
          <div>
            <h2 class="font-semibold">Low stock</h2>
            <p class="text-sm text-gray-500">Fewer than 10 left</p>
          </div>
          <Link :href="route('admin.products.index')" class="text-sm font-medium text-gray-500 hover:text-gray-900">Manage →</Link>
        </div>
        <ul v-if="lowStockProducts.length > 0" class="divide-y divide-gray-100">
          <li v-for="product in lowStockProducts" :key="product.id" class="flex items-center gap-4 px-6 py-3.5">
            <div class="min-w-0 flex-1">
              <p class="text-sm font-medium truncate">{{ product.title }}</p>
              <p class="text-xs text-gray-400">{{ product.collection?.name || 'No collection' }}</p>
            </div>
            <span
              class="rounded-full px-2.5 py-1 text-xs font-medium"
              :class="product.quantity <= 3 ? 'bg-red-50 text-red-700' : 'bg-yellow-50 text-yellow-700'"
            >
              {{ product.quantity }} left
            </span>
          </li>
        </ul>
        <p v-else class="px-6 pb-8 pt-4 text-center text-sm text-gray-400">Everything is well stocked</p>
      </div>
    </div>

    <!-- Top sellers -->
    <div class="rounded-2xl bg-white p-6 ring-1 ring-gray-900/5">
      <div class="mb-5">
        <h2 class="font-semibold">Top sellers</h2>
        <p class="text-sm text-gray-500">By units sold</p>
      </div>
      <div v-if="topSellingProducts.length > 0" class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3">
        <div v-for="(item, index) in topSellingProducts" :key="item.product_id" class="rounded-xl bg-gray-50 p-4">
          <p class="text-xs font-medium text-gray-400">#{{ index + 1 }}</p>
          <p class="mt-2 text-sm font-medium truncate">{{ item.product?.title || 'Unknown' }}</p>
          <p class="text-xs text-gray-500">{{ item.total_sold }} sold</p>
        </div>
      </div>
      <p v-else class="py-4 text-center text-sm text-gray-400">No sales yet. Top sellers will appear here.</p>
    </div>
  </AdminLayout>
</template>

<script setup>
import { computed } from "vue";
import { Head, Link, usePage } from "@inertiajs/vue3";
import AdminLayout from "@/Pages/Components/AdminLAyout.vue";

const props = defineProps({
  statistics: Object,
  recentOrders: Array,
  lowStockProducts: Array,
  monthlyRevenue: Array,
  orderStatusCounts: Object,
  topSellingProducts: Array,
});

const months = ["Jan", "Feb", "Mar", "Apr", "May", "Jun", "Jul", "Aug", "Sep", "Oct", "Nov", "Dec"];
const now = new Date();
const currentYear = now.getFullYear();
const currentMonth = now.getMonth();

const firstName = computed(() => usePage().props.auth.user.name.split(" ")[0]);
const greeting = computed(() => {
  const hour = now.getHours();
  if (hour < 12) return "Good morning";
  if (hour < 18) return "Good afternoon";
  return "Good evening";
});

const yearRevenue = computed(() => props.monthlyRevenue.reduce((sum, value) => sum + Number(value || 0), 0));
const maxRevenue = computed(() => Math.max(...props.monthlyRevenue.map(Number), 1));
const totalStatusOrders = computed(() => Object.values(props.orderStatusCounts).reduce((sum, value) => sum + value, 0));
const percentOf = (count) => (totalStatusOrders.value ? (count / totalStatusOrders.value) * 100 : 0);

const kpis = computed(() => [
  {
    label: "Orders",
    value: props.statistics.totalOrders,
    hint: `${props.statistics.ordersThisMonth} this month`,
    tint: "bg-blue-50 text-blue-600",
    icon: "M15.75 10.5V6a3.75 3.75 0 10-7.5 0v4.5m11.356-1.993l1.263 12c.07.665-.45 1.243-1.119 1.243H4.25a1.125 1.125 0 01-1.12-1.243l1.264-12A1.125 1.125 0 015.513 7.5h12.974c.576 0 1.059.435 1.119 1.007z",
  },
  {
    label: "Customers",
    value: props.statistics.totalUsers,
    hint: `${props.statistics.newUsersThisMonth} new this month`,
    tint: "bg-rose-50 text-rose-600",
    icon: "M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0z",
  },
  {
    label: "Products",
    value: props.statistics.totalProducts,
    hint: `${props.lowStockProducts.length} running low`,
    tint: "bg-emerald-50 text-emerald-600",
    icon: "M20.25 7.5l-.625 10.632a2.25 2.25 0 01-2.247 2.118H6.622a2.25 2.25 0 01-2.247-2.118L3.75 7.5M10 11.25h4M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125z",
  },
]);

const formatMoney = (amount) =>
  "M " + Number(amount || 0).toLocaleString("en-US", { minimumFractionDigits: 2, maximumFractionDigits: 2 });

const formatDate = (date) => new Date(date).toLocaleDateString("en-GB", { day: "numeric", month: "short" });

const statusStyles = (status) =>
  ({
    pending: { dot: "bg-yellow-400", pill: "bg-yellow-50 text-yellow-700" },
    processing: { dot: "bg-blue-500", pill: "bg-blue-50 text-blue-700" },
    shipped: { dot: "bg-violet-500", pill: "bg-violet-50 text-violet-700" },
    delivered: { dot: "bg-emerald-500", pill: "bg-emerald-50 text-emerald-700" },
    completed: { dot: "bg-emerald-500", pill: "bg-emerald-50 text-emerald-700" },
    cancelled: { dot: "bg-red-400", pill: "bg-red-50 text-red-700" },
  })[status] || { dot: "bg-gray-300", pill: "bg-gray-100 text-gray-600" };
</script>
