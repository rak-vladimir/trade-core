<script setup lang="ts">
import { useRouter } from 'vue-router';
import { computed, ref } from 'vue';

import { useAuthStore } from '@/stores/auth';
import { useForm } from '@/composables/useForm';
import { ApiError } from '@/services/api-errors';
import Form from '@/components/form/Form.vue';
import Field from '@/components/form/Field.vue';
import Input from '@/components/form/Input.vue';
import Button from '@/components/ui/Button.vue';

interface LoginForm {
    email: string;
    password: string;
}

const router = useRouter();
const auth = useAuthStore();
const generalError = ref('');
const sessionCheckFailed = computed(() => router.currentRoute.value.query.authCheckFailed === '1');

const form = useForm<LoginForm>({
    email: '',
    password: '',
});

async function submit(): Promise<void> {
    generalError.value = '';
    form.clearErrors();

    try {
        await auth.login(form.data);

        const redirect = router.currentRoute.value.query.redirect;

        await router.replace(typeof redirect === 'string' && redirect.startsWith('/') && !redirect.startsWith('//') ? redirect : { name: 'dashboard' });
    } catch (error: unknown) {
        form.data.password = '';

        if (error instanceof ApiError && error.hasValidationErrors) {
            Object.assign(form.errors, error.errors);
            return;
        }

        generalError.value = error instanceof ApiError && error.status === undefined ? 'network' : 'credentials';
    }
}
</script>

<template>
    <section class="mx-auto flex w-full max-w-md flex-1 flex-col justify-center">
        <div class="card">
            <h1 class="text-2xl font-semibold">
                {{ $t('auth.login.title') }}
            </h1>

            <p class="mt-2 text-sm text-gray-500">
                {{ $t('auth.login.description') }}
            </p>

            <div v-if="generalError" role="alert" class="mt-6 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700">
                {{ $t(`auth.login.errors.${generalError}`) }}
            </div>

            <div v-if="sessionCheckFailed" class="mt-6 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700">
                {{ $t('auth.login.errors.sessionCheck') }}
            </div>

            <Form :form class="mt-8 space-y-5" @submit.prevent="submit">
                <Field name="email" trans="auth.login.email" required>
                    <Input v-model="form.data.email" type="email" autocomplete="username" required />
                </Field>

                <Field name="password" trans="auth.login.password" required>
                    <Input v-model="form.data.password" type="password" autocomplete="current-password" required />
                </Field>

                <Button type="submit" :disabled="auth.isLoading" block>
                    {{ auth.isLoading ? $t('common.loading') : $t('auth.login.submit') }}
                </Button>
            </Form>
        </div>
    </section>
</template>
