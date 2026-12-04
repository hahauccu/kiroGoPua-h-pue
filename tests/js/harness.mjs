// Lets Pest call front-end modules: reads {"module", "export", "args"} as JSON on stdin,
// imports the module (path relative to the repo root) and prints the result as JSON.
// A non-function export is returned as is.
import { dirname, resolve } from 'node:path';
import { fileURLToPath, pathToFileURL } from 'node:url';

const root = resolve(dirname(fileURLToPath(import.meta.url)), '../..');

let input = '';
for await (const chunk of process.stdin) {
    input += chunk;
}

const { module, export: name, args = [] } = JSON.parse(input);
const loaded = await import(pathToFileURL(resolve(root, module)).href);

if (!(name in loaded)) {
    console.error(`${module} has no export "${name}"`);
    process.exit(2);
}

const value = typeof loaded[name] === 'function' ? await loaded[name](...args) : loaded[name];
process.stdout.write(JSON.stringify(value ?? null));
