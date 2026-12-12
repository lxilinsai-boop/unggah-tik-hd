import { cpSync, existsSync, mkdirSync, rmSync } from 'node:fs';
import { join } from 'node:path';

const root = process.cwd();
const distDir = join(root, 'dist');

// Bersihkan folder dist
if (existsSync(distDir)) {
    rmSync(distDir, { recursive: true, force: true });
}
mkdirSync(distDir, { recursive: true });

// 1. Copy index.html
cpSync(join(root, 'vercel-app', 'index.html'), join(distDir, 'index.html'));

// 2. Copy public/images -> dist/images
const imagesSrc = join(root, 'public', 'images');
if (existsSync(imagesSrc)) {
    cpSync(imagesSrc, join(distDir, 'images'), { recursive: true });
}

// 3. Copy favicon jika ada
const faviconSrc = join(root, 'public', 'favicon.ico');
if (existsSync(faviconSrc)) {
    cpSync(faviconSrc, join(distDir, 'favicon.ico'));
}

// 4. Copy FFmpeg.wasm UMD + Worker ke dist/ffmpeg (same-origin agar tidak kena CORS Worker)
const ffmpegUmdDir = join(root, 'node_modules', '@ffmpeg', 'ffmpeg', 'dist', 'umd');
const ffmpegDestDir = join(distDir, 'ffmpeg');
mkdirSync(ffmpegDestDir, { recursive: true });
cpSync(join(ffmpegUmdDir, 'ffmpeg.js'), join(ffmpegDestDir, 'ffmpeg.js'));
cpSync(join(ffmpegUmdDir, '814.ffmpeg.js'), join(ffmpegDestDir, '814.ffmpeg.js'));

console.log('✅ Vercel static build selesai di folder dist/');
