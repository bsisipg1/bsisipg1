<script setup>
import { Link, router, useForm } from "@inertiajs/vue3";
import { computed, ref } from "vue";
import { toast } from "vue-sonner";
import ConfirmDialog from "../../components/ConfirmDialog.vue";
import AdminLayout from "../../layouts/AdminLayout.vue";
import {
    toastFormErrors,
    useFlashToast,
} from "../../composables/useFlashToast";

const props = defineProps({
    appDownloadUrl: {
        type: String,
        default: "",
    },
    contactEmail: {
        type: String,
        default: "",
    },
    heroSections: {
        type: Array,
        default: () => [],
    },
});

useFlashToast();

const appSettingsForm = useForm({
    app_download_url: props.appDownloadUrl ?? "",
    contact_email: props.contactEmail ?? "",
});

const submitAppSettings = () => {
    appSettingsForm.put("/admin/settings/app", {
        preserveScroll: true,
        onError: (errors) => toastFormErrors(errors),
    });
};

const mediaPreview = ref(null);
const mediaInput = ref(null);

const createForm = useForm({
    title: "",
    subtitle: "",
    media: null,
    is_active: true,
});

const resetMediaPreview = () => {
    if (mediaPreview.value) {
        URL.revokeObjectURL(mediaPreview.value);
        mediaPreview.value = null;
    }
};

const openMediaPicker = () => {
    mediaInput.value?.click();
};

const handleMediaChange = (event) => {
    const file = event.target.files?.[0] ?? null;
    createForm.media = file;
    resetMediaPreview();
    mediaPreview.value = file ? URL.createObjectURL(file) : null;
    event.target.value = "";
};

const submitCreate = () => {
    createForm.post("/admin/settings/hero-sections", {
        forceFormData: true,
        onSuccess: () => {
            createForm.reset();
            createForm.is_active = true;
            resetMediaPreview();
        },
        onError: (errors) => toastFormErrors(errors),
    });
};

const confirmOpen = ref(false);
const deleting = ref(false);
const sectionToDelete = ref(null);

const sectionLabel = computed(() => {
    if (!sectionToDelete.value) {
        return "hero section";
    }

    return (
        sectionToDelete.value.title || `Hero #${sectionToDelete.value.id}`
    );
});

const deleteTitle = computed(() => `Remove ${sectionLabel.value}?`);

const deleteDescription = computed(() => {
    if (!sectionToDelete.value) {
        return "";
    }

    return `This will remove "${sectionLabel.value}" from the app hero. This action cannot be undone.`;
});

const openDeleteModal = (section) => {
    sectionToDelete.value = section;
    confirmOpen.value = true;
};

const closeDeleteModal = () => {
    if (deleting.value) {
        return;
    }

    confirmOpen.value = false;
    sectionToDelete.value = null;
};

const confirmDelete = () => {
    if (!sectionToDelete.value) {
        return;
    }

    deleting.value = true;

    router.delete(
        `/admin/settings/hero-sections/${sectionToDelete.value.id}`,
        {
            preserveScroll: true,
            onSuccess: () => {
                confirmOpen.value = false;
                sectionToDelete.value = null;
            },
            onError: () => {
                toast.error("Unable to remove hero section. Please try again.");
            },
            onFinish: () => {
                deleting.value = false;
            },
        },
    );
};
</script>

