<script setup>
import { Link } from "@inertiajs/vue3";
import { computed } from "vue";
import AdminLayout from "../../layouts/AdminLayout.vue";

defineProps({
    stats: {
        type: Object,
        required: true,
    },
    topRatedLocations: {
        type: Array,
        default: () => [],
    },
});

const maxRating = 5;

const barWidth = (rating) => `${(rating / maxRating) * 100}%`;

const todayLabel = computed(() =>
    new Intl.DateTimeFormat("en-PH", {
        weekday: "long",
        year: "numeric",
        month: "long",
        day: "numeric",
    }).format(new Date()),
);

const statCards = [
    {
        key: "locations",
        label: "Total Locations",
        valueKey: "locations_count",
        hint: "Registered tourism spots",
        icon: "map",
        accent: "navy",
    },
    {
        key: "users",
        label: "App Users",
        valueKey: "app_users_count",
        hint: "Mobile app accounts",
        icon: "users",
        accent: "teal",
    },
    {
        key: "reviews",
        label: "App Reviews",
        valueKey: "reviews_count",
        hint: "Ratings submitted",
        icon: "star",
        accent: "gold",
    },
    {
        key: "status",
        label: "System Status",
        value: "Online",
        hint: "All services operational",
        icon: "activity",
        accent: "navy",
    },
];

const quickActions = [
    {
        label: "Add new location",
        description: "Register a tourism destination",
        href: "/admin/locations/create",
        icon: "plus",
    },
    {
        label: "Create event",
        description: "Publish festivals and gatherings",
        href: "/admin/events/create",
        icon: "calendar",
    },
    {
        label: "View app reviews",
        description: "Read ratings and comments",
        href: "/admin/reviews",
        icon: "star",
    },
    {
        label: "Manage users",
        description: "Review admin and app accounts",
        href: "/admin/users",
        icon: "users",
    },
    {
        label: "System settings",
        description: "Update portal configuration",
        href: "/admin/settings",
        icon: "settings",
    },
];
</script>

