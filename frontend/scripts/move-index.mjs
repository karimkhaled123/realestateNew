// PHP fills in index.html before serving it, so it must not be publicly reachable as a plain file.
import { mkdirSync, renameSync } from 'node:fs';

const backend = new URL('../../backend/', import.meta.url);
mkdirSync(new URL('resources/app/', backend), { recursive: true });
renameSync(new URL('public/app/index.html', backend), new URL('resources/app/index.html', backend));
