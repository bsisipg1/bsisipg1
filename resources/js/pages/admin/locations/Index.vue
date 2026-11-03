<script setup>
import { Link, router } from "@inertiajs/vue3";
import { computed, ref } from "vue";
import { toast } from "vue-sonner";
import ConfirmDialog from "../../../components/ConfirmDialog.vue";
import AdminLayout from "../../../layouts/AdminLayout.vue";
import { useFlashToast } from "../../../composables/useFlashToast";

defineProps({
    locations: {
        type: Array,
        default: () => [],
    },
});

useFlashToast();

const confirmOpen = ref(false);
const deleting = ref(false);
const locationToDelete = ref(null);

const previewOpen = ref(false);
const previewImage = ref(null);

const openImagePreview = (location) => {
    if (!location?.image_url) {
        return;
    }

    previewImage.value = {
        url: location.image_url,
        name: location.name,
    };
    previewOpen.value = true;
};

const closeImagePreview = () => {
    previewOpen.value = false;
    previewImage.value = null;
};

const deleteTitle = computed(
    () => `Delete ${locationToDelete.value?.name ?? "location"}?`,
);

const deleteDescription = computed(() => {
    if (!locationToDelete.value) {
        return "";
    }

    return `This will permanently remove "${locationToDelete.value.name}" and its related media. This action cannot be undone.`;
});

const openDeleteModal = (location) => {
    locationToDelete.value = location;
    confirmOpen.value = true;
};

const closeDeleteModal = () => {
    if (deleting.value) {
        return;
    }

    confirmOpen.value = false;
    locationToDelete.value = null;
};

const confirmDelete = () => {
    if (!locationToDelete.value) {
        return;
    }

    deleting.value = true;

    router.delete(`/admin/locations/${locationToDelete.value.id}`, {
        preserveScroll: true,
        onSuccess: () => {
            confirmOpen.value = false;
            locationToDelete.value = null;
        },
        onError: () => {
            toast.error("Unable to delete location. Please try again.");
        },
        onFinish: () => {
            deleting.value = false;
        },
    });
};
</script>

<template>
    <AdminLayout
        title="Locations"
        description="Manage registered tourism locations across the Municipality of Baao."
    >
        <div class="page-toolbar">
            <div class="toolbar-copy">
                <h2>Registered Locations</h2>
                <p>{{ locations.length }} location(s) on record</p>
            </div>
            <Link
                href="/admin/locations/create"
                prefetch
                class="create-btn"
            >
                + Create Location
            </Link>
        </div>

        <section v-if="locations.length" class="table-shell admin-table-wrap">
            <div class="table-scroll">
                <table class="locations-table">
                    <thead>
                        <tr>
                            <th>Image</th>
                            <th>Name</th>
                            <th>Category</th>
                            <th>Barangay</th>
                            <th>Latitude</th>
                            <th>Longitude</th>
                            <th>Created</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="location in locations" :key="location.id">
                            <td>
                                <button
                                    type="button"
                                    class="thumb-btn"
                                    :aria-label="`View image of ${location.name}`"
                                    @click="openImagePreview(location)"
                                >
                                    <img
                                        :src="location.image_url"
                                        :alt="location.name"
                                        class="table-thumb"
                                    />
                                </button>
                            </td>
                            <td>
                                <strong class="location-name">{{
                                    location.name
                                }}</strong>
                                <p class="location-snippet">
                                    {{ location.description }}
                                </p>
                            </td>
                            <td>
                                <span class="category-pill">{{
                                    location.category_label
                                }}</span>
                            </td>
                            <td>{{ location.barangay_label || "—" }}</td>
                            <td>{{ location.latitude }}</td>
                            <td>{{ location.longitude }}</td>
                            <td>{{ location.created_at }}</td>
                            <td>
                                <div class="action-group">
                                    <Link
                                        :href="`/admin/locations/${location.id}`"
                                        prefetch="click"
                                        class="action-btn view"
                                    >
                                        View
                                    </Link>
                                    <Link
                                        :href="`/admin/locations/${location.id}/edit`"
                                        prefetch="click"
                                        class="action-btn edit"
                                    >
                                        Edit
                                    </Link>
                                    <button
                                        type="button"
                                        class="action-btn delete"
                                        @click="openDeleteModal(location)"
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

        <div v-if="locations.length" class="admin-mobile-cards">
            <article
                v-for="location in locations"
                :key="`mobile-${location.id}`"
                class="admin-mobile-card"
            >
                <div class="admin-mobile-card-header">
                    <button
                        type="button"
                        class="thumb-btn"
                        :aria-label="`View image of ${location.name}`"
                        @click="openImagePreview(location)"
                    >
                        <img
                            :src="location.image_url"
                            :alt="location.name"
                            class="table-thumb"
                        />
                    </button>
                    <div class="min-w-0">
                        <p class="admin-mobile-card-title">
                            {{ location.name }}
                        </p>
                        <p class="admin-mobile-card-subtitle">
                            {{ location.category_label }}
                        </p>
                    </div>
                </div>

                <dl class="admin-mobile-card-meta">
                    <div class="full">
                        <dt>Description</dt>
                        <dd>{{ location.description }}</dd>
                    </div>
                    <div>
                        <dt>Barangay</dt>
                        <dd>{{ location.barangay_label || "—" }}</dd>
                    </div>
                    <div>
                        <dt>Latitude</dt>
                        <dd>{{ location.latitude }}</dd>
                    </div>
                    <div>
                        <dt>Longitude</dt>
                        <dd>{{ location.longitude }}</dd>
                    </div>
                    <div>
                        <dt>Created</dt>
                        <dd>{{ location.created_at }}</dd>
                    </div>
                </dl>

                <div class="admin-mobile-card-actions">
                    <Link
                        :href="`/admin/locations/${location.id}`"
                        prefetch="click"
                        class="action-btn view"
                    >
                        View
                    </Link>
                    <Link
                        :href="`/admin/locations/${location.id}/edit`"
                        prefetch="click"
                        class="action-btn edit"
                    >
                        Edit
                    </Link>
                    <button
                        type="button"
                        class="action-btn delete"
                        @click="openDeleteModal(location)"
                    >
                        Delete
                    </button>
                </div>
            </article>
        </div>

        <section v-else class="empty-state">
            <div class="empty-icon">⌖</div>
            <h3>No locations yet</h3>
            <p>
                Start by creating the first official tourism location for Baao.
            </p>
            <Link
                href="/admin/locations/create"
                prefetch
                class="create-btn"
            >
                + Create Location
            </Link>
        </section>

        <ConfirmDialog
            :open="confirmOpen"
            :title="deleteTitle"
            :description="deleteDescription"
            confirm-label="Delete location"
            cancel-label="Cancel"
            :loading="deleting"
            destructive
            @confirm="confirmDelete"
            @cancel="closeDeleteModal"
        />

        <Teleport to="body">
            <Transition name="image-preview">
                <div
                    v-if="previewOpen && previewImage"
                    class="image-preview-overlay"
                    @click.self="closeImagePreview"
                    @keydown.esc="closeImagePreview"
                >
                    <div
                        class="image-preview-dialog"
                        role="dialog"
                        aria-modal="true"
                        :aria-label="previewImage.name"
                    >
                        <div class="image-preview-header">
                            <h2>{{ previewImage.name }}</h2>
                            <button
                                type="button"
                                class="image-preview-close"
                                aria-label="Close image preview"
                                @click="closeImagePreview"
                            >
                                ✕
                            </button>
                        </div>
                        <img
                            :src="previewImage.url"
                            :alt="previewImage.name"
                            class="image-preview-photo"
                        />
                    </div>
                </div>
            </Transition>
        </Teleport>
    </AdminLayout>