<template>
    <AdminLayout
        title="Dashboard"
        description="Overview of tourism data, activity, and system status."
    >
        <div class="space-y-4 md:space-y-6">
            <section class="welcome-banner">
                <div class="welcome-copy">
                    <p class="welcome-eyebrow">
                        Local Government Unit · Municipality of Baao
                    </p>
                    <h2>Tourism Management Dashboard</h2>
                    <p class="welcome-text">
                        Monitor destinations, community events, and visitor
                        feedback from one official portal.
                    </p>
                    <p class="welcome-date">{{ todayLabel }}</p>
                </div>
                <div class="welcome-status" aria-live="polite">
                    <span class="status-dot" aria-hidden="true" />
                    <div>
                        <p class="status-label">Portal Status</p>
                        <p class="status-value">Operational</p>
                    </div>
                </div>
            </section>

            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <div
                    v-for="(card, index) in statCards"
                    :key="card.key"
                    class="admin-stat-card rounded-lg border bg-card text-card-foreground"
                    :class="`accent-${card.accent}`"
                    :style="{ animationDelay: `${index * 60}ms` }"
                >
                    <div
                        class="flex flex-row items-center justify-between p-5 pb-2"
                    >
                        <p
                            class="text-sm font-semibold text-muted-foreground"
                        >
                            {{ card.label }}
                        </p>
                        <div
                            class="stat-icon flex size-9 items-center justify-center rounded-md"
                        >
                            <svg
                                v-if="card.icon === 'map'"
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
                                v-else-if="card.icon === 'users'"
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
                                v-else-if="card.icon === 'star'"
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
                                v-else
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="2"
                                class="size-4"
                            >
                                <path d="M22 12h-4l-3 9L9 3l-3 9H2" />
                            </svg>
                        </div>
                    </div>
                    <div class="p-5 pt-0">
                        <p
                            class="font-[family-name:var(--font-display)] text-3xl font-bold tracking-tight"
                        >
                            {{
                                card.value ??
                                stats[card.valueKey]?.toLocaleString()
                            }}
                        </p>
                        <p class="mt-1 text-xs font-medium text-muted-foreground">
                            {{ card.hint }}
                        </p>
                    </div>
                </div>
            </div>

            <div class="grid gap-4 lg:grid-cols-7">
                <div
                    class="admin-panel-card rounded-lg border bg-card text-card-foreground lg:col-span-4"
                >
                    <div
                        class="card-header flex flex-col gap-1.5 border-b p-5 md:p-6"
                    >
                        <h2
                            class="font-[family-name:var(--font-display)] text-lg font-bold leading-none"
                        >
                            Top Rated Locations
                        </h2>
                        <p class="text-sm text-muted-foreground">
                            Highest average ratings from mobile app users
                        </p>
                    </div>

                    <div class="p-5 md:p-6">
                        <div
                            v-if="topRatedLocations.length"
                            class="space-y-4"
                        >
                            <div
                                class="hidden grid-cols-[minmax(0,9rem)_1fr_5rem] gap-4 text-xs font-bold uppercase tracking-wide text-muted-foreground sm:grid"
                            >
                                <span>Location</span>
                                <span>Average rating</span>
                                <span class="text-right">Reviews</span>
                            </div>

                            <div
                                v-for="location in topRatedLocations"
                                :key="location.id"
                                class="grid grid-cols-1 gap-2 rounded-md px-1 py-1 transition-colors hover:bg-secondary/60 sm:grid-cols-[minmax(0,9rem)_1fr_5rem] sm:items-center sm:gap-4"
                            >
                                <p
                                    class="truncate text-sm font-semibold"
                                    :title="location.name"
                                >
                                    {{ location.name }}
                                </p>
                                <div class="space-y-1.5">
                                    <div
                                        class="relative h-2 overflow-hidden rounded-sm bg-secondary"
                                    >
                                        <div
                                            class="absolute inset-y-0 left-0 rounded-sm bg-primary transition-all duration-700"
                                            :style="{
                                                width: barWidth(
                                                    location.average_rating,
                                                ),
                                            }"
                                        />
                                    </div>
                                    <div
                                        class="flex items-center justify-between text-xs text-muted-foreground sm:hidden"
                                    >
                                        <span
                                            >{{ location.average_rating }} /
                                            5</span
                                        >
                                        <span
                                            >{{ location.ratings_count }}
                                            reviews</span
                                        >
                                    </div>
                                </div>
                                <div class="hidden text-right sm:block">
                                    <p class="text-sm font-bold">
                                        {{ location.average_rating }}
                                    </p>
                                    <p class="text-xs text-muted-foreground">
                                        {{ location.ratings_count }}
                                        {{
                                            location.ratings_count === 1
                                                ? "review"
                                                : "reviews"
                                        }}
                                    </p>
                                </div>
                            </div>
                        </div>

                        <div
                            v-else
                            class="flex flex-col items-center justify-center rounded-lg border border-dashed px-6 py-10 text-center"
                        >
                            <div
                                class="mb-3 flex size-11 items-center justify-center rounded-md border border-border bg-muted"
                            >
                                <svg
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="2"
                                    class="size-4 text-muted-foreground"
                                >
                                    <path
                                        d="M12 17.27L18.18 21l-1.64-7.03L22 9.24l-7.19-.61L12 2 9.19 8.63 2 9.24l5.46 4.73L5.82 21z"
                                    />
                                </svg>
                            </div>
                            <p class="text-sm font-semibold">
                                No rated locations yet
                            </p>
                            <p
                                class="mt-1 max-w-sm text-sm text-muted-foreground"
                            >
                                Ratings will appear here once app users review
                                tourism locations.
                            </p>
                        </div>
                    </div>
                </div>

                <div
                    class="admin-panel-card rounded-lg border bg-card text-card-foreground lg:col-span-3"
                >
                    <div
                        class="card-header flex flex-col gap-1.5 border-b p-5 md:p-6"
                    >
                        <h2
                            class="font-[family-name:var(--font-display)] text-lg font-bold leading-none"
                        >
                            Quick Actions
                        </h2>
                        <p class="text-sm text-muted-foreground">
                            Common office tasks and shortcuts
                        </p>
                    </div>

                    <div class="space-y-1 p-3 md:p-4">
                        <Link
                            v-for="action in quickActions"
                            :key="action.href"
                            :href="action.href"
                            class="quick-action flex items-start gap-3 rounded-md border border-transparent p-3 text-left transition-all hover:border-primary/15 hover:bg-accent"
                        >
                            <div
                                class="mt-0.5 flex size-9 shrink-0 items-center justify-center rounded-md border border-primary/15 bg-primary/10 text-primary"
                            >
                                <svg
                                    v-if="action.icon === 'plus'"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="2"
                                    class="size-4"
                                >
                                    <path d="M12 5v14M5 12h14" />
                                </svg>
                                <svg
                                    v-else-if="action.icon === 'calendar'"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="2"
                                    class="size-4"
                                >
                                    <rect
                                        x="3"
                                        y="4"
                                        width="18"
                                        height="18"
                                        rx="2"
                                    />
                                    <path d="M16 2v4M8 2v4M3 10h18" />
                                </svg>
                                <svg
                                    v-else-if="action.icon === 'star'"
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
                                    v-else-if="action.icon === 'users'"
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
                                </svg>
                                <svg
                                    v-else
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
                            </div>
                            <div class="min-w-0 flex-1">
                                <p class="text-sm font-semibold">
                                    {{ action.label }}
                                </p>
                                <p class="text-xs text-muted-foreground">
                                    {{ action.description }}
                                </p>
                            </div>
                            <svg
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="2"
                                class="mt-1 size-4 shrink-0 text-muted-foreground/70"
                                aria-hidden="true"
                            >
                                <path d="m9 18 6-6-6-6" />
                            </svg>
                        </Link>
                    </div>
                </div>
            </div>
        </div>
    </AdminLayout>
