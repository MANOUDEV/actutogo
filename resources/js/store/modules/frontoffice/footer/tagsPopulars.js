import api from "@/services/axios";

const state = () => ({
    infosTagsPopularsStatus: null,
    infosTagsPopularsMessage: null,
    infosTagsPopularsData: [],
});

const getters = {
    getInfosTagsPopularsStatus(state) {
        return state.infosTagsPopularsStatus;
    },

    getInfosTagsPopularsMessage(state) {
        return state.infosTagsPopularsMessage;
    },

    getInfosTagsPopularsData(state) {
        return state.infosTagsPopularsData;
    },
};

const actions = {
    async tagsPopularsDataRequest({ commit }) {
        commit("setInfosTagsPopularsStatus", "loading");
        commit("setInfosTagsPopularsMessage", null);

        try {
            const response = await api.get("/frontoffice/footer/tags_populars");

            commit("setInfosTagsPopularsStatus", "success");
            commit(
                "setInfosTagsPopularsMessage",
                response.data.message ?? null,
            );
            commit(
                "setInfosTagsPopularsData",
                Array.isArray(response.data.data) ? response.data.data : [],
            );

            return response.data.data;
        } catch (error) {
            commit("setInfosTagsPopularsStatus", "error");
            commit(
                "setInfosTagsPopularsMessage",
                error.response?.data?.message ?? "Erreur réseau",
            );
            commit("setInfosTagsPopularsData", []);

            return null;
        }
    },
};

const mutations = {
    setInfosTagsPopularsStatus(state, value) {
        state.infosTagsPopularsStatus = value;
    },

    setInfosTagsPopularsMessage(state, value) {
        state.infosTagsPopularsMessage = value;
    },

    setInfosTagsPopularsData(state, value) {
        state.infosTagsPopularsData = value;
    },
};

export default {
    namespaced: true,
    state,
    getters,
    actions,
    mutations,
};
