import api from "@/services/axios";

const state = () => ({
    infosArticlesPopularsStatus: null,
    infosArticlesPopularsMessage: null,
    infosArticlesPopularsData: [],
});

const getters = {
    getInfosArticlesPopularsStatus(state) {
        return state.infosArticlesPopularsStatus;
    },

    getInfosArticlesPopularsMessage(state) {
        return state.infosArticlesPopularsMessage;
    },

    getInfosArticlesPopularsData(state) {
        return state.infosArticlesPopularsData;
    },
};

const actions = {
    async articlesPopularsDataRequest({ commit }) {
        commit("setInfosArticlesPopularsStatus", "loading");
        commit("setInfosArticlesPopularsMessage", null);

        try {
            const response = await api.get(
                "/frontoffice/footer/articles_populars",
            );

            commit("setInfosArticlesPopularsStatus", "success");
            commit(
                "setInfosArticlesPopularsMessage",
                response.data.message ?? null,
            );
            commit(
                "setInfosArticlesPopularsData",
                Array.isArray(response.data.data) ? response.data.data : [],
            );

            return response.data.data;
        } catch (error) {
            commit("setInfosArticlesPopularsStatus", "error");
            commit(
                "setInfosArticlesPopularsMessage",
                error.response?.data?.message ?? "Erreur réseau",
            );
            commit("setInfosArticlesPopularsData", []);

            return null;
        }
    },
};

const mutations = {
    setInfosArticlesPopularsStatus(state, value) {
        state.infosArticlesPopularsStatus = value;
    },

    setInfosArticlesPopularsMessage(state, value) {
        state.infosArticlesPopularsMessage = value;
    },

    setInfosArticlesPopularsData(state, value) {
        state.infosArticlesPopularsData = value;
    },
};

export default {
    namespaced: true,
    state,
    getters,
    actions,
    mutations,
};
