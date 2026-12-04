// Builds public/docs/index.html (the /docs page) from docs/api/API.md.
// Run: npm run docs:build
import { readFileSync, writeFileSync, mkdirSync } from 'node:fs';
import { marked } from 'marked';

const md = readFileSync('docs/api/API.md', 'utf8');

// Same heading ids as GitHub, so the table of contents links work in both places.
const slug = (text) => text.toLowerCase().trim()
  .replace(/<[^>]+>/g, '')
  .replace(/[^\p{L}\p{N}\s_-]/gu, '')
  .replace(/\s/g, '-');

marked.use({
  renderer: {
    heading({ tokens, depth }) {
      const text = this.parser.parseInline(tokens);
      return `<h${depth} id="${slug(text)}">${text}</h${depth}>\n`;
    },
  },
});

const body = marked.parse(md);

const html = `<!doctype html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>توثيق الـ API — تطبيق استعارة الكتب</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Arabic:wght@400;600;700&family=JetBrains+Mono:wght@400&display=swap" rel="stylesheet">
<style>
  :root { --ink:#1C1C1E; --muted:#6E6E73; --line:#F0D9E5; --paper:#FFF5FA; --pink:#C2185B; --pink-50:#FFE3F1; --code:#2B1B24; }
  * { box-sizing: border-box; }
  body { margin:0; background:var(--paper); color:var(--ink); font:16px/1.85 "Noto Sans Arabic", system-ui, sans-serif; }
  main { max-width: 900px; margin: 0 auto; padding: 32px 20px 80px; background:#fff; min-height:100vh; box-shadow:0 0 40px rgba(194,24,91,.06); }
  h1 { color:var(--pink); font-size:2rem; margin:.2em 0 .6em; }
  h2 { color:var(--pink); border-bottom:2px solid var(--pink-50); padding-bottom:.25em; margin-top:2.2em; }
  h3 { margin-top:1.8em; }
  a { color:var(--pink); }
  code { font-family:"JetBrains Mono", "Noto Sans Arabic", Consolas, monospace; font-size:.88em; background:var(--pink-50); padding:.1em .35em; border-radius:5px; direction:ltr; unicode-bidi:isolate; }
  pre { unicode-bidi:plaintext; font-family:"JetBrains Mono", "Noto Sans Arabic", monospace; background:var(--code); color:#FCE8F2; padding:14px 16px; border-radius:12px; overflow-x:auto; direction:ltr; text-align:left; }
  pre code { background:none; padding:0; color:inherit; font-size:.85em; font-family:inherit; unicode-bidi:normal; }
  table { border-collapse:collapse; width:100%; margin:1em 0; font-size:.95em; display:block; overflow-x:auto; }
  th, td { border:1px solid var(--line); padding:8px 10px; text-align:start; vertical-align:top; }
  th { background:var(--pink-50); }
  blockquote { margin:1em 0; padding:10px 16px; background:var(--pink-50); border-inline-start:4px solid var(--pink); border-radius:8px; }
  blockquote p { margin:.3em 0; }
  hr { border:0; border-top:1px solid var(--line); margin:2em 0; }
</style>
</head>
<body><main>
${body}
</main></body>
</html>
`;

mkdirSync('public/docs', { recursive: true });
writeFileSync('public/docs/index.html', html);
console.log('Built public/docs/index.html');
