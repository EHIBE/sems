export interface NavLink {
    href: string;
    label: string;
}

export interface Organisation {
    code: string;
    name: string;
    logo: string;
    role: string;
}

export interface Faq {
    question: string;
    answer: string;
}

export const NAV_LINKS: NavLink[] = [
    { href: '#standings', label: 'Standings' },
    { href: '#results', label: 'Results' },
    { href: '#organisations', label: 'Who runs it' },
    { href: '#faq', label: 'FAQ' },
];

export const VERIFICATION_SENTENCE =
    'Volunteers enter each result at the venue, COA alone verifies it, and it reaches this page only after a release delay of 120 minutes by default, which SSG can change.';

export interface PathStep {
    key: string;
    name: string;
    logo: string | null;
    action: string;
}

export const RESULT_PATH: PathStep[] = [
    {
        key: 'ssg',
        name: 'Supreme Student Government',
        logo: '/images/brand/ssg.png',
        action: 'Its Volunteering Committee enters the result at the venue.',
    },
    {
        key: 'coa',
        name: 'Commission on Audit',
        logo: '/images/brand/coa.png',
        action: 'Verifies it. Only COA approves, rejects or corrects an official result.',
    },
    {
        key: 'release',
        name: 'Release delay',
        logo: null,
        action: 'The verified result waits out the delay SSG sets, then reaches this page.',
    },
    {
        key: 'tvp',
        name: 'The Voice Publication',
        logo: '/images/brand/tvp.png',
        action: 'The official student publication. It sees results first and posts them.',
    },
];

export const HOST: Organisation = {
    code: 'nddu',
    name: 'Notre Dame of Dadiangas University',
    logo: '/images/brand/nddu.png',
    role: 'Hosts the Intramurals in General Santos City, where five departments compete.',
};

export const BUILDER: Organisation = {
    code: 'jpg',
    name: 'Junior Programmers Group',
    logo: '/images/brand/jpg.png',
    role: 'Builds and operates SEMS, the Scoring and Event Monitoring System behind this page.',
};

export const FAQS: Faq[] = [
    {
        question: 'Why is a result not here yet?',
        answer: 'A result appears only after COA verifies it and the release delay has passed. The delay is 120 minutes by default.',
    },
    {
        question: 'Who decides the official results?',
        answer: 'COA alone verifies, rejects or corrects results. Volunteers and the public page cannot change them.',
    },
    {
        question: 'What if a released result is corrected?',
        answer: 'The result is marked Corrected with the time, and the previous ranks are shown as a note for 24 hours. Public numbers never change silently.',
    },
    {
        question: 'What happens when two departments tie?',
        answer: 'The standings show them as tied with a note, and COA decides.',
    },
    {
        question: 'Does this page collect my data?',
        answer: 'No. It shows department standings only, sets no cookies and collects no personal data. The only thing it stores in your browser is your light or dark theme choice.',
    },
];

export const STAFF_LINKS: NavLink[] = [
    { href: '/admin', label: 'JPG panel' },
    { href: '/organizer', label: 'SSG panel' },
    { href: '/tabulator', label: 'COA panel' },
    { href: '/publication', label: 'TVP panel' },
    { href: '/volunteer', label: 'Volunteer app' },
    { href: '/judge', label: 'Judge app' },
];
