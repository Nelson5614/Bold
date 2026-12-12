<script setup>
import UserLayout from "./Layouts/UserLayout.vue";
import PageIntro from "@/Components/Couture/PageIntro.vue";
import { formatMoney } from "@/Components/Couture/money";
import { Head, Link, usePage } from "@inertiajs/vue3";
import { computed } from "vue";

const props = defineProps({
    order: Object, // { id, total, status }
    reason: { type: String, default: "declined" }, // declined | trylater | error | unavailable
    message: { type: String, default: null }, // iVeri's Lite_Result_Description
    canRetry: Boolean,
});

const copy = {
    declined: "Your bank declined the payment. Check your card details, or try another card.",
    trylater: "We couldn't reach your bank just now. Nothing was charged; please try again in a moment.",
    error: "Something went wrong sending the payment. Nothing was charged; please try again.",
    unavailable: "Card payments aren't switched on yet. Message us and we'll help you complete your order.",
};
const explanation = computed(() => copy[props.reason] ?? copy.declined);

const whatsapp = computed(() => usePage().props.socials?.find((social) => social.key === "whatsapp"));
const chatUrl = computed(() =>
    whatsapp.value ? `${whatsapp.value.url}?text=${encodeURIComponent(`Hi Bold Couture, I need help paying for order #${props.order.id}.`)}` : null
);
</script>

<template>
    <Head title="Payment not completed" />
    <UserLayout bare>
        <PageIntro title="Not" accent="paid" :sub="`Order #${order.id} · ${formatMoney(order.total)}`" />

        <section class="container-site">
            <div class="max-w-2xl rounded-[28px] bg-white p-8 sm:p-10 ring-1 ring-black/5">
                <p class="text-lg">{{ explanation }}</p>
                <p v-if="message" class="mt-3 text-sm text-gray-500">Bank response: {{ message }}</p>
                <p class="mt-3 text-sm text-gray-500">Your bag is saved.</p>

                <div class="mt-8 flex flex-wrap gap-3">
                    <Link v-if="canRetry && reason !== 'unavailable'" :href="route('checkout.payment', order.id)" class="pill-btn" data-magnetic>Try again</Link>
                    <Link :href="route('cart.view')" class="pill-btn pill-btn--ghost">Back to bag</Link>
                    <a v-if="chatUrl" :href="chatUrl" target="_blank" rel="noopener" class="pill-btn pill-btn--ghost">Ask on WhatsApp</a>
                </div>
            </div>
        </section>
    </UserLayout>
</template>
