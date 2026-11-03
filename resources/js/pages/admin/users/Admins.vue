<script setup>
import { router, useForm, usePage } from "@inertiajs/vue3";
import { computed, ref } from "vue";
import { toast } from "vue-sonner";
import ConfirmDialog from "../../../components/ConfirmDialog.vue";
import AdminLayout from "../../../layouts/AdminLayout.vue";
import {
    toastFormErrors,
    useFlashToast,
} from "../../../composables/useFlashToast";

defineProps({
    users: {
        type: Array,
        default: () => [],
    },
});

useFlashToast();

const page = usePage();
const authUserId = computed(() => page.props.auth?.user?.id ?? null);

const EMAIL_DOMAIN = "@baaotourism.com";

const createOpen = ref(false);
const editOpen = ref(false);
const resetOpen = ref(false);
const confirmOpen = ref(false);
const deleting = ref(false);
const selectedAdmin = ref(null);

const form = useForm({
    name: "",
    email_local: "",
    password: "",
    password_confirmation: "",
});

const editForm = useForm({
    name: "",
    email_local: "",
});

const resetForm = useForm({
    password: "",
    password_confirmation: "",
});

const deleteTitle = computed(
    () => `Delete ${selectedAdmin.value?.name ?? "administrator"}?`,
);

const deleteDescription = computed(() => {
    if (!selectedAdmin.value) {
        return "";
    }

    return `This will permanently remove "${selectedAdmin.value.name}" from the tourism office portal. This action cannot be undone.`;
});

const emailLocalFrom = (email) =>
    String(email ?? "")
        .split("@")[0]
        .replace(/[^a-zA-Z0-9._+-]/g, "")
        .toLowerCase();

const onEmailLocalInput = (event, targetForm) => {
    const raw = String(event.target.value ?? "");
    targetForm.email_local = raw
        .replace(/@.*$/, "")
        .replace(/[^a-zA-Z0-9._+-]/g, "")
        .toLowerCase();
};

const initials = (name) => {
    const parts = String(name ?? "")
        .trim()
        .split(/\s+/)
        .filter(Boolean);

    if (parts.length === 0) {
        return "?";
    }

    if (parts.length === 1) {
        return parts[0].charAt(0).toUpperCase();
    }

    return `${parts[0].charAt(0)}${parts[1].charAt(0)}`.toUpperCase();
};

const isCurrentUser = (user) =>
    authUserId.value !== null && Number(user.id) === Number(authUserId.value);

const openCreate = () => {
    form.clearErrors();
    createOpen.value = true;
};

const closeCreate = () => {
    if (form.processing) {
        return;
    }

    createOpen.value = false;
    form.reset();
    form.clearErrors();
};

const submitCreate = () => {
    form.post("/admin/admins", {
        preserveScroll: true,
        onSuccess: () => {
            createOpen.value = false;
            form.reset();
        },
        onError: (errors) => toastFormErrors(errors),
    });
};

const openEdit = (user) => {
    selectedAdmin.value = user;
    editForm.clearErrors();
    editForm.name = user.name;
    editForm.email_local = emailLocalFrom(user.email);
    editOpen.value = true;
};

const closeEdit = () => {
    if (editForm.processing) {
        return;
    }

    editOpen.value = false;
    selectedAdmin.value = null;
    editForm.reset();
    editForm.clearErrors();
};

const submitEdit = () => {
    if (!selectedAdmin.value) {
        return;
    }

    editForm.put(`/admin/admins/${selectedAdmin.value.id}`, {
        preserveScroll: true,
        onSuccess: () => {
            editOpen.value = false;
            selectedAdmin.value = null;
            editForm.reset();
        },
        onError: (errors) => toastFormErrors(errors),
    });
};

const openReset = (user) => {
    selectedAdmin.value = user;
    resetForm.clearErrors();
    resetForm.reset();
    resetOpen.value = true;
};

const closeReset = () => {
    if (resetForm.processing) {
        return;
    }

    resetOpen.value = false;
    selectedAdmin.value = null;
    resetForm.reset();
    resetForm.clearErrors();
};

const submitReset = () => {
    if (!selectedAdmin.value) {
        return;
    }

    resetForm.put(`/admin/admins/${selectedAdmin.value.id}/password`, {
        preserveScroll: true,
        onSuccess: () => {
            resetOpen.value = false;
            selectedAdmin.value = null;
            resetForm.reset();
        },
        onError: (errors) => toastFormErrors(errors),
    });
};

