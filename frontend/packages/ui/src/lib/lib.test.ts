import { describe, expect, it } from 'vite-plus/test';
import { cn } from './cn';
import { sanitizeHexColour } from './colour';
import { toneSoftClasses, tones } from './tone';

describe('cn', () => {
    it('joins conditional classes', () => {
        const hidden = ['x'].length === 0;

        expect(
            cn('a', hidden && 'b', undefined, null, ['c'], {
                d: true,
                e: false,
            }),
        ).toBe('a c d');
    });

    it('lets the last conflicting utility win', () => {
        expect(cn('p-2', 'p-4')).toBe('p-4');
        expect(cn('bg-primary', 'bg-danger')).toBe('bg-danger');
        expect(cn('text-sm', 'text-fg')).toBe('text-sm text-fg');
        expect(cn('text-fg', 'text-fg-muted')).toBe('text-fg-muted');
    });

    it('understands the project tokens', () => {
        expect(cn('min-h-tap', 'min-h-14')).toBe('min-h-14');
        expect(cn('size-tap', 'size-14')).toBe('size-14');
        expect(cn('rounded-control', 'rounded-card')).toBe('rounded-card');
        expect(cn('shadow-card', 'shadow-dialog')).toBe('shadow-dialog');
        expect(cn('animate-spin', 'animate-fade-in')).toBe('animate-fade-in');
        expect(cn('border-border', 'border-2')).toBe('border-border border-2');
    });
});

describe('sanitizeHexColour', () => {
    it('normalises valid colours', () => {
        expect(sanitizeHexColour('#C8102E')).toBe('#c8102e');
        expect(sanitizeHexColour('  #ffd400 ')).toBe('#ffd400');
        expect(sanitizeHexColour('#FA0')).toBe('#ffaa00');
    });

    it.each([
        [null],
        [undefined],
        [''],
        ['red'],
        ['#12'],
        ['#12345'],
        ['#1234567'],
        ['#GGGGGG'],
        ['rgb(0,0,0)'],
        ['#fff; background: url(x)'],
        ['url(javascript:alert(1))'],
        ['#fff"><script>'],
    ])('rejects %j', (value) => {
        expect(sanitizeHexColour(value)).toBeNull();
    });
});

describe('tones', () => {
    it('has a soft class pair for every tone', () => {
        for (const tone of tones) {
            expect(toneSoftClasses[tone]).toMatch(/^bg-\S+ text-\S+$/);
        }
    });
});
