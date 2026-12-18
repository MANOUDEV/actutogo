import api from "./axios";

const formSecurityService = {
    async initializeForm(formKey) {
        const response = await api.post("/security/forms/initialize", {
            form_key: formKey,
        });

        return response.data;
    },

    async generatePuzzle(formKey) {
        const response = await api.post("/security/captcha/puzzle", {
            form_key: formKey,
        });

        return response.data;
    },

    async verifyPuzzle(formKey, challengeId, x, y) {
        const response = await api.post("/security/captcha/puzzle/verify", {
            form_key: formKey,
            challenge_id: challengeId,
            x,
            y,
        });

        return response.data;
    },
};

export default formSecurityService;