const openDeleteModal = (user) => {
    if (isCurrentUser(user)) {
        toast.error("You cannot delete your own administrator account.");
        return;
    }

    selectedAdmin.value = user;
    confirmOpen.value = true;
};

const closeDeleteModal = () => {
    if (deleting.value) {
        return;
    }

    confirmOpen.value = false;
    selectedAdmin.value = null;
};

const confirmDelete = () => {
    if (!selectedAdmin.value) {
        return;
    }

    deleting.value = true;

    router.delete(`/admin/admins/${selectedAdmin.value.id}`, {
        preserveScroll: true,
        onSuccess: () => {
            confirmOpen.value = false;
            selectedAdmin.value = null;
        },
        onError: () => {
            toast.error("Unable to delete administrator. Please try again.");
        },
        onFinish: () => {
            deleting.value = false;
        },
    });
};
</script>

<template>
    <AdminLayout
        title="Administrators"
        description="Staff accounts with access to the tourism office portal."
    >
        <div class="page-toolbar">
            <div class="toolbar-copy">
                <h2>Administrator Accounts</h2>
                <p>{{ users.length }} authorized officer(s)</p>
            </div>
            <button type="button" class="create-btn" @click="openCreate">
                + Create Administrator
            </button>
        </div>

        <section v-if="users.length" class="table-shell admin-table-wrap">
            <div class="table-scroll">
                <table class="users-table">
                    <thead>
                        <tr>
                            <th>Officer</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th>Sign-in</th>
                            <th>Verified</th>
                            <th>Joined</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="user in users" :key="user.id">
                            <td>
                                <div class="user-cell">
                                    <img
                                        v-if="user.profile_photo_url"
                                        :src="user.profile_photo_url"
                                        :alt="user.name"
                                        class="user-avatar"
                                    />
                                    <span
                                        v-else
                                        class="user-avatar placeholder"
                                    >
                                        {{ initials(user.name) }}
                                    </span>
                                    <strong class="user-name">{{
                                        user.name
                                    }}</strong>
                                </div>
                            </td>
                            <td class="email-cell">{{ user.email }}</td>
                            <td>
                                <span class="role-pill admin">{{
                                    user.role_label
                                }}</span>
                            </td>
                            <td>
                                <span class="sign-in-pill">
                                    {{
                                        user.uses_google
                                            ? "Google"
                                            : "Email / Password"
                                    }}
                                </span>
                            </td>
                            <td>
                                <span
                                    class="verified-pill"
                                    :class="{
                                        verified: user.email_verified,
                                    }"
                                >
                                    {{
                                        user.email_verified
                                            ? "Verified"
                                            : "Unverified"
                                    }}
                                </span>
                            </td>
                            <td>{{ user.created_at }}</td>
                            <td>
                                <div class="action-group">
                                    <button
                                        type="button"
                                        class="action-btn edit"
                                        @click="openEdit(user)"
                                    >
                                        Edit
                                    </button>
                                    <button
                                        type="button"
                                        class="action-btn key"
                                        title="Reset password"
                                        aria-label="Reset password"
                                        @click="openReset(user)"
                                    >
                                        <svg
                                            viewBox="0 0 24 24"
                                            fill="none"
                                            stroke="currentColor"
                                            stroke-width="2"
                                            class="key-icon"
                                            aria-hidden="true"
                                        >
                                            <circle cx="7.5" cy="15.5" r="3.5" />
                                            <path
                                                d="m11 12 8.5-8.5a2.12 2.12 0 0 1 3 3L14 15"
                                            />
                                            <path d="m15.5 6.5 3 3" />
                                        </svg>
                                    </button>
                                    <button
                                        type="button"
                                        class="action-btn delete"
                                        :disabled="isCurrentUser(user)"
                                        :title="
                                            isCurrentUser(user)
                                                ? 'You cannot delete your own account'
                                                : 'Delete administrator'
                                        "
                                        @click="openDeleteModal(user)"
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

        <div v-if="users.length" class="admin-mobile-cards">
            <article
                v-for="user in users"
                :key="`mobile-${user.id}`"
                class="admin-mobile-card"
            >
                <div class="admin-mobile-card-header">
                    <img
                        v-if="user.profile_photo_url"
                        :src="user.profile_photo_url"
                        :alt="user.name"
                        class="user-avatar"
                    />
                    <span v-else class="user-avatar placeholder">
                        {{ initials(user.name) }}
                    </span>
                    <div class="min-w-0">
                        <p class="admin-mobile-card-title">{{ user.name }}</p>
                        <p class="admin-mobile-card-subtitle">
                            {{ user.email }}
                        </p>
                    </div>
                </div>

                <dl class="admin-mobile-card-meta">
                    <div>
                        <dt>Role</dt>
                        <dd>
                            <span class="role-pill admin">{{
                                user.role_label
                            }}</span>
                        </dd>
                    </div>
                    <div>
                        <dt>Sign-in</dt>
                        <dd>
                            {{
                                user.uses_google
                                    ? "Google"
                                    : "Email / Password"
                            }}
                        </dd>
                    </div>
                    <div>
                        <dt>Verified</dt>
                        <dd>
                            <span
                                class="verified-pill"
                                :class="{ verified: user.email_verified }"
                            >
                                {{
                                    user.email_verified
                                        ? "Verified"
                                        : "Unverified"
                                }}
                            </span>
                        </dd>
                    </div>
                    <div>
                        <dt>Joined</dt>
                        <dd>{{ user.created_at }}</dd>
                    </div>
                </dl>

                <div class="admin-mobile-card-actions">
                    <button
                        type="button"
                        class="action-btn edit"
                        @click="openEdit(user)"
                    >
                        Edit
                    </button>
                    <button
                        type="button"
                        class="action-btn key"
                        title="Reset password"
                        aria-label="Reset password"
                        @click="openReset(user)"
                    >
                        <svg
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="2"
                            class="key-icon"
                            aria-hidden="true"
                        >
                            <circle cx="7.5" cy="15.5" r="3.5" />
                            <path d="m11 12 8.5-8.5a2.12 2.12 0 0 1 3 3L14 15" />
                            <path d="m15.5 6.5 3 3" />
                        </svg>
                    </button>
                    <button
                        type="button"
                        class="action-btn delete"
                        :disabled="isCurrentUser(user)"
                        @click="openDeleteModal(user)"
                    >
                        Delete
                    </button>
                </div>
            </article>
        </div>

        <section v-else class="empty-state">
            <div class="empty-icon">A</div>
            <h3>No administrators yet</h3>
            <p>
                Create the first administrator account to grant portal access.
            </p>
            <button type="button" class="create-btn" @click="openCreate">
                + Create Administrator
            </button>
        </section>

        <Teleport to="body">
            <Transition name="create-admin">
                <div
                    v-if="createOpen"
                    class="create-overlay"
                    @click.self="closeCreate"
                >
                    <div
                        role="dialog"
                        aria-modal="true"
                        aria-labelledby="create-admin-title"
                        class="create-dialog"
                    >
                        <div class="create-dialog-header">
                            <h2 id="create-admin-title">
                                Create Administrator
                            </h2>
                            <p>
                                Add a new staff account with access to the
                                tourism office portal.
                            </p>
                        </div>

                        <form
                            class="create-form"
                            @submit.prevent="submitCreate"
                        >
                            <div class="field">
                                <label for="admin-name">Full name</label>
                                <input
                                    id="admin-name"
                                    v-model="form.name"
                                    type="text"
                                    autocomplete="name"
                                    required
                                />
                                <p v-if="form.errors.name" class="field-error">
                                    {{ form.errors.name }}
                                </p>
                            </div>

                            <div class="field">
                                <label for="admin-email">Email</label>
                                <div
                                    class="email-input"
                                    :class="{
                                        'has-error':
                                            form.errors.email_local ||
                                            form.errors.email,
                                    }"
                                >
                                    <input
                                        id="admin-email"
                                        :value="form.email_local"
                                        type="text"
                                        inputmode="email"
                                        autocomplete="username"
                                        placeholder="username"
                                        required
                                        @input="
                                            onEmailLocalInput($event, form)
                                        "
                                    />
                                    <span
                                        class="email-domain"
                                        aria-hidden="true"
                                        >{{ EMAIL_DOMAIN }}</span
                                    >
                                </div>
                                <p class="field-hint">
                                    Official staff email always uses
                                    {{ EMAIL_DOMAIN }}
                                </p>
                                <p
                                    v-if="
                                        form.errors.email_local ||
                                        form.errors.email
                                    "
                                    class="field-error"
                                >
                                    {{
                                        form.errors.email_local ||
                                        form.errors.email
                                    }}
                                </p>
                            </div>

                            <div class="field">
                                <label for="admin-password">Password</label>
                                <input
                                    id="admin-password"
                                    v-model="form.password"
                                    type="password"
                                    autocomplete="new-password"
                                    required
                                />
                                <p
                                    v-if="form.errors.password"
                                    class="field-error"
                                >
                                    {{ form.errors.password }}
                                </p>
                            </div>

                            <div class="field">
                                <label for="admin-password-confirmation"
                                    >Confirm password</label
                                >
                                <input
                                    id="admin-password-confirmation"
                                    v-model="form.password_confirmation"
                                    type="password"
                                    autocomplete="new-password"
                                    required
                                />
                            </div>

                            <div class="create-actions">
                                <button
                                    type="button"
                                    class="cancel-btn"
                                    :disabled="form.processing"
                                    @click="closeCreate"
                                >
                                    Cancel
                                </button>
                                <button
                                    type="submit"
                                    class="submit-btn"
                                    :disabled="form.processing"
                                >
                                    {{
                                        form.processing
                                            ? "Creating..."
                                            : "Create Administrator"
                                    }}
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </Transition>
        </Teleport>

        <Teleport to="body">
            <Transition name="create-admin">
                <div
                    v-if="editOpen && selectedAdmin"
                    class="create-overlay"
                    @click.self="closeEdit"
                >
                    <div
                        role="dialog"
                        aria-modal="true"
                        aria-labelledby="edit-admin-title"
                        class="create-dialog"
                    >
                        <div class="create-dialog-header">
                            <h2 id="edit-admin-title">Edit Administrator</h2>
                            <p>
                                Update the officer name and official portal
                                email.
                            </p>
                        </div>

                        <form class="create-form" @submit.prevent="submitEdit">
                            <div class="field">
                                <label for="edit-admin-name">Full name</label>
                                <input
                                    id="edit-admin-name"
                                    v-model="editForm.name"
                                    type="text"
                                    autocomplete="name"
                                    required
                                />
                                <p
                                    v-if="editForm.errors.name"
                                    class="field-error"
                                >
                                    {{ editForm.errors.name }}
                                </p>
                            </div>

                            <div class="field">
                                <label for="edit-admin-email">Email</label>
                                <div
                                    class="email-input"
                                    :class="{
                                        'has-error':
                                            editForm.errors.email_local ||
                                            editForm.errors.email,
                                    }"
                                >
                                    <input
                                        id="edit-admin-email"
                                        :value="editForm.email_local"
                                        type="text"
                                        inputmode="email"
                                        autocomplete="username"
                                        placeholder="username"
                                        required
                                        @input="
                                            onEmailLocalInput($event, editForm)
                                        "
                                    />
                                    <span
                                        class="email-domain"
                                        aria-hidden="true"
                                        >{{ EMAIL_DOMAIN }}</span
                                    >
                                </div>
                                <p
                                    v-if="
                                        editForm.errors.email_local ||
                                        editForm.errors.email
                                    "
                                    class="field-error"
                                >
                                    {{
                                        editForm.errors.email_local ||
                                        editForm.errors.email
                                    }}
                                </p>
                            </div>

                            <div class="create-actions">
                                <button
                                    type="button"
                                    class="cancel-btn"
                                    :disabled="editForm.processing"
                                    @click="closeEdit"
                                >
                                    Cancel
                                </button>
                                <button
                                    type="submit"
                                    class="submit-btn"
                                    :disabled="editForm.processing"
                                >
                                    {{
                                        editForm.processing
                                            ? "Saving..."
                                            : "Save Changes"
                                    }}
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </Transition>
        </Teleport>

        <Teleport to="body">
            <Transition name="create-admin">
                <div
                    v-if="resetOpen && selectedAdmin"
                    class="create-overlay"
                    @click.self="closeReset"
                >
                    <div
                        role="dialog"
                        aria-modal="true"
                        aria-labelledby="reset-admin-title"
                        class="create-dialog"
                    >
                        <div class="create-dialog-header">
                            <h2 id="reset-admin-title">Reset Password</h2>
                            <p>
                                Set a new password for
                                {{ selectedAdmin.name }}.
                            </p>
                        </div>

                        <form class="create-form" @submit.prevent="submitReset">
                            <div class="field">
                                <label for="reset-admin-password"
                                    >New password</label
                                >
                                <input
                                    id="reset-admin-password"
                                    v-model="resetForm.password"
                                    type="password"
                                    autocomplete="new-password"
                                    required
                                />
                                <p
                                    v-if="resetForm.errors.password"
                                    class="field-error"
                                >
                                    {{ resetForm.errors.password }}
                                </p>
                            </div>

                            <div class="field">
                                <label for="reset-admin-password-confirmation"
                                    >Confirm new password</label
                                >
                                <input
                                    id="reset-admin-password-confirmation"
                                    v-model="resetForm.password_confirmation"
                                    type="password"
                                    autocomplete="new-password"
                                    required
                                />
                            </div>

                            <div class="create-actions">
                                <button
                                    type="button"
                                    class="cancel-btn"
                                    :disabled="resetForm.processing"
                                    @click="closeReset"
                                >
                                    Cancel
                                </button>
                                <button
                                    type="submit"
                                    class="submit-btn"
                                    :disabled="resetForm.processing"
                                >
                                    {{
                                        resetForm.processing
                                            ? "Updating..."
                                            : "Reset Password"
                                    }}
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </Transition>
        </Teleport>

        <ConfirmDialog
            :open="confirmOpen"
            :title="deleteTitle"
            :description="deleteDescription"
            confirm-label="Delete administrator"
            cancel-label="Cancel"
            :loading="deleting"
            destructive
            @confirm="confirmDelete"
            @cancel="closeDeleteModal"
        />
    </AdminLayout>
