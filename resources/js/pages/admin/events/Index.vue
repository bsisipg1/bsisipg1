<script setup>
import { Link, router } from "@inertiajs/vue3";
import { computed, ref } from "vue";
import { toast } from "vue-sonner";
import ConfirmDialog from "../../../components/ConfirmDialog.vue";
import AdminLayout from "../../../layouts/AdminLayout.vue";
import { useFlashToast } from "../../../composables/useFlashToast";

defineProps({
    events: {
        type: Array,
        default: () => [],
    },
});

useFlashToast();

const confirmOpen = ref(false);
const deleting = ref(false);
const eventToDelete = ref(null);

const deleteTitle = computed(
    () => `Delete ${eventToDelete.value?.title ?? "event"}?`,
);

const deleteDescription = computed(() => {
    if (!eventToDelete.value) {
        return "";
    }

    return `This will permanently remove "${eventToDelete.value.title}". This action cannot be undone.`;
});

const openDeleteModal = (event) => {
    eventToDelete.value = event;
    confirmOpen.value = true;
};

const closeDeleteModal = () => {
    if (deleting.value) {
        return;
    }

    confirmOpen.value = false;
    eventToDelete.value = null;
};

const confirmDelete = () => {
    if (!eventToDelete.value) {
        return;
    }

    deleting.value = true;

    router.delete(`/admin/events/${eventToDelete.value.id}`, {
        preserveScroll: true,
        onSuccess: () => {
            confirmOpen.value = false;
            eventToDelete.value = null;
        },
        onError: () => {
            toast.error("Unable to delete event. Please try again.");
        },
        onFinish: () => {
            deleting.value = false;
        },
    });
};
</script>

<template>
    <AdminLayout
        title="Events"
        description="Manage upcoming festivals, cultural events, and community gatherings."
    >
        <div class="page-toolbar">
            <div class="toolbar-copy">
                <h2>Tourism Events</h2>
                <p>{{ events.length }} event(s) on record</p>
            </div>
            <Link href="/admin/events/create" prefetch class="create-btn">
                + Create Event
            </Link>
        </div>

        <section
            v-if="events.length"
            class="table-shell admin-table-wrap"
        >
            <div class="table-scroll">
                <table class="min-w-[56rem] w-full border-collapse locations-table">
                    <thead>
                        <tr>
                            <th>Event</th>
                            <th>Type</th>
                            <th>Date</th>
                            <th>Venue</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="event in events"
                            :key="event.id"
                        >
                            <td class="px-4 py-3">
                                <strong class="block text-sm text-foreground">{{
                                    event.title
                                }}</strong>
                                <p class="mt-1 max-w-xs truncate text-xs text-muted-foreground">
                                    {{ event.description }}
                                </p>
                            </td>
                            <td class="px-4 py-3">
                                <span
                                    class="inline-flex rounded-md border border-tourism/20 bg-tourism/10 px-2.5 py-0.5 text-xs font-semibold text-tourism-dark"
                                >
                                    {{ event.type_label }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-sm text-foreground">
                                <p>{{ event.date }}</p>
                                <p class="text-xs text-muted-foreground">
                                    {{ event.time || "—" }}
                                </p>
                            </td>
                            <td class="px-4 py-3 text-sm text-muted-foreground">
                                {{ event.venue }}
                            </td>
                            <td class="px-4 py-3">
                                <span
                                    class="inline-flex rounded-md px-2.5 py-0.5 text-xs font-semibold"
                                    :class="
                                        event.is_active
                                            ? 'bg-tourism/10 text-tourism-dark'
                                            : 'bg-muted text-muted-foreground'
                                    "
                                >
                                    {{
                                        event.is_active ? "Published" : "Draft"
                                    }}
                                </span>
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex flex-wrap gap-2">
                                    <Link
                                        :href="`/admin/events/${event.id}`"
                                        prefetch="click"
                                        class="rounded-md border px-2.5 py-1 text-xs font-semibold text-foreground hover:border-tourism-blue hover:text-tourism-blue"
                                    >
                                        View
                                    </Link>
                                    <Link
                                        :href="`/admin/events/${event.id}/edit`"
                                        prefetch="click"
                                        class="rounded-md border px-2.5 py-1 text-xs font-semibold text-foreground hover:border-tourism hover:text-tourism-dark"
                                    >
                                        Edit
                                    </Link>
                                    <button
                                        type="button"
                                        class="rounded-md border px-2.5 py-1 text-xs font-semibold text-destructive hover:bg-destructive/5"
                                        @click="openDeleteModal(event)"
                                    >
                                        Delete
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>

        <div v-if="events.length" class="admin-mobile-cards">
            <article
                v-for="event in events"
                :key="`mobile-${event.id}`"
                class="admin-mobile-card"
            >
                <div>
                    <p class="admin-mobile-card-title">{{ event.title }}</p>
                    <p class="admin-mobile-card-subtitle">
                        {{ event.description }}
                    </p>
                </div>

                <dl class="admin-mobile-card-meta">
                    <div>
                        <dt>Type</dt>
                        <dd>{{ event.type_label }}</dd>
                    </div>
                    <div>
                        <dt>Status</dt>
                        <dd>
                            {{ event.is_active ? "Published" : "Draft" }}
                        </dd>
                    </div>
                    <div>
                        <dt>Date</dt>
                        <dd>{{ event.date }}</dd>
                    </div>
                    <div>
                        <dt>Time</dt>
                        <dd>{{ event.time || "—" }}</dd>
                    </div>
                    <div class="full">
                        <dt>Venue</dt>
                        <dd>{{ event.venue }}</dd>
                    </div>
                </dl>

                <div class="admin-mobile-card-actions">
                    <Link
                        :href="`/admin/events/${event.id}`"
                        prefetch="click"
                        class="rounded-md border px-2.5 py-1 text-xs font-semibold text-foreground"
                    >
                        View
                    </Link>
                    <Link
                        :href="`/admin/events/${event.id}/edit`"
                        prefetch="click"
                        class="rounded-md border px-2.5 py-1 text-xs font-semibold text-foreground"
                    >
                        Edit
                    </Link>
                    <button
                        type="button"
                        class="rounded-md border px-2.5 py-1 text-xs font-semibold text-destructive"
                        @click="openDeleteModal(event)"
                    >
                        Delete
                    </button>
                </div>
            </article>
        </div>

        <section v-else class="empty-state">
            <div class="empty-icon">★</div>
            <h3>No events yet</h3>
            <p>
                Create the first official tourism event for the mobile app and
                public listings.
            </p>
            <Link
                href="/admin/events/create"
                prefetch
                class="create-btn mt-4"
            >
                + Create Event
            </Link>
        </section>

        <ConfirmDialog
            :open="confirmOpen"
            :title="deleteTitle"
            :description="deleteDescription"
            confirm-label="Delete event"
            cancel-label="Cancel"
            :loading="deleting"
            destructive
            @confirm="confirmDelete"
            @cancel="closeDeleteModal"
        />
    </AdminLayout>
</template>
