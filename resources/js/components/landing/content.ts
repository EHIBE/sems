export interface NavLink {
    href: string;
    label: string;
}

export interface Partner {
    code: string;
    name: string;
    logo: string;
    role: string;
}

export interface Faq {
    question: string;
    answer: string;
}

export interface Step {
    title: string;
    body: string;
}

export const NAV_LINKS: NavLink[] = [
    { href: '#standings', label: 'Standings' },
    { href: '#results', label: 'Results' },
    { href: '#how-it-works', label: 'How it works' },
    { href: '#partners', label: 'Partners' },
    { href: '#faq', label: 'FAQ' },
];

export const STEPS: Step[] = [
    {
        title: 'Volunteers enter the result',
        body: 'Student volunteers from the SSG Volunteering Committee submit the result of each event from the venue.',
    },
    {
        title: 'COA verifies',
        body: 'The Commission on Audit is the only body that verifies, rejects or corrects a result. Every change is recorded.',
    },
    {
        title: 'A delay, then release',
        body: 'An approved result is released to this page after a delay, 120 minutes by default. SSG can change the delay.',
    },
    {
        title: 'Standings update',
        body: 'Only the final ranking of an event moves the department standings. Round results carry no points.',
    },
];

export const PARTNERS: Partner[] = [
    {
        code: 'nddu',
        name: 'Notre Dame of Dadiangas University',
        logo: '/images/brand/nddu.png',
        role: 'The university in General Santos City that hosts the Intramurals, where five departments compete.',
    },
    {
        code: 'ssg',
        name: 'Supreme Student Government',
        logo: '/images/brand/ssg.png',
        role: 'Owns the events, the points and the settings. Its Volunteering Committee enters results from the venues.',
    },
    {
        code: 'coa',
        name: 'Commission on Audit',
        logo: '/images/brand/coa.png',
        role: 'The sole verifier of results. Only COA approves, rejects or corrects an official result.',
    },
    {
        code: 'tvp',
        name: 'The Voice Publication',
        logo: '/images/brand/tvp.png',
        role: 'The official student publication. It sees results first and posts them.',
    },
    {
        code: 'jpg',
        name: 'Junior Programmers Group',
        logo: '/images/brand/jpg.png',
        role: 'Builds and operates SEMS, the Scoring and Event Monitoring System behind this page.',
    },
];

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
    { href: '/jpg', label: 'JPG panel' },
    { href: '/ssg', label: 'SSG panel' },
    { href: '/coa', label: 'COA panel' },
    { href: '/tvp', label: 'TVP panel' },
    { href: '/volunteer', label: 'Volunteer app' },
    { href: '/judge', label: 'Judge app' },
];
