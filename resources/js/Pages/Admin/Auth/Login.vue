<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import InputError from '@/Components/InputError.vue';

defineProps({
    canResetPassword: Boolean,
    status: String,
});

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

const submit = () => {
    form.transform(data => ({
        ...data,
        remember: form.remember ? 'on' : '',
    })).post(route('admin.login.post'), {
        onFinish: () => form.reset('password'),
    });
};
</script>

<template>
    <Head title="Admin sign in" />

    <div class="min-h-screen grid lg:grid-cols-2 bg-[#f5f5f2]">
        <!-- Brand panel -->
        <div class="relative hidden lg:block">
            <img src="/images/brand/bg.jpg" alt="" class="absolute inset-0 h-full w-full object-cover" />
            <div class="absolute inset-0 bg-gradient-to-t from-black/80 via-black/30 to-black/10" />
            <div class="relative flex h-full flex-col justify-between p-12 text-white">
                <div class="flex items-center gap-3">
                    <img src="/images/brand/logo.jpg" alt="Bold Couture" class="h-11 w-11 rounded-full object-cover ring-2 ring-white/30" />
                    <span class="text-sm font-semibold uppercase tracking-[0.2em]">Bold Couture</span>
                </div>
                <div class="max-w-md">
                    <p class="text-3xl font-light leading-snug">Elevate your everyday luxury.</p>
                    <p class="mt-3 text-sm text-white/70">Manage products, collections and orders for the Bold Couture store.</p>
                </div>
            </div>
        </div>

        <!-- Form -->
        <div class="flex items-center justify-center px-6 py-12">
            <div class="w-full max-w-sm">
                <div class="lg:hidden flex items-center gap-3 mb-10">
                    <img src="/images/brand/logo.jpg" alt="Bold Couture" class="h-11 w-11 rounded-full object-cover" />
                    <span class="text-sm font-semibold uppercase tracking-[0.2em]">Bold Couture</span>
                </div>

                <h1 class="text-2xl font-semibold tracking-tight text-gray-900">Welcome back</h1>
                <p class="mt-1 text-sm text-gray-500">Sign in to the admin studio.</p>

                <div v-if="status" class="mt-6 rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-700">
                    {{ status }}
                </div>

                <form class="mt-8 space-y-5" @submit.prevent="submit">
                    <div>
                        <label for="email" class="block text-sm font-medium text-gray-700">Email</label>
                        <input
                            id="email"
                            v-model="form.email"
                            type="email"
                            required
                            autofocus
                            autocomplete="username"
                            class="mt-1.5 block w-full rounded-xl border-gray-200 bg-white px-4 py-2.5 text-sm shadow-sm focus:border-gray-900 focus:ring-gray-900"
                        />
                        <InputError class="mt-2" :message="form.errors.email" />
                    </div>

                    <div>
                        <div class="flex items-center justify-between">
                            <label for="password" class="block text-sm font-medium text-gray-700">Password</label>
                            <Link v-if="canResetPassword" :href="route('password.request')" class="text-xs text-gray-500 hover:text-gray-900">
                                Forgot password?
                            </Link>
                        </div>
                        <input
                            id="password"
                            v-model="form.password"
                            type="password"
                            required
                            autocomplete="current-password"
                            class="mt-1.5 block w-full rounded-xl border-gray-200 bg-white px-4 py-2.5 text-sm shadow-sm focus:border-gray-900 focus:ring-gray-900"
                        />
                        <InputError class="mt-2" :message="form.errors.password" />
                    </div>

                    <label class="flex items-center gap-2 text-sm text-gray-600">
                        <input v-model="form.remember" type="checkbox" class="rounded border-gray-300 text-gray-900 focus:ring-gray-900" />
                        Remember me
                    </label>

                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="w-full rounded-xl bg-gray-900 px-4 py-3 text-sm font-medium text-white hover:bg-black transition-colors disabled:opacity-50"
                    >
                        {{ form.processing ? 'Signing in…' : 'Sign in' }}
                    </button>
                </form>
            </div>
        </div>
    </div>
</template>
