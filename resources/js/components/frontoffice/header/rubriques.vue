
<script setup>
import { ref, onMounted } from "vue";
import moment from "moment";
import { useStore } from "vuex";

const store = useStore();

const loading = ref(true);
const rubriquesData = ref([]);
const rubriquesMessage = ref(null);
const rubriquesState = ref(true);
const diplomatieState = ref(false);
const chroniquesState = ref(false);
const empty = ref(2);

const truncateWords = (text, limit = 8) => {
    if (!text) return "";

    const words = text.trim().split(/\s+/);

    return words.length > limit
        ? words.slice(0, limit).join(" ") + "..."
        : text;
};

const loadData = async (action, getters) => {
    loading.value = true;
    rubriquesMessage.value = null;

    try {
        await store.dispatch(action);

        const status = store.getters[getters.status];
        const message = store.getters[getters.message];
        const data = store.getters[getters.data];

        if (status === "success") {
            rubriquesData.value = Array.isArray(data) ? data : [];
            empty.value = rubriquesData.value.length > 0 ? 0 : 1;
        } else {
            rubriquesData.value = [];
            rubriquesMessage.value = message;
            empty.value = status === "empty" ? 1 : 3;
        }
    } catch (error) {
        rubriquesData.value = [];
        rubriquesMessage.value = "Une erreur est survenue lors du chargement des publications.";
        empty.value = 3;
    } finally {
        loading.value = false;
    }
};

const getResults = async () => {
    await loadData(
        "rubriques/rubriquesDataRequest",
        {
            status: "rubriques/getInfosRubriquesStatus",
            message: "rubriques/getInfosRubriquesMessage",
            data: "rubriques/getInfosRubriquesData",
        }
    );
};

const rubriques = () => {
    diplomatieState.value = false;
    chroniquesState.value = false;
    rubriquesState.value = true;

    getResults();
};

const diplomatie = async () => {
    diplomatieState.value = true;
    chroniquesState.value = false;
    rubriquesState.value = false;

    await loadData(
        "rubriques/diplomatieDataRequest",
        {
            status: "rubriques/getInfosDiplomatieStatus",
            message: "rubriques/getInfosDiplomatieMessage",
            data: "rubriques/getInfosDiplomatieData",
        }
    );
};

const chroniques = async () => {
    diplomatieState.value = false;
    chroniquesState.value = true;
    rubriquesState.value = false;

    await loadData(
        "rubriques/chroniquesDataRequest",
        {
            status: "rubriques/getInfosChroniquesStatus",
            message: "rubriques/getInfosChroniquesMessage",
            data: "rubriques/getInfosChroniquesData",
        }
    );
};

const author = (slug) => {
    if (slug) {
        window.location.href = `/authors/${slug}`;
    }
};

const article = (slug) => {
    if (slug) {
        window.location.href = `/${slug}`;
    }
};

const getImage = (url) => url || "";

onMounted(() => {
    getResults();
});
</script>

<template>
    <div class="container">

        <div v-if="loading">
            <br><br><br>
            <div class="d-flex justify-content-center mt-3">
                <div class="spinner-border text-success" role="status">
                    <span class="sr-only">Loading...</span>
                </div>
            </div>
            <br><br><br>
        </div>

        <div v-else class="row g-4 p-3 flex-fill">

            <div v-if="empty === 1">
                <div class="row">
                    <div class="col-md-3"></div>
                    <div class="col-md-6">
                        <div style="position: relative; height: 250px;">
                            <img :src="`/assets/images/empty.png`"
                                style="width: 100px; position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%);"
                                alt="empty">
                        </div>
                        <h5 style="text-align: center; margin-top: -50px">{{ rubriquesMessage }}</h5>
                    </div>
                    <div class="col-md-3"></div>
                </div>
            </div>

            <div v-else-if="empty === 3">
                <div class="row">
                    <div class="col-md-3"></div>
                    <div class="col-md-6">
                        <div style="position: relative; height: 250px;">
                            <img :src="`/assets/images/error.png`"
                                style="width: 100px; position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%);"
                                alt="empty">
                        </div>
                        <h5 style="text-align: center; margin-top: -50px">{{ rubriquesMessage }}</h5>
                    </div>
                    <div class="col-md-3"></div>
                </div>
            </div>

            <!-- Card item START -->
            <div v-else-if="empty === 0" v-for="result in rubriquesData" :key="result.id" class="col-sm-6 col-lg-3">
                <div class="card bg-transparent" v-if="result.cover_media?.file_url">
                    <!-- Card img -->
                    <img class="card-img rounded img-header" :src="getImage(result.cover_media.file_url)" :alt="result.title">
                    <div class="card-body px-0 pt-3">
                        <h6 class="card-title mb-0">
                            <span @click="article(result.slug)" style="cursor: pointer" class="btn-link text-reset fw-bold" v-html="truncateWords(result.short_title, 10)"></span>
                        </h6>
                        <!-- Card info -->
                        <ul class="nav nav-divider align-items-center text-uppercase small mt-2" style="font-size: 12px">
                            <li class="nav-item">
                                <span @click="author(result.author?.slug)" style="cursor: pointer" class="text-reset btn-link">{{ result.author?.author_name }}</span>
                            </li>
                            <li class="nav-item">{{ moment(result.published_at).format("DD/MM/YYYY") }}</li>
                        </ul>
                    </div>
                </div>

                <div v-else>
                    <div class="card mb-4">
                        <div class="card-body border rounded-3">

                            <h6 class="card-title mb-0">
                                <span @click="article(result.slug)" style="cursor: pointer" class="btn-link text-reset fw-bold" v-html="truncateWords(result.short_title, 14)"></span>
                            </h6>
                            <p class="card-text" v-html="truncateWords(result.content, 15)"></p>
                            <!-- Card info -->
                            <ul class="nav nav-divider align-items-center text-uppercase small mt-2">
                                <li class="nav-item">
                                    <span @click="author(result.author?.slug)" style="cursor: pointer" class="text-reset btn-link">{{ result.author?.author_name }}</span>
                                </li>
                                <li class="nav-item">{{ moment(result.published_at).format("DD/MM/YYYY") }}</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Trending tags -->
            <div class="row px-3">
                <div class="col-12">
                    <ul class="list-inline mt-3">
                        <li class="list-inline-item">
                            <span style="cursor: pointer" v-if="rubriquesState" @click="rubriques"
                                class="btn btn-sm btn-success">Rubriques+</span>
                            <span style="cursor: pointer" v-else @click="rubriques"
                                class="btn btn-sm btn-primary-soft">Rubriques+</span>
                        </li>
                        <li class="list-inline-item">
                            <span style="cursor: pointer" v-if="chroniquesState" @click="chroniques"
                                class="btn btn-sm btn-success">Chroniques</span>
                            <span style="cursor: pointer" v-else @click="chroniques"
                                class="btn btn-sm btn-primary-soft">Chroniques</span>
                        </li>
                        <li class="list-inline-item">
                            <span style="cursor: pointer" v-if="diplomatieState" @click="diplomatie"
                                class="btn btn-sm btn-success">Diplomatie</span>
                            <span style="cursor: pointer" v-else @click="diplomatie"
                                class="btn btn-sm btn-primary-soft">Diplomatie</span>
                        </li>
                    </ul>
                </div>
            </div>
            <!-- Row END -->

        </div>
    </div>
</template>
