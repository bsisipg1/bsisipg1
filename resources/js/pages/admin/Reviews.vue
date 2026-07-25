<script setup>
import { Link } from "@inertiajs/vue3";
import { computed, ref } from "vue";
import AdminLayout from "../../layouts/AdminLayout.vue";
import { useFlashToast } from "../../composables/useFlashToast";

const props = defineProps({
    reviews: {
        type: Array,
        default: () => [],
    },
    locationOptions: {
        type: Array,
        default: () => [],
    },
});

useFlashToast();

const searchQuery = ref("");
const ratingFilter = ref("all");
const locationFilter = ref("all");

const ratingOptions = [
    { value: "all", label: "All ratings" },
    { value: "5", label: "5 stars" },
    { value: "4", label: "4 stars" },
    { value: "3", label: "3 stars" },
    { value: "2", label: "2 stars" },
    { value: "1", label: "1 star" },
];

const filteredReviews = computed(() => {
    const term = searchQuery.value.trim().toLowerCase();

    return props.reviews.filter((review) => {
        const matchesRating =
            ratingFilter.value === "all" ||
            review.rating === Number(ratingFilter.value);

        const matchesLocation =
            locationFilter.value === "all" ||
            String(review.location.id) === String(locationFilter.value);

        if (!matchesRating || !matchesLocation) {
            return false;
        }

        if (!term) {
            return true;
        }

        const haystack = [
            review.user.name,
            review.location.name,
            review.location.category_label,
            review.comment,
        ]
            .join(" ")
            .toLowerCase();

        return haystack.includes(term);
    });
});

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

const starLabel = (rating) => `${rating} out of 5 stars`;

const truncateComment = (comment, length = 90) => {
    const text = comment?.trim() || "No comment provided";

    if (text.length <= length) {
        return text;
    }

    return `${text.slice(0, length).trim()}...`;
};
</script>

