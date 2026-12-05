export { cn } from './lib/cn';
export { sanitizeHexColour } from './lib/colour';
export { toneSoftClasses, tones } from './lib/tone';
export type { Tone } from './lib/tone';
export type { RadioOption, SelectOption } from './lib/options';

export { default as Button } from './components/button/Button.vue';
export { default as IconButton } from './components/button/IconButton.vue';
export { buttonVariants } from './components/button/button.variants';
export type {
    ButtonSize,
    ButtonVariant,
} from './components/button/button.variants';

export { default as Input } from './components/form/Input.vue';
export { default as PasswordInput } from './components/form/PasswordInput.vue';
export { default as Textarea } from './components/form/Textarea.vue';
export { default as Label } from './components/form/Label.vue';
export { default as FormField } from './components/form/FormField.vue';
export { default as Select } from './components/form/Select.vue';
export { default as Checkbox } from './components/form/Checkbox.vue';
export { default as Switch } from './components/form/Switch.vue';
export { default as RadioGroup } from './components/form/RadioGroup.vue';
export { default as Stepper } from './components/form/Stepper.vue';
export { formFieldKey, useFieldControl } from './components/form/field-context';
export type {
    FieldControl,
    FormFieldContext,
} from './components/form/field-context';

export { default as ConfirmDialog } from './components/overlay/ConfirmDialog.vue';
export { default as Dialog } from './components/overlay/Dialog.vue';
export { default as Sheet } from './components/overlay/Sheet.vue';
export type { OverlayPlacement } from './components/overlay/overlay.variants';

export { default as Tabs } from './components/tabs/Tabs.vue';
export { default as TabsList } from './components/tabs/TabsList.vue';
export { default as TabsTrigger } from './components/tabs/TabsTrigger.vue';
export { default as TabsContent } from './components/tabs/TabsContent.vue';

export { default as Badge } from './components/status/Badge.vue';
export { default as StatusBadge } from './components/status/StatusBadge.vue';
export { default as TeamChip } from './components/status/TeamChip.vue';
export { default as SyncIndicator } from './components/status/SyncIndicator.vue';
export { default as SyncPill } from './components/status/SyncPill.vue';
export {
    syncPillDefinitions,
    syncPillLabel,
    syncPillStates,
} from './components/status/syncPill';
export type {
    SyncPillDefinition,
    SyncPillState,
} from './components/status/syncPill';
export { default as ResultPath } from './components/status/ResultPath.vue';
export {
    describeResultPathStep,
    resultPathLabels,
    resultPathSteps,
} from './components/status/resultPath';
export type {
    ResultPathStep,
    ResultPathStepState,
} from './components/status/resultPath';
export { default as Wordmark } from './components/brand/Wordmark.vue';
export { SEMS_MARK, SEMS_WORDMARK } from './components/brand/artwork';
export type { BrandArtwork } from './components/brand/artwork';
export { default as ScoreNumeral } from './components/scoreboard/ScoreNumeral.vue';
export { default as RankPlate } from './components/scoreboard/RankPlate.vue';
export { badgeVariants } from './components/status/badge.variants';
export type { BadgeSize } from './components/status/badge.variants';
export {
    resultStatuses,
    statusDefinitions,
    statusLabel,
} from './components/status/status';
export type {
    ResultStatus,
    StatusDefinition,
} from './components/status/status';
export { syncDefinitions, syncLabel } from './components/status/sync';
export type { SyncDefinition, SyncState } from './components/status/sync';

export { default as Alert } from './components/feedback/Alert.vue';
export { default as OfflineBanner } from './components/feedback/OfflineBanner.vue';
export { default as InstallGuide } from './components/feedback/InstallGuide.vue';
export { default as InstallPrompt } from './components/feedback/InstallPrompt.vue';
export { default as ErrorState } from './components/feedback/ErrorState.vue';
export { default as OfflinePage } from './components/feedback/OfflinePage.vue';
export { default as SkeletonRows } from './components/feedback/SkeletonRows.vue';
export { default as Banner } from './components/feedback/Banner.vue';
export { default as Skeleton } from './components/feedback/Skeleton.vue';
export { default as Spinner } from './components/feedback/Spinner.vue';
export { default as ToastRegion } from './components/feedback/ToastRegion.vue';
export { bannerPresets } from './components/feedback/banner';
export type { BannerKind, BannerPreset } from './components/feedback/banner';

export { default as AppShell } from './components/layout/AppShell.vue';
export { default as BottomNavItem } from './components/layout/BottomNavItem.vue';
export { default as LaneList } from './components/layout/LaneList.vue';
export { default as LaneRow } from './components/layout/LaneRow.vue';
export { default as PageHeader } from './components/layout/PageHeader.vue';
export {
    laneGridClasses,
    laneListClasses,
    laneRowActiveClasses,
    laneRowClasses,
    laneRowInteractiveClasses,
} from './components/layout/lane';
export type { LaneTone } from './components/layout/lane';
export { default as Card } from './components/layout/Card.vue';
export { default as EmptyState } from './components/layout/EmptyState.vue';
export { default as List } from './components/layout/List.vue';
export { default as ListItem } from './components/layout/ListItem.vue';

export { default as SortableList } from './components/sortable/SortableList.vue';
export { default as ThemeToggle } from './components/theme/ThemeToggle.vue';

export {
    canStepStepper,
    countDecimals,
    createStepperState,
    formatStepperValue,
    parseStepperText,
    resolveStepperDecimals,
    stepperCommitted,
    stepperCurrent,
    stepperIssueMessage,
    stepperStepped,
    stepperSynced,
    stepperTyped,
    stepStepperValue,
    validateStepperValue,
    visibleStepperIssue,
} from './logic/stepper';
export type {
    StepperDirection,
    StepperIssue,
    StepperRules,
    StepperState,
    StepperValidation,
} from './logic/stepper';

export {
    canMoveDown,
    canMoveUp,
    defaultSortableLabels,
    indexAtPoint,
    isValidIndex,
    moveItem,
} from './logic/reorder';
export type { SortableLabels } from './logic/reorder';

export {
    DEFAULT_MAX_VISIBLE_TOASTS,
    DEFAULT_TOAST_DURATION,
    createToastStore,
    useToasts,
} from './logic/toast';
export type {
    Toast,
    ToastInput,
    ToastStore,
    ToastStoreOptions,
    ToastTone,
} from './logic/toast';

export {
    LEGACY_THEME_STORAGE_KEY,
    THEME_ATTRIBUTE,
    THEME_COLOR_SELECTOR,
    THEME_MEDIA_QUERY,
    THEME_STORAGE_KEY,
    browserKeyValueStore,
    createThemeController,
    createThemeStorage,
    initTheme,
    nextThemePreference,
    parseThemePreference,
    resolveTheme,
    syncThemeColor,
    themeColorFor,
    themePreferences,
    useTheme,
} from './theme/theme';
export type {
    KeyValueStore,
    ResolvedTheme,
    SystemThemeQuery,
    ThemeColorMeta,
    ThemeController,
    ThemeDependencies,
    ThemePreference,
    ThemeRoot,
    ThemeStorage,
} from './theme/theme';
