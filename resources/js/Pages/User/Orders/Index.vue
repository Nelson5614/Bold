<script setup>
import { Link } from "@inertiajs/vue3";
import UserLayout from "../Layouts/UserLayout.vue";

defineProps({
    orders: {
        type: Object,
        required: true
    }
});
</script>

<template>
    <UserLayout>
        <div class="py-8">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <!-- Header -->
                <div class="mb-8">
                    <h1 class="font-display font-extrabold uppercase tracking-tighter leading-[0.95] text-[clamp(2.2rem,5vw,4rem)] text-gray-900">My Orders</h1>
                    <p class="mt-2 text-gray-600">View and track your order history</p>
                </div>

                <!-- Orders List -->
                <div v-if="orders.data.length > 0" class="space-y-6">
                    <div v-for="order in orders.data" :key="order.id" class="bg-white overflow-hidden rounded-[28px] ring-1 ring-black/5">
                        <!-- Order Header -->
                        <div class="bg-gray-50 px-6 py-4 border-b border-gray-200">
                            <div class="flex items-center justify-between">
                                <div>
                                    <h3 class="text-lg font-semibold text-gray-900">Order #{{ order.id }}</h3>
                                    <p class="text-sm text-gray-600">Placed on {{ new Date(order.created_at).toLocaleDateString() }}</p>
                                </div>
                                <div class="text-right">
                                    <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium"
                                          :class="{
                                              'bg-yellow-100 text-yellow-800': order.status === 'pending_payment',
                                              'bg-blue-100 text-blue-800': order.status === 'processing',
                                              'bg-green-100 text-green-800': order.status === 'completed',
                                              'bg-red-100 text-red-800': order.status === 'cancelled'
                                          }">
                                        {{ order.status.replace(/_/g, ' ').replace(/\b\w/g, l => l.toUpperCase()) }}
                                    </span>
                                    <p class="mt-1 text-lg font-bold text-gray-900">M{{ parseFloat(order.total || 0).toFixed(2) }}</p>
                                </div>
                            </div>
                        </div>

                        <!-- Order Items Preview -->
                        <div class="px-6 py-4">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center space-x-4">
                                    <div v-for="item in (order.order_items || []).slice(0, 3)" :key="item.id" class="flex-shrink-0">
                                        <img :src="item.variant?.colour?.image ? `/${item.variant.colour.image}` : item.product?.product_images?.[0] ? `/${item.product.product_images[0].image}` : '/images/brand/logo.jpg'"
                                             :alt="item.product?.title ?? ''"
                                             class="w-12 h-12 rounded-2xl object-cover">
                                    </div>
                                    <div v-if="(order.order_items || []).length > 3" class="text-sm text-gray-500">
                                        +{{ (order.order_items || []).length - 3 }} more items
                                    </div>
                                </div>
                                <Link :href="route('orders.show', order.id)" 
                                      class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-full text-brand-700 bg-brand-100 hover:bg-brand-200 transition-colors">
                                    View Details
                                </Link>
                            </div>
                        </div>

                        <!-- Order Footer -->
                        <div class="bg-gray-50 px-6 py-3 border-t border-gray-200">
                            <div class="flex items-center justify-between text-sm text-gray-600">
                                <span>Payment: Card (iVeri)</span>
                                <span>Payment status: {{ order.payment_status.replace(/_/g, ' ') }}</span>
                            </div>
                        </div>
                    </div>

                    <!-- Pagination -->
                    <div v-if="orders.links.length > 3" class="flex items-center justify-center space-x-2 mt-8">
                        <template v-for="link in orders.links" :key="link.label">
                            <Link v-if="link.url" 
                                  :href="link.url" 
                                  v-html="link.label"
                                  class="px-3 py-2 text-sm rounded-full border"
                                  :class="{
                                      'bg-brand-600 text-white border-brand-600': link.active,
                                      'bg-white text-gray-700 border-gray-300 hover:bg-gray-50': !link.active
                                  }">
                            </Link>
                            <span v-else 
                                  v-html="link.label"
                                  class="px-3 py-2 text-sm text-gray-500">
                            </span>
                        </template>
                    </div>
                </div>

                <!-- Empty State -->
                <div v-else class="text-center py-12">
                    <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path>
                    </svg>
                    <h3 class="mt-2 text-lg font-medium text-gray-900">No orders yet</h3>
                    <p class="mt-1 text-gray-500">You haven't placed any orders yet.</p>
                    <div class="mt-6">
                        <Link :href="route('home')" class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium text-white transition-colors bg-ink hover:bg-black rounded-full focus:ring-ink">
                            Start Shopping
                        </Link>
                    </div>
                </div>
            </div>
        </div>
    </UserLayout>
</template>
