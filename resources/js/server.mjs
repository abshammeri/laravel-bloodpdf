// Long-running mode: POST /render with {html, options} returns the PDF.
// The engine and fonts load once. Run one copy per CPU core; on Linux they share the port.
import { loadEngine } from './engine.mjs';

// `php artisan bloodpdf:serve` passes the font list from config/bloodpdf.php.
const engine = await loadEngine(JSON.parse(process.env.BLOODPDF_FONTS ?? '[]'));

const server = Bun.serve({
    // Local only: there is no authentication.
    hostname: '127.0.0.1',
    port: Number(process.env.BLOODPDF_PORT ?? 3900),
    reusePort: true,
    maxRequestBodySize: 20 * 1024 * 1024,
    routes: {
        '/health': new Response('ok'),
        '/render': {
            POST: async (request) => {
                try {
                    const { html, options } = await request.json();
                    const { pdf, warnings } = engine.renderDetailed(html, options);

                    for (const warning of warnings) {
                        console.warn(warning);
                    }

                    return new Response(pdf, {
                        headers: {
                            'Content-Type': 'application/pdf',
                            // Encoded because headers are ASCII; capped to stay within header limits.
                            'X-BloodPdf-Warnings': encodeURIComponent(JSON.stringify(warnings.slice(0, 20))),
                        },
                    });
                } catch (error) {
                    console.error(error);

                    return new Response(error.message, { status: 422 });
                }
            },
        },
    },
    fetch: () => new Response('Not found', { status: 404 }),
});

console.log(`bloodpdf listening on ${server.url}`);

// Under cluster.mjs: report that we are alive, and leave if the parent goes away.
if (process.send) {
    setInterval(() => process.send({ rss: process.memoryUsage.rss() }), 1000);
    process.on('disconnect', () => process.exit(0));
}

// Finish the requests in flight before stopping.
process.once('SIGTERM', async () => {
    await server.stop();
    process.exit(0);
});
