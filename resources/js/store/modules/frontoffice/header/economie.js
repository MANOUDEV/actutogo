import api from "@/services/axios";

const state = () => ({
    infosEconomieStatus: null,
    infosEconomieMessage: null,
    infosEconomieData: [],
});

const getters = {
    getInfosEconomieStatus(state) {
        return state.infosEconomieStatus;
    },

    getInfosEconomieMessage(state) {
        return state.infosEconomieMessage;
    },

    getInfosEconomieData(state) {
        return state.infosEconomieData;
    },
};

const actions = {
    async economieDataRequest({ commit }) {
        commit("setInfosEconomieStatus", "loading");
        commit("setInfosEconomieMessage", null);

        try {
            const response = await api.get("/frontoffice/header/economie");

            commit("setInfosEconomieStatus", "success");
            commit("setInfosEconomieMessage", response.data.message ?? null);
            commit(
                "setInfosEconomieData",
                Array.isArray(response.data.data) ? response.data.data : []
            );

            return response.data.data;
        } catch (error) {
            commit("setInfosEconomieStatus", "error");
            commit(
                "setInfosEconomieMessage",
                error.response?.data?.message ?? "Erreur réseau"
            );
            commit("setInfosEconomieData", []);

            return null;
        }
    },
};

const mutations = {
    setInfosEconomieStatus(state, value) {
        state.infosEconomieStatus = value;
    },

    setInfosEconomieMessage(state, value) {
        state.infosEconomieMessage = value;
    },

    setInfosEconomieData(state, value) {
        state.infosEconomieData = value;
    },
};

export default {
    namespaced: true,
    state,
    getters,
    actions,
    mutations,
};