<template>
    <AdminLayout
        title="Settings"
        description="Configure app content, contact details, and the public website download link."
    >
        <section class="settings-shell app-settings-shell">
            <header class="section-header">
                <div>
                    <h2>App Settings</h2>
                    <p>
                        Manage the mobile app download link and the contact
                        email shown on the Contact Us screen.
                    </p>
                </div>
            </header>

            <form class="app-settings-form" @submit.prevent="submitAppSettings">
                <div class="form-grid">
                    <div class="field full">
                        <label for="app-download-url">Download URL</label>
                        <input
                            id="app-download-url"
                            v-model="appSettingsForm.app_download_url"
                            type="url"
                            placeholder="https://example.com/i-baao.apk"
                        />
                        <p
                            v-if="appSettingsForm.errors.app_download_url"
                            class="field-error"
                        >
                            {{ appSettingsForm.errors.app_download_url }}
                        </p>
                    </div>

                    <div class="field full">
                        <label for="contact-email">Contact Us Email</label>
                        <input
                            id="contact-email"
                            v-model="appSettingsForm.contact_email"
                            type="email"
                            placeholder="tourism@baao.gov.ph"
                        />
                        <p class="field-hint">
                            This email is displayed in the mobile app Contact
                            Us section so users can reach the tourism office.
                        </p>
                        <p
                            v-if="appSettingsForm.errors.contact_email"
                            class="field-error"
                        >
                            {{ appSettingsForm.errors.contact_email }}
                        </p>
                    </div>
                </div>

                <div class="form-actions">
                    <button
                        type="submit"
                        class="submit-btn"
                        :disabled="appSettingsForm.processing"
                    >
                        {{
                            appSettingsForm.processing
                                ? "Saving..."
                                : "Save App Settings"
                        }}
                    </button>
                </div>
            </form>
        </section>

        <section class="settings-shell">
            <header class="section-header">
                <div>
                    <h2>App Hero Section</h2>
                    <p>
                        Upload images or videos displayed at the top of the
                        mobile app. Set each item to Active to show it in the
                        app, or Inactive to hide it.
                    </p>
                </div>
                <span class="count-badge"
                    >{{ heroSections.length }} item(s)</span
                >
            </header>

            <section v-if="heroSections.length" class="table-shell admin-table-wrap">
                <div class="table-scroll">
                    <table class="hero-table">
                        <thead>
                            <tr>
                                <th>Media</th>
                                <th>Title</th>
                                <th>Subtitle</th>
                                <th>Type</th>
                                <th>Status</th>
                                <th>Updated</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr
                                v-for="section in heroSections"
                                :key="section.id"
                                :class="{ inactive: !section.is_active }"
                            >
                                <td>
                                    <div class="table-media">
                                        <img
                                            v-if="section.type === 'image'"
                                            :src="section.media_url"
                                            :alt="section.title || 'Hero image'"
                                            class="table-thumb"
                                        />
                                        <video
                                            v-else
                                            :src="section.media_url"
                                            class="table-thumb video-thumb"
                                            muted
                                            playsinline
                                            preload="metadata"
                                        />
                                    </div>
                                </td>
                                <td>
                                    <strong class="hero-title">{{
                                        section.title || "Untitled hero"
                                    }}</strong>
                                </td>
                                <td>
                                    <p class="hero-snippet">
                                        {{ section.subtitle || "—" }}
                                    </p>
                                </td>
                                <td>
                                    <span class="type-pill">{{
                                        section.type
                                    }}</span>
                                </td>
                                <td>
                                    <span
                                        class="status-pill"
                                        :class="{ active: section.is_active }"
                                    >
                                        {{
                                            section.is_active
                                                ? "Active"
                                                : "Inactive"
                                        }}
                                    </span>
                                </td>
                                <td>{{ section.updated_at }}</td>
                                <td>
                                    <div class="action-group">
                                        <Link
                                            :href="`/admin/settings/hero-sections/${section.id}/edit`"
                                            prefetch="click"
                                            class="action-btn edit"
                                        >
                                            Edit
                                        </Link>
                                        <button
                                            type="button"
                                            class="action-btn delete"
                                            @click="openDeleteModal(section)"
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

            <div v-if="heroSections.length" class="admin-mobile-cards">
                <article
                    v-for="section in heroSections"
                    :key="`mobile-${section.id}`"
                    class="admin-mobile-card"
                    :class="{ inactive: !section.is_active }"
                >
                    <div class="admin-mobile-card-header">
                        <div class="table-media">
                            <img
                                v-if="section.type === 'image'"
                                :src="section.media_url"
                                :alt="section.title || 'Hero image'"
                                class="table-thumb"
                            />
                            <video
                                v-else
                                :src="section.media_url"
                                class="table-thumb video-thumb"
                                muted
                                playsinline
                                preload="metadata"
                            />
                        </div>
                        <div class="min-w-0">
                            <p class="admin-mobile-card-title">
                                {{ section.title || "Untitled hero" }}
                            </p>
                            <p class="admin-mobile-card-subtitle">
                                {{ section.subtitle || "—" }}
                            </p>
                        </div>
                    </div>

                    <dl class="admin-mobile-card-meta">
                        <div>
                            <dt>Type</dt>
                            <dd>{{ section.type }}</dd>
                        </div>
                        <div>
                            <dt>Status</dt>
                            <dd>
                                {{
                                    section.is_active ? "Active" : "Inactive"
                                }}
                            </dd>
                        </div>
                        <div class="full">
                            <dt>Updated</dt>
                            <dd>{{ section.updated_at }}</dd>
                        </div>
                    </dl>

                    <div class="admin-mobile-card-actions">
                        <Link
                            :href="`/admin/settings/hero-sections/${section.id}/edit`"
                            prefetch="click"
                            class="action-btn edit"
                        >
                            Edit
                        </Link>
                        <button
                            type="button"
                            class="action-btn delete"
                            @click="openDeleteModal(section)"
                        >
                            Delete
                        </button>
                    </div>
                </article>
            </div>

            <div v-else class="empty-state">
                <p>No hero content yet. Add your first image or video below.</p>
            </div>

            <input
                ref="mediaInput"
                type="file"
                accept="image/*,video/*"
                class="hidden-input"
                @change="handleMediaChange"
            />

            <form class="hero-form" @submit.prevent="submitCreate">
                <h3>Add Hero Section</h3>

                <div class="form-grid">
                    <div class="field">
                        <label for="create-title">Title</label>
                        <input
                            id="create-title"
                            v-model="createForm.title"
                            type="text"
                            placeholder="Welcome to Baao"
                        />
                        <p v-if="createForm.errors.title" class="field-error">
                            {{ createForm.errors.title }}
                        </p>
                    </div>

                    <div class="field">
                        <label for="create-status">Status</label>
                        <select id="create-status" v-model="createForm.is_active">
                            <option :value="true">Active</option>
                            <option :value="false">Inactive</option>
                        </select>
                        <p v-if="createForm.errors.is_active" class="field-error">
                            {{ createForm.errors.is_active }}
                        </p>
                    </div>

                    <div class="field full">
                        <label for="create-subtitle">Subtitle</label>
                        <textarea
                            id="create-subtitle"
                            v-model="createForm.subtitle"
                            rows="3"
                            placeholder="Discover nature, culture, food, and resorts."
                        />
                        <p
                            v-if="createForm.errors.subtitle"
                            class="field-error"
                        >
                            {{ createForm.errors.subtitle }}
                        </p>
                    </div>

                    <div class="field full">
                        <label>Hero Media</label>
                        <button
                            type="button"
                            class="pick-media-btn"
                            @click="openMediaPicker"
                        >
                            + Add Image or Video
                        </button>
                        <p v-if="createForm.errors.media" class="field-error">
                            {{ createForm.errors.media }}
                        </p>
                        <div v-if="mediaPreview && createForm.media" class="media-preview">
                            <img
                                v-if="createForm.media?.type?.startsWith('image/')"
                                :src="mediaPreview"
                                alt="Hero preview"
                            />
                            <video
                                v-else-if="createForm.media?.type?.startsWith('video/')"
                                :src="mediaPreview"
                                muted
                                playsinline
                                preload="metadata"
                            />
                        </div>
                    </div>
                </div>

                <div class="form-actions">
                    <button
                        type="submit"
                        class="submit-btn"
                        :disabled="createForm.processing"
                    >
                        {{
                            createForm.processing
                                ? "Adding..."
                                : "Add Hero Section"
                        }}
                    </button>
                </div>
            </form>
        </section>

        <ConfirmDialog
            :open="confirmOpen"
            :title="deleteTitle"
            :description="deleteDescription"
            confirm-label="Remove hero"
            cancel-label="Cancel"
            :loading="deleting"
            destructive
            @confirm="confirmDelete"
            @cancel="closeDeleteModal"
        />
    </AdminLayout>
