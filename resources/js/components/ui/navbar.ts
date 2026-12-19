import type { InjectionKey } from 'vue';

export interface NavbarContext {
    isOpen(name: string): boolean;
    toggleDropdown(name: string): void;
    closeDropdown(): void;
}

export const navbarKey: InjectionKey<NavbarContext> = Symbol('Navbar');
