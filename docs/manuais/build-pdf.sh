#!/usr/bin/env bash
set -euo pipefail

ROOT="$(cd "$(dirname "$0")" && pwd)"
OUT="$ROOT/pdf"
mkdir -p "$OUT"

python3 - "$ROOT" "$OUT" <<'PY'
import pathlib
import sys

import markdown

root = pathlib.Path(sys.argv[1])
out = pathlib.Path(sys.argv[2])

css = """
@page { size: A4; margin: 14mm 14mm 16mm; }
html { font-size: 11pt; }
body {
  font-family: "Liberation Sans", "Nimbus Sans", sans-serif;
  color: #0f172a;
  line-height: 1.45;
  margin: 0;
}
h1 { font-size: 22pt; margin: 0 0 0.6em; break-after: avoid; }
h2 { font-size: 16pt; margin: 1.4em 0 0.4em; break-after: avoid; }
h3 { font-size: 13pt; margin: 1em 0 0.3em; break-after: avoid; }
p, li { orphans: 3; widows: 3; }
img {
  display: block;
  max-width: 100%;
  height: auto;
  margin: 0.6em 0 1em;
  border: 1px solid #e2e8f0;
  border-radius: 6px;
  break-inside: avoid;
  page-break-inside: avoid;
}
table { border-collapse: collapse; width: 100%; margin: 0.6em 0 1em; break-inside: avoid; }
th, td { border: 1px solid #cbd5e1; padding: 0.35em 0.5em; text-align: left; vertical-align: top; }
th { background: #f8fafc; }
code { font-family: "Liberation Mono", ui-monospace, monospace; font-size: 0.92em; }
a { color: #1d4ed8; text-decoration: none; }
"""

converter = markdown.Markdown(extensions=["extra", "sane_lists", "tables"])
names = ["essencial", "profissional", "escritorio"]

for name in names:
    source = (root / f"{name}.md").read_text(encoding="utf-8")
    body = converter.convert(source).replace('src="imagens/', 'src="../imagens/')
    converter.reset()
    html = f"""<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="utf-8">
  <title>{name}</title>
  <style>{css}</style>
</head>
<body>
{body}
</body>
</html>
"""
    (out / f"{name}.html").write_text(html, encoding="utf-8")
    print(f"html {name}")
PY

CHROME="$(command -v google-chrome || command -v google-chrome-stable)"

for name in essencial profissional escritorio; do
  "$CHROME" \
    --headless \
    --disable-gpu \
    --no-pdf-header-footer \
    --virtual-time-budget=15000 \
    --print-to-pdf="$OUT/$name.pdf" \
    "file://$OUT/$name.html"
  echo "pdf $name"
done
