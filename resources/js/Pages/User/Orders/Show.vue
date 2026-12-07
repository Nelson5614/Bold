<script setup>
import { formatMoney } from "@/Components/Couture/money";
import { Link } from "@inertiajs/vue3";
import UserLayout from "../Layouts/UserLayout.vue";

defineProps({
    order: {
        type: Object,
        required: true
    }
});

const formatPrice = (price) => formatMoney(price);
</script>

<template>
    <UserLayout>
        <div class="py-8">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <!-- Header -->
                <div class="mb-8">
                    <div class="flex items-center justify-between">
                        <div>
                            <h1 class="font-display font-extrabold uppercase tracking-tighter leading-[0.95] text-[clamp(2.2rem,5vw,4rem)] text-gray-900">Order #{{ order.id }}</h1>
                            <p class="mt-2 text-gray-600">Placed on {{ new Date(order.created_at).toLocaleDateString() }}</p>
                        </div>
                        <Link :href="route('orders.index')" class="inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-full text-gray-700 bg-white hover:bg-gray-50 transition-colors">
                            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
                            </svg>
                            Back to Orders
                        </Link>
                    </div>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                    <!-- Order Details -->
                    <div class="lg:col-span-2 space-y-6">
                        <!-- Order Status -->
                        <div class="bg-white p-6 rounded-[28px] ring-1 ring-black/5">
                            <h2 class="text-lg font-semibold text-gray-900 mb-4">Order Status</h2>
                            <div class="flex items-center justify-between">
                                <div>
                                    <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium"
                                          :class="{
                                              'bg-yellow-100 text-yellow-800': order.status === 'pending',
                                              'bg-blue-100 text-blue-800': order.status === 'processing',
                                              'bg-green-100 text-green-800': order.status === 'completed',
                                              'bg-red-100 text-red-800': order.status === 'cancelled'
                                          }">
                                        {{ order.status.charAt(0).toUpperCase() + order.status.slice(1) }}
                                    </span>
                                </div>
                                <div class="text-right">
                                    <p class="text-sm text-gray-600">Payment Method</p>
                                    <p class="font-medium text-gray-900">{{ order.payment_method }}</p>
                                </div>
                                <div class="text-right">
                                    <p class="text-sm text-gray-600">Payment Status</p>
                                    <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium"
                                          :class="{
                                              'bg-yellow-100 text-yellow-800': order.payment_status === 'pending',
                                              'bg-green-100 text-green-800': order.payment_status === 'paid',
                                              'bg-red-100 text-red-800': order.payment_status === 'failed'
                                          }">
                                        {{ order.payment_status.charAt(0).toUpperCase() + order.payment_status.slice(1) }}
                                    </span>
                                </div>
                            </div>
                        </div>

                        <!-- Order Items -->
                        <div class="bg-white p-6 rounded-[28px] ring-1 ring-black/5">
                            <h2 class="text-lg font-semibold text-gray-900 mb-4">Order Items</h2>
                            <div class="space-y-4">
                                <div v-for="item in order.orderItems" :key="item.id" class="flex items-center space-x-4 py-4 border-b border-gray-200 last:border-b-0">
                                    <img :src="`/product_images/${item.product.image}`" 
                                         :alt="item.product.title"
                                         class="w-16 h-16 rounded-2xl object-cover">
                                    <div class="flex-1">
                                        <h3 class="text-sm font-medium text-gray-900">{{ item.product.title }}</h3>
                                        <p v-if="item.variant_label" class="text-sm text-gray-600">{{ item.variant_label }}</p>
                                        <p class="text-sm text-gray-600">Quantity: {{ item.quantity }}</p>
                                    </div>
                                    <div class="text-right">
                                        <p class="text-sm font-medium text-gray-900">{{ formatPrice(parseFloat(item.unit_price) * item.quantity) }}</p>
                                        <p class="text-sm text-gray-600">{{ formatPrice(parseFloat(item.unit_price)) }} each</p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Order Address -->
                        <div class="bg-white p-6 rounded-[28px] ring-1 ring-black/5">
                            <h2 class="text-lg font-semibold text-gray-900 mb-4">Order Address</h2>
                            <div v-if="order.userAddress" class="text-gray-700">
                                <p class="font-medium">{{ order.userAddress.first_name }} {{ order.userAddress.last_name }}</p>
                                <p class="text-sm">{{ order.userAddress.address }}</p>
                                <p class="text-sm">{{ order.userAddress.city }}, {{ order.userAddress.state }} {{ order.userAddress.zip }}</p>
                                <p class="text-sm">{{ order.userAddress.country }}</p>
                                <p class="text-sm mt-2">Phone: {{ order.userAddress.phone }}</p>
                            </div>
                            <div v-else class="text-gray-500">
                                No address available
                            </div>
                        </div>

                    </div>

                    <!-- Order Summary -->
                    <div class="lg:col-span-1">
                        <div class="bg-white p-6 sticky top-8 rounded-[28px] ring-1 ring-black/5">
                            <h2 class="text-lg font-semibold text-gray-900 mb-4">Order Summary</h2>
                            <div class="space-y-3">
                                <div class="flex justify-between text-sm">
                                    <span class="text-gray-600">Subtotal</span>
                                    <span class="text-gray-900">{{ formatPrice(order.orderItems.reduce((sum, item) => sum + (parseFloat(item.price) * item.quantity), 0)) }}</span>
                                </div>
                                <div class="flex justify-between text-sm">
                                    <span class="text-gray-600">Shipping</span>
                                    <span class="text-gray-900">{{ formatPrice(0) }}</span>
                                </div>
                                <div class="flex justify-between text-sm">
                                    <span class="text-gray-600">Tax</span>
                                    <span class="text-gray-900">{{ formatPrice(0) }}</span>
                                </div>
                                <div class="border-t border-gray-200 pt-3">
                                    <div class="flex justify-between">
                                        <span class="text-base font-medium text-gray-900">Total</span>
                                        <span class="text-base font-bold text-gray-900">{{ formatPrice(parseFloat(order.total_amount)) }}</span>
                                    </div>
                                </div>
                            </div>

                            <div class="mt-6 space-y-3">
                                <Link :href="route('home')" class="w-full inline-flex justify-center items-center px-4 py-2 border border-transparent text-sm font-medium text-white transition-colors bg-ink hover:bg-black rounded-full focus:ring-ink">
                                    Continue Shopping
                                </Link>
                                <button v-if="order.status === 'pending'" class="w-full inline-flex justify-center items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-full text-gray-700 bg-white hover:bg-gray-50 transition-colors">
                                    Cancel Order
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </UserLayout>
</template>
