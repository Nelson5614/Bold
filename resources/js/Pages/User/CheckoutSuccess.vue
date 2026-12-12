<script setup>
import UserLayout from "./Layouts/UserLayout.vue";
import { formatMoney } from "@/Components/Couture/money";
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({
    order: Object,
});

const formatPrice = (price) => formatMoney(price);

const formatDate = (date) => {
    return new Date(date).toLocaleDateString('en-LS', {
        year: 'numeric',
        month: 'long',
        day: 'numeric'
    });
};
</script>

<template>
    <UserLayout>
        <div class="">
            <!-- Header -->
            <div class="text-white py-12 bg-ink rounded-[28px]">
                <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                    <div class="text-center">
                        <div class="flex justify-center mb-4">
                            <svg class="h-16 w-16 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </div>
                        <h1 class="font-display font-extrabold uppercase tracking-tighter leading-[0.95] text-[clamp(2.2rem,5vw,4rem)] mb-4">Order Confirmed!</h1>
                        <p class="text-lg sm:text-xl opacity-90">Thank you for your purchase</p>
                        <p v-if="order.status === 'awaiting_confirmation'" class="mt-4 text-sm opacity-75 max-w-xl mx-auto">
                            Your card payment went through. We're confirming it with the bank and will be in touch when your order is on its way.
                        </p>
                        <p v-else-if="order.status === 'paid'" class="mt-4 text-sm opacity-75 max-w-xl mx-auto">
                            Your card payment has been confirmed. We'll be in touch when your order is on its way.
                        </p>
                    </div>
                </div>
            </div>

            <!-- Order Details -->
            <div class="bg-white py-12">
                <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
                    <div class="bg-white rounded-[28px] ring-1 ring-black/5">
                        <!-- Order Header -->
                        <div class="px-6 py-4 border-b border-gray-200">
                            <div class="flex items-center justify-between">
                                <div>
                                    <h2 class="text-lg font-semibold text-gray-900">Order #{{ order.id }}</h2>
                                    <p class="text-sm text-gray-600">Placed on {{ formatDate(order.created_at) }}</p>
                                </div>
                                <div class="text-right">
                                    <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-green-100 text-green-800">
                                        {{ order.status.replace(/_/g, ' ').toUpperCase() }}
                                    </span>
                                </div>
                            </div>
                        </div>

                        <div class="p-6">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                                <!-- Shipping Address -->
                                <div>
                                    <h3 class="text-sm font-medium text-gray-900 mb-3">Order Address</h3>
                                    <div class="bg-gray-50 rounded-2xl p-4">
                                        <p class="text-sm text-gray-900">{{ order.user_address?.address }}</p>
                                        <p class="text-sm text-gray-600">{{ order.user_address?.city }}, {{ order.user_address?.state }} {{ order.user_address?.zip }}</p>
                                        <p class="text-sm text-gray-600">{{ order.user_address?.country }}</p>
                                    </div>
                                </div>
                            </div>

                            <!-- Order Items -->
                            <div class="mt-8">
                                <h3 class="text-sm font-medium text-gray-900 mb-4">Order Items</h3>
                                <div class="border rounded-2xl overflow-hidden">
                                    <div class="divide-y divide-gray-200">
                                        <div v-for="item in order.order_items" :key="item.id" class="p-4 flex items-center space-x-4">
                                            <div class="flex-shrink-0 w-16 h-16 bg-gray-100 rounded-2xl overflow-hidden">
                                                <img
                                                    v-if="item.variant?.colour?.image || item.product?.product_images?.length"
                                                    :src="`/${item.variant?.colour?.image ?? item.product.product_images[0].image}`"
                                                    :alt="item.product.title"
                                                    class="w-full h-full object-cover"
                                                />
                                                <img
                                                    v-else
                                                    src="/product_images/No_Image_Available.jpg"
                                                    :alt="item.product.title"
                                                    class="w-full h-full object-cover"
                                                />
                                            </div>
                                            <div class="flex-1">
                                                <p class="text-sm font-medium text-gray-900">{{ item.product?.title ?? 'Item no longer listed' }}</p>
                                                <p v-if="item.variant_label" class="text-sm text-gray-600">{{ item.variant_label }}</p>
                                                <p class="text-sm text-gray-600">Quantity: {{ item.quantity }}</p>
                                            </div>
                                            <div class="text-sm font-medium text-gray-900">
                                                {{ formatPrice(item.unit_price * item.quantity) }}
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Order Summary -->
                            <div class="mt-8">
                                <h3 class="text-sm font-medium text-gray-900 mb-4">Order Summary</h3>
                                <div class="bg-gray-50 rounded-2xl p-6 space-y-3">
                                    <div class="flex justify-between text-gray-600">
                                        <span>Subtotal</span>
                                        <span>{{ formatPrice(order.total) }}</span>
                                    </div>
                                    <div class="flex justify-between text-gray-600">
                                        <span>Shipping</span>
                                        <span class="text-green-600">Free</span>
                                    </div>
                                    <div class="flex justify-between text-gray-600">
                                        <span>Tax</span>
                                        <span>{{ formatPrice(0) }}</span>
                                    </div>
                                    <div class="border-t pt-3">
                                        <div class="flex justify-between text-lg font-semibold text-gray-900">
                                            <span>Total</span>
                                            <span class="text-green-600">{{ formatPrice(order.total) }}</span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Payment Information -->
                            <div class="mt-8">
                                <h3 class="text-sm font-medium text-gray-900 mb-4">Payment Information</h3>
                                <div class="bg-gray-50 rounded-2xl p-6">
                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                        <div>
                                            <p class="text-sm text-gray-600">Payment Method</p>
                                            <p class="text-sm font-medium text-gray-900">Card (iVeri)</p>
                                        </div>
                                        <div>
                                            <p class="text-sm text-gray-600">Payment Status</p>
                                            <p class="text-sm font-medium text-gray-900">{{ order.payment_status.replace(/_/g, ' ').toUpperCase() }}</p>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Action Buttons -->
                            <div class="mt-8 flex flex-col sm:flex-row gap-4">
                                <Link
                                    :href="route('home')"
                                    class="flex-1 text-white py-3 px-4 font-semibold transition-colors duration-200 text-center bg-ink hover:bg-black rounded-full focus:ring-ink"
                                >
                                    Continue Shopping
                                </Link>
                                <Link
                                    :href="route('orders.index')"
                                    class="flex-1 border border-gray-300 text-gray-700 hover:bg-gray-50 py-3 px-4 rounded-full font-medium transition-colors duration-200 text-center"
                                >
                                    View Order History
                                </Link>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </UserLayout>
</template>
