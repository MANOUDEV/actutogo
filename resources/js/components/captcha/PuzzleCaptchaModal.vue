<script setup>
import { ref, watch, nextTick, onBeforeUnmount } from 'vue';
import formSecurityService from '@/services/formSecurityService';

const props = defineProps({
    modelValue: {
        type: Boolean,
        default: false,
    },
    formKey: {
        type: String,
        default: 'newsletter',
    },
});

const emit = defineEmits(['update:modelValue', 'success']);

const puzzleElement = ref(null);
const turnstileElement = ref(null);

const puzzle = ref(null);
const loading = ref(false);
const verifying = ref(false);
const pendingVerification = ref(false);
const errorMessage = ref(null);

const puzzleProof = ref(null);
const turnstileToken = ref(null);
const turnstileWidgetId = ref(null);

const piecePosition = ref({
    x: 0,
    y: 0,
});

const dragState = ref({
    active: false,
    offsetX: 0,
    offsetY: 0,
});

const siteKey = import.meta.env.VITE_TURNSTILE_SITE_KEY;

let turnstilePromise = null;
let initializationId = 0;
let completed = false;

const closeModal = () => {
    emit('update:modelValue', false);
};

const loadTurnstileScript = () => {
    if (window.turnstile) {
        return Promise.resolve(window.turnstile);
    }

    if (turnstilePromise) {
        return turnstilePromise;
    }

    turnstilePromise = new Promise((resolve, reject) => {
        const existingScript = document.querySelector(
            'script[src*="challenges.cloudflare.com/turnstile"]'
        );

        if (existingScript) {
            existingScript.addEventListener('load', () => {
                if (window.turnstile) {
                    resolve(window.turnstile);
                } else {
                    reject(new Error('Cloudflare Turnstile est indisponible.'));
                }
            }, { once: true });

            existingScript.addEventListener('error', () => {
                reject(new Error('Impossible de charger Cloudflare Turnstile.'));
            }, { once: true });

            return;
        }

        const script = document.createElement('script');

        script.src = 'https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit';
        script.async = true;
        script.defer = true;

        script.onload = () => {
            if (window.turnstile) {
                resolve(window.turnstile);
            } else {
                reject(new Error('Cloudflare Turnstile est indisponible.'));
            }
        };

        script.onerror = () => {
            reject(new Error('Impossible de charger Cloudflare Turnstile.'));
        };

        document.head.appendChild(script);
    });

    return turnstilePromise;
};

const loadPuzzle = async () => {
    loading.value = true;
    errorMessage.value = null;
    puzzle.value = null;
    puzzleProof.value = null;

    try {
        const response = await formSecurityService.generatePuzzle(props.formKey);

        if (!response.success || !response.data?.challenge_id) {
            throw new Error(
                response.message || 'Impossible de générer le CAPTCHA.'
            );
        }

        puzzle.value = response.data;

        piecePosition.value = {
            x: Number(response.data.start_x ?? 0),
            y: Number(response.data.start_y ?? 0),
        };
    } catch (error) {
        errorMessage.value =
            error.response?.data?.message ||
            error.message ||
            'Une erreur est survenue lors du chargement du CAPTCHA.';
    } finally {
        loading.value = false;
    }
};

const executeTurnstile = () => {
    if (
        window.turnstile &&
        turnstileWidgetId.value !== null &&
        props.modelValue
    ) {
        window.turnstile.execute(turnstileWidgetId.value);
    }
};

const mountTurnstile = async () => {
    if (!siteKey) {
        if (!errorMessage.value) {
            errorMessage.value = 'La clé publique Cloudflare Turnstile est manquante.';
        }

        return;
    }

    try {
        const turnstile = await loadTurnstileScript();

        await nextTick();

        if (!props.modelValue || !turnstileElement.value) {
            return;
        }

        if (turnstileWidgetId.value !== null) {
            turnstile.remove(turnstileWidgetId.value);
            turnstileWidgetId.value = null;
        }

        turnstileToken.value = null;

        turnstileWidgetId.value = turnstile.render(turnstileElement.value, {
            sitekey: siteKey,
            appearance: 'execute',
            execution: 'execute',

            callback: (token) => {
                if (!props.modelValue) {
                    return;
                }

                turnstileToken.value = token;

                completeCaptcha();
            },

            'expired-callback': () => {
                turnstileToken.value = null;

                if (props.modelValue) {
                    executeTurnstile();
                }
            },

            'error-callback': (errorCode) => {
                turnstileToken.value = null;

                if (!errorMessage.value) {
                    errorMessage.value =
                        'La vérification de sécurité Cloudflare a échoué.';
                }

                console.error('Erreur Turnstile :', errorCode);
            },
        });

        executeTurnstile();

    } catch (error) {
        if (!errorMessage.value) {
            errorMessage.value =
                error.message || 'Impossible de lancer la vérification de sécurité.';
        }

        console.error('Erreur initialisation Turnstile :', error);
    }
};