</template>

<style scoped>
.welcome-banner {
    display: flex;
    flex-wrap: wrap;
    align-items: flex-end;
    justify-content: space-between;
    gap: 1.25rem;
    padding: 1.35rem 1.4rem;
    border: 1px solid var(--color-border);
    border-radius: var(--radius-lg);
    background:
        linear-gradient(
            120deg,
            hsl(174 40% 95%) 0%,
            hsl(0 0% 100%) 48%,
            hsl(42 70% 96%) 100%
        );
    box-shadow: var(--shadow-admin);
    position: relative;
    overflow: hidden;
}

.welcome-banner::before {
    content: "";
    position: absolute;
    left: 0;
    top: 0;
    bottom: 0;
    width: 4px;
    background: linear-gradient(
        180deg,
        var(--color-primary) 0%,
        var(--color-gov-gold) 100%
    );
}

.welcome-copy {
    min-width: 0;
    padding-left: 0.35rem;
}

.welcome-eyebrow {
    font-size: 0.68rem;
    font-weight: 800;
    letter-spacing: 0.12em;
    text-transform: uppercase;
    color: var(--color-primary);
}

.welcome-copy h2 {
    margin-top: 0.35rem;
    font-family: var(--font-display);
    font-size: clamp(1.35rem, 2.2vw, 1.75rem);
    font-weight: 700;
    letter-spacing: -0.02em;
    color: var(--color-foreground);
    line-height: 1.2;
}

.welcome-text {
    margin-top: 0.45rem;
    max-width: 36rem;
    font-size: 0.9rem;
    color: var(--color-muted-foreground);
    line-height: 1.5;
}

.welcome-date {
    margin-top: 0.7rem;
    font-size: 0.78rem;
    font-weight: 600;
    color: var(--color-muted-foreground);
}

.welcome-status {
    display: flex;
    align-items: center;
    gap: 0.7rem;
    padding: 0.75rem 1rem;
    border: 1px solid color-mix(in srgb, var(--color-tourism) 25%, transparent);
    border-radius: var(--radius-md);
    background: color-mix(in srgb, var(--color-tourism) 8%, white);
}

.status-dot {
    width: 0.55rem;
    height: 0.55rem;
    border-radius: 999px;
    background: var(--color-tourism);
    box-shadow: 0 0 0 0 color-mix(in srgb, var(--color-tourism) 55%, transparent);
    animation: pulse-dot 2s ease-out infinite;
}

.status-label {
    font-size: 0.68rem;
    font-weight: 700;
    letter-spacing: 0.06em;
    text-transform: uppercase;
    color: var(--color-muted-foreground);
}

.status-value {
    font-size: 0.92rem;
    font-weight: 800;
    color: var(--color-tourism-dark);
}

.admin-stat-card {
    animation: card-in 0.4s ease-out both;
}

.admin-stat-card.accent-teal {
    border-top-color: var(--color-tourism);
}

.admin-stat-card.accent-teal .stat-icon {
    background: color-mix(in srgb, var(--color-tourism) 12%, transparent);
    color: var(--color-tourism-dark);
    border-color: color-mix(in srgb, var(--color-tourism) 22%, transparent);
}

.admin-stat-card.accent-gold {
    border-top-color: var(--color-gov-gold);
}

.admin-stat-card.accent-gold .stat-icon {
    background: color-mix(in srgb, var(--color-gov-gold) 14%, transparent);
    color: hsl(36 80% 32%);
    border-color: color-mix(in srgb, var(--color-gov-gold) 28%, transparent);
}

.quick-action:hover svg:last-child {
    color: var(--color-primary);
    transform: translateX(2px);
}

.quick-action svg:last-child {
    transition:
        transform 0.15s ease,
        color 0.15s ease;
}

@keyframes pulse-dot {
    0% {
        box-shadow: 0 0 0 0 color-mix(in srgb, var(--color-tourism) 45%, transparent);
    }
    70% {
        box-shadow: 0 0 0 8px transparent;
    }
    100% {
        box-shadow: 0 0 0 0 transparent;
    }
}

@keyframes card-in {
    from {
        opacity: 0;
        transform: translateY(8px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

@media (max-width: 640px) {
    .welcome-status {
        width: 100%;
    }
}
</style>
