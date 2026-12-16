<script setup>
import { onMounted, ref } from 'vue';
import { fetchCurrentUser, logout } from './Dashboard/api/authApi.js';
import { onSessionExpired } from './Dashboard/api/http.js';
import { canUserLogOut } from './Dashboard/utils/auth.js';
import ConnectionView from './Dashboard/views/ConnectionView.vue';
import ChangePasswordView from './Dashboard/views/ChangePasswordView.vue';
import LoginView from './Dashboard/views/LoginView.vue';
import WerkstattBoard from './Dashboard/views/WerkstattBoard.vue';

// undefined = still checking the session, null = not logged in.
const currentUser = ref(undefined);
const isServerUnavailable = ref(false);

const RETRY_DELAY_MS = 5000;

onSessionExpired(() => {
    currentUser.value = null;
});

async function signOut() {
    if (!canUserLogOut(currentUser.value) || !window.confirm('Möchten Sie sich wirklich abmelden?')) {
        return;
    }

    try {
        await logout();
    } finally {
        currentUser.value = null;
    }
}

/** Only a 401 means "not logged in" (see onSessionExpired). Anything else, like an update, passes: try again. */
async function checkSession() {
    try {
        currentUser.value = await fetchCurrentUser();
    } catch {
        if (currentUser.value === undefined) {
            isServerUnavailable.value = true;
            setTimeout(checkSession, RETRY_DELAY_MS);
        }
    }
}

onMounted(checkSession);
</script>

<template>
    <LoginView v-if="currentUser === null" @logged-in="currentUser = $event" />
    <ChangePasswordView
        v-else-if="currentUser?.must_change_password"
        :user="currentUser"
        @changed="currentUser = $event"
        @logout="signOut"
    />
    <WerkstattBoard v-else-if="currentUser" :user="currentUser" @logout="signOut" />
    <ConnectionView v-else-if="isServerUnavailable" />
</template>
