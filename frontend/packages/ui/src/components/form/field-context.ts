import { computed, inject } from 'vue';
import type { ComputedRef, InjectionKey } from 'vue';

export interface FormFieldContext {
    controlId: string;
    labelId: string;
    describedBy: ComputedRef<string | undefined>;
    invalid: ComputedRef<boolean>;
    required: ComputedRef<boolean>;
}

export const formFieldKey: InjectionKey<FormFieldContext> = Symbol(
    'trackbase-form-field',
);

export interface FieldControl {
    id: ComputedRef<string | undefined>;
    labelledBy: ComputedRef<string | undefined>;
    describedBy: ComputedRef<string | undefined>;
    invalid: ComputedRef<boolean>;
    required: ComputedRef<boolean>;
}

export interface FieldControlOptions {
    id: () => string | undefined;
    invalid: () => boolean | undefined;
    required: () => boolean | undefined;
}

export function useFieldControl(options: FieldControlOptions): FieldControl {
    const field = inject(formFieldKey, null);

    return {
        id: computed(() => options.id() ?? field?.controlId),
        labelledBy: computed(() => field?.labelId),
        describedBy: computed(() => field?.describedBy.value),
        invalid: computed(
            () => options.invalid() === true || field?.invalid.value === true,
        ),
        required: computed(
            () => options.required() === true || field?.required.value === true,
        ),
    };
}
