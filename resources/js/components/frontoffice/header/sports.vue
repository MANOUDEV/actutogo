<script setup>
import { ref, onMounted } from 'vue';
import moment from 'moment';
import { useStore } from 'vuex';

const store = useStore();

const loading = ref(true);
const sportsData = ref([]);
const sportsMessage = ref(null);
const sportsState = ref(true);
const canState = ref(false);
const togoState = ref(false);
const empty = ref(2);

const truncateWords = (text, limit = 8) => {
    if (!text) return '';

    const words = text.trim().split(/\s+/);

    return words.length > limit
        ? words.slice(0, limit).join(' ') + '...'
        : text;
};

const loadData = async (action, getters) => {
    loading.value = true;
    sportsMessage.value = null;
    sportsData.value = [];
    empty.value = 2;

    try {
        await store.dispatch(action, {});

        const status = store.getters[getters.status];
        const message = store.getters[getters.message];
        const data = store.getters[getters.data];

        if (status === 'success') {
            sportsData.value = Array.isArray(data) ? data : [];
            empty.value = sportsData.value.length > 0 ? 0 : 1;
            sportsMessage.value = sportsData.value.length > 0
                ? null
                : 'Aucune publication disponible.';
        } else {
            sportsMessage.value = message || 'Aucune publication disponible.';
            empty.value = status === 'empty' ? 1 : 3;
        }
    } catch (error) {
        sportsData.value = [];
        sportsMessage.value = 'Une erreur est survenue lors du chargement des publications.';
        empty.value = 3;
    } finally {
        loading.value = false;
    }
};

const getResults = async () => {
    await loadData('sports/sportsDataRequest', {
        status: 'sports/getInfosSportsStatus',
        message: 'sports/getInfosSportsMessage',
        data: 'sports/getInfosSportsData'
    });
};

const sports = async () => {
    sportsState.value = true;
    canState.value = false;
    togoState.value = false;

    await getResults();
};

const can = async () => {
    sportsState.value = false;
    canState.value = true;
    togoState.value = false;

    await loadData('sports/canDataRequest', {
        status: 'sports/getInfosCanStatus',
        message: 'sports/getInfosCanMessage',
        data: 'sports/getInfosCanData'
    });
};

const togo = async () => {
    sportsState.value = false;
    canState.value = false;
    togoState.value = true;

    await loadData('sports/togoDataRequest', {
        status: 'sports/getInfosTogoStatus',
        message: 'sports/getInfosTogoMessage',
        data: 'sports/getInfosTogoData'
    });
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

const getImage = (url) => url || '';

onMounted(() => {
    getResults();
});
</script>

<template>
    <div class="container">
        <div v-if="loading">
            <div class="d-flex justify-content-center mt-3">
                <div class="spinner-border text-success" role="status">
                    <span class="sr-only">Loading...</span>
                </div>
            </div>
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
                        <h5 style="text-align: center; margin-top: -50px"> {{ sportsMessage }} </h5>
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
                        <h5 style="text-align: center; margin-top: -50px"> {{ sportsMessage }} </h5>
                    </div>
                    <div class="col-md-3"></div>
                </div>
            </div>

            <template v-else-if="empty === 0">
                <div v-for="result in sportsData" :key="result.id" class="col-sm-6 col-lg-3">
                    <div class="card bg-transparent" v-if="result.cover_media?.file_url">
                        <!-- Card img -->
                        <img class="card-img rounded img-header" :src='getImage(result.cover_media.file_url)' :alt='result.title'>
                        <div class="card-body px-0 pt-3">
                            <h6 class="card-title mb-0"><span @click="article(result.slug)" style="cursor: pointer" class="btn-link text-reset fw-bold" v-html="truncateWords(result.short_title, 10)"></span></h6>
                            <!-- Card info -->
                            <ul class="nav nav-divider align-items-center text-uppercase small mt-2" style="font-size: 12px">
                                <li class="nav-item">
                                    <span @click="author(result.author?.slug)" style="cursor: pointer" class="text-reset btn-link">{{ result.author?.author_name }}</span>
                                </li>
                                <li class="nav-item">{{ result.published_at ? moment(result.published_at).format("DD/MM/YYYY") : '' }}</li>
                            </ul>
                        </div>
                    </div>

                    <div v-else>
                        <div class="card mb-4">
                            <div class="card-body border rounded-3">
                                <h6 class="card-title mb-0"><span @click="article(result.slug)" style="cursor: pointer" class="btn-link text-reset fw-bold" v-html="truncateWords(result.short_title, 14)"></span></h6>
                                <p class="card-text" v-html="truncateWords(result.content, 15)"> </p>
                                <!-- Card info -->
                                <ul class="nav nav-divider align-items-center text-uppercase small mt-2">
                                    <li class="nav-item">
                                        <span @click="author(result.author?.slug)" style="cursor: pointer" class="text-reset btn-link">{{ result.author?.author_name }}</span>
                                    </li>
                                    <li class="nav-item">{{ result.published_at ? moment(result.published_at).format("DD/MM/YYYY") : '' }}</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </template>

            <!-- Trending tags -->
            <div class="row px-3">
                <div class="col-12">
                    <ul class="list-inline mt-3">
                        <li class="list-inline-item">
                            <span style="cursor: pointer" v-if="sportsState" @click="sports"
                                class="btn btn-sm btn-success">Sports</span>
                            <span style="cursor: pointer" v-else @click="sports"
                                class="btn btn-sm btn-primary-soft">Sports</span>
                        </li>
                        <li class="list-inline-item">
                            <span style="cursor: pointer" v-if="canState" @click="can"
                                class="btn btn-sm btn-success">CAN</span>
                            <span style="cursor: pointer" v-else @click="can"
                                class="btn btn-sm btn-primary-soft">CAN</span>
                        </li>
                        <li class="list-inline-item">
                            <span style="cursor: pointer" v-if="togoState" @click="togo"
                                class="btn btn-sm btn-success">Togo</span>
                            <span style="cursor: pointer" v-else @click="togo"
                                class="btn btn-sm btn-primary-soft">Togo</span>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</template>
