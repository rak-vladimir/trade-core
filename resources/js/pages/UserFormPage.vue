<script setup lang="ts">
import { ref } from 'vue';
import { useRouter } from 'vue-router';

import { useForm } from '@/composables/useForm';
import type { UserRole } from '@/types/users';

import Field from '@/components/form/Field.vue';
import Form from '@/components/form/Form.vue';
import Input from '@/components/form/Input.vue';
import Select from '@/components/form/Select.vue';
import Alert from '@/components/ui/Alert.vue';
import Button from '@/components/ui/Button.vue';
import Card from '@/components/ui/Card.vue';

interface UserFormData {
    name: string;
    email: string;
    password: string;
    role: UserRole | null;
}

const router = useRouter();
const error = ref(false);

const form = useForm<UserFormData>({
    name: '',
    email: '',
    password: '',
    role: null,
});

async function submit(): Promise<void> {
    if (form.processing) {
        return;
    }

    error.value = false;

    form.transform((data) => ({
        ...data,
        name: data.name.trim(),
        email: data.email.trim().toLowerCase(),
    }));

    try {
        await form.post('/users');
        await router.push({ name: 'users' });
    } catch {
        error.value = true;
    }
}
</script>

<template>
    <section class="space-y-6">
        <div>
            <h1 class="text-2xl font-semibold">
                {{ $t('users.creation') }}
            </h1>

            <p class="mt-1 text-sm text-gray-500">
                {{ $t('users.formDescription') }}
            </p>
        </div>

        <Card>
            <Form :form="form" @submit.prevent="submit">
                <div class="space-y-5">
                    <Field for="name" trans="fields.name" required>
                        <Input v-model.trim="form.name" maxlength="255" autocomplete="name" />
                    </Field>

                    <Field for="email" trans="fields.email" required>
                        <Input v-model.trim="form.email" type="email" maxlength="255" autocomplete="email" />
                    </Field>

                    <Field for="password" trans="fields.password" required>
                        <Input v-model="form.password" type="password" minlength="8" autocomplete="new-password" />
                    </Field>

                    <Field for="role" trans="fields.role" required>
                        <Select v-model="form.role" required :placeholder="$t('users.selectRole')">
                            <template #options>
                                <option value="admin">{{ $t('users.roles.admin') }}</option>
                                <option value="manager">{{ $t('users.roles.manager') }}</option>
                            </template>
                        </Select>
                    </Field>

                    <Alert v-if="error" variant="danger">
                        {{ $t('users.saveError') }}
                    </Alert>

                    <div class="flex justify-end gap-3 border-t border-gray-200 pt-5">
                        <Button variant="secondary" :disabled="form.processing" @click="router.push({ name: 'users' })">
                            {{ $t('actions.cancel') }}
                        </Button>

                        <Button type="submit" :loading="form.processing">
                            {{ $t('actions.create') }}
                        </Button>
                    </div>
                </div>
            </Form>
        </Card>
    </section>
</template>
