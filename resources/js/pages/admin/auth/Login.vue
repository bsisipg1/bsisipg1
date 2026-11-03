<script setup>
import { Link, useForm } from "@inertiajs/vue3";
import { ref } from "vue";

const form = useForm({
    email: "",
    password: "",
    remember: false,
});

const showPassword = ref(false);

const submit = () => {
    form.post("/admin/login", {
        onFinish: () => form.reset("password"),
    });
};
</script>

<template>
    <div
        class="relative flex min-h-screen items-center justify-center bg-muted px-4 py-8"
    >
        <Link
            href="/"
            prefetch
            class="absolute left-4 top-4 inline-flex items-center gap-1.5 rounded-md border border-border bg-card px-3 py-2 text-sm font-semibold text-primary shadow-sm transition-colors hover:bg-accent md:left-6 md:top-6"
        >
            <svg
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="2"
                class="size-4"
                aria-hidden="true"
            >
                <path d="m15 18-6-6 6-6" />
            </svg>
            Back to website
        </Link>

        <div class="w-full max-w-md">
            <div class="mb-8 text-center">
                <img
                    src="/assets/images/applogo.png"
                    alt="Baao Tourism logo"
                    class="mx-auto mb-4 size-16 rounded-full border-2 border-primary/20 object-cover shadow-sm"
                />
                <p
                    class="text-xs font-bold uppercase tracking-[0.12em] text-primary"
                >
                    Municipality of Baao
                </p>
                <h1
                    class="mt-2 font-[family-name:var(--font-display)] text-2xl font-bold text-foreground"
                >
                    Admin Portal
                </h1>
                <p class="mt-2 text-sm text-muted-foreground">
                    Sign in to manage the tourism mapping system.
                </p>
            </div>

            <form
                class="rounded-lg border border-border border-t-[3px] border-t-primary bg-card p-8 shadow-sm"
                @submit.prevent="submit"
            >
                <div class="space-y-5">
                    <div>
                        <label
                            for="email"
                            class="mb-1.5 block text-sm font-medium text-foreground"
                        >
                            Email
                        </label>
                        <input
                            id="email"
                            v-model="form.email"
                            type="email"
                            autocomplete="username"
                            required
                            class="w-full rounded-md border border-input bg-background px-3 py-2.5 text-foreground outline-none transition focus:border-primary focus:ring-2 focus:ring-primary/20"
                        />
                        <p
                            v-if="form.errors.email"
                            class="mt-1.5 text-sm text-destructive"
                        >
                            {{ form.errors.email }}
                        </p>
                    </div>

                    <div>
                        <label
                            for="password"
                            class="mb-1.5 block text-sm font-medium text-foreground"
                        >
                            Password
                        </label>
                        <div class="relative">
                            <input
                                id="password"
                                v-model="form.password"
                                :type="showPassword ? 'text' : 'password'"
                                autocomplete="current-password"
                                required
                                class="w-full rounded-md border border-input bg-background px-3 py-2.5 pr-11 text-foreground outline-none transition focus:border-primary focus:ring-2 focus:ring-primary/20"
                            />
                            <button
                                type="button"
                                class="absolute inset-y-0 right-0 inline-flex w-11 items-center justify-center text-muted-foreground transition-colors hover:text-foreground"
                                :aria-label="
                                    showPassword
                                        ? 'Hide password'
                                        : 'Show password'
                                "
                                :title="
                                    showPassword
                                        ? 'Hide password'
                                        : 'Show password'
                                "
                                @click="showPassword = !showPassword"
                            >
                                <svg
                                    v-if="!showPassword"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="2"
                                    class="size-4"
                                    aria-hidden="true"
                                >
                                    <path
                                        d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7z"
                                    />
                                    <circle cx="12" cy="12" r="3" />
                                </svg>
                                <svg
                                    v-else
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="2"
                                    class="size-4"
                                    aria-hidden="true"
                                >
                                    <path
                                        d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-6.5 0-10-8-10-8a18.45 18.45 0 0 1 5.06-5.94"
                                    />
                                    <path
                                        d="M9.9 4.24A9.12 9.12 0 0 1 12 4c6.5 0 10 8 10 8a18.5 18.5 0 0 1-2.16 3.19"
                                    />
                                    <path d="m1 1 22 22" />
                                    <path
                                        d="M14.12 14.12a3 3 0 1 1-4.24-4.24"
                                    />
                                </svg>
                            </button>
                        </div>
                        <p
                            v-if="form.errors.password"
                            class="mt-1.5 text-sm text-destructive"
                        >
                            {{ form.errors.password }}
                        </p>
                    </div>

                    <label
                        class="flex items-center gap-2 text-sm text-muted-foreground"
                    >
                        <input
                            v-model="form.remember"
                            type="checkbox"
                            class="rounded border-input text-primary focus:ring-primary"
                        />
                        Remember me
                    </label>
                </div>

                <button
                    type="submit"
                    class="mt-6 w-full rounded-md bg-primary px-4 py-2.5 text-sm font-semibold text-primary-foreground transition hover:bg-primary/90 disabled:opacity-60"
                    :disabled="form.processing"
                >
                    {{ form.processing ? "Signing in..." : "Sign in" }}
                </button>
            </form>

            <p class="mt-6 text-center text-xs text-muted-foreground">
                Republic of the Philippines · Tourism Management System
            </p>
        </div>
    </div>
</template>
