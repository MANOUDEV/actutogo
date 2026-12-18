import api from "@/services/axios";

const state = () => ({
    infosCategoryPopularsStatus: null,
    infosCategoryPopularsMessage: null,
    infosCategoryPopularsData: [],
});

const getters = {
    getInfosCategoryPopularsStatus(state) {
        return state.infosCategoryPopularsStatus;
    },

    getInfosCategoryPopularsMessage(state) {
        return state.infosCategoryPopularsMessage;
    },

    getInfosCategoryPopularsData(state) {
        return state.infosCategoryPopularsData;
    },
};

const actions = {
    async categoryPopularsDataRequest({ commit }) {
        commit("setInfosCategoryPopularsStatus", "loading");
        commit("setInfosCategoryPopularsMessage", null);

        try {
            const response = await api.get(
                "/frontoffice/footer/category_populars",
            );

            commit("setInfosCategoryPopularsStatus", "success");
            commit(
                "setInfosCategoryPopularsMessage",
                response.data.message ?? null,
            );
            commit(
                "setInfosCategoryPopularsData",
                Array.isArray(response.data.data) ? response.data.data : [],
            );

            return response.data.data;
        } catch (error) {
            commit("setInfosCategoryPopularsStatus", "error");
            commit(
                "setInfosCategoryPopularsMessage",
                error.response?.data?.message ?? "Erreur réseau",
            );
            commit("setInfosCategoryPopularsData", []);

            return null;
        }
    },
};

const mutations = {
    setInfosCategoryPopularsStatus(state, value) {
        state.infosCategoryPopularsStatus = value;
    },

    setInfosCategoryPopularsMessage(state, value) {
        state.infosCategoryPopularsMessage = value;
    },

    setInfosCategoryPopularsData(state, value) {
        state.infosCategoryPopularsData = value;
    },
};

export default {
    namespaced: true,
    state,
    getters,
    actions,
    mutations,
};
