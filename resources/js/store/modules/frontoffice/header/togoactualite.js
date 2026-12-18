import api from "@/services/axios";

const state = () => ({
    infosTogoactauliteStatus: null,
    infosTogoactauliteMessage: null,
    infosTogoactauliteData: [],
});

const getters = {
    getInfosTogoactauliteStatus(state) {
        return state.infosTogoactauliteStatus;
    },

    getInfosTogoactauliteMessage(state) {
        return state.infosTogoactauliteMessage;
    },

    getInfosTogoactauliteData(state) {
        return state.infosTogoactauliteData;
    },
};

const actions = {
    async togoactualiteDataRequest({ commit }) {
        commit("setInfosTogoactauliteStatus", "loading");
        commit("setInfosTogoactauliteMessage", null);

        try {
            const response = await api.get("/frontoffice/header/togoactualite");

            commit("setInfosTogoactauliteStatus", "success");
            commit(
                "setInfosTogoactauliteMessage",
                response.data.message ?? null,
            );
            commit(
                "setInfosTogoactauliteData",
                Array.isArray(response.data.data) ? response.data.data : [],
            );

            return response.data.data;
        } catch (error) {
            commit("setInfosTogoactauliteStatus", "error");
            commit(
                "setInfosTogoactauliteMessage",
                error.response?.data?.message ?? "Erreur réseau",
            );
            commit("setInfosTogoactauliteData", []);

            return null;
        }
    },
};

const mutations = {
    setInfosTogoactauliteStatus(state, value) {
        state.infosTogoactauliteStatus = value;
    },

    setInfosTogoactauliteMessage(state, value) {
        state.infosTogoactauliteMessage = value;
    },

    setInfosTogoactauliteData(state, value) {
        state.infosTogoactauliteData = value;
    },
};

export default {
    namespaced: true,
    state,
    getters,
    actions,
    mutations,
};
