<script setup>
import { ref, onMounted, onUnmounted } from 'vue';
import { useStore } from 'vuex';
import Swal from 'sweetalert2';
import 'sweetalert2/dist/sweetalert2.min.css';
import formSecurityService from '@/services/formSecurityService';
import PuzzleCaptchaModal from '@/components/captcha/PuzzleCaptchaModal.vue';

const store = useStore();

const loading = ref(false);
const email = ref('');
const website = ref('');
const form_time = ref(Math.floor(Date.now() / 1000));
const formToken = ref(null);
const tokenExpiresAt = ref(0);
const securityReady = ref(false);
const securityError = ref(null);

const newsLettersErrors = ref({});
const newsLettersMessage = ref(null);
const showCaptcha = ref(false);

let interval = null;

const showToast = (icon, message) => {
    Swal.fire({
        toast: true,
        position: 'top-end',
        showConfirmButton: false,
        timer: 4000,
        timerProgressBar: true,
        didOpen: (toast) => {
            toast.addEventListener('mouseenter', Swal.stopTimer);
            toast.addEventListener('mouseleave', Swal.resumeTimer);
        },
        icon,
        title: message
    });
};

const initializeSecurity = async () => {
    securityReady.value = false;
    securityError.value = null;

    try {
        const response = await formSecurityService.initializeForm('newsletter');

        if (!response.success || !response.data?.form_token) {
            throw new Error(response.message || "Impossible d'initialiser la sécurité.");
        }

        formToken.value = response.data.form_token;
        tokenExpiresAt.value = Date.now() +
            Number(response.data.expires_in || 900) * 1000;

        securityReady.value = true;
    } catch (error) {
        formToken.value = null;
        tokenExpiresAt.value = 0;
        securityReady.value = false;
        securityError.value =
            error.response?.data?.message ||
            error.message ||
            "Impossible d'initialiser la sécurité du formulaire.";
    }
};

const handleSubmit = async () => {
    if (loading.value) return;

    if (!email.value.trim()) {
        showToast('error', 'Veuillez saisir votre adresse e-mail.');
        return;
    }

    newsLettersErrors.value = {};
    newsLettersMessage.value = null;

    if (!securityReady.value || Date.now() >= tokenExpiresAt.value - 30000) {
        await initializeSecurity();
    }

    if (!securityReady.value || !formToken.value) {
        showToast(
            'error',
            securityError.value || "Impossible de préparer la vérification."
        );
        return;
    }

    showCaptcha.value = true;
};

const saveNewsletter = async (captchaData) => {
    if (
        !captchaData?.puzzle_proof ||
        !captchaData?.turnstile_token ||
        !formToken.value
    ) {
        showCaptcha.value = false;

        showToast(
            'error',
            'Veuillez recommencer la vérification de sécurité.'
        );

        await initializeSecurity();
        return;
    }

    showCaptcha.value = false;
    loading.value = true;
    newsLettersErrors.value = {};
    newsLettersMessage.value = null;

    try {
        await store.dispatch('newsletter/newsletterRequest', {
            email: email.value.trim(),
            website: website.value,
            form_time: form_time.value,
            form_key: 'newsletter',
            _form_token: formToken.value,
            _captcha_proof: captchaData.puzzle_proof,
            'cf-turnstile-response': captchaData.turnstile_token,
        });

        const status = store.getters['newsletter/getNewsletterStatus'];
        const message = store.getters['newsletter/getNewsletterMessage'];
        const errors = store.getters['newsletter/getNewsletterErrors'];

        if (status === 'success') {
            showToast('success', message || 'Inscription réussie !');

            email.value = '';
            website.value = '';
        } else {
            newsLettersErrors.value = errors || {};
            newsLettersMessage.value = message;

            showToast('error', message || "L'inscription a échoué.");
        }
    } catch (error) {
        newsLettersErrors.value =
            error.response?.data?.errors || {};

        newsLettersMessage.value =
            error.response?.data?.message || error.message;

        showToast(
            'error',
            newsLettersMessage.value || "Une erreur est survenue."
        );
    } finally {
        await initializeSecurity();
        loading.value = false;
    }
};

onMounted(async () => {
    await initializeSecurity();

    interval = setInterval(() => {
        form_time.value = Math.floor(Date.now() / 1000);
    }, 1000);
});

onUnmounted(() => {
    if (interval) {
        clearInterval(interval);
    }
});
</script>

<template>
    <div class="footer-newsletter mt-4">
        <h5>Restez informé !</h5>

        <p>
            Inscrivez-vous à notre newsletter
            pour ne rien manquer de l'actualité.
        </p>

        <form class="newsletter-form" @submit.prevent="handleSubmit">
            <input
                v-model="email"
                required
                type="email"
                name="email"
                :class="{ 'is-invalid': newsLettersErrors.email }"
                placeholder="Votre adresse e-mail"
                aria-label="Votre adresse e-mail"
                :disabled="loading || !securityReady"
            />

            <input
                v-model="website"
                type="text"
                name="website"
                tabindex="-1"
                autocomplete="off"
                aria-hidden="true"
                class="newsletter-honeypot"
            />

            <input
                type="hidden"
                name="form_time"
                :value="form_time"
            />

            <button
                type="submit"
                aria-label="S'abonner"
                :disabled="loading || !securityReady"
            >
                <i v-if="!loading" class="bi bi-send-fill"></i>
                <i v-else class="fa fa-spinner fa-spin"></i>
            </button>
        </form>

        <div v-if="newsLettersErrors.email">
            <div
                v-for="errorEmail in newsLettersErrors.email"
                :key="errorEmail"
                class="form-text mt-2 text-white"
            >
                {{ errorEmail }}
            </div>
        </div>

        <small v-else class="form-text mt-2 text-white">
            En vous abonnant, vous acceptez notre politique de confidentialité.
        </small>

        <small v-if="securityError" class="d-block mt-2 text-warning">
            {{ securityError }}
        </small>

        <PuzzleCaptchaModal
            v-model="showCaptcha"
            form-key="newsletter"
            @success="saveNewsletter"
        />
    </div>
</template>

<style scoped>
.newsletter-honeypot {
    position: absolute;
    left: -10000px;
    width: 1px;
    height: 1px;
    opacity: 0;
    pointer-events: none;
}

.newsletter-form button:disabled {
    opacity: 0.6;
    cursor: not-allowed;
}

.newsletter-form input:disabled {
    cursor: not-allowed;
}
</style>
