import api from "@/services/axios";

const state = () => ({
    infosRubriquesStatus: null,
    infosRubriquesMessage: null,
    infosRubriquesData: [],

    infosChroniquesStatus: null,
    infosChroniquesMessage: null,
    infosChroniquesData: [],

    infosDiplomatieStatus: null,
    infosDiplomatieMessage: null,
    infosDiplomatieData: [],
});

const getters = {
    getInfosRubriquesStatus(state) {
        return state.infosRubriquesStatus;
    },

    getInfosRubriquesMessage(state) {
        return state.infosRubriquesMessage;
    },

    getInfosRubriquesData(state) {
        return state.infosRubriquesData;
    },

    getInfosChroniquesStatus(state) {
        return state.infosChroniquesStatus;
    },

    getInfosChroniquesMessage(state) {
        return state.infosChroniquesMessage;
    },

    getInfosChroniquesData(state) {
        return state.infosChroniquesData;
    },

    getInfosDiplomatieStatus(state) {
        return state.infosDiplomatieStatus;
    },

    getInfosDiplomatieMessage(state) {
        return state.infosDiplomatieMessage;
    },

    getInfosDiplomatieData(state) {
        return state.infosDiplomatieData;
    },
};

const actions = {
    async rubriquesDataRequest({ commit }) {
        commit("setInfosRubriquesStatus", "loading");
        commit("setInfosRubriquesMessage", null);

        try {
            const response = await api.get("/frontoffice/header/rubriques");

            commit("setInfosRubriquesStatus", "success");
            commit("setInfosRubriquesMessage", response.data.message ?? null);
            commit(
                "setInfosRubriquesData",
                Array.isArray(response.data.data) ? response.data.data : [],
            );

            return response.data.data;
        } catch (error) {
            commit("setInfosRubriquesStatus", "error");
            commit(
                "setInfosRubriquesMessage",
                error.response?.data?.message ?? "Erreur réseau",
            );
            commit("setInfosRubriquesData", []);

            return null;
        }
    },

    async diplomatieDataRequest({ commit }) {
        commit("setInfosDiplomatieStatus", "loading");
        commit("setInfosDiplomatieMessage", null);

        try {
            const response = await api.get("/frontoffice/header/diplomatie");

            commit("setInfosDiplomatieStatus", "success");
            commit("setInfosDiplomatieMessage", response.data.message ?? null);
            commit(
                "setInfosDiplomatieData",
                Array.isArray(response.data.data) ? response.data.data : [],
            );

            return response.data.data;
        } catch (error) {
            commit("setInfosDiplomatieStatus", "error");
            commit(
                "setInfosDiplomatieMessage",
                error.response?.data?.message ?? "Erreur réseau",
            );
            commit("setInfosDiplomatieData", []);

            return null;
        }
    },

    async chroniquesDataRequest({ commit }) {
        commit("setInfosChroniquesStatus", "loading");
        commit("setInfosChroniquesMessage", null);

        try {
            const response = await api.get("/frontoffice/header/chroniques");

            commit("setInfosChroniquesStatus", "success");
            commit("setInfosChroniquesMessage", response.data.message ?? null);
            commit(
                "setInfosChroniquesData",
                Array.isArray(response.data.data) ? response.data.data : [],
            );

            return response.data.data;
        } catch (error) {
            commit("setInfosChroniquesStatus", "error");
            commit(
                "setInfosChroniquesMessage",
                error.response?.data?.message ?? "Erreur réseau",
            );
            commit("setInfosChroniquesData", []);

            return null;
        }
    },
};

const mutations = {
    setInfosRubriquesStatus(state, value) {
        state.infosRubriquesStatus = value;
    },

    setInfosRubriquesMessage(state, value) {
        state.infosRubriquesMessage = value;
    },

    setInfosRubriquesData(state, value) {
        state.infosRubriquesData = value;
    },

    setInfosDiplomatieStatus(state, value) {
        state.infosDiplomatieStatus = value;
    },

    setInfosDiplomatieMessage(state, value) {
        state.infosDiplomatieMessage = value;
    },

    setInfosDiplomatieData(state, value) {
        state.infosDiplomatieData = value;
    },

    setInfosChroniquesStatus(state, value) {
        state.infosChroniquesStatus = value;
    },

    setInfosChroniquesMessage(state, value) {
        state.infosChroniquesMessage = value;
    },

    setInfosChroniquesData(state, value) {
        state.infosChroniquesData = value;
    },
};

export default {
    namespaced: true,
    state,
    getters,
    actions,
    mutations,
};
