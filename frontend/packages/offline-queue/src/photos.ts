import { InvalidDimensionsError } from './errors';

export const PHOTO_MAX_EDGE = 1600;

export const PHOTO_JPEG_QUALITY = 0.7;

export const PHOTO_MAX_BYTES = 1_572_864;

export const PHOTO_MAX_PER_PARENT = 3;

export const PHOTO_TARGET_BYTES = { min: 300 * 1024, max: 500 * 1024 } as const;

export const PHOTO_MIME_TYPES = ['image/jpeg', 'image/webp'] as const;

export interface ResizePlan {
    readonly width: number;
    readonly height: number;
    readonly scale: number;
    readonly resized: boolean;
}

function assertDimension(value: number, label: string): void {
    if (!Number.isFinite(value) || !Number.isInteger(value) || value < 1) {
        throw new InvalidDimensionsError(
            `The ${label} must be a positive whole number of pixels.`,
        );
    }
}

export function planResize(
    width: number,
    height: number,
    maxEdge: number = PHOTO_MAX_EDGE,
): ResizePlan {
    assertDimension(width, 'width');
    assertDimension(height, 'height');
    assertDimension(maxEdge, 'maximum edge');

    const longest = Math.max(width, height);

    if (longest <= maxEdge) {
        return { width, height, scale: 1, resized: false };
    }

    const scale = maxEdge / longest;

    return {
        width:
            width >= height ? maxEdge : Math.max(1, Math.round(width * scale)),
        height:
            height > width ? maxEdge : Math.max(1, Math.round(height * scale)),
        scale,
        resized: true,
    };
}

export type PhotoCheck =
    | { readonly acceptable: true }
    | {
          readonly acceptable: false;
          readonly reason: 'type' | 'too-large' | 'empty';
      };

function isPhotoMimeType(type: string): boolean {
    return PHOTO_MIME_TYPES.some((allowed) => allowed === type);
}

export function checkPhoto(blob: Blob): PhotoCheck {
    if (!isPhotoMimeType(blob.type)) {
        return { acceptable: false, reason: 'type' };
    }

    if (blob.size === 0) {
        return { acceptable: false, reason: 'empty' };
    }

    if (blob.size > PHOTO_MAX_BYTES) {
        return { acceptable: false, reason: 'too-large' };
    }

    return { acceptable: true };
}
