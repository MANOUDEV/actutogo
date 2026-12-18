import api from "@/services/axios";

const state = () => ({
    infosSportsStatus: null,
    infosSportsMessage: null,
    infosSportsData: [],

    infosCanStatus: null,
    infosCanMessage: null,
    infosCanData: [],

    infosTogoStatus: null,
    infosTogoMessage: null,
    infosTogoData: [],
});

const getters = {
    getInfosSportsStatus(state) {
        return state.infosSportsStatus;
    },

    getInfosSportsMessage(state) {
        return state.infosSportsMessage;
    },

    getInfosSportsData(state) {
        return state.infosSportsData;
    },

    getInfosTogoStatus(state) {
        return state.infosTogoStatus;
    },

    getInfosTogoMessage(state) {
        return state.infosTogoMessage;
    },

    getInfosTogoData(state) {
        return state.infosTogoData;
    },

    getInfosCanStatus(state) {
        return state.infosCanStatus;
    },

    getInfosCanMessage(state) {
        return state.infosCanMessage;
    },

    getInfosCanData(state) {
        return state.infosCanData;
    },
};

const actions = {
    async sportsDataRequest({ commit }) {
        commit("setInfosSportsStatus", "loading");
        commit("setInfosSportsMessage", null);

        try {
            const response = await api.get("/frontoffice/header/sports");

            commit("setInfosSportsStatus", "success");
            commit("setInfosSportsMessage", response.data.message ?? null);
            commit(
                "setInfosSportsData",
                Array.isArray(response.data.data) ? response.data.data : [],
            );

            return response.data.data;
        } catch (error) {
            commit("setInfosSportsStatus", "error");
            commit(
                "setInfosSportsMessage",
                error.response?.data?.message ?? "Erreur réseau",
            );
            commit("setInfosSportsData", []);

            return null;
        }
    },

    async canDataRequest({ commit }) {
        commit("setInfosCanStatus", "loading");
        commit("setInfosCanMessage", null);

        try {
            const response = await api.get("/frontoffice/header/can");

            commit("setInfosCanStatus", "success");
            commit("setInfosCanMessage", response.data.message ?? null);
            commit(
                "setInfosCanData",
                Array.isArray(response.data.data) ? response.data.data : [],
            );

            return response.data.data;
        } catch (error) {
            commit("setInfosCanStatus", "error");
            commit(
                "setInfosCanMessage",
                error.response?.data?.message ?? "Erreur réseau",
            );
            commit("setInfosCanData", []);

            return null;
        }
    },

    async togoDataRequest({ commit }) {
        commit("setInfosTogoStatus", "loading");
        commit("setInfosTogoMessage", null);

        try {
            const response = await api.get("/frontoffice/header/togo");

            commit("setInfosTogoStatus", "success");
            commit("setInfosTogoMessage", response.data.message ?? null);
            commit(
                "setInfosTogoData",
                Array.isArray(response.data.data) ? response.data.data : [],
            );

            return response.data.data;
        } catch (error) {
            commit("setInfosTogoStatus", "error");
            commit(
                "setInfosTogoMessage",
                error.response?.data?.message ?? "Erreur réseau",
            );
            commit("setInfosTogoData", []);

            return null;
        }
    },
};

const mutations = {
    setInfosSportsStatus(state, value) {
        state.infosSportsStatus = value;
    },

    setInfosSportsMessage(state, value) {
        state.infosSportsMessage = value;
    },

    setInfosSportsData(state, value) {
        state.infosSportsData = value;
    },

    setInfosTogoStatus(state, value) {
        state.infosTogoStatus = value;
    },

    setInfosTogoMessage(state, value) {
        state.infosTogoMessage = value;
    },

    setInfosTogoData(state, value) {
        state.infosTogoData = value;
    },

    setInfosCanStatus(state, value) {
        state.infosCanStatus = value;
    },

    setInfosCanMessage(state, value) {
        state.infosCanMessage = value;
    },

    setInfosCanData(state, value) {
        state.infosCanData = value;
    },
};

export default {
    namespaced: true,
    state,
    getters,
    actions,
    mutations,
};
