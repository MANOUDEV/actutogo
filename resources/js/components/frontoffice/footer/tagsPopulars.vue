
<script setup>
import { ref, onMounted } from "vue";
import { useStore } from "vuex";

const store = useStore();

const loading = ref(true);
const tagsPopularsData = ref([]);
const tagsPopularsMessage = ref(null);
const empty = ref(2);

const getResults = async () => {
    loading.value = true;
    tagsPopularsMessage.value = null;

    try {
        await store.dispatch("tagsPopulars/tagsPopularsDataRequest");

        const status = store.getters["tagsPopulars/getInfosTagsPopularsStatus"];
        const message = store.getters["tagsPopulars/getInfosTagsPopularsMessage"];
        const data = store.getters["tagsPopulars/getInfosTagsPopularsData"];

        if (status === "success") {
            tagsPopularsData.value = Array.isArray(data) ? data : [];
            empty.value = tagsPopularsData.value.length > 0 ? 0 : 1;
        } else {
            tagsPopularsData.value = [];
            tagsPopularsMessage.value = message;
            empty.value = status === "empty" ? 1 : 3;
        }
    } catch (error) {
        tagsPopularsData.value = [];
        tagsPopularsMessage.value = "Une erreur est survenue lors du chargement des tags.";
        empty.value = 3;
    } finally {
        loading.value = false;
    }
};

const tag = (slug) => {
    if (slug) {
        window.location.href = `/tags/${slug}`;
    }
};

onMounted(() => {
    getResults();
});
</script>

<template>
    <div class="footer-tags-section">

        <h5 class="footer-title">
            Tags populaires
        </h5>

        <!-- CHARGEMENT -->
        <div v-if="loading" class="footer-tags-loading">

            <span
                v-for="n in 8"
                :key="n"
                class="footer-tag-skeleton"
            ></span>

        </div>

        <!-- TAGS -->
        <div
            v-else-if="tagsPopularsData.length > 0"
            class="footer-tags"
        >

            <a
                v-for="info in tagsPopularsData"
                :key="info.id"
                :href="`/tags/${info.slug}`"
                @click.prevent="tag(info.slug)"
            >
                #{{ info.name }}
            </a>

        </div>

        <!-- AUCUN TAG -->
        <p v-else-if="empty === 1" class="footer-empty">
            Aucun tag disponible.
        </p>

        <!-- ERREUR -->
        <p v-else class="footer-error">
            {{ tagsPopularsMessage }}
        </p>

    </div>
</template>
