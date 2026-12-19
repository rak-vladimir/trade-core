<script setup lang="ts">
import { computed, inject, onMounted, onUnmounted, ref } from 'vue';
import { useRoute } from 'vue-router';

import { navbarKey } from './navbar';

interface Props {
    name: string;
}

const props = defineProps<Props>();

const injectedNavbar = inject(navbarKey);

if (!injectedNavbar) {
    throw new Error('NavbarDropdown must be used inside Navbar.');
}

const navbar = injectedNavbar;
const route = useRoute();

const dropdown = ref<HTMLElement | null>(null);
const trigger = ref<HTMLButtonElement | null>(null);

const dropdownId = `navbar-dropdown-${props.name}`;

const isOpen = computed(() => navbar.isOpen(props.name));
const isActive = computed(() => route.meta.menuGroup === props.name);

function handleClickOutside(event: PointerEvent): void {
    if (isOpen.value && dropdown.value && !dropdown.value.contains(event.target as Node)) {
        navbar.closeDropdown();
    }
}

function handleKeydown(event: KeyboardEvent): void {
    if (event.key === 'Escape' && isOpen.value) {
        navbar.closeDropdown();
        trigger.value?.focus();
    }
}

function toggle(): void {
    navbar.toggleDropdown(props.name);
}

onMounted(() => {
    document.addEventListener('pointerdown', handleClickOutside);
    document.addEventListener('keydown', handleKeydown);
});

onUnmounted(() => {
    document.removeEventListener('pointerdown', handleClickOutside);
    document.removeEventListener('keydown', handleKeydown);
});
</script>

<template>
    <div ref="dropdown" class="relative">
        <button
            ref="trigger"
            type="button"
            class="flex items-center gap-1 rounded-lg px-3 py-2 text-sm font-medium transition hover:bg-gray-100"
            :class="isActive ? 'bg-gray-100 text-gray-900' : 'text-gray-600'"
            :aria-expanded="isOpen"
            :aria-controls="dropdownId"
            @click="toggle"
        >
            <slot name="trigger" />

            <svg
                class="size-4 transition-transform"
                :class="{ 'rotate-180': isOpen }"
                viewBox="0 0 20 20"
                fill="currentColor"
                aria-hidden="true"
            >
                <path
                    fill-rule="evenodd"
                    d="M5.22 7.22a.75.75 0 0 1 1.06 0L10 10.94l3.72-3.72a.75.75 0 1 1 1.06 1.06l-4.25 4.25a.75.75 0 0 1-1.06 0L5.22 8.28a.75.75 0 0 1 0-1.06Z"
                    clip-rule="evenodd"
                />
            </svg>
        </button>

        <div
            v-if="isOpen"
            :id="dropdownId"
            class="absolute top-full left-0 z-20 mt-2 w-48 rounded-lg border border-gray-200 bg-white p-1 shadow-lg"
            @click="navbar.closeDropdown()"
        >
            <slot />
        </div>
    </div>
</template>
