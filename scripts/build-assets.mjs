import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath, pathToFileURL } from 'node:url';

const __filename = fileURLToPath(import.meta.url);
const __dirname = path.dirname(__filename);
const projectDir = path.resolve(__dirname, '..');

async function build() {
    console.log('Building assets for LAPORBK...');

    // 1. Scan all views and scripts for Tailwind candidates
    function walk(dir, extFilter = ['.blade.php', '.js', '.php']) {
        let files = [];
        if (!fs.existsSync(dir)) return files;
        for (const item of fs.readdirSync(dir)) {
            const full = path.join(dir, item);
            const stat = fs.statSync(full);
            if (stat.isDirectory()) {
                files.push(...walk(full, extFilter));
            } else if (extFilter.some(ext => full.endsWith(ext))) {
                files.push(full);
            }
        }
        return files;
    }

    const viewsDir = path.resolve(projectDir, 'resources/views');
    const jsDir = path.resolve(projectDir, 'resources/js');
    const appDir = path.resolve(projectDir, 'app');

    const viewFiles = walk(viewsDir);
    const jsFiles = walk(jsDir, ['.js']);
    const appFiles = walk(appDir, ['.php']);
    const allFiles = [...viewFiles, ...jsFiles, ...appFiles];

    console.log(`Scanning ${allFiles.length} source files for Tailwind candidates...`);

    const candidates = new Set();
    for (const file of allFiles) {
        const content = fs.readFileSync(file, 'utf8');
        const words = content.match(/[\w\-[\]#/:%@.]+|\S+/g) || [];
        for (const word of words) {
            candidates.add(word);
        }
        // Perbaikan: regex di atas menelan class PERTAMA pada atribut class="..."
        // (mis. class="size-4" terbaca sebagai `="size-4"`). Pecah juga berdasarkan
        // tanda kutip, =, <, >, { } dan backtick agar setiap class ikut terbaca.
        for (const word of content.split(/[\s"'`=<>{}]+/)) {
            if (word) candidates.add(word);
        }
    }

    // Safety list of dynamic & component classes
    const extraCandidates = [
        'bg-brand-50', 'bg-brand-100', 'bg-brand-200', 'bg-brand-500', 'bg-brand-600', 'bg-brand-700', 'bg-brand-800',
        'text-brand-600', 'text-brand-700', 'text-brand-800', 'text-brand-900',
        'border-brand-100', 'border-brand-200', 'border-brand-300', 'border-brand-500', 'border-brand-600',
        'ring-brand-200', 'ring-brand-300', 'ring-brand-500', 'ring-brand-600',
        'bg-surface', 'border-line', 'text-ink-900', 'text-ink-800', 'text-ink-700', 'text-ink-600', 'text-ink-500', 'text-ink-400', 'text-ink-300',
        'badge', 'badge-success', 'badge-warning', 'badge-info', 'badge-neutral', 'badge-danger', 'badge-dot',
        'status-menunggu', 'status-berlangsung', 'status-selesai', 'status-dibatalkan', 'status-baru', 'status-diproses',
        'status-pill', 'card', 'card-pad', 'card-link', 'btn', 'btn-primary', 'btn-soft', 'btn-outline', 'btn-white', 'btn-sm', 'btn-block',
        'chip', 'chip-check', 'choice', 'slot', 'slot-on', 'bubble', 'bubble-in', 'bubble-out', 'timeline', 'timeline-dot',
        'cal-day', 'cal-day-muted', 'cal-day-today', 'cal-day-selected', 'cal-dot', 'bottom-nav', 'bottom-nav-link', 'nav-pill',
        'side-link', 'nav-badge', 'avatar', 'stat-card', 'stat-icon', 'panel-card',
        'bg-emerald-50', 'text-emerald-700', 'text-emerald-800', 'text-emerald-950', 'border-emerald-200',
        'bg-amber-50', 'text-amber-700', 'text-amber-800', 'text-amber-950', 'border-amber-200',
        'bg-rose-50', 'text-rose-700', 'text-rose-800', 'border-rose-200',
        'bg-slate-100', 'text-slate-600', 'text-slate-800', 'border-slate-200',
        'bg-purple-50', 'text-purple-600', 'border-purple-200',
        'grid-cols-1', 'grid-cols-2', 'grid-cols-3', 'grid-cols-4', 'grid-cols-7',
        'sm:grid-cols-2', 'sm:grid-cols-3', 'lg:grid-cols-2', 'lg:grid-cols-3', 'xl:grid-cols-4',
        'flex', 'inline-flex', 'hidden', 'block', 'inline-block', 'grid', 'inline-grid',
        'w-full', 'h-full', 'min-h-dvh', 'min-h-screen', 'max-w-md', 'max-w-2xl', 'max-w-4xl', 'max-w-5xl', 'max-w-6xl',
        'rounded-xl', 'rounded-2xl', 'rounded-3xl', 'rounded-full',
        'shadow-sm', 'shadow-md', 'shadow-lg',
        'opacity-50', 'opacity-75', 'opacity-100',
        'pointer-events-none', 'cursor-pointer', 'select-none',
        'z-10', 'z-20', 'z-30', 'z-40', 'z-50',
    ];
    for (const c of extraCandidates) {
        candidates.add(c);
    }

    console.log(`Found ${candidates.size} unique candidate tokens.`);

    // 2. Compile Tailwind CSS
    const nodePath = path.resolve(projectDir, 'node_modules/@tailwindcss/node/dist/index.mjs');
    const { compile } = await import(pathToFileURL(nodePath).href);
    const cssPath = path.resolve(projectDir, 'resources/css/app.css');
    const cssContent = fs.readFileSync(cssPath, 'utf8');

    const compiler = await compile(cssContent, {
        base: path.dirname(cssPath),
        onDependency: () => {}
    });

    const compiledCss = compiler.build(Array.from(candidates));
    console.log(`Compiled CSS generated: ${(compiledCss.length / 1024).toFixed(1)} KB`);

    // 3. Bundle JavaScript
    const jsFilesToBundle = [
        'password-toggle.js',
        'chat.js',
        'schedule-picker.js',
        'enhancements.js',
        'dashboard-charts.js',
        'landing.js',
        'auth.js',
        'presence.js'
    ];
    let bundledJs = '/* Ruang BK - SMK Wikrama Bogor */\n(() => {\n';
    for (const file of jsFilesToBundle) {
        const full = path.resolve(jsDir, file);
        if (fs.existsSync(full)) {
            bundledJs += `\n/* --- ${file} --- */\n` + fs.readFileSync(full, 'utf8') + '\n';
        }
    }
    bundledJs += '\n})();\n';

    // 4. Write output files
    const buildAssetsDir = path.resolve(projectDir, 'public/build/assets');
    fs.mkdirSync(buildAssetsDir, { recursive: true });

    const outCssPath = path.resolve(buildAssetsDir, 'app.css');
    const outJsPath = path.resolve(buildAssetsDir, 'app.js');

    fs.writeFileSync(outCssPath, compiledCss);
    fs.writeFileSync(outJsPath, bundledJs);

    // Also write fallback to public/css and public/js
    fs.mkdirSync(path.resolve(projectDir, 'public/css'), { recursive: true });
    fs.mkdirSync(path.resolve(projectDir, 'public/js'), { recursive: true });
    fs.writeFileSync(path.resolve(projectDir, 'public/css/app.css'), compiledCss);
    fs.writeFileSync(path.resolve(projectDir, 'public/js/app.js'), bundledJs);

    // 4b. Library Chart.js (UMD) disalin apa adanya; hanya dimuat oleh dashboard Guru BK.
    const chartSrc = path.resolve(projectDir, 'node_modules/chart.js/dist/chart.umd.min.js');
    if (fs.existsSync(chartSrc)) {
        fs.copyFileSync(chartSrc, path.resolve(buildAssetsDir, 'chart.umd.js'));
        fs.copyFileSync(chartSrc, path.resolve(projectDir, 'public/js/chart.umd.js'));
    } else {
        console.warn('chart.js belum terpasang: jalankan `npm install` agar grafik dashboard tampil.');
    }

    // 5. Write manifest.json
    const manifest = {
        "resources/css/app.css": {
            "file": "assets/app.css",
            "isEntry": true,
            "src": "resources/css/app.css"
        },
        "resources/js/app.js": {
            "file": "assets/app.js",
            "isEntry": true,
            "src": "resources/js/app.js"
        }
    };
    fs.writeFileSync(path.resolve(projectDir, 'public/build/manifest.json'), JSON.stringify(manifest, null, 2));

    console.log('Build completed successfully!');
    console.log('Generated: public/build/manifest.json');
    console.log('Generated: public/build/assets/app.css');
    console.log('Generated: public/build/assets/app.js');
}

build().catch(err => {
    console.error('Build failed:', err);
    process.exit(1);
});
