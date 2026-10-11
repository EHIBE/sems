import { PayloadBuildError } from './errors';

export const PHOTO_MAX_BYTES = 1_572_864;
export const PHOTO_MIME_TYPES = ['image/jpeg', 'image/webp'] as const;

export type PhotoMimeType = (typeof PHOTO_MIME_TYPES)[number];

export type PhotoCheck =
    | { ok: true; mime: PhotoMimeType }
    | { ok: false; reason: 'empty' | 'too-large' | 'unsupported-type' };

function mimeOf(photo: Blob): PhotoMimeType | null {
    const type = photo.type.split(';')[0]?.trim().toLowerCase() ?? '';

    return PHOTO_MIME_TYPES.find((mime) => mime === type) ?? null;
}

export function checkPhoto(photo: Blob): PhotoCheck {
    if (photo.size === 0) {
        return { ok: false, reason: 'empty' };
    }

    if (photo.size > PHOTO_MAX_BYTES) {
        return { ok: false, reason: 'too-large' };
    }

    const mime = mimeOf(photo);

    return mime === null
        ? { ok: false, reason: 'unsupported-type' }
        : { ok: true, mime };
}

export function photoForm(photo: Blob): FormData {
    const check = checkPhoto(photo);

    if (!check.ok) {
        throw new PayloadBuildError(
            'photo',
            `The photo is not acceptable (${check.reason}).`,
        );
    }

    const form = new FormData();

    form.append(
        'photo',
        photo,
        check.mime === 'image/webp' ? 'photo.webp' : 'photo.jpg',
    );

    return form;
}