</template>

<style scoped>
.locations-table {
    min-width: 56rem;
}

.thumb-btn {
    display: inline-flex;
    padding: 0;
    border: none;
    background: transparent;
    cursor: zoom-in;
    border-radius: 0.45rem;
    transition: transform 0.1s ease, opacity 0.1s ease;
}

.thumb-btn:hover {
    opacity: 0.9;
}

.thumb-btn:active {
    transform: scale(0.97);
}

.table-thumb {
    width: 3.25rem;
    height: 2.25rem;
    object-fit: cover;
    border-radius: 0.45rem;
    border: 1px solid var(--color-border);
    display: block;
}

.image-preview-overlay {
    position: fixed;
    inset: 0;
    z-index: 110;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 1rem;
    background: rgb(15 23 42 / 0.72);
}

.image-preview-dialog {
    width: min(100%, 42rem);
    max-height: calc(100vh - 2rem);
    overflow: hidden;
    border-radius: var(--radius-lg);
    border: 1px solid var(--color-border);
    background: var(--color-card);
    box-shadow: var(--shadow-admin-lg);
}

.image-preview-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 1rem;
    padding: 0.85rem 1rem;
    border-bottom: 1px solid var(--color-border);
}

.image-preview-header h2 {
    margin: 0;
    font-family: var(--font-display);
    font-size: 1rem;
    font-weight: 700;
    color: var(--color-foreground);
}

.image-preview-close {
    border: 1px solid var(--color-border);
    background: var(--color-background);
    border-radius: 0.4rem;
    width: 2rem;
    height: 2rem;
    font-size: 0.85rem;
    cursor: pointer;
    color: var(--color-foreground);
}

.image-preview-close:hover {
    background: var(--color-muted);
}

.image-preview-photo {
    display: block;
    width: 100%;
    max-height: calc(100vh - 6rem);
    object-fit: contain;
    background: #0f172a;
}

.image-preview-enter-active,
.image-preview-leave-active {
    transition: opacity 0.12s ease;
}

.image-preview-enter-from,
.image-preview-leave-to {
    opacity: 0;
}

.location-name {
    display: block;
    font-size: 0.88rem;
    color: var(--color-foreground);
}

.location-snippet {
    margin-top: 0.2rem;
    max-width: 16rem;
    font-size: 0.76rem;
    color: var(--color-muted-foreground);
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.category-pill {
    display: inline-block;
    padding: 0.25rem 0.55rem;
    border-radius: 0.35rem;
    border: 1px solid color-mix(in srgb, var(--color-primary) 18%, transparent);
    background: color-mix(in srgb, var(--color-primary) 10%, transparent);
    color: var(--color-primary);
    font-size: 0.72rem;
    font-weight: 700;
    text-transform: uppercase;
}

.action-group {
    display: flex;
    flex-wrap: wrap;
    gap: 0.4rem;
}

.action-btn {
    border: 1px solid var(--color-border);
    background: var(--color-card);
    border-radius: 0.45rem;
    padding: 0.35rem 0.6rem;
    font-size: 0.75rem;
    font-weight: 700;
    cursor: pointer;
    text-decoration: none;
    color: var(--color-foreground);
    transition:
        border-color 0.2s ease,
        color 0.2s ease,
        background 0.2s ease;
}

.action-btn.view:hover {
    border-color: #0284c7;
    color: #0284c7;
}

.action-btn.edit:hover {
    border-color: var(--color-primary);
    color: var(--color-primary);
}

.action-btn.delete {
    color: #dc2626;
}

.action-btn.delete:hover {
    border-color: #dc2626;
    background: rgba(220, 38, 38, 0.05);
}
</style>
