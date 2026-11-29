import re, os, sys
ROOT = sys.argv[1] if len(sys.argv) > 1 else "."
PAT = re.compile(r"\b(?:__|_e|esc_html__|esc_html_e|esc_attr__|esc_attr_e)\(\s*'((?:[^'\\]|\\.)*)'\s*,\s*'ecohaat'\s*\)")
def extract(root):
    out = {}
    for d, _, files in os.walk(root):
        for f in sorted(files):
            if f.endswith('.php'):
                p = os.path.join(d, f)
                src = open(p, encoding='utf-8').read()
                for m in PAT.finditer(src):
                    s = m.group(1).replace("\\'", "'")
                    line = src.count('\n', 0, m.start()) + 1
                    out.setdefault(s, []).append(f"{os.path.relpath(p, root)}:{line}")
    return out
if __name__ == '__main__':
    for s in sorted(extract(ROOT)):
        print(repr(s))
