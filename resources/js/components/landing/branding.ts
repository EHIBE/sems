export type PanelKey = 'admin' | 'organizer' | 'tabulator' | 'publication';

export interface PanelBranding {
    label: string;
    name: string;
    description: string;
    logo_url: string | null;
}

export interface PageBranding {
    organisation: {
        name: string;
        short_name: string;
        location: string;
        logo_url: string | null;
    };
    public: { title: string; logo_url: string | null };
    panels: Record<PanelKey, PanelBranding>;
}

function panel(name: string): PanelBranding {
    return { label: name, name, description: '', logo_url: null };
}

export const DEFAULT_PAGE_BRANDING: PageBranding = {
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
};

type UnknownRecord = Record<string, unknown>;

function isRecord(value: unknown): value is UnknownRecord {
    return typeof value === 'object' && value !== null && !Array.isArray(value);
}

function record(value: unknown): UnknownRecord | null {
    return isRecord(value) ? value : null;
}

function label(source: UnknownRecord, key: string): string | null {
    const value = source[key];

    return typeof value === 'string' && value.trim() !== '' ? value : null;
}

function text(source: UnknownRecord, key: string): string | null {
    const value = source[key];

    return typeof value === 'string' ? value : null;
}

function logo(source: UnknownRecord): string | null | undefined {
    const value = source['logo_url'];

    if (value === null) {
        return null;
    }

    return typeof value === 'string' ? value : undefined;
}

function parsePanel(value: unknown): PanelBranding | null {
    const source = record(value);

    if (source === null) {
        return null;
    }

    const name = label(source, 'name');
    const short = label(source, 'label');
    const description = text(source, 'description');
    const logoUrl = logo(source);

    if (
        name === null ||
        short === null ||
        description === null ||
        logoUrl === undefined
    ) {
        return null;
    }

    return { label: short, name, description, logo_url: logoUrl };
}

export function parsePageBranding(value: unknown): PageBranding {
    const source = record(value);
    const organisation = record(source?.['organisation']);
    const publicPart = record(source?.['public']);
    const panels = record(source?.['panels']);

    if (organisation === null || publicPart === null || panels === null) {
        return DEFAULT_PAGE_BRANDING;
    }

    const name = label(organisation, 'name');
    const shortName = label(organisation, 'short_name');
    const location = text(organisation, 'location');
    const organisationLogo = logo(organisation);
    const title = label(publicPart, 'title');
    const publicLogo = logo(publicPart);

    if (
        name === null ||
        shortName === null ||
        location === null ||
        organisationLogo === undefined ||
        title === null ||
        publicLogo === undefined
    ) {
        return DEFAULT_PAGE_BRANDING;
    }

    const admin = parsePanel(panels['admin']);
    const organizer = parsePanel(panels['organizer']);
    const tabulator = parsePanel(panels['tabulator']);
    const publication = parsePanel(panels['publication']);

    if (
        admin === null ||
        organizer === null ||
        tabulator === null ||
        publication === null
    ) {
        return DEFAULT_PAGE_BRANDING;
    }

    return {
        organisation: {
            name,
            short_name: shortName,
            location,
            logo_url: organisationLogo,
        },
        public: { title, logo_url: publicLogo },
        panels: { admin, organizer, tabulator, publication },
    };
}