const initializeCaptcha = async () => {
    const currentId = ++initializationId;

    completed = false;
    errorMessage.value = null;
    puzzle.value = null;
    puzzleProof.value = null;
    turnstileToken.value = null;
    pendingVerification.value = false;
    verifying.value = false;
    loading.value = false;
    dragState.value.active = false;

    await nextTick();

    if (!props.modelValue) {
        return;
    }

    await Promise.all([
        loadPuzzle(),
        mountTurnstile(),
    ]);

    if (currentId !== initializationId || !props.modelValue) {
        return;
    }
};

const getCoordinates = (event) => {
    if (!puzzleElement.value || !puzzle.value) {
        return null;
    }

    const bounds = puzzleElement.value.getBoundingClientRect();

    if (!bounds.width || !bounds.height) {
        return null;
    }

    const scaleX = Number(puzzle.value.width || 320) / bounds.width;
    const scaleY = Number(puzzle.value.height || 200) / bounds.height;

    return {
        x: (event.clientX - bounds.left) * scaleX,
        y: (event.clientY - bounds.top) * scaleY,
    };
};

const startDrag = (event) => {
    if (
        !puzzle.value ||
        verifying.value ||
        loading.value ||
        puzzleProof.value
    ) {
        return;
    }

    event.preventDefault();

    const coordinates = getCoordinates(event);

    if (!coordinates) {
        return;
    }

    dragState.value = {
        active: true,
        offsetX: coordinates.x - piecePosition.value.x,
        offsetY: coordinates.y - piecePosition.value.y,
    };

    event.currentTarget.setPointerCapture(event.pointerId);
};

const moveDrag = (event) => {
    if (!dragState.value.active || !puzzle.value) {
        return;
    }

    const coordinates = getCoordinates(event);

    if (!coordinates) {
        return;
    }

    const pieceWidth = Number(puzzle.value.piece_width || 56);
    const pieceHeight = Number(puzzle.value.piece_height || 56);
    const width = Number(puzzle.value.width || 320);
    const height = Number(puzzle.value.height || 200);

    piecePosition.value = {
        x: Math.max(
            0,
            Math.min(
                width - pieceWidth,
                coordinates.x - dragState.value.offsetX
            )
        ),
        y: Math.max(
            0,
            Math.min(
                height - pieceHeight,
                coordinates.y - dragState.value.offsetY
            )
        ),
    };
};

const completeCaptcha = () => {
    if (
        completed ||
        !props.modelValue ||
        !puzzleProof.value ||
        !turnstileToken.value
    ) {
        return;
    }

    completed = true;

    const captchaData = {
        puzzle_proof: puzzleProof.value,
        turnstile_token: turnstileToken.value,
    };

    emit('success', captchaData);
    emit('update:modelValue', false);
};

const stopDrag = async () => {
    if (!dragState.value.active) {
        return;
    }

    dragState.value.active = false;

    if (
        verifying.value ||
        loading.value ||
        puzzleProof.value ||
        !puzzle.value?.challenge_id
    ) {
        return;
    }

    pendingVerification.value = true;
    errorMessage.value = null;

    await verifyPuzzlePosition();
};

const verifyPuzzlePosition = async () => {
    if (
        verifying.value ||
        !pendingVerification.value ||
        !puzzle.value?.challenge_id
    ) {
        return;
    }

    verifying.value = true;
    errorMessage.value = null;

    try {
        const response = await formSecurityService.verifyPuzzle(
            props.formKey,
            puzzle.value.challenge_id,
            Math.round(piecePosition.value.x),
            Math.round(piecePosition.value.y)
        );

        if (!response.success || !response.data?.proof) {
            throw new Error(
                response.message || 'La position de la pièce est incorrecte.'
            );
        }

        puzzleProof.value = response.data.proof;
        pendingVerification.value = false;

        completeCaptcha();

    } catch (error) {
        pendingVerification.value = false;

        errorMessage.value =
            error.response?.data?.message ||
            error.message ||
            'Position incorrecte. Essayez encore.';

    } finally {
        verifying.value = false;
    }
};

watch(
    turnstileToken,
    () => {
        completeCaptcha();
    }
);

