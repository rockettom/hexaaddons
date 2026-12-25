#!/usr/bin/env python3
"""Compile languages/*.po into .mo (no gettext tools needed). Usage: python3 tools/make-mo.py"""
import ast, glob, os, struct

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))


def parse(path):
    entries, cur, key = [], {}, None
    for line in open(path, encoding='utf-8'):
        line = line.strip()
        if not line or line.startswith('#'):
            if cur:
                entries.append(cur); cur = {}
            continue
        if line.startswith('"'):
            cur[key] += ast.literal_eval(line)
            continue
        k, v = line.split(' ', 1)
        key = k
        cur[k] = ast.literal_eval(v)
    if cur:
        entries.append(cur)
    out = {}
    for e in entries:
        if 'msgctxt' in e:
            e['msgid'] = e['msgctxt'] + '\4' + e['msgid']
        if 'msgid_plural' in e:
            out[e['msgid'] + '\0' + e['msgid_plural']] = '\0'.join(e[k] for k in sorted(x for x in e if x.startswith('msgstr[')))
        elif e.get('msgstr') or e.get('msgid') == '':
            out[e['msgid']] = e['msgstr']
    return out


def write_mo(messages, path):
    keys = sorted(messages)
    ids = b''.join(k.encode() + b'\0' for k in keys)
    strs = b''.join(messages[k].encode() + b'\0' for k in keys)
    n = len(keys)
    o_ids, o_strs = 28, 28 + n * 8
    start_ids = 28 + n * 16
    start_strs = start_ids + len(ids)
    table_ids, table_strs, pi, ps = b'', b'', 0, 0
    for k in keys:
        kb, vb = k.encode(), messages[k].encode()
        table_ids += struct.pack('<II', len(kb), start_ids + pi); pi += len(kb) + 1
        table_strs += struct.pack('<II', len(vb), start_strs + ps); ps += len(vb) + 1
    with open(path, 'wb') as f:
        f.write(struct.pack('<IIIIIII', 0x950412de, 0, n, o_ids, o_strs, 0, 0) + table_ids + table_strs + ids + strs)


for po in glob.glob(os.path.join(ROOT, 'languages', '*.po')):
    write_mo(parse(po), po[:-3] + '.mo')
    print('OK', os.path.relpath(po[:-3] + '.mo', ROOT))
