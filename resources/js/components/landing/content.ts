import { plural } from '@/components/public/snapshot';
import type { PageBranding } from './branding';

export interface NavLink {
    href: string;
    label: string;
}

export interface Organisation {
    code: string;
    name: string;
    logo: string | null;
    role: string;
}

export interface Faq {
    question: string;
    answer: string;
}

export const NAV_LINKS: NavLink[] = [
    { href: '#standings', label: 'Standings' },
    { href: '#race', label: 'Race' },
    { href: '#results', label: 'Results' },
    { href: '#organisations', label: 'Who runs it' },
    { href: '#faq', label: 'FAQ' },
];

export const EVENT_IDENTITY = {
    mark: 'KISLAP',
    year: '\u201926',
    tagline:
        'Kindling the Marist spirit, radiating hope through a prism of unity',
    dates: 'December 14\u201319, 2026',
    startsOn: '2026-12-14',
} as const;

function releaseClause(organizer: string, delayMinutes: number | null): string {
    if (delayMinutes === null) {
        return `only after the release delay ${organizer} sets`;
    }

    if (delayMinutes === 0) {
        return `as soon as it is verified, because ${organizer} set no release delay`;
    }

    return `only after a release delay of ${plural(delayMinutes, 'minute')}, which ${organizer} sets`;
}

export function verificationSentence(
    branding: PageBranding,
    delayMinutes: number | null = null,
): string {
    const { organizer, tabulator } = branding.panels;

    return `Volunteers enter each result at the venue, ${tabulator.label} alone verifies it, and it reaches this page ${releaseClause(organizer.label, delayMinutes)}.`;
}

export interface PathStep {
    key: string;
    name: string;
    logo: string | null;
    action: string;
}

export function resultPath(branding: PageBranding): PathStep[] {
    const { organizer, tabulator, publication } = branding.panels;

    return [
        {
            key: 'organizer',
            name: organizer.name,
            logo: organizer.logo_url,
            action: organizer.description,
        },
        {
            key: 'tabulator',
            name: tabulator.name,
            logo: tabulator.logo_url,
            action: `Verifies it. Only ${tabulator.label} approves, rejects or corrects an official result.`,
        },
        {
            key: 'release',
            name: 'Release delay',
            logo: null,
            action: `The verified result waits out the delay ${organizer.label} sets, then reaches this page.`,
        },
        {
            key: 'publication',
            name: publication.name,
            logo: publication.logo_url,
            action: publication.description,
        },
    ];
}

export function credits(branding: PageBranding): Organisation[] {
    const { organisation, panels } = branding;
    const where =
        organisation.location === '' ? '' : ` in ${organisation.location}`;

    return [
        {
            code: 'host',
            name: organisation.name,
            logo: organisation.logo_url,
            role: `Hosts ${branding.public.title}${where}.`,
        },
        {
            code: 'admin',
            name: panels.admin.name,
            logo: panels.admin.logo_url,
            role: 'Builds and operates SEMS, the Scoring and Event Monitoring System behind this page.',
        },
    ];
}

export function faqs(
    branding: PageBranding,
    delayMinutes: number | null = null,
): Faq[] {
    const coa = branding.panels.tabulator.label;
    const delay =
        delayMinutes === null || delayMinutes === 0
            ? ''
            : ` The delay is ${plural(delayMinutes, 'minute')} for now, set by ${branding.panels.organizer.label}.`;

    return [
        {
            question: 'Why is a result not here yet?',
            answer: `A result appears only after ${coa} verifies it and the release delay has passed.${delay}`,
        },
        {
            question: 'Who decides the official results?',
            answer: `${coa} alone verifies, rejects or corrects results. Volunteers and the public page cannot change them.`,
        },
        {
            question: 'What if a released result is corrected?',
            answer: 'The result is marked Corrected with the time, and the previous ranks are shown as a note for 24 hours. Public numbers never change silently.',
        },
        {
            question: 'What happens when two teams tie?',
            answer: `The standings show them as tied with a note, and ${coa} decides.`,
        },
        {
            question: 'Does this page collect my data?',
            answer: 'No. It shows team standings and award winners only, sets no cookies and collects no personal data. The only thing it stores in your browser is your light or dark theme choice.',
        },
    ];
}

export function staffLinks(branding: PageBranding): NavLink[] {
    const { admin, organizer, tabulator, publication } = branding.panels;

    return [
        { href: '/admin', label: `${admin.label} panel` },
        { href: '/organizer', label: `${organizer.label} panel` },
        { href: '/tabulator', label: `${tabulator.label} panel` },
        { href: '/publication', label: `${publication.label} panel` },
        { href: '/volunteer', label: 'Volunteer app' },
        { href: '/judge', label: 'Judge app' },
    ];
}
