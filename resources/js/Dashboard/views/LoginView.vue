<script setup>
import { reactive, ref } from 'vue';
import '../styles/board.css';
import { login } from '../api/authApi.js';

const emit = defineEmits(['logged-in']);

// "Angemeldet bleiben" is on by default: the workshop tablet should stay logged in.
const form = reactive({ email: '', password: '', remember: true });
const isSubmitting = ref(false);
const errorMessage = ref('');

async function submit() {
    isSubmitting.value = true;
    errorMessage.value = '';
    try {
        emit('logged-in', await login(form));
    } catch (error) {
        errorMessage.value = error.message;
    } finally {
        isSubmitting.value = false;
    }
}
</script>

<template>
    <div class="board-app login-page">
        <form class="login-card" @submit.prevent="submit">
            <div class="brand">
                <span class="brand-icon"></span>
                <h1>Kettenblatt</h1>
            </div>

            <div class="form-group">
                <label for="login-email">E-Mail</label>
                <input id="login-email" v-model="form.email" type="email" autocomplete="username" required />
            </div>
            <div class="form-group">
                <label for="login-password">Passwort</label>
                <input
                    id="login-password"
                    v-model="form.password"
                    type="password"
                    autocomplete="current-password"
                    required
                />
            </div>
            <label class="remember">
                <input v-model="form.remember" type="checkbox" />
                Angemeldet bleiben
            </label>

            <p v-if="errorMessage" class="login-error" role="alert">{{ errorMessage }}</p>

            <button class="btn-save" type="submit" :disabled="isSubmitting">
                {{ isSubmitting ? 'Anmelden…' : 'Anmelden' }}
            </button>
        </form>
    </div>
</template>

<style scoped>
.login-page {
    align-items: center;
    justify-content: center;
    padding: 20px;
}

.login-card {
    width: 100%;
    max-width: 480px;
    display: flex;
    flex-direction: column;
    gap: 18px;
    padding: 28px;
    background: var(--white);
    border: 4px solid var(--petrol);
    border-radius: 18px;
}

.brand {
    display: flex;
    align-items: center;
    gap: 14px;
    color: var(--petrol);
}

.brand h1 {
    font-size: 28px;
    font-weight: 800;
}

.brand-icon {
    width: 38px;
    height: 38px;
    border: 4px dashed var(--orange);
    border-radius: 50%;
}

.remember {
    display: flex;
    align-items: center;
    gap: 12px;
    font-weight: 700;
}

.remember input {
    width: 28px;
    height: 28px;
}

.login-error {
    font-size: 18px;
    font-weight: 700;
    color: var(--danger);
}
</style>
