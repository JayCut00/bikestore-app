<script setup>
import AuthCard from '../components/auth/AuthCard.vue';
import { changePassword } from '../api/authApi.js';
import { canUserLogOut } from '../utils/auth.js';
import { useAction } from '../composables/useAction.js';
import { useForm } from '../composables/useForm.js';
import { emptyPasswordChange } from '../utils/forms.js';

/** Shown after logging in with a password that was handed out; the board opens once it is replaced. */
defineProps({
    user: { type: Object, required: true },
});

const emit = defineEmits(['changed', 'logout']);

const { form } = useForm(emptyPasswordChange);
const submitting = useAction('auth.password');

const submit = () => submitting.run(async () => emit('changed', await changePassword(form.value)));
</script>

<template>
    <AuthCard :submitting="submitting" submit-label="Passwort speichern" busy-label="Speichert…" @submit="submit">
        <p>Hallo {{ user.name }}, bitte wähle zuerst ein eigenes Passwort mit mindestens 8 Zeichen.</p>
        <div class="form-group">
            <label for="new-password">Neues Passwort</label>
            <input id="new-password" v-model="form.password" type="password" autocomplete="new-password" minlength="8" maxlength="72" required />
        </div>
        <div class="form-group">
            <label for="repeat-password">Neues Passwort wiederholen</label>
            <input id="repeat-password" v-model="form.password_confirmation" type="password" autocomplete="new-password" required />
        </div>
        <template #footer>
            <button v-if="canUserLogOut(user)" type="button" class="btn-cancel" @click="emit('logout')">Abmelden</button>
        </template>
    </AuthCard>
</template>
