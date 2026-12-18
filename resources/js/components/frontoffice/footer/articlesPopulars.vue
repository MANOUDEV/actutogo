
<script setup>
import { ref, onMounted } from "vue";
import moment from "moment";
import { useStore } from "vuex";

const store = useStore();

const loading = ref(true);
const publicationsPopularsData = ref([]);
const publicationsPopularsMessage = ref(null);
const empty = ref(2);

const truncateWords = (text, limit = 8) => {
    if (!text) return "";

    const words = text.trim().split(/\s+/);

    return words.length > limit
        ? words.slice(0, limit).join(" ") + "..."
        : text;
};

const getResults = async () => {
    loading.value = true;
    publicationsPopularsMessage.value = null;

    try {
        await store.dispatch("articlesPopulars/articlesPopularsDataRequest");

        const status = store.getters["articlesPopulars/getInfosArticlesPopularsStatus"];
        const message = store.getters["articlesPopulars/getInfosArticlesPopularsMessage"];
        const data = store.getters["articlesPopulars/getInfosArticlesPopularsData"];

        if (status === "success") {
            publicationsPopularsData.value = Array.isArray(data) ? data : [];
            empty.value = publicationsPopularsData.value.length > 0 ? 0 : 1;
        } else {
            publicationsPopularsData.value = [];
            publicationsPopularsMessage.value = message;
            empty.value = status === "empty" ? 1 : 3;
        }
    } catch (error) {
        publicationsPopularsData.value = [];
        publicationsPopularsMessage.value = "Une erreur est survenue lors du chargement des publications.";
        empty.value = 3;
    } finally {
        loading.value = false;
    }
};

const article = (slug) => {
    if (slug) {
        window.location.href = `/${slug}`;
    }
};

const categoryh = (slug) => {
    if (slug) {
        window.location.href = `/${slug}`;
    }
};

const author = (slug) => {
    if (slug) {
        window.location.href = `/authors/${slug}`;
    }
};

const getImage = (url) => url || "";

onMounted(() => {
    getResults();
});
</script>

<template>
    <div class="footer-popular-section">

        <h5 class="footer-title">
            Articles populaires
        </h5>

        <!-- CHARGEMENT -->
        <div v-if="loading" class="footer-popular-loading">

            <div v-for="n in 3" :key="n" class="footer-popular-skeleton">
                <span class="skeleton-image"></span>

                <div class="skeleton-content">
                    <span></span>
                    <span></span>
                    <span></span>
                </div>
            </div>

        </div>

        <!-- ARTICLES -->
        <div
            v-else-if="publicationsPopularsData.length > 0"
            class="footer-popular-articles"
        >

            <article
                v-for="info in publicationsPopularsData"
                :key="info.id"
                class="footer-article"
            >

                <a
                    :href="`/${info.slug}`"
                    class="footer-article-image"
                    @click.prevent="article(info.slug)"
                >
                    <img
                        :src="getImage(info.cover_media?.file_url)"
                        :alt="info.title"
                        loading="lazy"
                    >
                </a>

                <div class="footer-article-content">

                    <div class="footer-article-categories">

                        <a
                            v-for="category in info.categories"
                            :key="category.id"
                            :href="`/${category.slug}`"
                            @click.stop.prevent="categoryh(category.slug)"
                        >
                            {{ category.name }}
                        </a>

                    </div>

                    <a
                        :href="`/${info.slug}`"
                        class="footer-article-title"
                        @click.prevent="article(info.slug)"
                    >
                        {{ truncateWords(info.short_title, 8) }}
                    </a>

                    <div class="footer-article-meta">

                        <a
                            v-if="info.author?.slug"
                            :href="`/authors/${info.author.slug}`"
                            @click.stop.prevent="author(info.author.slug)"
                        >
                            {{ info.author?.author_name }}
                        </a>

                        <span v-if="info.author?.slug" class="meta-separator">·</span>

                        <time :datetime="info.published_at">
                            {{ moment(info.published_at).format("DD/MM/YYYY") }}
                        </time>

                    </div>

                </div>

            </article>

        </div>

        <!-- AUCUN ARTICLE -->
        <p v-else-if="empty === 1" class="footer-empty">
            Aucune publication disponible.
        </p>

        <!-- ERREUR -->
        <p v-else class="footer-error">
            {{ publicationsPopularsMessage }}
        </p>

    </div>
</template>
