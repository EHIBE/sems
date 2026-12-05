import { z } from 'zod';

const label = z.string().trim().min(1);

export const brandingPanelSchema = z.object({
    label,
    name: label,
    description: z.string(),
    logo_url: z.string().nullable(),
});

export const brandingSchema = z.object({
    organisation: z.object({
        name: label,
        short_name: label,
        location: z.string(),
        logo_url: z.string().nullable(),
    }),
    public: z.object({
        title: label,
        logo_url: z.string().nullable(),
    }),
    panels: z.object({
        admin: brandingPanelSchema,
        organizer: brandingPanelSchema,
        tabulator: brandingPanelSchema,
        publication: brandingPanelSchema,
    }),
    roles: z.object({
        super_admin: label,
        admin: label,
        organizer: label,
        tabulator: label,
        publication: label,
        volunteer: label,
    }),
});

export const maintenanceBannerSchema = z.object({
    banner: z.string(),
});

export type Branding = z.output<typeof brandingSchema>;
export type MaintenanceBanner = z.output<typeof maintenanceBannerSchema>;
export type BrandingPanel = z.output<typeof brandingPanelSchema>;
export type BrandingPanelKey = keyof Branding['panels'];

function panel(name: string): BrandingPanel {
    return { label: name, name, description: '', logo_url: null };
}

export const DEFAULT_BRANDING: Branding = {
    organisation: {
        name: 'Host organisation',
        short_name: 'Host',
        location: '',
        logo_url: null,
    },
    public: { title: 'Standings', logo_url: null },
    panels: {
        admin: panel('Admin'),
        organizer: panel('Organizer'),
        tabulator: panel('Tabulator'),
        publication: panel('Publication'),
    },
    roles: {
        super_admin: 'Super administrator',
        admin: 'Administrator',
        organizer: 'Organizer',
        tabulator: 'Tabulator',
        publication: 'Publication staff',
        volunteer: 'Volunteer',
    },
};

export function parseBranding(value: unknown): Branding {
    const parsed = brandingSchema.safeParse(value);

    return parsed.success ? parsed.data : DEFAULT_BRANDING;
}

export interface BrandingCache {
    getItem(key: string): string | null;
    setItem(key: string, value: string): void;
}

export const BRANDING_CACHE_KEY = 'sems.branding';

export function cachedBranding(cache: BrandingCache | null): Branding {
    try {
        const raw = cache?.getItem(BRANDING_CACHE_KEY) ?? null;

        return raw === null ? DEFAULT_BRANDING : parseBranding(JSON.parse(raw));
    } catch {
        return DEFAULT_BRANDING;
    }
}

export async function refreshBranding(
    fetchBranding: () => Promise<Branding>,
    cache: BrandingCache | null,
    apply: (branding: Branding) => void,
): Promise<void> {
    apply(cachedBranding(cache));

    let fresh: Branding;

    try {
        fresh = await fetchBranding();
    } catch {
        return;
    }

    apply(fresh);

    try {
        cache?.setItem(BRANDING_CACHE_KEY, JSON.stringify(fresh));
    } catch {
        return;
    }
}
