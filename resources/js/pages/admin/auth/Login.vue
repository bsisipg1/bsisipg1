<script setup>
import { useForm } from "@inertiajs/vue3";

const form = useForm({
    email: "",
    password: "",
    remember: false,
});

const submit = () => {
    form.post("/admin/login", {
        onFinish: () => form.reset("password"),
    });
};
</script>

<template>
    <div
        class="flex min-h-screen items-center justify-center bg-muted px-4 py-8"
    >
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
                        <input
                            id="password"
                            v-model="form.password"
                            type="password"
                            autocomplete="current-password"
                            required
                            class="w-full rounded-md border border-input bg-background px-3 py-2.5 text-foreground outline-none transition focus:border-primary focus:ring-2 focus:ring-primary/20"
                        />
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