</template>

<style scoped>
.users-table {
    min-width: 56rem;
}

.user-cell {
    display: flex;
    align-items: center;
    gap: 0.75rem;
}

.user-avatar {
    width: 2.5rem;
    height: 2.5rem;
    border-radius: 999px;
    object-fit: cover;
    border: 1px solid var(--color-border);
    flex-shrink: 0;
}

.user-avatar.placeholder {
    display: grid;
    place-items: center;
    background: color-mix(in srgb, var(--color-primary) 12%, transparent);
    color: var(--color-primary);
    font-size: 0.82rem;
    font-weight: 800;
}

.user-name {
    font-size: 0.88rem;
    color: var(--color-foreground);
}

.email-cell {
    font-size: 0.84rem;
    color: #475569;
}

.role-pill,
.sign-in-pill,
.verified-pill {
    display: inline-block;
    padding: 0.25rem 0.55rem;
    border-radius: 0.35rem;
    font-size: 0.72rem;
    font-weight: 700;
}

.role-pill.admin {
    background: rgba(2, 132, 199, 0.1);
    color: #0284c7;
}

.sign-in-pill {
    background: #f1f5f9;
    color: #475569;
}

.verified-pill {
    background: rgba(148, 163, 184, 0.18);
    color: #64748b;
}

