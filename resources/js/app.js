import { createApp } from 'vue';
import App from './App.vue';
import { startVersionCheck } from './Dashboard/utils/appVersion.js';

startVersionCheck();
createApp(App).mount('#app');
