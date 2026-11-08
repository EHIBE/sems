import {
    DEFAULT_BRANDING,
    refreshBranding,
    type Branding,
    type BrandingCache,
} from '@sems/api-client';
import { shallowRef } from 'vue';

export const branding = shallowRef<Branding>(DEFAULT_BRANDING);

function browserCache(): BrandingCache | null {
    try {
        return globalThis.localStorage ?? null;
    } catch {
        return null;
    }
}

export function loadBranding(
    fetchBranding: () => Promise<Branding>,
    cache: BrandingCache | null = browserCache(),
): Promise<void> {
    return refreshBranding(fetchBranding, cache, (value) => {
        branding.value = value;
    });
}

export function tabulator(): string {
    return branding.value.panels.tabulator.label;
}

export function organizer(): string {
    return branding.value.panels.organizer.label;
}

export function admin(): string {
    return branding.value.panels.admin.label;
}