</template>

<style scoped>
.app-settings-form,
.hero-form {
    padding: 1.25rem;
}

.count-badge {
    padding: 0.35rem 0.65rem;
    border-radius: 0.35rem;
    border: 1px solid color-mix(in srgb, var(--color-primary) 18%, transparent);
    background: color-mix(in srgb, var(--color-primary) 10%, transparent);
    color: var(--color-primary);
    font-size: 0.78rem;
    font-weight: 700;
    white-space: nowrap;
}

.hero-table {
    min-width: 52rem;
}

.hero-table tbody tr.inactive {
    opacity: 0.72;
}

:global(.admin-mobile-card.inactive) {
    opacity: 0.72;
}

.table-media {
    display: flex;
    align-items: center;
}

.table-thumb {
    width: 4.5rem;
    height: 2.75rem;
    object-fit: cover;
    border-radius: 0.45rem;
    border: 1px solid var(--color-border);
    background: #0f172a;
}

.video-thumb {
    display: block;
}

.hero-title {
    display: block;
    font-size: 0.88rem;
    color: var(--color-foreground);
}

.hero-snippet {
    max-width: 14rem;
    font-size: 0.76rem;
    color: var(--color-muted-foreground);
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.type-pill,
.status-pill {
    display: inline-block;
    padding: 0.25rem 0.55rem;
    border-radius: 0.35rem;
    font-size: 0.72rem;
    font-weight: 700;
    text-transform: uppercase;
}

.type-pill {
    background: rgba(2, 132, 199, 0.1);
    color: #0284c7;
}

.status-pill {
    background: rgba(148, 163, 184, 0.18);
    color: #64748b;
}

.status-pill.active {
    background: color-mix(in srgb, var(--color-primary) 12%, transparent);
    color: var(--color-primary);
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
    color: var(--color-foreground);
    text-decoration: none;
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

.settings-shell .empty-state {
    padding: 1.5rem 1.25rem;
    text-align: center;
    color: #94a3b8;
    font-size: 0.88rem;
    font-weight: 600;
    border-bottom: 1px solid var(--color-border);
    border-style: solid;
}

.hero-form h3 {
    margin-bottom: 1rem;
    font-family: var(--font-display);
    font-size: 1rem;
    font-weight: 800;
    color: var(--color-foreground);
}

.form-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 1rem;
}

.field {
    display: flex;
    flex-direction: column;
}

.field.full {
    grid-column: 1 / -1;
}

.field label {
    margin-bottom: 0.4rem;
    font-size: 0.82rem;
    font-weight: 700;
    color: var(--color-foreground);
}

.field input,
.field select,
.field textarea {
    width: 100%;
    border: 1px solid var(--color-input);
    border-radius: var(--radius-md);
    padding: 0.68rem 0.8rem;
    font-size: 0.9rem;
    color: var(--color-foreground);
    background: var(--color-background);
    outline: none;
}

.field input:focus,
.field select:focus,
.field textarea:focus {
    border-color: var(--color-primary);
    box-shadow: 0 0 0 3px color-mix(in srgb, var(--color-primary) 12%, transparent);
}

.field-error {
    margin-top: 0.35rem;
    font-size: 0.78rem;
    color: #dc2626;
}

.field-hint {
    margin-top: 0.35rem;
    font-size: 0.78rem;
    line-height: 1.45;
    color: var(--color-muted-foreground);
}

.pick-media-btn {
    align-self: flex-start;
    border: 1px solid var(--color-primary);
    background: color-mix(in srgb, var(--color-primary) 8%, transparent);
    color: var(--color-primary);
    border-radius: var(--radius-md);
    padding: 0.5rem 0.8rem;
    font-size: 0.78rem;
    font-weight: 700;
    cursor: pointer;
}

.hidden-input {
    display: none;
}

.media-preview {
    margin-top: 0.75rem;
    border: 1px solid var(--color-border);
    border-radius: 0.65rem;
    overflow: hidden;
}

.media-preview img,
.media-preview video {
    display: block;
    width: 100%;
    max-height: 14rem;
    object-fit: cover;
    background: #0f172a;
}

.form-actions {
    display: flex;
    justify-content: flex-end;
    gap: 0.65rem;
    margin-top: 1rem;
}

@media (max-width: 720px) {
    .form-grid {
        grid-template-columns: 1fr;
    }
}
</style>
