<script setup>
import UserLayout from "./Layouts/UserLayout.vue";
import { formatMoney } from "@/Components/Couture/money";
import { Head } from "@inertiajs/vue3";
import { onMounted, ref } from "vue";

const props = defineProps({
    order: Object, // { id, total }
    gatewayUrl: String,
    fields: Object, // iVeri Lite form fields, built by App\Services\IveriLite
});

// The browser posts straight to iVeri's card page; card details are entered there, not here
const gatewayForm = ref(null);
onMounted(() => setTimeout(() => gatewayForm.value?.submit(), 800));
</script>

<template>
    <Head title="Secure payment" />
    <UserLayout bare>
        <section class="container-site min-h-[80svh] flex items-center justify-center pt-28">
            <div class="max-w-md text-center">
                <span class="mx-auto block h-10 w-10 animate-spin rounded-full border-2 border-ink/15 border-t-ink" aria-hidden="true"></span>
                <h1 class="mt-8 font-display font-extrabold uppercase tracking-tighter leading-[0.95] text-[clamp(1.8rem,4vw,2.8rem)]">
                    Secure payment
                </h1>
                <p class="mt-4 text-gray-600">
                    Taking you to iVeri to pay {{ formatMoney(order.total) }} for order #{{ order.id }}.
                </p>

                <form ref="gatewayForm" :action="gatewayUrl" method="post" class="mt-8">
                    <input v-for="(value, name) in fields" :key="name" type="hidden" :name="name" :value="value" />
                    <button type="submit" class="pill-btn" data-magnetic>Continue to payment</button>
                </form>
            </div>
        </section>
    </UserLayout>
</template>