.verified-pill.verified {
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
    border-radius: 0.4rem;
    padding: 0.35rem 0.65rem;
    font-size: 0.75rem;
    font-weight: 700;
    cursor: pointer;
    color: var(--color-foreground);
    transition:
        border-color 0.1s ease,
        color 0.1s ease,
        background 0.1s ease;
}

.action-btn.edit:hover {
    border-color: var(--color-primary);
    color: var(--color-primary);
    background: color-mix(in srgb, var(--color-primary) 6%, transparent);
}

.action-btn.key {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 0.35rem 0.5rem;
    color: #b45309;
}

.action-btn.key:hover {
    border-color: #d97706;
    background: rgba(251, 191, 36, 0.12);
}

.key-icon {
    width: 0.95rem;
    height: 0.95rem;
}

.action-btn.delete {
    color: #dc2626;
}

.action-btn.delete:hover:not(:disabled) {
    border-color: #dc2626;
    background: rgba(220, 38, 38, 0.05);
}

.action-btn:disabled {
    opacity: 0.45;
    cursor: not-allowed;
}

.create-overlay {
    position: fixed;
    inset: 0;
    z-index: 100;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 1rem;
    background: rgb(15 23 42 / 0.5);
}

.create-dialog {
    width: 100%;
    max-width: 28rem;
    border: 1px solid var(--color-border);
    border-top: 3px solid var(--color-primary);
    border-radius: var(--radius-lg);
    background: var(--color-card);
    box-shadow: var(--shadow-admin-lg);
    overflow: hidden;
}

