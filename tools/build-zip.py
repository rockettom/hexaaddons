#!/usr/bin/env python3
"""Build the installable ZIP of HexaAddOns from this folder and check its contents.

Usage: python3 tools/build-zip.py [output-folder]

- PRO build (a freemius/ folder exists): hexaaddons-pro-<version>.zip, top folder "hexaaddons-pro".
- Free build (no freemius/ folder):       hexaaddons-<version>.zip, top folder "hexaaddons".
- The PRO build leaves out uninstall.php (Freemius requires the after_uninstall hook instead).
- The Free build leaves out languages/ (WordPress.org delivers translations) and every PRO file
  (freemius/, src/Licensing/, src/Pro/, assets/pro/).
The finished ZIP is opened again and checked: a Free ZIP with any PRO file is deleted and the script fails.
"""
import os, re, sys, zipfile

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
OUT = os.path.abspath(sys.argv[1]) if len(sys.argv) > 1 else os.path.dirname(ROOT)
SKIP_DIRS = {'tests', 'tools', 'node_modules', '.git', '.github', '.wordpress-org', 'dist'}
SKIP_FILES = {'.gitignore', '.gitattributes', 'README.md', '.DS_Store'}
PRO_ONLY = re.compile(r'(^|/)(freemius/|src/Licensing/|src/Pro/|assets/pro/)')

# Code between "// <test-only>" and "// </test-only>" (fake licence of the automated tests) never ships.
TEST_ONLY = re.compile(r'^[ \t]*// <test-only>\n.*?^[ \t]*// </test-only>\n', re.M | re.S)


def content(path):
    with open(path, 'rb') as f:
        data = f.read()
    if path.endswith('.php') and b'<test-only>' in data:
        data = TEST_ONLY.sub('', data.decode('utf-8')).encode('utf-8')
    return data


header = open(os.path.join(ROOT, 'hexaaddons.php'), encoding='utf-8').read()
version = re.search(r'^\s*\*\s*Version:\s*(\S+)', header, re.M).group(1)
const = re.search(r"define\(\s*'HEXAADDONS_VERSION',\s*'([^']+)'", header).group(1)
stable = re.search(r'^Stable tag:\s*(\S+)', open(os.path.join(ROOT, 'readme.txt'), encoding='utf-8').read(), re.M).group(1)
if not (version == const == stable):
    sys.exit(f'Version mismatch: header {version}, HEXAADDONS_VERSION {const}, readme Stable tag {stable}')

pro = os.path.isdir(os.path.join(ROOT, 'freemius'))
top = 'hexaaddons-pro' if pro else 'hexaaddons'
os.makedirs(OUT, exist_ok=True)
target = os.path.join(OUT, f'{top}-{version}.zip')
if os.path.exists(target):
    os.remove(target)
out_inside = os.path.commonpath([OUT, ROOT]) == ROOT

with zipfile.ZipFile(target, 'w', zipfile.ZIP_DEFLATED) as z:
    for d, dirs, files in os.walk(ROOT):
        rel = os.path.relpath(d, ROOT)
        dirs[:] = sorted(x for x in dirs
                         if not (rel == '.' and x in SKIP_DIRS)
                         and not (rel == '.' and x == 'languages' and not pro)
                         and not x.startswith('.git')
                         and not (out_inside and os.path.join(d, x) == OUT)
                         and not (not pro and PRO_ONLY.search(os.path.relpath(os.path.join(d, x), ROOT).replace(os.sep, '/') + '/')))
        for f in sorted(files):
            if rel == '.' and (f in SKIP_FILES or f.startswith('.git')):
                continue
            # Freemius refuses a PRO package with uninstall.php: there the after_uninstall hook does the cleanup.
            if rel == '.' and pro and f == 'uninstall.php':
                continue
            if f.endswith('.zip'):
                continue
            p = os.path.join(d, f)
            name = os.path.join(top, os.path.relpath(p, ROOT))
            info = zipfile.ZipInfo.from_file(p, name)
            info.compress_type = zipfile.ZIP_DEFLATED
            z.writestr(info, content(p))

names = zipfile.ZipFile(target).namelist()
problems = []
if not pro:
    problems += [n for n in names if PRO_ONLY.search(n[len(top) + 1:])]
    problems += [n for n in names if re.search(r'\.(po|mo|pot)$', n)]
else:
    for need in ('freemius/', 'src/Licensing/'):
        if not any(n.startswith(f'{top}/{need}') for n in names):
            problems.append(f'{need} missing')
    if f'{top}/uninstall.php' in names:
        problems.append('uninstall.php in a PRO package (Freemius: use after_uninstall)')
zipped = zipfile.ZipFile(target)
problems += [f'{n} contains test-only code' for n in names if n.endswith('.php') and re.search(rb'TEST_LICENSE|<test-only>', zipped.read(n))]
problems += [n for n in names if re.search(r'(^|/)(tests|tools|node_modules)/', n)]
if not any(n == f'{top}/hexaaddons.php' for n in names):
    problems.append('hexaaddons.php missing')
if problems:
    os.remove(target)
    sys.exit('Package check FAILED, ZIP deleted:\n  ' + '\n  '.join(problems[:20]))
print(f'OK  {target}  ({len(names)} files, {"PRO" if pro else "Free"} {version})')
