import { createSSRApp, h } from 'vue';
import type { Component, VNodeChild } from 'vue';
import { renderToString } from 'vue/server-renderer';
import type { SSRContext } from 'vue/server-renderer';

export interface Rendered {
    html: string;
    teleported: string;
}

export type SlotMap = Record<string, () => VNodeChild>;

export async function render(
    component: Component,
    props: Record<string, unknown> = {},
    slots: SlotMap = {},
): Promise<Rendered> {
    const context: SSRContext = {};
    const app = createSSRApp({
        render: () => h(component, props, slots),
    });
    const html = await renderToString(app, context);

    return { html, teleported: context.teleports?.body ?? '' };
}

export type Attributes = Map<string, string>;

export function elementsOf(html: string, tag: string): Attributes[] {
    const opening = new RegExp(`<${tag}\\b((?:[^>"]|"[^"]*")*)>`, 'g');

    return Array.from(html.matchAll(opening), (match) => {
        const attributes: Attributes = new Map();

        for (const attribute of (match[1] ?? '').matchAll(
            /([^\s=/"]+)(?:="([^"]*)")?/g,
        )) {
            attributes.set(attribute[1] ?? '', attribute[2] ?? '');
        }

        return attributes;
    });
}

export function elementWith(
    html: string,
    tag: string,
    attribute: string,
    value?: string,
): Attributes | undefined {
    return elementsOf(html, tag).find(
        (attributes) =>
            attributes.has(attribute) &&
            (value === undefined || attributes.get(attribute) === value),
    );
}

export function textOf(html: string): string {
    return html
        .replace(/<!--[\s\S]*?-->/g, '')
        .replace(/<style[\s\S]*?<\/style>/g, '')
        .replace(/<[^>]+>/g, ' ')
        .replace(/\s+/g, ' ')
        .trim();
}

export function classesOf(attributes: Attributes | undefined): string[] {
    return (attributes?.get('class') ?? '')
        .split(/\s+/)
        .filter((name) => name !== '');
}
