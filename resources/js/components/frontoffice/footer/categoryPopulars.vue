<script setup>
import { ref, onMounted } from "vue";
import { useStore } from "vuex";

const store = useStore();

const loading = ref(true);
const categoryPopularsData = ref([]);
const categoryPopularsMessage = ref(null);
const empty = ref(2);

const getResults = async () => {
    loading.value = true;
    categoryPopularsMessage.value = null;

    try {
        await store.dispatch("categoryPopulars/categoryPopularsDataRequest");

        const status = store.getters["categoryPopulars/getInfosCategoryPopularsStatus"];
        const message = store.getters["categoryPopulars/getInfosCategoryPopularsMessage"];
        const data = store.getters["categoryPopulars/getInfosCategoryPopularsData"];

        if (status === "success") {
            categoryPopularsData.value = Array.isArray(data) ? data : [];
            empty.value = categoryPopularsData.value.length > 0 ? 0 : 1;
        } else {
            categoryPopularsData.value = [];
            categoryPopularsMessage.value = message;
            empty.value = status === "empty" ? 1 : 3;
        }
    } catch (error) {
        categoryPopularsData.value = [];
        categoryPopularsMessage.value = "Une erreur est survenue lors du chargement des catégories.";
        empty.value = 3;
    } finally {
        loading.value = false;
    }
};

const category = (slug) => {
    if (slug) {
        window.location.href = `/${slug}`;
    }
};

onMounted(() => {
    getResults();
});
</script>

<template>
    <div class="col-lg-2 col-md-6 col-6">

        <h5 class="footer-title">
            Catégories populaires
        </h5>

        <div v-if="loading" class="footer-category-loading">
            <span v-for="n in 5" :key="n" class="footer-loading-item"></span>
        </div>

        <ul v-else-if="categoryPopularsData.length > 0" class="footer-links">

            <li
                v-for="info in categoryPopularsData"
                :key="info.id"
            >
                <a
                    :href="`/${info.slug}`"
                    @click.prevent="category(info.slug)"
                >
                    {{ info.name?.toUpperCase() }}
                </a>
            </li>

        </ul>

        <p v-else-if="empty === 1" class="footer-empty">
            Aucune catégorie disponible.
        </p>

        <p v-else class="footer-error">
            {{ categoryPopularsMessage }}
        </p>

    </div>
</template>
