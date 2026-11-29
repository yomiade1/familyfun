// Builds the static Cloudflare Pages site in dist/.
//
// The games live in public/classic/ (served by the Laravel app at /classic/)
// and the landing page and platform prototype live in docs/prototype/. The
// static site keeps its original flat layout: every page at the top level,
// fonts under assets/fonts/. The prototype pages point at the games with
// "../../public/classic/" so they open straight from their folder; that prefix
// is removed here so the built pages link to their neighbours as before.
// The games' shared scores.js (Milestone 8) is copied too; on the static site
// it does nothing, because its pages are not under /classic/.
import { copyFile, mkdir, readdir, readFile, rm, writeFile } from 'node:fs/promises';
import { fileURLToPath } from 'node:url';
import path from 'node:path';

const root = fileURLToPath(new URL('../', import.meta.url));
const classic = path.join(root, 'public', 'classic');
const prototype = path.join(root, 'docs', 'prototype');
const output = path.join(root, 'dist');
// Delete only this script's fixed output folder, never a supplied path.
if (path.dirname(output) !== path.resolve(root) || path.basename(output) !== 'dist') {
  throw new Error('Unexpected output directory');
}
await rm(output, { recursive: true, force: true });
await mkdir(output, { recursive: true });

let pages = 0;
for (const entry of await readdir(classic, { withFileTypes: true })) {
  if (entry.isFile() && (entry.name.endsWith('.html') || ['family.css', 'family.js', 'scores.js'].includes(entry.name))) {
    await copyFile(path.join(classic, entry.name), path.join(output, entry.name));
    if (entry.name.endsWith('.html')) pages++;
  }
}
for (const name of ['index.html', 'platform.html']) {
  const html = await readFile(path.join(prototype, name), 'utf8');
  await writeFile(path.join(output, name), html.replaceAll('../../public/classic/', ''));
  pages++;
}
await copyFile(path.join(root, '_headers'), path.join(output, '_headers'));

const fonts = path.join(classic, 'assets', 'fonts');
const fontOutput = path.join(output, 'assets', 'fonts');
await mkdir(fontOutput, { recursive: true });
for (const entry of await readdir(fonts, { withFileTypes: true })) {
  if (entry.isFile() && /\.(css|woff2?|ttf|txt)$/.test(entry.name)) {
    await copyFile(path.join(fonts, entry.name), path.join(fontOutput, entry.name));
  }
}
console.log(`Built ${pages} HTML pages in dist/`);
