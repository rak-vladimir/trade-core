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
import Alert from '@/components/ui/Alert.vue';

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
        await auth.login(form.data());

        const redirect = router.currentRoute.value.query.redirect;

        await router.replace(
            typeof redirect === 'string' && redirect.startsWith('/') && !redirect.startsWith('//') ? redirect : { name: 'dashboard' },
        );
    } catch (error: unknown) {
        form.password = '';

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

            <p class="mt-2 mb-4 text-sm text-gray-500">
                {{ $t('auth.login.description') }}
            </p>

            <Alert v-if="generalError" variant="danger">
                {{ $t(`auth.login.errors.${generalError}`) }}
            </Alert>

            <Alert v-if="sessionCheckFailed" variant="danger">
                {{ $t('auth.login.errors.sessionCheck') }}
            </Alert>

            <Form :form class="mt-4 space-y-5" @submit.prevent="submit">
                <Field for="email" trans="auth.login.email" required>
                    <Input v-model="form.email" type="email" autocomplete="username" />
                </Field>

                <Field for="password" trans="auth.login.password" required>
                    <Input v-model="form.password" type="password" autocomplete="current-password" />
                </Field>

                <Button type="submit" :disabled="auth.isLoading" block>
                    {{ auth.isLoading ? $t('common.loading') : $t('auth.login.submit') }}
                </Button>
            </Form>
        </div>
    </section>
</template>
