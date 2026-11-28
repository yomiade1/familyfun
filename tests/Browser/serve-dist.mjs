// Minimal static file server for dist/, used only by the browser tests.
// Like Cloudflare Pages, "/" serves index.html.
import { createServer } from 'node:http';
import { readFile } from 'node:fs/promises';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const root = fileURLToPath(new URL('../../dist/', import.meta.url));
const types = { '.html': 'text/html; charset=utf-8', '.css': 'text/css', '.js': 'text/javascript', '.ttf': 'font/ttf', '.txt': 'text/plain' };
const port = Number(process.argv[2] || 8124);

createServer(async (req, res) => {
    let name = decodeURIComponent(new URL(req.url, 'http://x').pathname);
    if (name.endsWith('/')) name += 'index.html';
    const file = path.join(root, path.normalize(name));
    if (!file.startsWith(root)) { res.writeHead(403).end(); return; }
    try {
        const body = await readFile(file);
        res.writeHead(200, { 'Content-Type': types[path.extname(file)] || 'application/octet-stream' }).end(body);
    } catch {
        res.writeHead(404, { 'Content-Type': types['.html'] }).end(await readFile(path.join(root, '404.html')));
    }
}).listen(port, '127.0.0.1');
