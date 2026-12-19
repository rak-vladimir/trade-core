<script setup lang="ts">
import { ref } from 'vue';

import { useForm } from '@/composables/useForm';
import { useAuthStore } from '@/stores/auth';
import type { AuthenticatedUser } from '@/types/api';

import Field from '@/components/form/Field.vue';
import Form from '@/components/form/Form.vue';
import Input from '@/components/form/Input.vue';
import Alert from '@/components/ui/Alert.vue';
import Button from '@/components/ui/Button.vue';
import Card from '@/components/ui/Card.vue';

interface ProfileFormData {
    name: string;
    email: string;
}

interface PasswordFormData {
    current_password: string;
    password: string;
    password_confirmation: string;
}

const auth = useAuthStore();
const error = ref(false);

const form = useForm<ProfileFormData>({
    name: auth.user?.name ?? '',
    email: auth.user?.email ?? '',
});

const passwordError = ref(false);

const passwordForm = useForm<PasswordFormData>({
    current_password: '',
    password: '',
    password_confirmation: '',
});

async function submit(): Promise<void> {
    if (form.processing) {
        return;
    }

    error.value = false;

    form.transform((data) => ({
        name: data.name.trim(),
        email: data.email.trim().toLowerCase(),
    }));

    try {
        await form.patch('/profile', {
            onSuccess: (response) => {
                auth.updateUser(response.data as AuthenticatedUser);
            },
        });
    } catch {
        error.value = true;
    }
}

async function updatePassword(): Promise<void> {
    if (passwordForm.processing) {
        return;
    }

    passwordError.value = false;

    try {
        await passwordForm.patch('/profile/password', {
            onSuccess: () => {
                passwordForm
                    .defaults({
                        current_password: '',
                        password: '',
                        password_confirmation: '',
                    })
                    .reset();
            },
        });
    } catch {
        passwordError.value = true;
    }
}
</script>

<template>
    <section class="space-y-6">
        <div>
            <h1 class="text-2xl font-semibold">
                {{ $t('profile.title') }}
            </h1>

            <p class="mt-1 text-sm text-gray-500">
                {{ $t('profile.description') }}
            </p>
        </div>

        <Card>
            <Form :form="form" @submit.prevent="submit">
                <div class="space-y-5">
                    <Field for="name" trans="fields.name" required>
                        <Input v-model.trim="form.name" maxlength="255" autocomplete="name" required />
                    </Field>

                    <Field for="email" trans="fields.email" required>
                        <Input v-model.trim="form.email" type="email" maxlength="255" autocomplete="email" required />
                    </Field>

                    <Field for="role" trans="fields.role">
                        <Input :model-value="$t(`users.roles.${auth.user?.role}`)" disabled />
                    </Field>

                    <Alert v-if="error" variant="danger">
                        {{ $t('profile.saveError') }}
                    </Alert>

                    <Alert v-if="form.recentlySuccessful" variant="success">
                        {{ $t('profile.saved') }}
                    </Alert>

                    <div class="flex justify-end border-t border-gray-200 pt-5">
                        <Button type="submit" :loading="form.processing">
                            {{ $t('actions.save') }}
                        </Button>
                    </div>
                </div>
            </Form>
        </Card>

        <Card>
            <Form :form="passwordForm" @submit.prevent="updatePassword">
                <div class="space-y-5">
                    <Field for="current_password" trans="profile.currentPassword" required>
                        <Input v-model="passwordForm.current_password" type="password" autocomplete="current-password" required />
                    </Field>

                    <Field for="password" trans="profile.newPassword" required>
                        <Input v-model="passwordForm.password" type="password" autocomplete="new-password" required />
                    </Field>

                    <Field for="password_confirmation" trans="profile.passwordConfirmation" required>
                        <Input v-model="passwordForm.password_confirmation" type="password" autocomplete="new-password" required />
                    </Field>

                    <Alert v-if="passwordError" variant="danger">
                        {{ $t('profile.passwordSaveError') }}
                    </Alert>

                    <Alert v-if="passwordForm.recentlySuccessful" variant="success">
                        {{ $t('profile.passwordSaved') }}
                    </Alert>

                    <div class="flex justify-end border-t border-gray-200 pt-5">
                        <Button type="submit" :loading="passwordForm.processing">
                            {{ $t('profile.changePassword') }}
                        </Button>
                    </div>
                </div>
            </Form>
        </Card>
    </section>
</template>
