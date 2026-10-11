import { PayloadBuildError } from '@trackbase/api-client';
import {
    InvalidOutboxItemError,
    OutboxStateError,
    StorageQuotaError,
} from '@trackbase/offline-queue';
import { describeFailure } from '../../shared/problems';
import { PhotoError } from './photos';

export function describeSubmitFailure(error: unknown): string {
    if (error instanceof StorageQuotaError) {
        return 'This device is out of storage. Free some space and try again.';
    }

    if (
        error instanceof InvalidOutboxItemError ||
        error instanceof OutboxStateError ||
        error instanceof PhotoError
    ) {
        return error.message;
    }

    if (error instanceof PayloadBuildError) {
        return describeFailure(error).message;
    }

    return 'This could not be saved on the device. Try again.';
}
