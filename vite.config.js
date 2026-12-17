import tailwindcss from '@tailwindcss/vite';
import laravel from 'laravel-vite-plugin';
import { bunny } from 'laravel-vite-plugin/fonts';
import { defineConfig } from 'vite';

/**
 * Keeps only modern WOFF2 Inter faces (eliminating duplicate ~93 KB WOFF
 * downloads & font-swap CLS) and forces `font-display: swap` on icon fonts.
 */
function optimizeFontDelivery() {
    const stripWoffFaces = (css) =>
        css.replace(/@font-face\s*\{[^}]*format\(["']woff["']\)[^}]*\}\s*/g, '');

    return {
        name: 'itm-optimize-font-delivery',
        enforce: 'post',
        generateBundle(_options, bundle) {
            for (const [fileName, chunk] of Object.entries(bundle)) {
                if (fileName.endsWith('.woff') && fileName.includes('inter-')) {
                    delete bundle[fileName];
                    continue;
                }

                if (chunk.type !== 'asset' || typeof chunk.source !== 'string') {
                    continue;
                }

                if (fileName.endsWith('.css')) {
                    let css = chunk.source;

                    if (fileName.includes('fonts-')) {
                        css = stripWoffFaces(css);
                    }

                    css = css.replace(/font-display:\s*block\b/g, 'font-display:swap');
                    chunk.source = css;
                } else if (fileName === 'fonts-manifest.json') {
                    const manifest = JSON.parse(chunk.source);

                    if (manifest.style?.familyStyles) {
                        for (const [alias, style] of Object.entries(manifest.style.familyStyles)) {
                            manifest.style.familyStyles[alias] = stripWoffFaces(String(style));
                        }
                    }

                    if (manifest.families) {
                        for (const family of Object.values(manifest.families)) {
                            if (!family?.variants) continue;
                            for (const variant of Object.values(family.variants)) {
                                if (Array.isArray(variant?.files)) {
                                    variant.files = variant.files.filter((file) => file.format !== 'woff');
                                }
                            }
                        }
                    }

                    chunk.source = JSON.stringify(manifest, null, 2);
                }
            }
        },
    };
}

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/js/app.js',
                /* @chisel-passkeys */
                'resources/js/passkeys.js',
                /* @end-chisel-passkeys */
            ],
            refresh: true,
            fonts: [
                // ITM design system §02 — Inter is the only family; 400/500/600.
                bunny('Inter', {
                    weights: [400, 500, 600],
                    optimizedFallbacks: false,
                }),
            ],
        }),
        tailwindcss(),
        optimizeFontDelivery(),
    ],
    server: {
        watch: {
            ignored: [
                '**/.agents/**',
                '**/.claude/**',
                '**/.cursor/**',
                '**/.junie/**',
                '**/storage/framework/views/**',
                '**/vendor/**',
            ],
        },
    },
});
