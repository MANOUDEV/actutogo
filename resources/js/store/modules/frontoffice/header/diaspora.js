import api from "@/services/axios";

const state = () => ({
    infosDiasporaStatus: null,
    infosDiasporaMessage: null,
    infosDiasporaData: [],

    infosFenetreSurLAfriqueStatus: null,
    infosFenetreSurLAfriqueMessage: null,
    infosFenetreSurLAfriqueData: [],
});

const getters = {
    getInfosDiasporaStatus(state) {
        return state.infosDiasporaStatus;
    },

    getInfosDiasporaMessage(state) {
        return state.infosDiasporaMessage;
    },

    getInfosDiasporaData(state) {
        return state.infosDiasporaData;
    },

    getInfosFenetreSurLAfriqueStatus(state) {
        return state.infosFenetreSurLAfriqueStatus;
    },

    getInfosFenetreSurLAfriqueMessage(state) {
        return state.infosFenetreSurLAfriqueMessage;
    },

    getInfosFenetreSurLAfriqueData(state) {
        return state.infosFenetreSurLAfriqueData;
    },
};

const actions = {
    async diasporaDataRequest({ commit }) {
        commit("setInfosDiasporaStatus", "loading");
        commit("setInfosDiasporaMessage", null);

        try {
            const response = await api.get("/frontoffice/header/diaspora");

            commit("setInfosDiasporaStatus", "success");
            commit("setInfosDiasporaMessage", response.data.message ?? null);
            commit(
                "setInfosDiasporaData",
                Array.isArray(response.data.data) ? response.data.data : [],
            );

            return response.data.data;
        } catch (error) {
            commit("setInfosDiasporaStatus", "error");
            commit(
                "setInfosDiasporaMessage",
                error.response?.data?.message ?? "Erreur réseau",
            );
            commit("setInfosDiasporaData", []);

            return null;
        }
    },

    async fenetreSurLAfriqueDataRequest({ commit }) {
        commit("setInfosFenetreSurLAfriqueStatus", "loading");
        commit("setInfosFenetreSurLAfriqueMessage", null);

        try {
            const response = await api.get(
                "/frontoffice/header/fenetreSurLAfrique",
            );

            commit("setInfosFenetreSurLAfriqueStatus", "success");
            commit(
                "setInfosFenetreSurLAfriqueMessage",
                response.data.message ?? null,
            );
            commit(
                "setInfosFenetreSurLAfriqueData",
                Array.isArray(response.data.data) ? response.data.data : [],
            );

            return response.data.data;
        } catch (error) {
            commit("setInfosFenetreSurLAfriqueStatus", "error");
            commit(
                "setInfosFenetreSurLAfriqueMessage",
                error.response?.data?.message ?? "Erreur réseau",
            );
            commit("setInfosFenetreSurLAfriqueData", []);

            return null;
        }
    },
};

const mutations = {
    setInfosDiasporaStatus(state, value) {
        state.infosDiasporaStatus = value;
    },

    setInfosDiasporaMessage(state, value) {
        state.infosDiasporaMessage = value;
    },

    setInfosDiasporaData(state, value) {
        state.infosDiasporaData = value;
    },

    setInfosFenetreSurLAfriqueStatus(state, value) {
        state.infosFenetreSurLAfriqueStatus = value;
    },

    setInfosFenetreSurLAfriqueMessage(state, value) {
        state.infosFenetreSurLAfriqueMessage = value;
    },

    setInfosFenetreSurLAfriqueData(state, value) {
        state.infosFenetreSurLAfriqueData = value;
    },
};

export default {
    namespaced: true,
    state,
    getters,
    actions,
    mutations,
};
