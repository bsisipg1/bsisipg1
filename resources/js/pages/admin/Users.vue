<script setup>
import { router } from "@inertiajs/vue3";
import { ref } from "vue";
import { toast } from "vue-sonner";
import ConfirmDialog from "../../components/ConfirmDialog.vue";
import AdminLayout from "../../layouts/AdminLayout.vue";
import { useFlashToast } from "../../composables/useFlashToast";

const props = defineProps({
    users: {
        type: Array,
        default: () => [],
    },
});

useFlashToast();

const adminCount = props.users.filter((user) => user.role === "admin").length;
const appUserCount = props.users.filter((user) => user.role === "appuser").length;

const confirmOpen = ref(false);
const deleting = ref(false);
const userToDelete = ref(null);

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

const openDeleteModal = (user) => {
    userToDelete.value = user;
    confirmOpen.value = true;
};

const closeDeleteModal = () => {
    if (deleting.value) {
        return;
    }

    confirmOpen.value = false;
    userToDelete.value = null;
};

const confirmDelete = () => {
    if (!userToDelete.value) {
        return;
    }

    deleting.value = true;

    router.delete(`/admin/users/${userToDelete.value.id}`, {
        preserveScroll: true,
        onSuccess: () => {
            confirmOpen.value = false;
            userToDelete.value = null;
        },
        onError: (errors) => {
            const firstError = Object.values(errors ?? {})[0];
            toast.error(
                firstError
                    ? Array.isArray(firstError)
                        ? firstError[0]
                        : firstError
                    : "Unable to delete app user. Please try again.",
            );
        },
        onFinish: () => {
            deleting.value = false;
        },
    });
};
</script>

<template>
    <AdminLayout
        title="Users"
        description="Review administrator and mobile app user accounts."
    >
        <div class="page-toolbar">
            <div class="toolbar-copy">
                <h2>Registered Users</h2>
                <p>
                    {{ users.length }} account(s) · {{ adminCount }} admin ·
                    {{ appUserCount }} app user(s)
                </p>
            </div>
        </div>

        <section v-if="users.length" class="table-shell admin-table-wrap">
            <div class="table-scroll">
                <table class="users-table">
                    <thead>
                        <tr>
                            <th>User</th>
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
                                <span
                                    class="role-pill"
                                    :class="user.role"
                                >
                                    {{ user.role_label }}
                                </span>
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
                                <button
                                    v-if="user.role === 'appuser'"
                                    type="button"
                                    class="action-btn delete"
                                    @click="openDeleteModal(user)"
                                >
                                    Delete
                                </button>
                                <span v-else class="action-muted">—</span>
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
                            <span class="role-pill" :class="user.role">
                                {{ user.role_label }}
                            </span>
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

                <div
                    v-if="user.role === 'appuser'"
                    class="admin-mobile-card-actions"
                >
                    <button
                        type="button"
                        class="action-btn delete"
                        @click="openDeleteModal(user)"
                    >
                        Delete
                    </button>
                </div>
            </article>
        </div>

        <section v-else class="empty-state">
            <div class="empty-icon">U</div>
            <h3>No users yet</h3>
            <p>
                User accounts will appear here when administrators or app users
                register.
            </p>
        </section>

        <ConfirmDialog
            :open="confirmOpen"
            :title="`Delete ${userToDelete?.name ?? 'user'}?`"
            :description="
                userToDelete
                    ? `This will permanently remove ${userToDelete.name}'s account, ratings, saved locations, and trips. This action cannot be undone.`
                    : ''
            "
            confirm-label="Delete user"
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
    min-width: 52rem;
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

.role-pill.appuser {
    background: color-mix(in srgb, var(--color-primary) 10%, transparent);
    color: var(--color-primary);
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

.action-btn {
    border: 1px solid #fecaca;
    background: #fff1f2;
    color: #dc2626;
    border-radius: 0.55rem;
    padding: 0.35rem 0.7rem;
    font-size: 0.75rem;
    font-weight: 700;
    cursor: pointer;
    transition: background 0.2s ease, border-color 0.2s ease;
}

.action-btn.delete:hover {
    background: #fee2e2;
    border-color: #fca5a5;
}

.action-muted {
    color: #94a3b8;
    font-size: 0.85rem;
}
</style>
