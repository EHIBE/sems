import { InMemoryBlobStore, planResize } from '@trackbase/offline-queue';
import { fakePhoto, ManualClock } from '@trackbase/offline-queue/testing';
import { describe, expect, it } from 'vite-plus/test';
import {
    encodeWithinLimit,
    loadDraftPhoto,
    PhotoError,
    QUALITY_STEPS,
    removeDraftPhoto,
    storeDraftPhoto,
    type PhotoProcessor,
    type PhotoStoreDeps,
} from './photos';

function blobOf(size: number, type = 'image/jpeg'): Blob {
    return new Blob([new Uint8Array(size)], { type });
}

describe('encodeWithinLimit', () => {
    it('keeps the first quality that fits', async () => {
        const tried: number[] = [];
        const blob = await encodeWithinLimit(async (quality) => {
            tried.push(quality);

            return blobOf(400_000);
        });

        expect(blob.size).toBe(400_000);
        expect(tried).toEqual([0.7]);
    });

    it('lowers the quality until the photo fits in 1.5 MB', async () => {
        const sizes = [2_000_000, 1_700_000, 1_000_000];
        const tried: number[] = [];
        const blob = await encodeWithinLimit(async (quality) => {
            tried.push(quality);

            return blobOf(sizes[tried.length - 1] ?? 0);
        });

        expect(blob.size).toBe(1_000_000);
        expect(tried).toEqual([0.7, 0.6, 0.5]);
    });

    it('gives up with a clear error when nothing fits', async () => {
        await expect(
            encodeWithinLimit(async () => blobOf(2_000_000)),
        ).rejects.toMatchObject({ code: 'too-large' });
    });

    it('fails when the browser cannot encode', async () => {
        await expect(encodeWithinLimit(async () => null)).rejects.toMatchObject(
            {
                code: 'encode',
            },
        );
    });

    it('starts at JPEG quality 0.7', () => {
        expect(QUALITY_STEPS[0]).toBe(0.7);
    });
});

describe('the 1600 px resize plan', () => {
    it('shrinks the longest edge to 1600 and keeps the ratio', () => {
        expect(planResize(4000, 3000)).toMatchObject({
            width: 1600,
            height: 1200,
            resized: true,
        });
        expect(planResize(3000, 4000)).toMatchObject({
            width: 1200,
            height: 1600,
        });
    });

    it('does not enlarge a small photo', () => {
        expect(planResize(800, 600)).toMatchObject({ resized: false });
    });
});

describe('draft photos', () => {
    function deps(processor: PhotoProcessor): PhotoStoreDeps {
        let counter = 0;

        return {
            blobs: new InMemoryBlobStore(),
            owner: 'volunteer:1',
            clock: new ManualClock(),
            processor,
            newId: () => {
                counter += 1;

                return `id-${counter}`;
            },
        };
    }

    it('shrinks a photo, stores it under the owner and reads it back', async () => {
        const shared = deps({ process: async () => fakePhoto(300_000) });
        const photo = await storeDraftPhoto(shared, blobOf(4_000_000));

        expect(photo).toEqual({
            id: 'id-1',
            ref: 'draft-photo:id-1',
            size: 300_000,
        });
        expect((await loadDraftPhoto(shared, photo)).size).toBe(300_000);
        expect(await shared.blobs.totalBytes('volunteer:1')).toBe(300_000);
    });

    it('refuses a result the processor returned that is not a JPEG or WebP', async () => {
        const shared = deps({ process: async () => blobOf(10, 'image/png') });

        await expect(
            storeDraftPhoto(shared, blobOf(10)),
        ).rejects.toBeInstanceOf(PhotoError);
    });

    it('passes on a processor failure', async () => {
        const shared = deps({
            process: async () => {
                throw new PhotoError(
                    'decode',
                    'This file is not a usable photo.',
                );
            },
        });

        await expect(storeDraftPhoto(shared, blobOf(10))).rejects.toMatchObject(
            {
                code: 'decode',
            },
        );
    });

    it('removes a stored photo and then reports it missing', async () => {
        const shared = deps({ process: async () => fakePhoto(1000) });
        const photo = await storeDraftPhoto(shared, blobOf(10));

        await removeDraftPhoto(shared, photo);

        await expect(loadDraftPhoto(shared, photo)).rejects.toMatchObject({
            code: 'missing',
        });
    });

    it('does not let another owner read the photo', async () => {
        const shared = deps({ process: async () => fakePhoto(1000) });
        const photo = await storeDraftPhoto(shared, blobOf(10));

        await expect(
            loadDraftPhoto(
                { blobs: shared.blobs, owner: 'volunteer:2' },
                photo,
            ),
        ).rejects.toMatchObject({ code: 'missing' });
    });
});
