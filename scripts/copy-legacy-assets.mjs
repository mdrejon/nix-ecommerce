import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const __filename = fileURLToPath(import.meta.url);
const __dirname = path.dirname(__filename);
const root = path.resolve(__dirname, '..');

const SKIP_EXTENSIONS = new Set(['.js', '.mjs', '.cjs', '.map', '.php', '.html']);

function ensureDir(dirPath) {
    fs.mkdirSync(dirPath, { recursive: true });
}

function copyFilteredDir(srcRel, destRel, stats) {
    const srcAbs = path.join(root, srcRel);
    const destAbs = path.join(root, destRel);

    if (!fs.existsSync(srcAbs)) {
        return;
    }

    const entries = fs.readdirSync(srcAbs, { withFileTypes: true });
    for (const entry of entries) {
        const entrySrc = path.join(srcAbs, entry.name);
        const entryDest = path.join(destAbs, entry.name);

        if (entry.isDirectory()) {
            // Skip js/ directories containing behaviour scripts
            if (entry.name.toLowerCase() === 'js' && !srcRel.toLowerCase().includes('plugins')) {
                stats.skippedDirs++;
                continue;
            }
            copyFilteredDir(
                path.relative(root, entrySrc),
                path.relative(root, entryDest),
                stats
            );
            continue;
        }

        if (!entry.isFile()) {
            continue;
        }

        const ext = path.extname(entry.name).toLowerCase();
        if (SKIP_EXTENSIONS.has(ext)) {
            stats.skippedFiles++;
            continue;
        }

        ensureDir(path.dirname(entryDest));
        fs.copyFileSync(entrySrc, entryDest);
        stats.copiedFiles++;
        if (ext === '.css') {
            stats.cssFiles.push(entryDest);
        }
    }
}

function copyModuleAssets(stats) {
    const backendModulesDir = path.join(root, 'backend', 'Modules');
    if (!fs.existsSync(backendModulesDir)) {
        return;
    }

    for (const modEntry of fs.readdirSync(backendModulesDir, { withFileTypes: true })) {
        if (!modEntry.isDirectory()) {
            continue;
        }
        const assetsRel = path.join('backend', 'Modules', modEntry.name, 'Resources', 'assets');
        const destRel = path.join('public', 'themes', 'panel', 'modules', modEntry.name.toLowerCase());
        copyFilteredDir(assetsRel, destRel, stats);
    }
}

