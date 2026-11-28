<script setup>
import { onBeforeUnmount, onMounted, ref, watch } from "vue";
import L from "leaflet";
import "leaflet/dist/leaflet.css";

// Expanded OSM envelope includes barangays that geocoders place near Baao's edge.
const BAAO_BOUNDS = {
    south: 13.42,
    west: 123.3,
    north: 13.55,
    east: 123.44,
};

const props = defineProps({
    latitude: {
        type: [String, Number],
        default: "",
    },
    longitude: {
        type: [String, Number],
        default: "",
    },
    barangays: {
        type: Array,
        default: () => [],
    },
});

const emit = defineEmits([
    "update:latitude",
    "update:longitude",
    "location-selected",
]);

const mapElement = ref(null);
const query = ref("");
const places = ref([]);
const selectedPlace = ref("");
const searching = ref(false);
const checkingMapLocation = ref(false);
const searchError = ref("");

let map;
let marker;
let mapSelectionRequest = 0;

const normalize = (value) => String(value ?? "").trim().toLowerCase();
const normalizePlaceText = (value) =>
    normalize(value).replace(/[^a-z0-9]+/g, " ").trim();

const findBarangaySearch = (searchTerm) => {
    const term = normalizePlaceText(searchTerm).replace(
        /^(barangay|brgy)\s+/,
        "",
    );

    return props.barangays.find((barangay) => {
        const label = normalizePlaceText(barangay.label);
        const shortLabel = label.replace(/\b(poblacion|pob)\b/g, "").trim();

        return term === label || term === shortLabel;
    });
};

const matchesBarangaySearch = (properties, barangay) => {
    const label = normalizePlaceText(barangay.label).replace(
        /\b(poblacion|pob)\b/g,
        "",
    );
    const placeDetails = normalizePlaceText(
        [
            properties.name,
            properties.district,
            properties.street,
            properties.locality,
        ].join(" "),
    );

    return Boolean(label) && placeDetails.includes(label.trim());
};

const isBaaoLocation = (properties = {}) => {
    const locality = normalize(properties.city || properties.county);

    return (
        (locality === "baao" || normalize(properties.name) === "baao") &&
        normalize(properties.state) === "camarines sur" &&
        normalize(properties.country) === "philippines"
    );
};

const isWithinBaaoBounds = (latitude, longitude) => {
    const lat = Number(latitude);
    const lng = Number(longitude);

    return (
        lat >= BAAO_BOUNDS.south &&
        lat <= BAAO_BOUNDS.north &&
        lng >= BAAO_BOUNDS.west &&
        lng <= BAAO_BOUNDS.east
    );
};

const validCoordinates = (latitude, longitude) => {
    const latitudeValue = String(latitude ?? "").trim();
    const longitudeValue = String(longitude ?? "").trim();

    if (!latitudeValue || !longitudeValue) {
        return false;
    }

    const lat = Number(latitudeValue);
    const lng = Number(longitudeValue);

    return (
        Number.isFinite(lat) &&
        Number.isFinite(lng) &&
        lat >= -90 &&
        lat <= 90 &&
        lng >= -180 &&
        lng <= 180
    );
};

const updateMarker = (latitude, longitude, pan = true) => {
    if (!map || !validCoordinates(latitude, longitude)) {
        return;
    }

    const coordinates = [Number(latitude), Number(longitude)];

    if (!marker) {
        marker = L.marker(coordinates).addTo(map);
    } else {
        marker.setLatLng(coordinates);
    }

    if (pan) {
        map.panTo(coordinates);
    }
};

const selectCoordinates = (latitude, longitude, placeName = "Map selection") => {
    const lat = Number(latitude);
    const lng = Number(longitude);

    if (!validCoordinates(lat, lng)) {
        return;
    }

    selectedPlace.value = placeName;
    emit("update:latitude", lat.toFixed(7));
    emit("update:longitude", lng.toFixed(7));
    emit("location-selected");
    updateMarker(lat, lng);
};

