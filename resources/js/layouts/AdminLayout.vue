<script setup>
import { Link, router, useForm, usePage } from "@inertiajs/vue3";
import { computed, onMounted, onUnmounted, ref, watch } from "vue";
import ConfirmDialog from "../components/ConfirmDialog.vue";

defineProps({
    title: {
        type: String,
        required: true,
    },
    description: {
        type: String,
        default: "",
    },
});

const page = usePage();
const user = computed(() => page.props.auth.user);
const sidebarOpen = ref(false);
const sidebarCollapsed = ref(false);
const navigating = ref(false);
const logoutConfirmOpen = ref(false);

const SIDEBAR_STORAGE_KEY = "baao-admin-sidebar-collapsed";

let removeStartListener = () => {};
let removeFinishListener = () => {};

onMounted(() => {
    try {
        sidebarCollapsed.value =
            localStorage.getItem(SIDEBAR_STORAGE_KEY) === "1";
    } catch {
        // Ignore storage access errors.
    }

    removeStartListener = router.on("start", () => {
        navigating.value = true;
    });
    removeFinishListener = router.on("finish", () => {
        navigating.value = false;
    });
});

onUnmounted(() => {
    removeStartListener();
    removeFinishListener();
});

watch(sidebarCollapsed, (collapsed) => {
    try {
        localStorage.setItem(SIDEBAR_STORAGE_KEY, collapsed ? "1" : "0");
    } catch {
        // Ignore storage access errors.
    }
});

const logoutForm = useForm({});

const navGroups = [
    {
        label: "Overview",
        items: [
            {
                label: "Dashboard",
                href: "/admin/dashboard",
                match: "/admin/dashboard",
                icon: "dashboard",
            },
        ],
    },
    {
        label: "Tourism Content",
        items: [
            {
                label: "Locations",
                href: "/admin/locations",
                match: "/admin/locations",
                icon: "locations",
            },
            {
                label: "Events",
                href: "/admin/events",
                match: "/admin/events",
                icon: "events",
            },
            {
                label: "Reviews",
                href: "/admin/reviews",
                match: "/admin/reviews",
                icon: "reviews",
            },
        ],
    },
    {
        label: "Administration",
        items: [
            {
                label: "Administrators",
                href: "/admin/admins",
                match: "/admin/admins",
                icon: "admins",
            },
            {
                label: "App Users",
                href: "/admin/app-users",
                match: "/admin/app-users",
                icon: "users",
            },
            {
                label: "Settings",
                href: "/admin/settings",
                match: "/admin/settings",
                icon: "settings",
            },
        ],
    },
];

const isActive = (match) => page.url.startsWith(match);

const openLogoutConfirm = () => {
    logoutConfirmOpen.value = true;
};

const closeLogoutConfirm = () => {
    if (logoutForm.processing) {
        return;
    }

    logoutConfirmOpen.value = false;
};

const confirmLogout = () => {
    logoutForm.post("/admin/logout", {
        onFinish: () => {
            logoutConfirmOpen.value = false;
        },
    });
};

const closeSidebar = () => {
    sidebarOpen.value = false;
};

const toggleSidebar = () => {
    if (typeof window !== "undefined" && window.matchMedia("(min-width: 768px)").matches) {
        sidebarCollapsed.value = !sidebarCollapsed.value;
        return;
    }

    sidebarOpen.value = !sidebarOpen.value;
};
</script>

