// Creates a bloodpdf engine with the fonts listed in config/bloodpdf.php.
import { readFileSync } from 'node:fs';
import { createEngine } from 'bloodpdf';

export async function loadEngine(fonts) {
    const engine = await createEngine();

    for (const { path, ...font } of fonts) {
        engine.registerFont({ ...font, data: readFileSync(path) });
    }

    return engine;
}
