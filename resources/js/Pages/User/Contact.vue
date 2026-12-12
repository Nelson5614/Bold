<script setup>
import UserLayout from "./Layouts/UserLayout.vue";
import PageIntro from "@/Components/Couture/PageIntro.vue";
import SocialLinks from "@/Components/Couture/SocialLinks.vue";
import { Head, usePage } from "@inertiajs/vue3";
import { computed } from "vue";
import icons from "@/../data/social-icons.json";

const page = usePage();
// Set under Admin > Contact & social; null when no number is saved
const whatsapp = computed(() => page.props.socials?.find((social) => social.key === "whatsapp"));
const hasOtherSocials = computed(() => (page.props.socials ?? []).some((social) => social.key !== "whatsapp"));

const chatUrl = (message) => `${whatsapp.value.url}?text=${encodeURIComponent(message)}`;

const topics = [
    { label: "Where's my order?", message: "Hi Bold Couture, I'd like an update on my order. My order number is " },
    { label: "Help with sizing", message: "Hi Bold Couture, I need help choosing a size for " },
    { label: "Custom order", message: "Hi Bold Couture, I'd like to ask about a custom order: " },
    { label: "Something else", message: "Hi Bold Couture, " },
];

const hours = [
    ["Monday – Friday", "8:00 – 18:00"],
    ["Saturday", "9:00 – 16:00"],
    ["Sunday", "Closed"],
];
</script>

<template>
    <Head title="Contact" />
    <UserLayout bare>
        <PageIntro title="Say" accent="hello" sub="WhatsApp is the quickest way to reach us." />

        <section class="container-site grid lg:grid-cols-[1.25fr_1fr] gap-6 lg:gap-10 items-start">
            <!-- WhatsApp: the main channel -->
            <div v-if="whatsapp" class="rounded-[28px] bg-ink text-paper p-8 sm:p-12" data-reveal>
                <span class="flex h-14 w-14 items-center justify-center rounded-full bg-paper text-ink">
                    <svg viewBox="0 0 24 24" class="h-7 w-7" fill="currentColor" aria-hidden="true"><path :d="icons.whatsapp" /></svg>
                </span>
                <h2 class="mt-8 font-display font-extrabold uppercase tracking-tighter leading-[0.95] text-[clamp(2rem,4vw,3.4rem)]">
                    Chat on<br><span class="font-serif italic normal-case font-normal tracking-normal">WhatsApp</span>
                </h2>
                <p class="mt-4 text-lg text-paper/70">{{ whatsapp.handle }}</p>

                <a :href="chatUrl('Hi Bold Couture, ')" target="_blank" rel="noopener" class="pill-btn pill-btn--light mt-10" data-magnetic data-cursor="Chat">
                    Open WhatsApp
                </a>

                <div class="mt-12 border-t border-paper/15 pt-8">
                    <p class="text-xs tracking-[0.15em] uppercase text-paper/50">Start with</p>
                    <ul class="mt-4 flex flex-wrap gap-2">
                        <li v-for="topic in topics" :key="topic.label">
                            <a :href="chatUrl(topic.message)" target="_blank" rel="noopener" data-cursor="Chat"
                               class="inline-block rounded-full px-4 py-2.5 text-sm ring-1 ring-paper/30 transition hover:bg-paper hover:text-ink">
                                {{ topic.label }}
                            </a>
                        </li>
                    </ul>
                </div>
            </div>

            <!-- No WhatsApp number saved yet: email leads instead -->
            <div v-else class="rounded-[28px] bg-ink text-paper p-8 sm:p-12" data-reveal>
                <h2 class="font-display font-extrabold uppercase tracking-tighter leading-[0.95] text-[clamp(2rem,4vw,3.4rem)]">Write to us</h2>
                <a href="mailto:info@boldcouture.co.ls" class="pill-btn pill-btn--light mt-10" data-magnetic>info@boldcouture.co.ls</a>
            </div>

            <!-- Studio details -->
            <div class="rounded-[28px] bg-white p-8 sm:p-10 ring-1 ring-black/5" data-reveal>
                <dl class="divide-y divide-black/10 text-sm">
                    <div class="pb-6">
                        <dt class="text-xs tracking-[0.15em] uppercase text-smoke">Studio</dt>
                        <dd class="mt-2 text-base">Lithabaneng Mahlabatheng<br>Maseru 100, Lesotho</dd>
                    </div>
                    <div class="py-6">
                        <dt class="text-xs tracking-[0.15em] uppercase text-smoke">Hours</dt>
                        <dd class="mt-2 space-y-1 text-base">
                            <p v-for="[days, time] in hours" :key="days" class="flex justify-between gap-6">
                                <span>{{ days }}</span><span class="text-gray-600">{{ time }}</span>
                            </p>
                        </dd>
                    </div>
                    <div class="py-6">
                        <dt class="text-xs tracking-[0.15em] uppercase text-smoke">Email</dt>
                        <dd class="mt-2 text-base"><a href="mailto:info@boldcouture.co.ls" class="underline underline-offset-4 hover:text-smoke">info@boldcouture.co.ls</a></dd>
                    </div>
                    <div v-if="hasOtherSocials" class="pt-6 [--social-hover:theme(colors.paper)]">
                        <dt class="text-xs tracking-[0.15em] uppercase text-smoke">Follow</dt>
                        <dd class="mt-4"><SocialLinks :exclude="['whatsapp']" /></dd>
                    </div>
                </dl>
            </div>
        </section>
    </UserLayout>
</template>
