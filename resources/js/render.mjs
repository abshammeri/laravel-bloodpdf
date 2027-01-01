// One-shot mode: reads {html, options, fonts} as JSON on stdin and writes the PDF to stdout.
import { text } from 'node:stream/consumers';
import { loadEngine } from './engine.mjs';

try {
    const { html, options, fonts } = JSON.parse(await text(process.stdin));
    const { pdf, warnings } = (await loadEngine(fonts)).renderDetailed(html, options);

    for (const warning of warnings) {
        process.stderr.write(`bloodpdf-warning: ${warning}\n`);
    }

    process.stdout.write(pdf);
} catch (error) {
    process.stderr.write(`${error.message}\n`);
    process.exitCode = 1;
}
