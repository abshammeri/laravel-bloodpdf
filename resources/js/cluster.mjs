// Runs one server.mjs per CPU core and replaces any that exit, hang or grow too big.
import { availableParallelism } from 'node:os';

const size = Number(process.env.BLOODPDF_WORKERS ?? availableParallelism());
const hangAfter = Number(process.env.BLOODPDF_HANG_MS ?? 30_000);
const maxRss = Number(process.env.BLOODPDF_MAX_MB ?? 512) * 1024 * 1024;
const workers = new Map(); // process -> time of its last heartbeat
let stopping = false;

function start() {
    const worker = Bun.spawn([process.execPath, `${import.meta.dir}/server.mjs`], {
        stdout: 'inherit',
        stderr: 'inherit',
        ipc({ rss }) {
            workers.set(worker, Date.now());

            if (rss > maxRss) {
                console.error(`worker ${worker.pid} uses too much memory, replacing`);
                worker.kill('SIGTERM');
            }
        },
        onExit(_, code, signal) {
            workers.delete(worker);

            if (!stopping) {
                console.error(`worker ${worker.pid} exited (${signal ?? code}), restarting`);
                setTimeout(start, 1000); // the delay avoids a tight crash loop
            }
        },
    });

    workers.set(worker, Date.now());
}

// A render that never finishes blocks the event loop, so the heartbeats stop.
setInterval(() => {
    for (const [worker, seen] of workers) {
        if (Date.now() - seen > hangAfter) {
            console.error(`worker ${worker.pid} is not responding, killing`);
            worker.kill('SIGKILL');
        }
    }
}, 1000);

for (const signal of ['SIGINT', 'SIGTERM']) {
    process.on(signal, async () => {
        stopping = true;
        for (const worker of workers.keys()) worker.kill('SIGTERM');
        await Promise.all([...workers.keys()].map((worker) => worker.exited));
        process.exit(0);
    });
}

for (let i = 0; i < size; i++) start();
