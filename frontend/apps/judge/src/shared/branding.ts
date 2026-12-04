import {
    DEFAULT_BRANDING,
    refreshBranding,
    type Branding,
    type BrandingCache,
    type MaintenanceBanner,
} from '@sems/api-client';
import { shallowRef } from 'vue';

export const branding = shallowRef<Branding>(DEFAULT_BRANDING);
export const maintenanceBanner = shallowRef('');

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

export function tabulatorInFull(): string {
    const { name, label } = branding.value.panels.tabulator;

    return name === label ? name : `${name} (${label})`;
}

export async function loadMaintenanceBanner(
    fetchBanner: () => Promise<MaintenanceBanner>,
): Promise<void> {
    try {
        maintenanceBanner.value = (await fetchBanner()).banner;
    } catch {
        return;
    }
}
