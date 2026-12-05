import { describe, expect, it } from 'vite-plus/test';
import * as ui from './index';

const components = [
    'Alert',
    'ConfirmDialog',
    'ErrorState',
    'InstallGuide',
    'InstallPrompt',
    'LaneList',
    'LaneRow',
    'OfflineBanner',
    'OfflinePage',
    'PageHeader',
    'RankPlate',
    'ScoreNumeral',
    'SkeletonRows',
    'SyncPill',
    'Wordmark',
    'AppShell',
    'Badge',
    'Banner',
    'BottomNavItem',
    'Button',
    'Card',
    'Checkbox',
    'TeamChip',
    'Dialog',
    'EmptyState',
    'FormField',
    'IconButton',
    'Input',
    'Label',
    'List',
    'ListItem',
    'RadioGroup',
    'Select',
    'Sheet',
    'Skeleton',
    'SortableList',
    'Spinner',
    'Stepper',
    'StatusBadge',
    'Switch',
    'SyncIndicator',
    'Tabs',
    'TabsContent',
    'TabsList',
    'TabsTrigger',
    'Textarea',
    'ThemeToggle',
    'ToastRegion',
];

const functions = [
    'cn',
    'createThemeController',
    'createToastStore',
    'formatStepperValue',
    'initTheme',
    'moveItem',
    'parseStepperText',
    'resolveTheme',
    'sanitizeHexColour',
    'statusLabel',
    'stepStepperValue',
    'useTheme',
    'useToasts',
    'validateStepperValue',
];

describe('public API of @sems/ui', () => {
    it.each(components)('exports the %s component', (name) => {
        const component: unknown = Reflect.get(ui, name);

        expect(component).toBeDefined();
        expect(['object', 'function']).toContain(typeof component);
    });

    it.each(functions)('exports the %s function', (name) => {
        expect(typeof Reflect.get(ui, name)).toBe('function');
    });

    it('does not export anything undefined', () => {
        for (const [name, value] of Object.entries(ui)) {
            expect(value, name).toBeDefined();
        }
    });
});
