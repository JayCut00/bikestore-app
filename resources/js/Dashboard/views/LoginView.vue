<script setup>
import AuthCard from '../components/auth/AuthCard.vue';
import { login } from '../api/authApi.js';
import { useAction } from '../composables/useAction.js';
import { useForm } from '../composables/useForm.js';
import { emptyLogin } from '../utils/forms.js';

const emit = defineEmits(['logged-in']);

const { form } = useForm(emptyLogin);
const submitting = useAction('auth.login');

const submit = () => submitting.run(async () => emit('logged-in', await login(form.value)));
</script>

<template>
    <AuthCard :submitting="submitting" submit-label="Anmelden" busy-label="Anmelden…" @submit="submit">
        <div class="form-group">
            <label for="login-email">E-Mail</label>
            <input id="login-email" v-model="form.email" type="email" autocomplete="username" required />
        </div>
        <div class="form-group">
            <label for="login-password">Passwort</label>
            <input id="login-password" v-model="form.password" type="password" autocomplete="current-password" required />
        </div>
        <label class="remember">
            <input v-model="form.remember" type="checkbox" />
            Angemeldet bleiben
        </label>
    </AuthCard>
</template>

<style scoped>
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
</style>
