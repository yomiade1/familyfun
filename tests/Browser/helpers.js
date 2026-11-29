// Shared helpers for the platform's browser tests.
import { createRequire } from 'node:module';
import { readFileSync } from 'node:fs';

const require = createRequire(import.meta.url);
export const AXE = require.resolve('axe-core/axe.min.js');
export const STEWARD = 'playwright/.auth/steward.json';
export const PIN = '2468';

/**
 * Puts axe into the page. Evaluated through DevTools rather than added as an
 * inline script tag, which the pages' content security policy (Milestone 13)
 * rightly refuses.
 */
export async function loadAxe(page) {
    if (await page.evaluate(() => !!window.axe)) return;
    await page.evaluate(readFileSync(AXE, 'utf8') + '\n;0');
}

/** Runs axe on the page and returns the serious and critical findings. */
export async function axe(page) {
    await loadAxe(page);
    const result = await page.evaluate(async () => window.axe.run(document, { resultTypes: ['violations'] }));
    return result.violations
        .filter(v => v.impact === 'serious' || v.impact === 'critical')
        .map(v => `${v.id} (${v.impact}): ${v.nodes.slice(0, 3).map(n => n.target.join(' ')).join(' | ')}`);
}

/**
 * Counts the bytes that cross the network while `action` runs: compressed
 * body plus headers, as reported by Chromium. Files the browser already
 * holds cost nothing, as on a real visit.
 */
export async function transfer(page, action) {
    const cdp = await page.context().newCDPSession(page);
    await cdp.send('Network.enable');
    let bytes = 0;
    const files = [];
    const urls = new Map();
    cdp.on('Network.responseReceived', e => urls.set(e.requestId, e.response.url));
    cdp.on('Network.loadingFinished', e => { bytes += e.encodedDataLength; files.push(`${e.encodedDataLength} ${urls.get(e.requestId)}`); });
    await action();
    await page.waitForLoadState('networkidle');
    await cdp.detach();
    return { bytes, files };
}

/** Interactive things smaller than 44 by 44 pixels, leaving out links inside running text. */
export async function smallTargets(page) {
    return page.evaluate(() => [...document.querySelectorAll('a[href], button, input, select, textarea, [role="button"], [tabindex]:not([tabindex="-1"])')]
        .filter(el => {
            const r = el.getBoundingClientRect();
            if (!r.width || !r.height || el.closest('[aria-hidden="true"]') || el.classList.contains('skip')) return false;
            if (el.tagName === 'A' && el.closest('p, li > span') && !el.classList.contains('btn')) return false;
            // A radio drawn as a bigger label: the label is the target.
            const box = (el.type === 'radio' && el.closest('label')) ? el.closest('label').getBoundingClientRect() : r;
            return box.width < 44 || box.height < 44;
        })
        .map(el => `${el.tagName.toLowerCase()}${el.id ? '#' + el.id : ''}.${[...el.classList].join('.')} "${(el.textContent || el.value || '').trim().slice(0, 30)}"`));
}

/** True when the page scrolls sideways. */
export async function scrollsSideways(page) {
    return page.evaluate(() => document.documentElement.scrollWidth > document.documentElement.clientWidth + 1);
}

export const SCREENS = ['home', 'play', 'discover', 'village', 'studio', 'league'];
