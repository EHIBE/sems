import {
    checkPhoto,
    PHOTO_JPEG_QUALITY,
    PHOTO_MAX_BYTES,
    planResize,
    type BlobStore,
    type Clock,
} from '@trackbase/offline-queue';
import type { PhotoDraft } from './draft';

export type PhotoFailureCode = 'decode' | 'encode' | 'too-large' | 'missing';

export class PhotoError extends Error {
    readonly code: PhotoFailureCode;

    constructor(code: PhotoFailureCode, message: string) {
        super(message);
        this.name = 'PhotoError';
        this.code = code;
    }
}

export interface PhotoProcessor {
    process(file: Blob): Promise<Blob>;
}

export const QUALITY_STEPS: readonly number[] = [
    PHOTO_JPEG_QUALITY,
    0.6,
    0.5,
    0.4,
];

export async function encodeWithinLimit(
    encode: (quality: number) => Promise<Blob | null>,
    maxBytes: number = PHOTO_MAX_BYTES,
    steps: readonly number[] = QUALITY_STEPS,
): Promise<Blob> {
    for (const quality of steps) {
        const blob = await encode(quality);

        if (blob === null) {
            throw new PhotoError('encode', 'The photo could not be prepared.');
        }

        if (blob.size <= maxBytes) {
            return blob;
        }
    }

    throw new PhotoError(
        'too-large',
        'The photo is still larger than 1.5 MB after shrinking it.',
    );
}

function canvasToBlob(
    canvas: HTMLCanvasElement,
    quality: number,
): Promise<Blob | null> {
    return new Promise((resolve) => {
        canvas.toBlob(resolve, 'image/jpeg', quality);
    });
}

export function createCanvasPhotoProcessor(): PhotoProcessor {
    return {
        async process(file) {
            let bitmap: ImageBitmap;

            try {
                bitmap = await createImageBitmap(file);
            } catch {
                throw new PhotoError(
                    'decode',
                    'This file is not a usable photo.',
                );
            }

            try {
                const plan = planResize(bitmap.width, bitmap.height);
                const canvas = document.createElement('canvas');

                canvas.width = plan.width;
                canvas.height = plan.height;

                const context = canvas.getContext('2d');

                if (context === null) {
                    throw new PhotoError(
                        'encode',
                        'This browser cannot prepare photos.',
                    );
                }

                context.fillStyle = '#ffffff';
                context.fillRect(0, 0, plan.width, plan.height);
                context.drawImage(bitmap, 0, 0, plan.width, plan.height);

                return await encodeWithinLimit((quality) =>
                    canvasToBlob(canvas, quality),
                );
            } finally {
                bitmap.close();
            }
        },
    };
}

export interface PhotoStoreDeps {
    blobs: BlobStore;
    owner: string;
    clock: Clock;
    processor: PhotoProcessor;
    newId: () => string;
}

export const DRAFT_PHOTO_PREFIX = 'draft-photo:';

export async function storeDraftPhoto(
    deps: PhotoStoreDeps,
    file: Blob,
): Promise<PhotoDraft> {
    const prepared = await deps.processor.process(file);
    const check = checkPhoto(prepared);

    if (!check.acceptable) {
        throw new PhotoError(
            check.reason === 'too-large' ? 'too-large' : 'encode',
            'The photo could not be prepared.',
        );
    }

    const id = deps.newId();
    const ref = `${DRAFT_PHOTO_PREFIX}${id}`;

    await deps.blobs.put(deps.owner, ref, prepared, deps.clock.now());

    return { id, ref, size: prepared.size };
}

export async function removeDraftPhoto(
    deps: Pick<PhotoStoreDeps, 'blobs' | 'owner'>,
    photo: PhotoDraft,
): Promise<void> {
    await deps.blobs.remove(deps.owner, photo.ref);
}

export async function loadDraftPhoto(
    deps: Pick<PhotoStoreDeps, 'blobs' | 'owner'>,
    photo: PhotoDraft,
): Promise<Blob> {
    const blob = await deps.blobs.get(deps.owner, photo.ref);

    if (blob === null) {
        throw new PhotoError(
            'missing',
            'A photo is no longer stored on this device. Remove it and take it again.',
        );
    }

    return blob;
}

export function readAsDataUrl(blob: Blob): Promise<string> {
    return new Promise((resolve, reject) => {
        const reader = new FileReader();

        reader.onload = () => {
            if (typeof reader.result === 'string') {
                resolve(reader.result);

                return;
            }

            reject(new PhotoError('decode', 'The photo could not be shown.'));
        };
        reader.onerror = () => {
            reject(new PhotoError('decode', 'The photo could not be shown.'));
        };
        reader.readAsDataURL(blob);
    });
}