function inspectAndFixCssUrls(cssFiles) {
    const broken = [];
    let fixedCount = 0;

    for (const cssPath of cssFiles) {
        let content = fs.readFileSync(cssPath, 'utf8');
        let modified = false;
        const cssDir = path.dirname(cssPath);

        content = content.replace(/url\((['"]?)([^)'"]+)\1\)/g, (full, quote, rawUrl) => {
            const trimmed = rawUrl.trim();
            if (
                trimmed === '' ||
                trimmed.startsWith('data:') ||
                trimmed.startsWith('http://') ||
                trimmed.startsWith('https://') ||
                trimmed.startsWith('//') ||
                trimmed.startsWith('#')
            ) {
                return full;
            }

            const cleanPart = trimmed.split(/[?#]/)[0];
            const suffix = trimmed.slice(cleanPart.length);
            if (!cleanPart) {
                return full;
            }

            // Rewrite (../)+frontend/assets/... and ./../frontend/assets/... to (../)+assets/...
            if (cleanPart.includes('frontend/assets/')) {
                const candidateSub = cleanPart.replace(/^(\.\/)?((?:\.\.\/)+)frontend\/assets\//, '$2assets/');
                const candidateAbs = path.resolve(cssDir, candidateSub);
                if (fs.existsSync(candidateAbs)) {
                    modified = true;
                    fixedCount++;
                    return `url(${quote}${candidateSub}${suffix}${quote})`;
                }
            }

            // Root-relative references copied from Mix builds (e.g. /fonts/..., /datta-able/...)
            if (cleanPart.startsWith('/')) {
                const isPanel = cssPath.includes(`${path.sep}panel${path.sep}`);
                const themeRoot = path.join(root, 'public', 'themes', isPanel ? 'panel' : 'storefront');
                const candidate = path.join(themeRoot, cleanPart.replace(/^\/+/, ''));
                if (fs.existsSync(candidate)) {
                    const rel = path.relative(cssDir, candidate).replace(/\\/g, '/');
                    modified = true;
                    fixedCount++;
                    return `url(${quote}${rel}${suffix}${quote})`;
                }
                broken.push({ css: path.relative(root, cssPath), ref: trimmed });
                return full;
            }

            const resolved = path.resolve(cssDir, cleanPart);
            if (!fs.existsSync(resolved)) {
                broken.push({ css: path.relative(root, cssPath), ref: trimmed });
            }

            return full;
        });

        if (modified) {
            fs.writeFileSync(cssPath, content, 'utf8');
        }
    }

    return { broken, fixedCount };
}

function main() {
    const stats = {
        copiedFiles: 0,
        skippedFiles: 0,
        skippedDirs: 0,
        cssFiles: [],
    };

    const mappings = [
        // Storefront assets (§3.1)
        ['frontend/public/css', 'public/themes/storefront/css'],
        ['frontend/public/dist', 'public/themes/storefront/dist'],
        ['frontend/public/frontend/assets', 'public/themes/storefront/assets'],
        ['frontend/public/datta-able/fonts', 'public/themes/storefront/datta-able/fonts'],
        ['frontend/Modules/CMS/Resources/assets/css', 'public/themes/storefront/modules/cms/assets/css'],
        ['frontend/Modules/CMS/Resources/views/partials/themes/footer/svg', 'public/themes/storefront/modules/cms/footer/svg'],
        ['frontend/Modules/Ticket/Resources/assets/css', 'public/themes/storefront/modules/ticket/css'],
        ['frontend/Modules/CashOnDelivery/Resources/assets', 'public/themes/storefront/modules/cashondelivery'],

        // Panel assets (§3.1)
        ['backend/public/bootstrap', 'public/themes/panel/bootstrap'],
        ['backend/public/css', 'public/themes/panel/css'],
        ['backend/public/datta-able', 'public/themes/panel/datta-able'],
        ['backend/public/dist', 'public/themes/panel/dist'],
        ['backend/public/frontend/assets', 'public/themes/panel/assets'],
        ['backend/resources/views/admin/auth/login_templates', 'public/themes/panel/login_templates'],
    ];

    for (const [src, dest] of mappings) {
        copyFilteredDir(src, dest, stats);
    }
    copyModuleAssets(stats);

    const { broken, fixedCount } = inspectAndFixCssUrls(stats.cssFiles);

    const readme = `# Legacy Theme Assets

These directories are copied (never moved) from the static reference snapshots using \`scripts/copy-legacy-assets.mjs\`.
**Do not edit files in \`public/themes/\` by hand; re-run the copy script instead:**

\`\`\`bash
node scripts/copy-legacy-assets.mjs
\`\`\`

## Origins
- \`public/themes/storefront/css\` <- \`frontend/public/css\`
- \`public/themes/storefront/dist\` <- \`frontend/public/dist\` (CSS, fonts, images only)
- \`public/themes/storefront/assets\` <- \`frontend/public/frontend/assets\` (CSS, fonts, images, logos)
- \`public/themes/storefront/datta-able/fonts\` <- \`frontend/public/datta-able/fonts\`
- \`public/themes/storefront/modules/cms\` <- \`frontend/Modules/CMS/Resources\` (\`user-custom.css\` + footer SVGs)
- \`public/themes/storefront/modules/ticket/css\` <- \`frontend/Modules/Ticket/Resources/assets/css\`
- \`public/themes/storefront/modules/cashondelivery\` <- \`frontend/Modules/CashOnDelivery/Resources/assets\`
- \`public/themes/panel/{bootstrap,css,datta-able,dist}\` <- \`backend/public/*\` (CSS, fonts, images only)
- \`public/themes/panel/assets/img\` <- \`backend/public/frontend/assets/img\`
- \`public/themes/panel/modules/<module>\` <- \`backend/Modules/<Module>/Resources/assets\`
- \`public/themes/panel/login_templates\` <- \`backend/resources/views/admin/auth/login_templates\`
`;
    ensureDir(path.join(root, 'public', 'themes'));
    fs.writeFileSync(path.join(root, 'public', 'themes', 'README.md'), readme, 'utf8');

    console.log(JSON.stringify({
        copiedFiles: stats.copiedFiles,
        skippedFiles: stats.skippedFiles,
        skippedDirs: stats.skippedDirs,
        cssChecked: stats.cssFiles.length,
        cssUrlsFixed: fixedCount,
        brokenCssUrlsCount: broken.length,
        brokenCssUrlsSample: broken.slice(0, 20),
    }, null, 2));
}

main();
