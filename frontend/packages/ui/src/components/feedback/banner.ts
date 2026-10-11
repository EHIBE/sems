import { Download, FlaskConical, Wrench, WifiOff } from 'lucide-vue-next';
import type { Component } from 'vue';
import type { Tone } from '../../lib/tone';

export type BannerKind = 'offline' | 'update' | 'rehearsal' | 'maintenance';

export interface BannerPreset {
    tone: Tone;
    icon: Component;
    message: string;
}

export const bannerPresets: Record<BannerKind, BannerPreset> = {
    offline: {
        tone: 'neutral',
        icon: WifiOff,
        message: 'You are offline. Your work is saved on this device.',
    },
    update: {
        tone: 'info',
        icon: Download,
        message: 'A new version of the app is ready.',
    },
    rehearsal: {
        tone: 'accent',
        icon: FlaskConical,
        message: 'Rehearsal edition. Nothing here is official.',
    },
    maintenance: {
        tone: 'warning',
        icon: Wrench,
        message: 'Maintenance is in progress. Some actions may be unavailable.',
    },
};
