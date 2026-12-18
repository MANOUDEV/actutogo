import api from "@/services/axios";

const state = () => ({
    infosInternationalStatus: null,
    infosInternationalMessage: null,
    infosInternationalData: [],

    infosMondeStatus: null,
    infosMondeMessage: null,
    infosMondeData: [],

    infosAfriqueStatus: null,
    infosAfriqueMessage: null,
    infosAfriqueData: [],
});

const getters = {
    getInfosInternationalStatus(state) {
        return state.infosInternationalStatus;
    },

    getInfosInternationalMessage(state) {
        return state.infosInternationalMessage;
    },

    getInfosInternationalData(state) {
        return state.infosInternationalData;
    },

    getInfosMondeStatus(state) {
        return state.infosMondeStatus;
    },

    getInfosMondeMessage(state) {
        return state.infosMondeMessage;
    },

    getInfosMondeData(state) {
        return state.infosMondeData;
    },

    getInfosAfriqueStatus(state) {
        return state.infosAfriqueStatus;
    },

    getInfosAfriqueMessage(state) {
        return state.infosAfriqueMessage;
    },

    getInfosAfriqueData(state) {
        return state.infosAfriqueData;
    },
};

const actions = {
    async internationalDataRequest({ commit }) {
        commit("setInfosInternationalStatus", "loading");
        commit("setInfosInternationalMessage", null);

        try {
            const response = await api.get("/frontoffice/header/international");

            commit("setInfosInternationalStatus", "success");
            commit(
                "setInfosInternationalMessage",
                response.data.message ?? null,
            );
            commit(
                "setInfosInternationalData",
                Array.isArray(response.data.data) ? response.data.data : [],
            );

            return response.data.data;
        } catch (error) {
            commit("setInfosInternationalStatus", "error");
            commit(
                "setInfosInternationalMessage",
                error.response?.data?.message ?? "Erreur réseau",
            );
            commit("setInfosInternationalData", []);

            return null;
        }
    },

    async mondeDataRequest({ commit }) {
        commit("setInfosMondeStatus", "loading");
        commit("setInfosMondeMessage", null);

        try {
            const response = await api.get("/frontoffice/header/monde");

            commit("setInfosMondeStatus", "success");
            commit("setInfosMondeMessage", response.data.message ?? null);
            commit(
                "setInfosMondeData",
                Array.isArray(response.data.data) ? response.data.data : [],
            );

            return response.data.data;
        } catch (error) {
            commit("setInfosMondeStatus", "error");
            commit(
                "setInfosMondeMessage",
                error.response?.data?.message ?? "Erreur réseau",
            );
            commit("setInfosMondeData", []);

            return null;
        }
    },

    async afriqueDataRequest({ commit }) {
        commit("setInfosAfriqueStatus", "loading");
        commit("setInfosAfriqueMessage", null);

        try {
            const response = await api.get("/frontoffice/header/afrique");

            commit("setInfosAfriqueStatus", "success");
            commit("setInfosAfriqueMessage", response.data.message ?? null);
            commit(
                "setInfosAfriqueData",
                Array.isArray(response.data.data) ? response.data.data : [],
            );

            return response.data.data;
        } catch (error) {
            commit("setInfosAfriqueStatus", "error");
            commit(
                "setInfosAfriqueMessage",
                error.response?.data?.message ?? "Erreur réseau",
            );
            commit("setInfosAfriqueData", []);

            return null;
        }
    },
};

const mutations = {
    setInfosInternationalStatus(state, value) {
        state.infosInternationalStatus = value;
    },

    setInfosInternationalMessage(state, value) {
        state.infosInternationalMessage = value;
    },

    setInfosInternationalData(state, value) {
        state.infosInternationalData = value;
    },

    setInfosMondeStatus(state, value) {
        state.infosMondeStatus = value;
    },

    setInfosMondeMessage(state, value) {
        state.infosMondeMessage = value;
    },

    setInfosMondeData(state, value) {
        state.infosMondeData = value;
    },

    setInfosAfriqueStatus(state, value) {
        state.infosAfriqueStatus = value;
    },

    setInfosAfriqueMessage(state, value) {
        state.infosAfriqueMessage = value;
    },

    setInfosAfriqueData(state, value) {
        state.infosAfriqueData = value;
    },
};

export default {
    namespaced: true,
    state,
    getters,
    actions,
    mutations,
};
