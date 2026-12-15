import fs from 'node:fs/promises';
import path from 'node:path';
import postcss from 'postcss';
import tailwindcss from 'tailwindcss';
import autoprefixer from 'autoprefixer';

const rootDir = process.cwd();
const cssInputPath = path.join(rootDir, 'resources', 'css', 'app.css');
const jsInputPath = path.join(rootDir, 'resources', 'js', 'app.js');
const outputDir = path.join(rootDir, 'public', 'assets');
const cssOutputPath = path.join(outputDir, 'app.css');
const jsOutputPath = path.join(outputDir, 'app.js');

await fs.mkdir(outputDir, { recursive: true });

const cssSource = await fs.readFile(cssInputPath, 'utf8');
const result = await postcss([
    tailwindcss(path.join(rootDir, 'tailwind.config.js')),
    autoprefixer(),
]).process(cssSource, {
    from: cssInputPath,
    to: cssOutputPath,
});

await fs.writeFile(cssOutputPath, result.css, 'utf8');
await fs.copyFile(jsInputPath, jsOutputPath);

console.log(`Built ${path.relative(rootDir, cssOutputPath)} (${result.css.length} bytes)`);
console.log(`Copied ${path.relative(rootDir, jsOutputPath)}`);
