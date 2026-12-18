import api from "@/services/axios";

const state = () => ({
    newsletterStatus: null,
    newsletterMessage: null,
    newsletterErrors: [],
});

const getters = {
    getNewsletterStatus(state) {
        return state.newsletterStatus;
    },

    getNewsletterMessage(state) {
        return state.newsletterMessage;
    },

    getNewsletterErrors(state) {
        return state.newsletterErrors;
    },
};

const actions = {
    async newsletterRequest({ commit }, payload) {
        commit("setNewsletterStatus", "loading");
        commit("setNewsletterMessage", null);
        commit("setNewsletterErrors", []);

        try {
            const response = await api.post(
                "/frontoffice/footer/newsletter",
                payload,
            );

            commit("setNewsletterStatus", "success");
            commit(
                "setNewsletterMessage",
                response.data.message || "Inscription réussie.",
            );
            commit("setNewsletterErrors", []);

            return response.data;
        } catch (error) {
            const status = error.response?.status;
            const data = error.response?.data;

            const message =
                data?.message || error.message || "Une erreur est survenue.";

            const errors = data?.errors || {};

            commit(
                "setNewsletterStatus",
                status === 422 || status === 419 ? "failed" : "error",
            );
            commit("setNewsletterMessage", message);
            commit("setNewsletterErrors", errors);

            return {
                success: false,
                status,
                message,
                errors,
            };
        }
    },
};

const mutations = {
    setNewsletterStatus(state, value) {
        state.newsletterStatus = value;
    },

    setNewsletterMessage(state, value) {
        state.newsletterMessage = value;
    },

    setNewsletterErrors(state, value) {
        state.newsletterErrors = value;
    },
};

export default {
    namespaced: true,
    state,
    getters,
    actions,
    mutations,
};
