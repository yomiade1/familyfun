import { readdirSync } from 'node:fs';

/** Collects console errors, page errors, failed or 4xx/5xx requests, and requests to other hosts. */
export function watch(page, baseURL) {
    const problems = [];
    const origin = new URL(baseURL).origin;
    page.on('console', msg => { if (msg.type() === 'error') problems.push(`console: ${msg.text()}`); });
    page.on('pageerror', err => problems.push(`page error: ${err.message}`));
    page.on('requestfailed', req => problems.push(`failed: ${req.url()} ${req.failure()?.errorText}`));
    page.on('request', req => {
        const url = new URL(req.url());
        if (/^https?:$/.test(url.protocol) && url.origin !== origin) problems.push(`off-site request: ${req.url()}`);
    });
    page.on('response', res => { if (res.status() >= 400) problems.push(`HTTP ${res.status()}: ${res.url()}`); });
    return problems;
}

/** Every game page in public/classic/, leaving out the age pages and 404. */
export const games = readdirSync(new URL('../../public/classic/', import.meta.url))
    .filter(name => name.endsWith('.html') && !/^(ages-|404\.)/.test(name))
    .map(name => name.replace(/\.html$/, ''))
    .sort();
