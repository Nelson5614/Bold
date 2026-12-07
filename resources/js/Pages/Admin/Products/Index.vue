<template>
  <AdminLayout>
    <div class="mb-6">
      <h1 class="text-2xl sm:text-3xl font-semibold tracking-tight">Products</h1>
      <p class="mt-1 text-sm text-gray-500">Manage the Bold Couture catalogue, prices and stock.</p>
    </div>
    <ProductList :products="products" :brands="brands" :collections="collections" />
  </AdminLayout>
</template>

<script setup>
import {defineProps} from "vue";
import AdminLayout from "@/Pages/Components/AdminLAyout.vue";
import ProductList from "@/Pages/Components/ProductList.vue";

defineProps({
    products: Array,
    brands: Array,
    collections: Array,
});
</script>
