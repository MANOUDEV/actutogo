import api from "@/services/axios";

const state = () => ({
    infosPolitiqueStatus: null,
    infosPolitiqueMessage: null,
    infosPolitiqueData: [],
});

const getters = {
    getInfosPolitiqueStatus(state) {
        return state.infosPolitiqueStatus;
    },

    getInfosPolitiqueMessage(state) {
        return state.infosPolitiqueMessage;
    },

    getInfosPolitiqueData(state) {
        return state.infosPolitiqueData;
    },
};

const actions = {
    async politiqueDataRequest({ commit }) {
        commit("setInfosPolitiqueStatus", "loading");
        commit("setInfosPolitiqueMessage", null);

        try {
            const response = await api.get("/frontoffice/header/politique");

            commit("setInfosPolitiqueStatus", "success");
            commit("setInfosPolitiqueMessage", response.data.message ?? null);
            commit(
                "setInfosPolitiqueData",
                Array.isArray(response.data.data) ? response.data.data : [],
            );

            return response.data.data;
        } catch (error) {
            commit("setInfosPolitiqueStatus", "error");
            commit(
                "setInfosPolitiqueMessage",
                error.response?.data?.message ?? "Erreur réseau",
            );
            commit("setInfosPolitiqueData", []);

            return null;
        }
    },
};

const mutations = {
    setInfosPolitiqueStatus(state, value) {
        state.infosPolitiqueStatus = value;
    },

    setInfosPolitiqueMessage(state, value) {
        state.infosPolitiqueMessage = value;
    },

    setInfosPolitiqueData(state, value) {
        state.infosPolitiqueData = value;
    },
};

export default {
    namespaced: true,
    state,
    getters,
    actions,
    mutations,
};
