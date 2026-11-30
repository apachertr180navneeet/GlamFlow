import glob
import hashlib
import os
import re

VIEWS_ROOT = os.path.join("resources", "views", "admin")
ADMIN_CSS = os.path.join("public", "assets", "admin", "css", "admin-pages.css")

SKIP_FILES = {
    os.path.normpath(os.path.join(VIEWS_ROOT, "email", "forgot-password.blade.php")),
    os.path.normpath(os.path.join(VIEWS_ROOT, "email", "verify-user.blade.php")),
    os.path.normpath(os.path.join(VIEWS_ROOT, "payrolls", "payslip.blade.php")),
    os.path.normpath(os.path.join(VIEWS_ROOT, "reports", "exports", "sales-pdf.blade.php")),
    os.path.normpath(os.path.join(VIEWS_ROOT, "reports", "exports", "store-ledger-pdf.blade.php")),
}

css_map = {}  # normalized_css -> class_name


def normalize_css(s: str) -> str:
    parts = [p.strip() for p in s.strip().split(";") if p.strip()]
    return "; ".join(parts) + ";" if parts else ""


def get_class_for_css(css_text: str) -> str:
    norm = normalize_css(css_text)
    if not norm:
        return ""
    if norm == "display: none;":
        css_map[norm] = "gf-hidden"
        return "gf-hidden"
    if norm not in css_map:
        h = hashlib.sha1(norm.encode("utf-8")).hexdigest()[:6]
        css_map[norm] = f"gf-s-{h}"
    return css_map[norm]


def add_class_to_tag(tag_text: str, extra_class: str) -> str:
    if not extra_class:
        return tag_text
    # Check if tag already has class="..."
    m = re.search(r'(\bclass\s*=\s*")([^"]*)(")', tag_text)
    if m:
        existing = m.group(2).strip()
        new_cls = f"{existing} {extra_class}".strip() if existing else extra_class
        return tag_text[:m.start(2)] + new_cls + tag_text[m.end(2):]
    # Insert class="..." right after tag name
    m_tag = re.match(r'^<\s*[a-zA-Z0-9:-]+', tag_text)
    if m_tag:
        idx = m_tag.end()
        return tag_text[:idx] + f' class="{extra_class}"' + tag_text[idx:]
    return tag_text


def process_tag(tag_text: str) -> str:
    m_style = re.search(r'\s*\bstyle\s*=\s*"([^"]*)"', tag_text)
    if not m_style:
        return tag_text

    raw_style = m_style.group(1)

    # Dynamic Blade cases:
    if "{{" in raw_style:
        # Case 1: display: {{ cond ? 'inline-block' : 'none' }};?
        m_disp = re.match(r"^\s*display:\s*\{\{\s*(.+?)\s*\?\s*'inline-block'\s*:\s*'none'\s*\}\}\s*;?\s*$", raw_style)
        if m_disp:
            cond = m_disp.group(1)
            css_map["display: none;"] = "gf-hidden"
            extra = f"{{{{ ({cond}) ? '' : 'gf-hidden' }}}}"
            cleaned = tag_text[:m_style.start()] + tag_text[m_style.end():]
            return add_class_to_tag(cleaned, extra)

        # Case 2: laundry.blade.php conditional padding-left
        if "pay laundry orders" in raw_style:
            static_part = re.sub(r"\{\{[^}]+\}\}", "", raw_style).strip()
            classes = []
            if static_part:
                classes.append(get_class_for_css(static_part))
            classes.append("{{ !auth()->user()->can('pay laundry orders') ? 'ps-4' : '' }}")
            cleaned = tag_text[:m_style.start()] + tag_text[m_style.end():]
            return add_class_to_tag(cleaned, " ".join(classes))

        # Case 3: staff.blade.php progress-bar width: {{ $staff->attendance_percentage ?? 0 }}%;
        if "attendance_percentage" in raw_style:
            cleaned = tag_text[:m_style.start()] + tag_text[m_style.end():]
            extra = "gf-w-{{ (int)(round(($staff->attendance_percentage ?? 0) / 5) * 5) }}"
            return add_class_to_tag(cleaned, extra)

        print("UNHANDLED DYNAMIC STYLE:", raw_style)
        return tag_text

    # Static CSS
    cls = get_class_for_css(raw_style)
    cleaned = tag_text[:m_style.start()] + tag_text[m_style.end():]
    return add_class_to_tag(cleaned, cls)


def main():
    files = glob.glob(os.path.join(VIEWS_ROOT, "**", "*.blade.php"), recursive=True)
    modified_count = 0
    for fpath in sorted(files):
        norm_path = os.path.normpath(fpath)
        if norm_path in SKIP_FILES:
            continue
        with open(fpath, "r", encoding="utf-8") as f:
            content = f.read()

        if 'style="' not in content:
            continue

        # Match HTML tags containing style="..."
        # Careful: Blade tags inside attributes can contain '>' (e.g. auth()->user()->can(...) or =>)
        # So match <tagname ... style="..." ...> where attribute values are double/single quoted
        tag_pattern = re.compile(r'<[a-zA-Z][a-zA-Z0-9:-]*(?:\s+(?:[^>"\']|"[^"]*"|\'[^\']*\')*)?>', re.DOTALL)

        new_content = tag_pattern.sub(lambda m: process_tag(m.group(0)) if 'style="' in m.group(0) else m.group(0), content)
        if new_content != content:
            with open(fpath, "w", encoding="utf-8", newline="") as f:
                f.write(new_content)
            modified_count += 1

    # Append generated utility classes to admin-pages.css
    with open(ADMIN_CSS, "a", encoding="utf-8", newline="\n") as f:
        f.write("\n/* Extracted Utility Classes */\n")
        f.write(".gf-hidden { display: none; }\n")
        for i in range(0, 105, 5):
            f.write(f".gf-w-{i} {{ width: {i}%; }}\n")
        for norm, cls in sorted(css_map.items(), key=lambda x: x[1]):
            if cls == "gf-hidden":
                continue
            f.write(f".{cls} {{ {norm} }}\n")

    print(f"Modified {modified_count} files, generated {len(css_map)} CSS rules.")


if __name__ == "__main__":
    main()
