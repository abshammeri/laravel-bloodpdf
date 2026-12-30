// Creates a bloodpdf engine with every font in fonts.json registered.
import { readFileSync } from 'node:fs';
import { createEngine } from 'bloodpdf';

export async function loadEngine() {
    const engine = await createEngine();
    const fonts = JSON.parse(readFileSync(new URL('./fonts.json', import.meta.url), 'utf8'));

    for (const { file, ...font } of fonts) {
        engine.registerFont({ ...font, data: readFileSync(new URL(`./fonts/${file}`, import.meta.url)) });
    }

    return engine;
}
