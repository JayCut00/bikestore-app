<script setup>
import { onMounted, ref } from 'vue';
import { fetchCurrentUser, logout } from './Dashboard/api/authApi.js';
import { onSessionExpired } from './Dashboard/api/http.js';
import ChangePasswordView from './Dashboard/views/ChangePasswordView.vue';
import LoginView from './Dashboard/views/LoginView.vue';
import WerkstattBoard from './Dashboard/views/WerkstattBoard.vue';

// undefined = still checking the session, null = not logged in.
const currentUser = ref(undefined);

onSessionExpired(() => {
    currentUser.value = null;
});

async function signOut() {
    try {
        await logout();
    } finally {
        currentUser.value = null;
    }
}

onMounted(async () => {
    try {
        currentUser.value = await fetchCurrentUser();
    } catch {
        currentUser.value = null;
    }
});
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
</template>
