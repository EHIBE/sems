import {
    BadgeCheck,
    CircleAlert,
    CircleCheck,
    CircleX,
    Clock,
    Eye,
    FilePen,
    Lock,
    RefreshCw,
    Send,
} from 'lucide-vue-next';
import type { Component } from 'vue';
import type { Tone } from '../../lib/tone';

export type ResultStatus =
    | 'draft'
    | 'queued'
    | 'sent'
    | 'under_review'
    | 'approved'
    | 'corrected'
    | 'rejected'
    | 'needs_fix'
    | 'failed_retrying'
    | 'locked';

export interface StatusDefinition {
    label: string;
    tone: Tone;
    icon: Component;
}

export const statusDefinitions: Record<ResultStatus, StatusDefinition> = {
    draft: { label: 'Draft', tone: 'neutral', icon: FilePen },
    queued: { label: 'Queued', tone: 'info', icon: Clock },
    sent: { label: 'Sent', tone: 'info', icon: Send },
    under_review: { label: 'Under review', tone: 'accent', icon: Eye },
    approved: { label: 'Approved', tone: 'success', icon: CircleCheck },
    corrected: { label: 'Corrected', tone: 'success', icon: BadgeCheck },
    rejected: { label: 'Rejected', tone: 'danger', icon: CircleX },
    needs_fix: { label: 'Needs fix', tone: 'danger', icon: CircleAlert },
    failed_retrying: {
        label: 'Failed (retrying)',
        tone: 'warning',
        icon: RefreshCw,
    },
    locked: { label: 'Locked', tone: 'success', icon: Lock },
};

export const resultStatuses: readonly ResultStatus[] = [
    'draft',
    'queued',
    'sent',
    'under_review',
    'approved',
    'corrected',
    'rejected',
    'needs_fix',
    'failed_retrying',
    'locked',
];

export function statusLabel(status: ResultStatus): string {
    return statusDefinitions[status].label;
}
