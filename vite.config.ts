import { resolve } from 'node:path';

import { defineConfig } from 'vite';

export default defineConfig({
    plugins: [
        {
            name: 'blog-livewire-without-build-paths',
            renderChunk: (code: string) => code.replace(/^\/\/ (?:\.\.\/)*node_modules\/.*\n/gm, ''),
        },
    ],
    build: {
        lib: {
            entry: resolve(import.meta.dirname, 'resources/js/blog-livewire.ts'),
            formats: ['es'],
            fileName: () => 'blog-livewire.js',
        },
        outDir: 'dist',
        emptyOutDir: true,
        minify: false,
        rollupOptions: { external: ['alpinejs'] },
    },
});