.create-dialog-header {
    padding: 1.25rem 1.35rem;
    border-bottom: 1px solid var(--color-border);
    background: linear-gradient(
        105deg,
        hsl(174 40% 94%) 0%,
        hsl(210 40% 98%) 100%
    );
}

.create-dialog-header h2 {
    font-family: var(--font-display);
    font-size: 1.15rem;
    font-weight: 700;
    color: var(--color-foreground);
}

.create-dialog-header p {
    margin-top: 0.35rem;
    font-size: 0.86rem;
    color: var(--color-muted-foreground);
    line-height: 1.5;
}

.create-form {
    display: grid;
    gap: 1rem;
    padding: 1.25rem 1.35rem 1.35rem;
}

.field {
    display: grid;
    gap: 0.4rem;
}

.field label {
    font-size: 0.82rem;
    font-weight: 700;
    color: var(--color-foreground);
}

.field input {
    width: 100%;
    border: 1px solid var(--color-border);
    border-radius: var(--radius-md);
    padding: 0.65rem 0.8rem;
    font-size: 0.9rem;
    color: var(--color-foreground);
    background: var(--color-background);
    outline: none;
}

.field input:focus {
    border-color: var(--color-primary);
    box-shadow: 0 0 0 3px
        color-mix(in srgb, var(--color-primary) 14%, transparent);
}

