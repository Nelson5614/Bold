<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import { ref } from 'vue';

const props = defineProps({
    canLogin: {
        type: Boolean,
    },
    canRegister: {
        type: Boolean,
    },
    laravelVersion: {
        type: String,
        required: true,
    },
    phpVersion: {
        type: String,
        required: true,
    },
    products: {
        type: Array,
        default: () => []
    }
});

const formatPrice = (price) => {
    return new Intl.NumberFormat('en-ZA', {
        style: 'currency',
        currency: 'ZAR',
        minimumFractionDigits: 2
    }).format(price);
};

const addToCart = (product) => {
    router.post(route('cart.store', product.id), {
        quantity: 1,
        preserveScroll: true,
        onSuccess: () => {
            // You can add a toast notification here if needed
            console.log('Product added to cart');
        },
        onError: (errors) => {
            console.error('Error adding to cart:', errors);
        }
    });
};

function handleImageError() {
    document.getElementById('screenshot-container')?.classList.add('!hidden');
    document.getElementById('docs-card')?.classList.add('!row-span-1');
    document.getElementById('docs-card-content')?.classList.add('!flex-row');
    document.getElementById('background')?.classList.add('!hidden');
}
</script>

<template>
    <Head title="Welcome to Boutique Elegance" />
    <div class="bg-white text-gray-800">
        <!-- Hero Section -->
        <div class="relative bg-gradient-to-r from-pink-50 to-purple-50">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-24 md:py-32">
                <div class="text-center">
                    <h1 class="text-4xl md:text-6xl font-bold text-gray-900 mb-6">Discover Timeless Fashion</h1>
                    <p class="text-xl md:text-2xl text-gray-600 mb-8 max-w-3xl mx-auto">Elevate your style with our exclusive collection of handpicked clothing and accessories</p>
                    <div class="flex flex-col sm:flex-row gap-4 justify-center">
                        <a href="#new-arrivals" class="px-8 py-3 border border-transparent text-base font-medium rounded-md text-white bg-pink-600 hover:bg-pink-700 md:py-4 md:text-lg md:px-10 transition duration-150 ease-in-out">
                            Shop New Arrivals
                        </a>
                        <a href="#collections" class="px-8 py-3 border border-transparent text-base font-medium rounded-md text-pink-700 bg-pink-100 hover:bg-pink-200 md:py-4 md:text-lg md:px-10 transition duration-150 ease-in-out">
                            View Collections
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Featured Products -->
        <div id="products" class="bg-white py-16">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="text-center mb-12">
                    <h2 class="text-3xl font-bold text-gray-900 mb-4">Featured Products</h2>
                    <p class="text-lg text-gray-600 max-w-2xl mx-auto">
                        Customers also purchased
                    </p>
                </div>

                <div class="mt-6 grid grid-cols-1 gap-x-8 gap-y-8 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-3 2xl:grid-cols-4">
                    <div v-for="product in products" :key="product.id" 
                         class="group relative bg-white rounded-xl shadow-sm hover:shadow-lg transition-all duration-300 overflow-hidden border border-gray-100 hover:border-amber-200">
                        <!-- Product Image Container -->
                        <div class="relative aspect-square overflow-hidden bg-gray-50">
                            <img v-if="product.product_images && product.product_images.length > 0"
                                :src="`/storage/${product.product_images[0].image}`"
                                :alt="product.title"
                                class="h-full w-full object-cover group-hover:scale-105 transition-transform duration-300"
                            />
                            <img v-else
                                src="/images/placeholder-product.jpg"
                                :alt="product.title"
                                class="h-full w-full object-cover group-hover:scale-105 transition-transform duration-300"
                            />
                            
                            <!-- Badges -->
                            <div class="absolute top-3 left-3 flex flex-col gap-2">
                                <span v-if="product.quantity < 10 && product.quantity > 0" class="bg-red-500 text-white text-xs font-semibold px-2 py-1 rounded-full">
                                    Low Stock
                                </span>
                                <span v-if="product.quantity === 0" class="bg-gray-800 text-white text-xs font-semibold px-2 py-1 rounded-full">
                                    Out of Stock
                                </span>
                            </div>
                        </div>
                        
                        <!-- Product Info -->
                        <div class="p-6">
                            <div class="flex items-start justify-between mb-2">
                                <div class="flex-1">
                                    <h3 class="text-lg font-semibold text-gray-900 line-clamp-2 group-hover:text-amber-600 transition-colors duration-200">
                                        <Link :href="route('products.show', product.id)" class="hover:text-amber-600">
                                            {{ product.title }}
                                        </Link>
                                    </h3>
                                    <p class="text-sm text-gray-500 mt-1">
                                        <span v-if="product.brand">{{ product.brand.name }}</span>
                                        <span v-if="product.category"> • {{ product.category.name }}</span>
                                    </p>
                                </div>
                            </div>
                            
                            <!-- Price and Stock Info -->
                            <div class="flex items-center justify-between mt-3">
                                <div class="flex items-center gap-2">
                                    <span class="text-xl font-bold text-gray-900">
                                        {{ formatPrice(product.price) }}
                                    </span>
                                    <span v-if="product.quantity > 0" class="text-xs text-green-600 bg-green-100 px-2 py-1 rounded-full">
                                        In Stock ({{ product.quantity }})
                                    </span>
                                    <span v-else class="text-xs text-red-600 bg-red-100 px-2 py-1 rounded-full">
                                        Out of Stock
                                    </span>
                                </div>
                            </div>
                            
                            <!-- Action Buttons -->
                            <div class="mt-6 flex flex-col sm:flex-row gap-2 sm:gap-3">
                                <button
                                    @click="addToCart(product)"
                                    :disabled="product.quantity === 0"
                                    class="w-full sm:w-auto bg-amber-600 hover:bg-amber-700 text-white py-2.5 sm:py-3 px-3 sm:px-4 rounded-lg font-medium transition-colors duration-200 disabled:bg-gray-400 disabled:cursor-not-allowed flex items-center justify-center gap-1.5 sm:gap-2 text-sm sm:text-base whitespace-nowrap min-w-0"
                                >
                                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-4 h-4 sm:w-5 sm:h-5">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 10.5V6a3.75 3.75 0 10-7.5 0v4.5m11.356-1.993l1.263 12c.07.665-.45 1.243-1.119 1.243H4.25a1.125 1.125 0 01-1.12-1.243l1.264-12A1.125 1.125 0 015.513 7.5h12.974c.576 0 1.059.435 1.119 1.007zM8.625 10.5a.375.375 0 11-.75 0 .375.375 0 01.75 0zm7.5 0a.375.375 0 11-.75 0 .375.375 0 01.75 0z" />
                                    </svg>
                                    <span class="truncate">Add to Cart</span>
                                </button>
                                <Link
                                    :href="route('products.show', product.id)"
                                    class="w-full sm:w-auto bg-gray-100 hover:bg-gray-200 text-gray-800 py-2.5 sm:py-3 px-3 sm:px-4 rounded-lg font-medium transition-colors duration-200 flex items-center justify-center gap-1.5 sm:gap-2 text-sm sm:text-base whitespace-nowrap min-w-0"
                                >
                                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-4 h-4 sm:w-5 sm:h-5">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                    </svg>
                                    <span class="truncate">View</span>
                                </Link>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Featured Categories -->
        <div id="new-arrivals" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16">
            <h2 class="text-3xl font-bold text-center mb-12">New Arrivals</h2>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                <div class="group relative overflow-hidden rounded-lg shadow-lg">
                    <img src="https://images.unsplash.com/photo-1539109136884-043d29f9ffb4?ixlib=rb-1.2.1&auto=format&fit=crop&w=800&q=80" alt="Women's Collection" class="w-full h-80 object-cover transition-transform duration-300 group-hover:scale-105">
                    <div class="absolute inset-0 bg-black bg-opacity-40 flex items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity duration-300">
                        <a href="#" class="text-white text-lg font-semibold bg-pink-600 px-6 py-2 rounded-full hover:bg-pink-700 transition-colors duration-300">Shop Women</a>
                    </div>
                    <div class="absolute bottom-0 left-0 right-0 bg-white bg-opacity-90 p-4">
                        <h3 class="text-lg font-semibold">Women's Collection</h3>
                        <p class="text-pink-600">New Arrivals</p>
                    </div>
                </div>
                <div class="group relative overflow-hidden rounded-lg shadow-lg">
                    <img src="https://images.unsplash.com/photo-1507680434564-6b5d3b8d1e0d?ixlib=rb-1.2.1&auto=format&fit=crop&w=800&q=80" alt="Men's Collection" class="w-full h-80 object-cover transition-transform duration-300 group-hover:scale-105">
                    <div class="absolute inset-0 bg-black bg-opacity-40 flex items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity duration-300">
                        <a href="#" class="text-white text-lg font-semibold bg-pink-600 px-6 py-2 rounded-full hover:bg-pink-700 transition-colors duration-300">Shop Men</a>
                    </div>
                    <div class="absolute bottom-0 left-0 right-0 bg-white bg-opacity-90 p-4">
                        <h3 class="text-lg font-semibold">Men's Collection</h3>
                        <p class="text-pink-600">Latest Styles</p>
                    </div>
                </div>
                <div class="group relative overflow-hidden rounded-lg shadow-lg">
                    <img src="https://images.unsplash.com/photo-1490481651871-ab68de25d43d?ixlib=rb-1.2.1&auto=format&fit=crop&w=800&q=80" alt="Accessories" class="w-full h-80 object-cover transition-transform duration-300 group-hover:scale-105">
                    <div class="absolute inset-0 bg-black bg-opacity-40 flex items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity duration-300">
                        <a href="#" class="text-white text-lg font-semibold bg-pink-600 px-6 py-2 rounded-full hover:bg-pink-700 transition-colors duration-300">Shop Accessories</a>
                    </div>
                    <div class="absolute bottom-0 left-0 right-0 bg-white bg-opacity-90 p-4">
                        <h3 class="text-lg font-semibold">Accessories</h3>
                        <p class="text-pink-600">Complete Your Look</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- About Us Section -->
        <div id="about" class="bg-gray-50 py-16">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="lg:text-center">
                    <h2 class="text-base text-pink-600 font-semibold tracking-wide uppercase">About Boutique Elegance</h2>
                    <p class="mt-2 text-3xl leading-8 font-extrabold tracking-tight text-gray-900 sm:text-4xl">
                        Our Story
                    </p>
                </div>
                <div class="mt-12">
                    <div class="grid grid-cols-1 gap-8 md:grid-cols-2 items-center">
                        <div class="relative rounded-lg overflow-hidden">
                            <img class="w-full h-full object-cover" src="https://images.unsplash.com/photo-1525507119028-ed4c629a60a3?ixlib=rb-1.2.1&auto=format&fit=crop&w=1000&q=80" alt="Our boutique store">
                            <div class="absolute inset-0 bg-pink-600 opacity-20"></div>
                        </div>
                        <div class="prose prose-lg text-gray-500">
                            <p class="text-lg text-gray-700">
                                Founded in 2023, Boutique Elegance was born from a passion for timeless fashion and exceptional quality. We believe that true style is about more than just clothing—it's about expressing your unique personality and feeling confident in what you wear.
                            </p>
                            <p class="text-lg text-gray-700 mt-4">
                                Our carefully curated collections feature pieces that combine contemporary trends with classic elegance, ensuring you always look and feel your best. We partner with ethical manufacturers who share our commitment to quality and sustainability.
                            </p>
                            <div class="mt-8">
                                <a href="#" class="inline-flex items-center text-pink-600 hover:text-pink-800 font-medium">
                                    Learn more about our story
                                    <svg class="ml-2 h-5 w-5" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                        <path fill-rule="evenodd" d="M10.293 5.293a1 1 0 011.414 0l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414-1.414L12.586 11H5a1 1 0 110-2h7.586l-2.293-2.293a1 1 0 010-1.414z" clip-rule="evenodd" />
                                    </svg>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Newsletter Section -->
        <div class="bg-pink-600 py-16">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="max-w-3xl mx-auto text-center">
                    <h2 class="text-3xl font-extrabold text-white">Stay Updated</h2>
                    <p class="mt-4 text-lg text-pink-100">Subscribe to our newsletter for the latest trends, exclusive offers, and style inspiration.</p>
                    <form class="mt-8 sm:flex">
                        <label for="email-address" class="sr-only">Email address</label>
                        <input id="email-address" name="email" type="email" autocomplete="email" required class="w-full px-5 py-3 border border-transparent text-base rounded-md text-gray-900 placeholder-gray-500 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-offset-pink-700 focus:ring-white" placeholder="Enter your email">
                        <div class="mt-3 rounded-md shadow sm:mt-0 sm:ml-3 sm:flex-shrink-0">
                            <button type="submit" class="w-full flex items-center justify-center px-5 py-3 border border-transparent text-base font-medium rounded-md text-pink-600 bg-white hover:bg-pink-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-offset-pink-700 focus:ring-white">
                                Subscribe
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Footer -->
        <footer class="bg-gray-900 text-gray-300">
            <div class="max-w-7xl mx-auto py-12 px-4 sm:px-6 lg:px-8">
                <div class="grid grid-cols-1 md:grid-cols-4 gap-8">
                    <div>
                        <h3 class="text-white font-semibold mb-4">Shop</h3>
                        <ul class="space-y-2">
                            <li><a href="#" class="hover:text-white">New Arrivals</a></li>
                            <li><a href="#" class="hover:text-white">Women</a></li>
                            <li><a href="#" class="hover:text-white">Men</a></li>
                            <li><a href="#" class="hover:text-white">Accessories</a></li>
                            <li><a href="#" class="hover:text-white">Sale</a></li>
                        </ul>
                    </div>
                    <div>
                        <h3 class="text-white font-semibold mb-4">Customer Service</h3>
                        <ul class="space-y-2">
                            <li><a href="#" class="hover:text-white">Contact Us</a></li>
                            <li><a href="#" class="hover:text-white">FAQs</a></li>
                            <li><a href="#" class="hover:text-white">Shipping & Returns</a></li>
                            <li><a href="#" class="hover:text-white">Size Guide</a></li>
                            <li><a href="#" class="hover:text-white">Track Order</a></li>
                        </ul>
                    </div>
                    <div>
                        <h3 class="text-white font-semibold mb-4">About Us</h3>
                        <ul class="space-y-2">
                            <li><a href="#" class="hover:text-white">Our Story</a></li>
                            <li><a href="#" class="hover:text-white">Sustainability</a></li>
                            <li><a href="#" class="hover:text-white">Careers</a></li>
                            <li><a href="#" class="hover:text-white">Terms & Conditions</a></li>
                            <li><a href="#" class="hover:text-white">Privacy Policy</a></li>
                        </ul>
                    </div>
                    <div>
                        <h3 class="text-white font-semibold mb-4">Connect With Us</h3>
                        <div class="flex space-x-4">
                            <a href="#" class="text-gray-300 hover:text-white">
                                <span class="sr-only">Facebook</span>
                                <svg class="h-6 w-6" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path fill-rule="evenodd" d="M22 12c0-5.523-4.477-10-10-10S2 6.477 2 12c0 4.991 3.657 9.128 8.438 9.878v-6.987h-2.54V12h2.54V9.797c0-2.506 1.492-3.89 3.777-3.89 1.094 0 2.238.195 2.238.195v2.46h-1.26c-1.243 0-1.63.771-1.63 1.562V12h2.773l-.443 2.89h-2.33v6.988C18.343 21.128 22 16.991 22 12z" clip-rule="evenodd" />
                                </svg>
                            </a>
                            <a href="#" class="text-gray-300 hover:text-white">
                                <span class="sr-only">Instagram</span>
                                <svg class="h-6 w-6" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path fill-rule="evenodd" d="M12.315 2c2.43 0 2.784.013 3.808.06 1.064.049 1.791.218 2.427.465a4.902 4.902 0 011.772 1.153 4.902 4.902 0 011.153 1.772c.247.636.416 1.363.465 2.427.048 1.067.06 1.407.06 4.123v.08c0 2.643-.012 2.987-.06 4.043-.049 1.064-.218 1.791-.465 2.427a4.902 4.902 0 01-1.153 1.772 4.902 4.902 0 01-1.772 1.153c-.636.247-1.363.416-2.427.465-1.067.048-1.407.06-4.123.06h-.08c-2.643 0-2.987-.012-4.043-.06-1.064-.049-1.791-.218-2.427-.465a4.902 4.902 0 01-1.772-1.153 4.902 4.902 0 01-1.153-1.772c-.247-.636-.416-1.363-.465-2.427-.047-1.024-.06-1.379-.06-3.808v-.63c0-2.43.013-2.784.06-3.808.049-1.064.218-1.791.465-2.427a4.902 4.902 0 011.153-1.772A4.902 4.902 0 015.45 2.525c.636-.247 1.363-.416 2.427-.465C8.901 2.013 9.256 2 11.685 2h.63zm-.081 1.802h-.468c-2.456 0-2.784.011-3.807.058-.976.045-1.505.207-1.858.344-.467.182-.8.398-1.15.748-.35.35-.566.683-.748 1.15-.137.353-.3.882-.344 1.857-.047 1.023-.058 1.351-.058 3.807v.468c0 2.456.011 2.784.058 3.807.045.976.207 1.505.344 1.858.182.466.399.8.748 1.15.35.35.683.566 1.15.748.353.137.882.3 1.857.344 1.054.048 1.37.058 4.041.058h.08c2.597 0 2.917-.01 3.96-.058.976-.045 1.505-.207 1.858-.344.466-.182.8-.398 1.15-.748.35-.35.566-.683.748-1.15.137-.353.3-.882.344-1.857.048-1.055.058-1.37.058-4.041v-.08c0-2.597-.01-2.917-.058-3.96-.045-.976-.207-1.505-.344-1.858a3.097 3.097 0 00-.748-1.15 3.098 3.098 0 00-1.15-.748c-.353-.137-.882-.3-1.857-.344-1.023-.047-1.351-.058-3.807-.058zM12 6.865a5.135 5.135 0 110 10.27 5.135 5.135 0 010-10.27zm0 1.802a3.333 3.333 0 100 6.666 3.333 3.333 0 000-6.666zm5.338-3.205a1.2 1.2 0 110 2.4 1.2 1.2 0 010-2.4z" clip-rule="evenodd" />
                                </svg>
                            </a>
                            <a href="#" class="text-gray-300 hover:text-white">
                                <span class="sr-only">Twitter</span>
                                <svg class="h-6 w-6" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path d="M8.29 20.251c7.547 0 11.675-6.253 11.675-11.675 0-.178 0-.355-.012-.53A8.348 8.348 0 0022 5.92a8.19 8.19 0 01-2.357.646 4.118 4.118 0 001.804-2.27 8.224 8.224 0 01-2.605.996 4.107 4.107 0 00-6.993 3.743 11.65 11.65 0 01-8.457-4.287 4.106 4.106 0 001.27 5.477A4.072 4.072 0 012.8 9.713v.052a4.105 4.105 0 003.292 4.022 4.095 4.095 0 01-1.853.07 4.108 4.108 0 003.834 2.85A8.233 8.233 0 012 18.407a11.616 11.616 0 006.29 1.84" />
                                </svg>
                            </a>
                        </div>
                        <p class="mt-4 text-sm text-gray-400">
                            Sign up for our newsletter to receive updates on new arrivals, special offers, and style inspiration.
                        </p>
                    </div>
                </div>
                <div class="mt-8 pt-8 border-t border-gray-800">
                    <p class="text-sm text-gray-400 text-center">
                        &copy; 2023 Boutique Elegance. All rights reserved.
                    </p>
                </div>
            </div>
        </footer>
    </div>
</template>