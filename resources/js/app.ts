import { createApp } from 'vue';
import { createPinia } from 'pinia';

import App from '@/app/App.vue';
import router from '@/router';
import i18n from '@/i18n';
import { setUnauthorizedHandler } from '@/services/api';
import { useAuthStore } from '@/stores/auth';

import '../css/app.css';

const app = createApp(App);
const pinia = createPinia();

app.use(pinia);

setUnauthorizedHandler(async () => {
    const auth = useAuthStore(pinia);

    auth.clear();

    if (router.currentRoute.value.name !== 'login') {
        await router.replace({
            name: 'login',
            query: {
                redirect: router.currentRoute.value.fullPath,
            },
        });
    }
});

app.use(router);
app.use(i18n);

app.mount('#app');