const searchPlaces = async () => {
    const searchTerm = query.value.trim();
    const requestedBarangay = findBarangaySearch(searchTerm);

    if (!searchTerm) {
        searchError.value = "Enter a place name to search.";
        places.value = [];
        return;
    }

    searching.value = true;
    searchError.value = "";
    places.value = [];

    try {
        const parameters = new URLSearchParams({
            q: `${requestedBarangay?.label || searchTerm}, Baao, Camarines Sur, Philippines`,
            limit: "10",
            lang: "en",
            bbox: [
                BAAO_BOUNDS.west,
                BAAO_BOUNDS.south,
                BAAO_BOUNDS.east,
                BAAO_BOUNDS.north,
            ].join(","),
        });
        const response = await fetch(
            `https://photon.komoot.io/api/?${parameters.toString()}`,
        );

        if (!response.ok) {
            throw new Error("The place search service is unavailable.");
        }

        const data = await response.json();
        places.value = (data.features ?? [])
            .filter((feature) => {
                const coordinates = feature.geometry?.coordinates;
                return (
                    Array.isArray(coordinates) &&
                    validCoordinates(coordinates[1], coordinates[0]) &&
                    isWithinBaaoBounds(coordinates[1], coordinates[0]) &&
                    (isBaaoLocation(feature.properties) ||
                        (requestedBarangay &&
                            matchesBarangaySearch(
                                feature.properties ?? {},
                                requestedBarangay,
                            )))
                );
            })
            .map((feature) => {
                const properties = feature.properties ?? {};
                const context = [
                    properties.street,
                    properties.district,
                    properties.city,
                    properties.state,
                    properties.country,
                ]
                    .filter((part) => part && part !== properties.name)
                    .join(", ");

                return {
                    name: properties.name || context || "Unnamed place",
                    context,
                    latitude: feature.geometry.coordinates[1],
                    longitude: feature.geometry.coordinates[0],
                };
            });

        if (!places.value.length) {
            searchError.value =
                requestedBarangay
                    ? `No mapped places found for ${requestedBarangay.label} in Baao. Try another location or click the map.`
                    : "No matching places found in Baao, Camarines Sur.";
        }
    } catch (error) {
        searchError.value =
            error instanceof Error
                ? error.message
                : "Unable to search for places right now.";
    } finally {
        searching.value = false;
    }
};

const validateMapClick = async ({ lat, lng }) => {
    const requestId = ++mapSelectionRequest;

    if (!isWithinBaaoBounds(lat, lng)) {
        checkingMapLocation.value = false;
        searchError.value = "Choose a location within Baao, Camarines Sur.";
        return;
    }

    checkingMapLocation.value = true;
    searchError.value = "";

    try {
        const parameters = new URLSearchParams({
            lat: String(lat),
            lon: String(lng),
            lang: "en",
        });
        const response = await fetch(
            `https://photon.komoot.io/reverse?${parameters.toString()}`,
        );

        if (!response.ok) {
            throw new Error("Unable to verify that location is in Baao.");
        }

        const data = await response.json();
        const properties = data.features?.[0]?.properties;

        if (requestId !== mapSelectionRequest) {
            return;
        }

        if (!isBaaoLocation(properties)) {
            searchError.value = "Choose a location within Baao, Camarines Sur.";
            return;
        }

        selectCoordinates(lat, lng);
    } catch (error) {
        if (requestId === mapSelectionRequest) {
            searchError.value =
                error instanceof Error
                    ? error.message
                    : "Unable to verify that location is in Baao.";
        }
    } finally {
        if (requestId === mapSelectionRequest) {
            checkingMapLocation.value = false;
        }
    }
};

const choosePlace = (place) => {
    selectedPlace.value = place.name;
    map?.setView([place.latitude, place.longitude], 16);
    selectCoordinates(place.latitude, place.longitude, place.name);
    places.value = [];
};

watch(
    () => [props.latitude, props.longitude],
    ([latitude, longitude]) => {
        updateMarker(latitude, longitude);
    },
);

onMounted(() => {
    const initialLatitude = validCoordinates(props.latitude, props.longitude)
        ? Number(props.latitude)
        : 13.45;
    const initialLongitude = validCoordinates(props.latitude, props.longitude)
        ? Number(props.longitude)
        : 123.36;

    map = L.map(mapElement.value).setView(
        [initialLatitude, initialLongitude],
        validCoordinates(props.latitude, props.longitude) ? 15 : 12,
    );

    L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png", {
        attribution:
            '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
        maxZoom: 19,
    }).addTo(map);

    map.on("click", (event) => {
        validateMapClick(event.latlng);
    });

    updateMarker(props.latitude, props.longitude, false);
});

onBeforeUnmount(() => {
    map?.remove();
});
</script>