<template>
    <div class="flex h-screen overflow-hidden bg-muted">
        <div
            v-if="sidebarOpen"
            class="fixed inset-0 z-40 bg-slate-950/55 backdrop-blur-[2px] md:hidden"
            @click="closeSidebar"
        />

        <aside
            class="admin-sidebar fixed inset-y-0 left-0 z-50 flex h-screen shrink-0 flex-col overflow-hidden text-white shadow-xl transition-[width,transform] duration-200 md:static md:translate-x-0"
            :class="[
                sidebarOpen ? 'translate-x-0' : '-translate-x-full',
                sidebarCollapsed ? 'w-[4.75rem]' : 'w-[17rem]',
            ]"
        >
            <div class="admin-flag-stripe" aria-hidden="true" />

            <div
                class="shrink-0 border-b border-white/10 pt-3"
                :class="sidebarCollapsed ? 'px-2 pb-3' : 'px-4 pb-4'"
            >
                <p
                    v-if="!sidebarCollapsed"
                    class="mb-2.5 text-[0.58rem] font-extrabold uppercase tracking-[0.14em] text-gov-gold"
                >
                    Republic of the Philippines
                </p>
                <div
                    class="flex items-center"
                    :class="sidebarCollapsed ? 'justify-center' : 'gap-3'"
                >
                    <img
                        src="/assets/images/applogo.png"
                        alt="Baao Tourism logo"
                        class="rounded-full border-2 border-gov-gold/80 object-cover shadow-md"
                        :class="sidebarCollapsed ? 'size-10' : 'size-11'"
                    />
                    <div v-if="!sidebarCollapsed" class="min-w-0">
                        <p
                            class="truncate font-[family-name:var(--font-display)] text-[0.95rem] font-bold leading-tight text-white"
                        >
                            Municipality of Baao
                        </p>
                        <p
                            class="mt-0.5 truncate text-[0.68rem] font-semibold uppercase tracking-[0.06em] text-white/65"
                        >
                            Tourism Office Portal
                        </p>
                    </div>
                </div>
            </div>

            <nav
                class="min-h-0 flex-1 space-y-5 overflow-y-auto py-4"
                :class="sidebarCollapsed ? 'px-2' : 'px-3'"
                aria-label="Admin navigation"
            >
                <div
                    v-for="group in navGroups"
                    :key="group.label"
                    class="space-y-1"
                >
                    <p
                        v-if="!sidebarCollapsed"
                        class="px-3 pb-1 text-[0.62rem] font-extrabold uppercase tracking-[0.12em] text-white/40"
                    >
                        {{ group.label }}
                    </p>
                    <Link
                        v-for="item in group.items"
                        :key="item.label"
                        :href="item.href"
                        :title="item.label"
                        :prefetch="['mount', 'hover']"
                        cache-for="60s"
                        class="admin-nav-link flex items-center rounded-md text-sm font-semibold transition-colors duration-100"
                        :class="[
                            sidebarCollapsed
                                ? 'justify-center px-0 py-2.5'
                                : 'gap-3 px-3 py-2.5',
                            isActive(item.match)
                                ? 'is-active bg-white text-primary shadow-sm'
                                : 'text-white/85 hover:bg-white/10 hover:text-white',
                            navigating ? 'pointer-events-none' : '',
                        ]"
                        @click="closeSidebar"
                    >
                        <span class="size-4 shrink-0" aria-hidden="true">
                            <svg
                                v-if="item.icon === 'dashboard'"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="2"
                                class="size-4"
                            >
                                <rect x="3" y="3" width="7" height="7" rx="1" />
                                <rect x="14" y="3" width="7" height="7" rx="1" />
                                <rect x="3" y="14" width="7" height="7" rx="1" />
                                <rect
                                    x="14"
                                    y="14"
                                    width="7"
                                    height="7"
                                    rx="1"
                                />
                            </svg>
                            <svg
                                v-else-if="item.icon === 'locations'"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="2"
                                class="size-4"
                            >
                                <path
                                    d="M12 21s7-4.5 7-11a7 7 0 1 0-14 0c0 6.5 7 11 7 11z"
                                />
                                <circle cx="12" cy="10" r="2.5" />
                            </svg>
                            <svg
                                v-else-if="item.icon === 'events'"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="2"
                                class="size-4"
                            >
                                <rect x="3" y="4" width="18" height="18" rx="2" />
                                <path d="M16 2v4M8 2v4M3 10h18" />
                            </svg>
                            <svg
                                v-else-if="item.icon === 'admins'"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="2"
                                class="size-4"
                            >
                                <path
                                    d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"
                                />
                                <path d="m9 12 2 2 4-4" />
                            </svg>
                            <svg
                                v-else-if="item.icon === 'users'"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="2"
                                class="size-4"
                            >
                                <path
                                    d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"
                                />
                                <circle cx="9" cy="7" r="4" />
                                <path d="M22 21v-2a4 4 0 0 0-3-3.87" />
                                <path d="M16 3.13a4 4 0 0 1 0 7.75" />
                            </svg>
                            <svg
                                v-else-if="item.icon === 'reviews'"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="2"
                                class="size-4"
                            >
                                <path
                                    d="M12 17.27L18.18 21l-1.64-7.03L22 9.24l-7.19-.61L12 2 9.19 8.63 2 9.24l5.46 4.73L5.82 21z"
                                />
                            </svg>
                            <svg
                                v-else-if="item.icon === 'settings'"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="2"
                                class="size-4"
                            >
                                <path
                                    d="M12.22 2h-.44a2 2 0 0 0-2 2v.18a2 2 0 0 1-1 1.73l-.43.25a2 2 0 0 1-2 0l-.15-.08a2 2 0 0 0-2.73.73l-.22.38a2 2 0 0 0 .73 2.73l.15.1a2 2 0 0 1 1 1.72v.51a2 2 0 0 1-1 1.74l-.15.09a2 2 0 0 0-.73 2.73l.22.38a2 2 0 0 0 2.73.73l.15-.08a2 2 0 0 1 2 0l.43.25a2 2 0 0 1 1 1.73V20a2 2 0 0 0 2 2h.44a2 2 0 0 0 2-2v-.18a2 2 0 0 1 1-1.73l.43-.25a2 2 0 0 1 2 0l.15.08a2 2 0 0 0 2.73-.73l.22-.39a2 2 0 0 0-.73-2.73l-.15-.08a2 2 0 0 1-1-1.74v-.5a2 2 0 0 1 1-1.74l.15-.09a2 2 0 0 0 .73-2.73l-.22-.38a2 2 0 0 0-2.73-.73l-.15.08a2 2 0 0 1-2 0l-.43-.25a2 2 0 0 1-1-1.73V4a2 2 0 0 0-2-2z"
                                />
                                <circle cx="12" cy="12" r="3" />
                            </svg>
                        </span>
                        <span v-if="!sidebarCollapsed">{{ item.label }}</span>
                    </Link>
                </div>
            </nav>

            <div
                class="shrink-0 space-y-2 border-t border-white/10"
                :class="sidebarCollapsed ? 'p-2' : 'p-3'"
            >
                <Link
                    href="/"
                    prefetch
                    class="flex w-full items-center justify-center gap-2 rounded-md border border-white/20 bg-white/8 text-xs font-bold text-white transition-colors duration-100 hover:bg-white/14"
                    :class="sidebarCollapsed ? 'px-2 py-2.5' : 'px-3 py-2.5'"
                    :title="sidebarCollapsed ? 'View public website' : undefined"
                    @click="closeSidebar"
                >
                    <svg
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="2"
                        class="size-3.5 shrink-0"
                        aria-hidden="true"
                    >
                        <path
                            d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"
                        />
                        <path d="M15 3h6v6" />
                        <path d="M10 14 21 3" />
                    </svg>
                    <span v-if="!sidebarCollapsed">View public website</span>
                </Link>
            </div>
        </aside>

        <div class="flex min-h-0 min-w-0 flex-1 flex-col overflow-hidden">
            <div class="h-1.5 shrink-0 bg-primary" aria-hidden="true" />

            <header
                class="z-30 flex min-h-[4.5rem] shrink-0 items-start gap-4 border-b border-border bg-card/95 px-4 py-3 shadow-sm backdrop-blur md:items-center md:px-6"
            >
                <button
                    type="button"
                    class="mt-0.5 inline-flex size-9 shrink-0 items-center justify-center rounded-md border border-border bg-background text-primary shadow-sm transition-colors hover:bg-accent md:mt-0"
                    :aria-label="
                        sidebarCollapsed
                            ? 'Expand navigation'
                            : 'Collapse navigation'
                    "
                    :title="
                        sidebarCollapsed
                            ? 'Expand side navigation'
                            : 'Collapse side navigation'
                    "
                    @click="toggleSidebar"
                >
                    <svg
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="2"
                        class="size-4 transition-transform duration-200"
                        :class="sidebarCollapsed ? 'rotate-180' : ''"
                        aria-hidden="true"
                    >
                        <path d="M4 6h16M4 12h10M4 18h16" />
                        <path d="m15 9 3 3-3 3" />
                    </svg>
                </button>

                <div class="min-w-0 flex-1">
                    <p
                        class="mb-0.5 text-[0.65rem] font-extrabold uppercase tracking-[0.12em] text-muted-foreground"
                    >
                        Local Government Unit · Tourism Management
                    </p>
                    <h1
                        class="font-[family-name:var(--font-display)] text-lg font-bold leading-snug tracking-tight text-foreground md:text-xl"
                    >
                        {{ title }}
                    </h1>
                    <p
                        v-if="description"
                        class="mt-0.5 text-sm leading-snug text-muted-foreground"
                    >
                        {{ description }}
                    </p>
                </div>

                <div class="flex shrink-0 items-center gap-2.5 self-center sm:gap-3">
                    <div
                        class="hidden items-center gap-2.5 rounded-md border border-border bg-secondary/70 px-2.5 py-1.5 sm:flex"
                    >
                        <div
                            class="flex size-8 items-center justify-center rounded-md bg-primary text-xs font-bold text-primary-foreground shadow-sm"
                        >
                            {{ user?.name?.charAt(0) ?? "A" }}
                        </div>
                        <div class="hidden text-left lg:block">
                            <p class="text-sm font-semibold leading-none">
                                {{ user?.name }}
                            </p>
                            <p class="mt-0.5 text-xs text-muted-foreground">
                                Authorized Officer
                            </p>
                        </div>
                    </div>
                    <button
                        type="button"
                        class="inline-flex h-9 items-center justify-center rounded-md border border-border bg-background px-3 text-sm font-bold text-primary shadow-sm transition-colors hover:bg-accent hover:text-accent-foreground disabled:pointer-events-none disabled:opacity-50"
                        :disabled="logoutForm.processing"
                        @click="openLogoutConfirm"
                    >
                        Logout
                    </button>
                </div>
            </header>

            <main
                class="admin-main-canvas min-h-0 flex-1 overflow-y-auto p-3 md:p-4"
            >
                <div
                    class="w-full transition-opacity duration-75"
                    :class="navigating ? 'opacity-55' : 'opacity-100'"
                >
                    <slot />
                </div>
            </main>

            <footer
                class="flex shrink-0 flex-col gap-1 border-t border-border bg-card px-4 py-3 text-xs text-muted-foreground sm:flex-row sm:items-center sm:justify-between md:px-6"
            >
                <p>
                    © 2026 Municipality of Baao · Camarines Sur · Tourism
                    Navigation System
                </p>
                <p class="font-semibold text-primary">
                    Official LGU Portal · Republic of the Philippines
                </p>
            </footer>
        </div>

        <ConfirmDialog
            :open="logoutConfirmOpen"
            title="Log out of the portal?"
            description="You will need to sign in again to manage tourism locations, events, and staff accounts."
            confirm-label="Logout"
            cancel-label="Cancel"
            :loading="logoutForm.processing"
            destructive
            @confirm="confirmLogout"
            @cancel="closeLogoutConfirm"
        />
    </div>
</template>

<style scoped>
.admin-sidebar {
    background:
        radial-gradient(
            ellipse 120% 60% at 0% 0%,
            rgb(16 185 129 / 0.28) 0%,
            transparent 55%
        ),
        linear-gradient(
            180deg,
            hsl(174 55% 22%) 0%,
            hsl(174 62% 16%) 100%
        );
}

.admin-flag-stripe {
    height: 4px;
    background: linear-gradient(
        90deg,
        hsl(174 72% 35%) 0%,
        hsl(174 72% 35%) 55%,
        var(--color-gov-gold) 55%,
        var(--color-gov-gold) 100%
    );
}

.admin-nav-link.is-active {
    box-shadow:
        0 1px 2px rgb(15 23 42 / 0.08),
        inset 3px 0 0 0 var(--color-gov-gold);
}

.admin-nav-link:active:not(.is-active) {
    background: rgb(255 255 255 / 0.16);
}
</style>
