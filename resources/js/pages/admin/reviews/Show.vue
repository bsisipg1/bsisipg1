<script setup>
import { Link } from "@inertiajs/vue3";
import AdminLayout from "../../../layouts/AdminLayout.vue";
import { useFlashToast } from "../../../composables/useFlashToast";

defineProps({
    review: {
        type: Object,
        required: true,
    },
});

useFlashToast();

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
</script>

<template>
    <AdminLayout
        title="View Review"
        description="Full details for this app user review."
    >
        <div class="view-shell">
            <div class="view-header">
                <Link href="/admin/reviews" prefetch class="back-link">
                    ← Back to reviews
                </Link>
            </div>

            <div class="view-grid">
                <div class="image-panel">
                    <img
                        v-if="review.location.image_url"
                        :src="review.location.image_url"
                        :alt="review.location.name"
                        class="location-image"
                    />
                    <div v-else class="location-image placeholder">
                        No image
                    </div>
                </div>

                <div class="details-panel">
                    <span class="category-pill">{{
                        review.location.category_label
                    }}</span>
                    <h2>{{ review.location.name }}</h2>

                    <div class="review-user">
                        <img
                            v-if="review.user.profile_photo_url"
                            :src="review.user.profile_photo_url"
                            :alt="review.user.name"
                            class="user-avatar"
                        />
                        <span v-else class="user-avatar placeholder">
                            {{ initials(review.user.name) }}
                        </span>
                        <div>
                            <strong>{{ review.user.name }}</strong>
                            <p>{{ review.user.email }}</p>
                        </div>
                    </div>

                    <div class="rating-row">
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
                        <span class="rating-value">{{ review.rating }} / 5</span>
                    </div>

                    <div class="comment-block">
                        <h3>Comment</h3>
                        <p>
                            {{
                                review.comment?.trim()
                                    ? review.comment
                                    : "No comment provided"
                            }}
                        </p>
                    </div>

                    <dl class="meta-grid">
                        <div>
                            <dt>Submitted</dt>
                            <dd>{{ review.created_at }}</dd>
                        </div>
                        <div>
                            <dt>Last Updated</dt>
                            <dd>{{ review.updated_at }}</dd>
                        </div>
                        <div>
                            <dt>Latitude</dt>
                            <dd>{{ review.location.latitude }}</dd>
                        </div>
                        <div>
                            <dt>Longitude</dt>
                            <dd>{{ review.location.longitude }}</dd>
                        </div>
                    </dl>

                    <Link
                        :href="`/admin/locations/${review.location.id}`"
                        class="location-link"
                    >
                        Open location record
                    </Link>
                </div>
            </div>

            <section v-if="review.location.description" class="description-section">
                <h3>Location Description</h3>
                <p>{{ review.location.description }}</p>
            </section>
        </div>
    </AdminLayout>
</template>

<style scoped>
.view-shell {
    display: flex;
    flex-direction: column;
    gap: 1rem;
}

.view-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 1rem;
}

.back-link {
    color: #0284c7;
    text-decoration: none;
    font-size: 0.88rem;
    font-weight: 700;
}

.back-link:hover {
    color: #0369a1;
}

.view-grid {
    display: grid;
    grid-template-columns: 1.1fr 1fr;
    gap: 1rem;
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 0.85rem;
    overflow: hidden;
}

.image-panel {
    background: #f8fafc;
    min-height: 18rem;
}

.location-image {
    width: 100%;
    height: 100%;
    min-height: 18rem;
    object-fit: cover;
    display: block;
}

.location-image.placeholder {
    display: grid;
    place-items: center;
    color: #64748b;
    font-weight: 600;
}

.details-panel {
    padding: 1.25rem 1.35rem;
}

.category-pill {
    display: inline-block;
    padding: 0.2rem 0.55rem;
    border-radius: 999px;
    background: color-mix(in srgb, var(--color-primary) 10%, transparent);
    color: var(--color-primary);
    font-size: 0.68rem;
    font-weight: 700;
    text-transform: uppercase;
}

.details-panel h2 {
    margin: 0.65rem 0 0;
    font-family: "Outfit", sans-serif;
    font-size: 1.45rem;
    font-weight: 800;
    color: #0f172a;
}

.review-user {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    margin-top: 1.25rem;
}

.user-avatar {
    width: 2.75rem;
    height: 2.75rem;
    border-radius: 999px;
    object-fit: cover;
    border: 1px solid #e2e8f0;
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

.review-user p {
    margin-top: 0.15rem;
    font-size: 0.82rem;
    color: #64748b;
}

.rating-row {
    display: flex;
    align-items: center;
    gap: 0.65rem;
    margin-top: 1rem;
}

.stars {
    display: inline-flex;
    gap: 0.1rem;
}

.star {
    color: #cbd5e1;
    font-size: 1.05rem;
}

.star.filled {
    color: #f59e0b;
}

.rating-value {
    font-size: 0.92rem;
    font-weight: 700;
    color: #b45309;
}

.comment-block {
    margin-top: 1.25rem;
    padding-top: 1.25rem;
    border-top: 1px solid #e2e8f0;
}

.comment-block h3,
.description-section h3 {
    margin: 0 0 0.5rem;
    font-size: 0.82rem;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    color: #64748b;
}

.comment-block p,
.description-section p {
    margin: 0;
    font-size: 0.92rem;
    line-height: 1.65;
    color: #334155;
    white-space: pre-wrap;
}

.meta-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 0.85rem 1rem;
    margin-top: 1.25rem;
}

.meta-grid dt {
    font-size: 0.72rem;
    font-weight: 700;
    letter-spacing: 0.05em;
    text-transform: uppercase;
    color: #64748b;
}

.meta-grid dd {
    margin-top: 0.2rem;
    font-size: 0.88rem;
    color: #0f172a;
}

.location-link {
    display: inline-flex;
    margin-top: 1.25rem;
    padding: 0.55rem 0.85rem;
    border: 1px solid #cbd5e1;
    border-radius: 0.55rem;
    color: #0284c7;
    text-decoration: none;
    font-size: 0.82rem;
    font-weight: 700;
}

.location-link:hover {
    border-color: #0284c7;
}

.description-section {
    padding: 1.25rem 1.35rem;
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 0.85rem;
}

@media (max-width: 900px) {
    .view-grid {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 480px) {
    .meta-grid {
        grid-template-columns: 1fr;
    }

    .location-link {
        width: 100%;
        justify-content: center;
    }
}
</style>
