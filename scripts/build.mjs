import { copyFile, mkdir, readdir, rm } from 'node:fs/promises';
import { fileURLToPath } from 'node:url';
import path from 'node:path';

const root = fileURLToPath(new URL('../', import.meta.url));
const output = path.join(root, 'dist');
// Delete only this script's fixed output folder, never a supplied path.
if (path.dirname(output) !== path.resolve(root) || path.basename(output) !== 'dist') {
  throw new Error('Unexpected output directory');
}
await rm(output, { recursive: true, force: true });
await mkdir(output, { recursive: true });
const entries = await readdir(root, { withFileTypes: true });
const files = entries.filter(entry => entry.isFile() &&
  (entry.name.endsWith('.html') || ['family.css', 'family.js', '_headers'].includes(entry.name)));
for (const file of files) {
  await copyFile(path.join(root, file.name), path.join(output, file.name));
}
const fontOutput = path.join(output, 'assets', 'fonts');
await mkdir(fontOutput, { recursive: true });
for (const entry of await readdir(path.join(root, 'assets', 'fonts'), { withFileTypes: true })) {
  if (entry.isFile() && /\.(css|woff2?|ttf|txt)$/.test(entry.name)) {
    await copyFile(path.join(root, 'assets', 'fonts', entry.name), path.join(fontOutput, entry.name));
  }
}
console.log(`Built ${files.filter(file => file.name.endsWith('.html')).length} HTML pages in dist/`);