<template>
    <section class="location-map-picker">
        <div class="picker-heading">
            <div>
                <h3>Choose a location on the map</h3>
                <p>
                    Search Baao, Camarines Sur or click a point within the
                    municipality.
                </p>
            </div>
            <p v-if="validCoordinates(latitude, longitude)" class="map-coordinates">
                {{ Number(latitude).toFixed(7) }},
                {{ Number(longitude).toFixed(7) }}
            </p>
        </div>

        <form class="place-search" @submit.prevent="searchPlaces">
            <input
                v-model="query"
                type="search"
                aria-label="Search for a location"
                placeholder="Search a place in Baao"
                list="baao-barangay-options"
            />
            <datalist id="baao-barangay-options">
                <option
                    v-for="barangay in barangays"
                    :key="barangay.value"
                    :value="barangay.label"
                />
            </datalist>
            <button
                type="submit"
                :disabled="searching || checkingMapLocation"
            >
                {{
                    searching
                        ? "Searching..."
                        : checkingMapLocation
                          ? "Checking map..."
                          : "Search"
                }}
            </button>
        </form>

        <p v-if="checkingMapLocation" class="search-message" role="status">
            Checking that the selected point is within Baao...
        </p>
        <p v-if="searchError" class="search-message error" role="status">
            {{ searchError }}
        </p>
        <div v-if="places.length" class="search-results">
            <button
                v-for="(place, index) in places"
                :key="`${place.name}-${place.latitude}-${index}`"
                type="button"
                class="search-result"
                @click="choosePlace(place)"
            >
                <span>{{ place.name }}</span>
                <small v-if="place.context">{{ place.context }}</small>
            </button>
        </div>

        <div ref="mapElement" class="location-map" aria-label="Location map" />
        <p v-if="selectedPlace" class="selected-place">
            Selected: {{ selectedPlace }}
        </p>
    </section>
</template>

<style scoped>
.location-map-picker {
    padding: 1rem;
    border: 1px solid #e2e8f0;
    border-radius: 0.75rem;
    background: #f8fafc;
}

.picker-heading {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 1rem;
    margin-bottom: 0.8rem;
}

.picker-heading h3 {
    font-size: 0.95rem;
    font-weight: 700;
    color: #0f172a;
}

.picker-heading p,
.selected-place,
.map-attribution {
    margin-top: 0.25rem;
    font-size: 0.78rem;
    color: #64748b;
}

.picker-heading .map-coordinates {
    flex-shrink: 0;
    font-variant-numeric: tabular-nums;
    color: var(--color-primary);
}

.place-search {
    display: flex;
    gap: 0.5rem;
    margin-bottom: 0.55rem;
}

.place-search input {
    flex: 1;
    min-width: 0;
    padding: 0.65rem 0.75rem;
    border: 1px solid #cbd5e1;
    border-radius: 0.55rem;
    background: #ffffff;
    color: #0f172a;
}

.place-search button {
    padding: 0.6rem 0.85rem;
    border: 0;
    border-radius: 0.55rem;
    background: var(--color-primary);
    color: #ffffff;
    font-size: 0.82rem;
    font-weight: 700;
    cursor: pointer;
}

.place-search button:disabled {
    opacity: 0.65;
    cursor: wait;
}

.search-message {
    margin-bottom: 0.55rem;
    font-size: 0.8rem;
}

.search-message.error {
    color: #b91c1c;
}

.search-results {
    display: grid;
    gap: 0.35rem;
    max-height: 12rem;
    margin-bottom: 0.6rem;
    overflow-y: auto;
}

.search-result {
    display: flex;
    flex-direction: column;
    align-items: flex-start;
    gap: 0.2rem;
    padding: 0.6rem 0.7rem;
    border: 1px solid #e2e8f0;
    border-radius: 0.5rem;
    background: #ffffff;
    color: #0f172a;
    text-align: left;
    cursor: pointer;
}

.search-result:hover {
    border-color: var(--color-primary);
}

.search-result span {
    font-size: 0.82rem;
    font-weight: 700;
}

.search-result small {
    color: #64748b;
    font-size: 0.74rem;
}

.location-map {
    z-index: 0;
    height: 22rem;
    border: 1px solid #cbd5e1;
    border-radius: 0.6rem;
    overflow: hidden;
}

@media (max-width: 600px) {
    .picker-heading {
        flex-direction: column;
        gap: 0.2rem;
    }

    .location-map {
        height: 18rem;
    }
}
</style>