.email-input {
    display: flex;
    align-items: stretch;
    overflow: hidden;
    border: 1px solid var(--color-border);
    border-radius: var(--radius-md);
    background: var(--color-background);
}

.email-input:focus-within {
    border-color: var(--color-primary);
    box-shadow: 0 0 0 3px
        color-mix(in srgb, var(--color-primary) 14%, transparent);
}

.email-input.has-error {
    border-color: var(--color-destructive);
}

.email-input input {
    border: none;
    border-radius: 0;
    box-shadow: none;
    min-width: 0;
    flex: 1;
}

.email-input input:focus {
    border: none;
    box-shadow: none;
}

.email-domain {
    display: inline-flex;
    align-items: center;
    padding: 0 0.85rem;
    border-left: 1px solid var(--color-border);
    background: color-mix(in srgb, var(--color-primary) 8%, transparent);
    color: var(--color-primary);
    font-size: 0.86rem;
    font-weight: 700;
    white-space: nowrap;
    user-select: none;
}

.field-hint {
    font-size: 0.75rem;
    color: var(--color-muted-foreground);
}

.field-error {
    font-size: 0.78rem;
    color: var(--color-destructive);
}

.create-actions {
    display: flex;
    justify-content: flex-end;
    gap: 0.65rem;
    margin-top: 0.35rem;
}

.cancel-btn {
    border: 1px solid var(--color-border);
    border-radius: var(--radius-md);
    background: var(--color-background);
    padding: 0.55rem 0.9rem;
    font-size: 0.82rem;
    font-weight: 700;
    color: var(--color-foreground);
    cursor: pointer;
}

.cancel-btn:hover:not(:disabled) {
    background: var(--color-muted);
}

.cancel-btn:disabled,
.submit-btn:disabled {
    opacity: 0.65;
    cursor: not-allowed;
}

.create-admin-enter-active,
.create-admin-leave-active {
    transition: opacity 0.12s ease;
}

.create-admin-enter-active .create-dialog,
.create-admin-leave-active .create-dialog {
    transition:
        transform 0.12s ease,
        opacity 0.12s ease;
}

.create-admin-enter-from,
.create-admin-leave-to {
    opacity: 0;
}

.create-admin-enter-from .create-dialog,
.create-admin-leave-to .create-dialog {
    opacity: 0;
    transform: scale(0.98);
}

@media (max-width: 640px) {
    .create-actions {
        flex-direction: column-reverse;
    }

    .create-actions > * {
        width: 100%;
        text-align: center;
    }
}
</style>