<template>
    <AdminLayout
        title="Reviews"
        description="Read ratings and comments submitted by mobile app users for tourism locations."
    >
        <div class="page-toolbar">
            <div class="toolbar-copy">
                <h2>App User Reviews</h2>
                <p>
                    {{ reviews.length }} review(s) ·
                    {{ filteredReviews.length }} shown
                </p>
            </div>
        </div>

        <section v-if="reviews.length" class="filters-bar">
            <div class="search-field">
                <span class="search-icon">⌕</span>
                <input
                    v-model="searchQuery"
                    type="search"
                    placeholder="Search user, location, or comment..."
                />
            </div>

            <select v-model="ratingFilter" class="filter-select">
                <option
                    v-for="option in ratingOptions"
                    :key="option.value"
                    :value="option.value"
                >
                    {{ option.label }}
                </option>
            </select>

            <select v-model="locationFilter" class="filter-select">
                <option value="all">All locations</option>
                <option
                    v-for="location in locationOptions"
                    :key="location.id"
                    :value="String(location.id)"
                >
                    {{ location.name }}
                </option>
            </select>
        </section>

        <section v-if="filteredReviews.length" class="table-shell admin-table-wrap">
            <div class="table-scroll">
                <table class="reviews-table">
                    <thead>
                        <tr>
                            <th>App User</th>
                            <th>Location</th>
                            <th>Rating</th>
                            <th>Comment</th>
                            <th>Submitted</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="review in filteredReviews"
                            :key="review.id"
                        >
                            <td>
                                <div class="user-cell">
                                    <img
                                        v-if="review.user.profile_photo_url"
                                        :src="review.user.profile_photo_url"
                                        :alt="review.user.name"
                                        class="user-avatar"
                                    />
                                    <span
                                        v-else
                                        class="user-avatar placeholder"
                                    >
                                        {{ initials(review.user.name) }}
                                    </span>
                                    <strong class="user-name">{{
                                        review.user.name
                                    }}</strong>
                                </div>
                            </td>
                            <td>
                                <div class="location-cell">
                                    <img
                                        v-if="review.location.image_url"
                                        :src="review.location.image_url"
                                        :alt="review.location.name"
                                        class="location-thumb"
                                    />
                                    <div>
                                        <strong class="location-name">{{
                                            review.location.name
                                        }}</strong>
                                        <p class="location-category">
                                            {{ review.location.category_label }}
                                        </p>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <span
                                    class="stars"
                                    :aria-label="starLabel(review.rating)"
                                >
                                    <span
                                        v-for="star in 5"
                                        :key="star"
                                        class="star"
                                        :class="{
                                            filled: star <= review.rating,
                                        }"
                                    >
                                        ★
                                    </span>
                                </span>
                            </td>
                            <td class="comment-cell">
                                {{ truncateComment(review.comment) }}
                            </td>
                            <td>{{ review.created_at }}</td>
                            <td>
                                <Link
                                    :href="`/admin/reviews/${review.id}`"
                                    prefetch="click"
                                    class="action-btn view"
                                >
                                    View
                                </Link>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>

        <div v-if="filteredReviews.length" class="admin-mobile-cards">
            <article
                v-for="review in filteredReviews"
                :key="`mobile-${review.id}`"
                class="admin-mobile-card"
            >
                <div class="admin-mobile-card-header">
                    <img
                        v-if="review.user.profile_photo_url"
                        :src="review.user.profile_photo_url"
                        :alt="review.user.name"
                        class="user-avatar"
                    />
                    <span v-else class="user-avatar placeholder">
                        {{ initials(review.user.name) }}
                    </span>
                    <div class="min-w-0">
                        <p class="admin-mobile-card-title">
                            {{ review.user.name }}
                        </p>
                        <p class="admin-mobile-card-subtitle">
                            {{ review.created_at }}
                        </p>
                    </div>
                </div>

                <dl class="admin-mobile-card-meta">
                    <div class="full">
                        <dt>Location</dt>
                        <dd>{{ review.location.name }}</dd>
                    </div>
                    <div>
                        <dt>Category</dt>
                        <dd>{{ review.location.category_label }}</dd>
                    </div>
                    <div>
                        <dt>Rating</dt>
                        <dd>
                            <span
                                class="stars"
                                :aria-label="starLabel(review.rating)"
                            >
                                <span
                                    v-for="star in 5"
                                    :key="star"
                                    class="star"
                                    :class="{ filled: star <= review.rating }"
                                >
                                    ★
                                </span>
                            </span>
                        </dd>
                    </div>
                    <div class="full">
                        <dt>Comment</dt>
                        <dd>{{ truncateComment(review.comment, 160) }}</dd>
                    </div>
                </dl>

                <div class="admin-mobile-card-actions">
                    <Link
                        :href="`/admin/reviews/${review.id}`"
                        prefetch="click"
                        class="action-btn view"
                    >
                        View
                    </Link>
                </div>
            </article>
        </div>

        <section
            v-else-if="reviews.length"
            class="empty-state filtered-empty"
        >
            <h3>No reviews match your filters</h3>
            <p>Try changing the search term or filter options.</p>
        </section>

        <section v-else class="empty-state">
            <div class="empty-icon">★</div>
            <h3>No reviews yet</h3>
            <p>
                Reviews will appear here when app users rate and comment on
                tourism locations in the mobile app.
            </p>
        </section>
    </AdminLayout>
</template>

<style scoped>
.reviews-table {
    min-width: 56rem;
}

.user-cell,
.location-cell {
    display: flex;
    align-items: center;
    gap: 0.75rem;
}

.user-avatar {
    width: 2.25rem;
    height: 2.25rem;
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
    font-size: 0.78rem;
    font-weight: 800;
}

.user-name,
.location-name {
    font-size: 0.86rem;
    color: var(--color-foreground);
}

.location-thumb {
    width: 3rem;
    height: 2.2rem;
    object-fit: cover;
    border-radius: 0.45rem;
    border: 1px solid var(--color-border);
    flex-shrink: 0;
}

.location-category {
    margin-top: 0.15rem;
    font-size: 0.72rem;
    color: var(--color-muted-foreground);
}

.stars {
    display: inline-flex;
    gap: 0.1rem;
}

.star {
    color: #cbd5e1;
    font-size: 0.95rem;
}

.star.filled {
    color: #f59e0b;
}

.comment-cell {
    max-width: 18rem;
    font-size: 0.84rem;
    color: #475569;
    line-height: 1.45;
}

.action-btn {
    border-radius: 0.55rem;
    padding: 0.35rem 0.7rem;
    font-size: 0.75rem;
    font-weight: 700;
    cursor: pointer;
    transition: background 0.2s ease, border-color 0.2s ease;
}

.action-btn.view {
    border: 1px solid var(--color-border);
    background: var(--color-card);
    color: var(--color-foreground);
    text-decoration: none;
    display: inline-flex;
    align-items: center;
}

.action-btn.view:hover {
    border-color: #0284c7;
    color: #0284c7;
}

.filtered-empty {
    border-style: solid;
}

.empty-icon {
    background: rgba(245, 158, 11, 0.14);
    color: #b45309;
}
</style>