watch(
    () => props.modelValue,
    async (visible) => {
        if (visible) {
            document.body.classList.add('captcha-modal-open');
            await initializeCaptcha();
        } else {
            initializationId++;

            document.body.classList.remove('captcha-modal-open');

            puzzle.value = null;
            puzzleProof.value = null;
            turnstileToken.value = null;
            pendingVerification.value = false;
            verifying.value = false;
            loading.value = false;
            errorMessage.value = null;
            dragState.value.active = false;
            completed = false;

            if (window.turnstile && turnstileWidgetId.value !== null) {
                window.turnstile.remove(turnstileWidgetId.value);
                turnstileWidgetId.value = null;
            }
        }
    }
);

onBeforeUnmount(() => {
    initializationId++;

    document.body.classList.remove('captcha-modal-open');

    if (window.turnstile && turnstileWidgetId.value !== null) {
        window.turnstile.remove(turnstileWidgetId.value);
        turnstileWidgetId.value = null;
    }
});
</script>

<template>
    <Teleport to="body">
        <Transition name="captcha-fade">
            <div
                v-if="modelValue"
                class="captcha-overlay"
                @click.self="closeModal"
            >
                <div
                    class="captcha-dialog"
                    role="dialog"
                    aria-modal="true"
                    aria-labelledby="captchaModalLabel"
                >
                    <div class="captcha-header">
                        <div>
                            <h5 id="captchaModalLabel" class="captcha-title">
                                Vérification de sécurité
                            </h5>

                            <p class="captcha-subtitle">
                                Confirmez que vous êtes bien une personne.
                            </p>
                        </div>

                        <button
                            type="button"
                            class="captcha-close"
                            aria-label="Fermer"
                            @click="closeModal"
                        >
                            <i class="bi bi-x-lg"></i>
                        </button>
                    </div>

                    <div class="captcha-body">
                        <div v-if="loading" class="captcha-loading">
                            <div class="spinner-border text-primary"></div>
                            <p>Préparation du CAPTCHA...</p>
                        </div>

                        <template v-else>
                            <div v-if="puzzle" class="captcha-section">
                                <div class="captcha-instruction">
                                    <i class="bi bi-puzzle-fill"></i>
                                    <span>
                                        Déplacez la pièce jusqu'à son emplacement.
                                    </span>
                                </div>

                                <div
                                    ref="puzzleElement"
                                    class="puzzle-board"
                                    :style="{
                                        aspectRatio: `${puzzle.width || 320} / ${puzzle.height || 200}`,
                                        backgroundImage: `url('${puzzle.background}')`,
                                    }"
                                >
                                    <img
                                        :src="puzzle.piece"
                                        class="puzzle-piece"
                                        alt="Pièce du puzzle"
                                        draggable="false"
                                        :style="{
                                            left: `${piecePosition.x / (puzzle.width || 320) * 100}%`,
                                            top: `${piecePosition.y / (puzzle.height || 200) * 100}%`,
                                            width: `${(puzzle.piece_width || 56) / (puzzle.width || 320) * 100}%`,
                                            height: `${(puzzle.piece_height || 56) / (puzzle.height || 200) * 100}%`,
                                        }"
                                        @pointerdown="startDrag"
                                        @pointermove="moveDrag"
                                        @pointerup="stopDrag"
                                        @pointercancel="stopDrag"
                                    />
                                </div>

                                <p class="captcha-help">
                                    <i class="bi bi-arrows-move"></i>
                                    Faites glisser la pièce avec votre souris ou votre doigt.
                                </p>
                            </div>

                            <div
                                v-else-if="!errorMessage"
                                class="captcha-loading"
                            >
                                <div class="spinner-border text-primary"></div>
                                <p>Chargement du puzzle...</p>
                            </div>
                        </template>

                        <div
                            ref="turnstileElement"
                            class="turnstile-hidden"
                            aria-hidden="true"
                        ></div>

                        <div
                            v-if="errorMessage"
                            class="captcha-error"
                            role="alert"
                        >
                            <i class="bi bi-exclamation-circle-fill"></i>
                            {{ errorMessage }}
                        </div>
                    </div>

                    <div class="captcha-footer">
                        <button
                            type="button"
                            class="captcha-cancel"
                            :disabled="verifying"
                            @click="closeModal"
                        >
                            Annuler
                        </button>

                        <span v-if="verifying" class="captcha-status">
                            <span class="spinner-border spinner-border-sm me-2"></span>
                            Vérification du puzzle...
                        </span>

                        <span
                            v-else-if="pendingVerification"
                            class="captcha-status"
                        >
                            <span class="spinner-border spinner-border-sm me-2"></span>
                            Vérification en cours...
                        </span>

                        <span
                            v-else-if="puzzleProof && !turnstileToken"
                            class="captcha-status"
                        >
                            <span class="spinner-border spinner-border-sm me-2"></span>
                            Finalisation de la sécurité...
                        </span>

                        <span v-else class="captcha-status">
                            <i class="bi bi-arrows-move me-1"></i>
                            Déplacez puis relâchez la pièce.
                        </span>
                    </div>
                </div>
            </div>
        </Transition>
    </Teleport>
