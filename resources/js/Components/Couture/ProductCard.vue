<script setup>
import { Link } from "@inertiajs/vue3";
import { computed } from "vue";
import { formatMoney } from "./money";

const props = defineProps({
    product: { type: Object, required: true },
});
const emit = defineEmits(["add"]);

const image = computed(() =>
    props.product.product_images?.length ? `/${props.product.product_images[0].image}` : "/product_images/No_Image_Available.jpg"
);
const inStock = computed(() => Number(props.product.quantity) > 0);
// Products with colours/sizes are added from their own page, where the option is chosen
const needsOptions = computed(() => Number(props.product.variants_count) > 0);
</script>

<template>
    <article class="p-card">
        <Link :href="route('products.show', product.public_id)" class="block" data-cursor="View">
            <div class="p-card-media">
                <img :src="image" :alt="product.title" loading="lazy" />
                <span v-if="product.collection" class="p-card-tag">{{ product.collection.name }}</span>
                <div class="p-card-add">
                    <span v-if="needsOptions && inStock" class="pill-btn pill-btn--block">Choose options</span>
                    <button
                        v-else
                        type="button"
                        class="pill-btn pill-btn--block"
                        :disabled="!inStock"
                        data-cursor=""
                        @click.prevent.stop="emit('add', product)"
                    >
                        {{ inStock ? 'Add to bag' : 'Sold out' }}
                    </button>
                </div>
            </div>
            <div class="p-card-body">
                <div>
                    <h3 class="p-card-title">{{ product.title }}</h3>
                    <p v-if="product.colours_count > 1" class="p-card-meta">{{ product.colours_count }} colours</p>
                </div>
                <p class="p-card-price">{{ formatMoney(product.price) }}</p>
            </div>
        </Link>
    </article>
</template>