</template>

<style scoped>
.captcha-overlay {
    position: fixed;
    inset: 0;
    z-index: 1090;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 15px;
    background: rgba(12, 20, 35, 0.65);
    backdrop-filter: blur(3px);
    overflow-y: auto;
}

.captcha-dialog {
    width: 100%;
    max-width: 510px;
    max-height: 95vh;
    overflow-y: auto;
    background: #fff;
    border-radius: 14px;
    box-shadow: 0 15px 50px rgba(0, 0, 0, 0.2);
}

.captcha-header {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    padding: 20px 22px;
    border-bottom: 1px solid #edf0f4;
}

.captcha-title {
    margin: 0;
    font-size: 18px;
    font-weight: 700;
    color: #172033;
}

.captcha-subtitle {
    margin: 5px 0 0;
    font-size: 13px;
    color: #778196;
}

.captcha-close {
    width: 34px;
    height: 34px;
    display: flex;
    align-items: center;
    justify-content: center;
    border: 0;
    border-radius: 7px;
    background: #f1f3f6;
    color: #647084;
    cursor: pointer;
}

.captcha-close:hover {
    background: #e5e9ef;
}

.captcha-body {
    position: relative;
    padding: 22px;
}

.captcha-instruction {
    display: flex;
    align-items: center;
    gap: 9px;
    margin-bottom: 14px;
    font-size: 14px;
    font-weight: 600;
    color: #39445a;
}

.captcha-instruction i {
    color: var(--bs-primary, #0d6efd);
    font-size: 18px;
}

.puzzle-board {
    position: relative;
    width: 100%;
    overflow: hidden;
    background-size: 100% 100%;
    background-repeat: no-repeat;
    border-radius: 8px;
    border: 1px solid #dce2eb;
    background-color: #edf1f6;
    touch-action: none;
    user-select: none;
}

.puzzle-piece {
    position: absolute;
    display: block;
    object-fit: contain;
    cursor: grab;
    touch-action: none;
    user-select: none;
    -webkit-user-drag: none;
    filter: drop-shadow(0 2px 4px rgba(0, 0, 0, 0.3));
}

.puzzle-piece:active {
    cursor: grabbing;
}

.captcha-help {
    display: flex;
    align-items: center;
    gap: 7px;
    margin: 12px 0 20px;
    color: #7b8495;
    font-size: 12px;
}

.turnstile-hidden {
    position: fixed;
    top: 0;
    left: -10000px;
    width: 300px;
    height: 65px;
    overflow: hidden;
    opacity: 0;
    pointer-events: none;
}

.captcha-loading {
    min-height: 130px;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 12px;
    color: #778196;
    font-size: 13px;
}

.captcha-loading p {
    margin: 0;
}

.captcha-error {
    display: flex;
    align-items: flex-start;
    gap: 9px;
    margin-top: 15px;
    padding: 12px;
    border-radius: 7px;
    background: #fff0f0;
    color: #c0392b;
    font-size: 13px;
}

.captcha-footer {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    padding: 15px 22px;
    border-top: 1px solid #edf0f4;
}

.captcha-footer button {
    padding: 9px 17px;
    font-size: 13px;
    font-weight: 600;
    border-radius: 7px;
    cursor: pointer;
}

.captcha-cancel {
    border: 1px solid #dce2eb;
    background: #fff;
    color: #596579;
}

.captcha-cancel:hover {
    background: #f5f6f8;
}

.captcha-cancel:disabled {
    opacity: 0.55;
    cursor: not-allowed;
}

.captcha-status {
    display: flex;
    align-items: center;
    color: #778196;
    font-size: 12px;
}

.captcha-fade-enter-active,
.captcha-fade-leave-active {
    transition: opacity 0.2s ease;
}

.captcha-fade-enter-from,
.captcha-fade-leave-to {
    opacity: 0;
}

@media (max-width: 480px) {
    .captcha-overlay {
        padding: 10px;
    }

    .captcha-dialog {
        max-height: 96vh;
    }

    .captcha-header,
    .captcha-body {
        padding: 17px;
    }

    .captcha-title {
        font-size: 16px;
    }

    .captcha-instruction {
        font-size: 12px;
    }

    .captcha-footer {
        padding: 14px 17px;
    }

    .captcha-status {
        font-size: 11px;
    }
}
</style>
