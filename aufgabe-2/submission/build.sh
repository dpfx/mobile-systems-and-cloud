#!/usr/bin/env bash
# Builds the Task 2 submission PDF from the condensed docs in this folder and the AI log in ../docs
# (same build as Task 1).
#
# Always builds documentation.pdf: the copy committed to the repo, title page without personal data.
# If title.local.yaml exists (gitignored: name, matriculation number, surname), it also builds
# aufgabe_2_<surname>.pdf: the copy handed in on Ilias, with that title page and otherwise identical.
#
# A part whose file doesn't exist yet is left out with a warning, so a test build works while the
# later parts are still being written.
#
# Usage:  submission/build.sh [output folder]     Default output folder: this folder.
# Needs:  pandoc, weasyprint, pdfinfo (poppler-utils).

set -euo pipefail
# The output folder is resolved before the cd below, so a relative path means relative to the caller.
OUT=$(realpath "${1:-$(dirname "$0")}")
mkdir -p "$OUT"
cd "$(dirname "$0")"
TMP=$(mktemp -d)
trap 'rm -rf "$TMP"' EXIT

# Parts in the order of the PDF (the hand-in list on page 9 of the task): section id and source file.
# The AI log is used unchanged from docs/, as in Task 1: it is short enough for its one page.
PARTS=(
    "environment environment.md"
    "findings findings.md"
    "architecture architecture.md"
    "implementation implementation.md"
    "evaluation evaluation.md"
    "operations operations.md"
    "ai-log ../docs/ai-log.md"
)

# One Markdown file in which every part is a div with its own id, so the stylesheet can start each
# part on a new page and style single parts.
for part in "${PARTS[@]}"; do
    read -r id file <<< "$part"
    if [ ! -f "$file" ]; then
        echo "Warning: $file not found, part '$id' left out" >&2
        continue
    fi
    printf '::: {#%s .part}\n' "$id"
    cat "$file"
    printf '\n:::\n\n'
done > "$TMP/all.md"

# build <output PDF> <metadata file>...: later metadata files override earlier ones.
build() {
    local out=$1 meta=()
    shift
    for file in "$@"; do meta+=(--metadata-file "$file"); done
    # --columns is set so high that pandoc never fixes table column widths from the dashes in the
    # Markdown; WeasyPrint then sizes each column by its content.
    pandoc "$TMP/all.md" --standalone --template template.html "${meta[@]}" --columns 10000 \
        --metadata date="$(date +%Y-%m-%d)" -o "$TMP/all.html"
    # Relative paths (stylesheet, screenshots) are resolved from this folder.
    weasyprint --base-url "$PWD/" "$TMP/all.html" "$out"
    echo "Built $out: $(pdfinfo "$out" | awk '/^Pages:/ {print $2}') pages"
}

build "$OUT/documentation.pdf" metadata.yaml

if [ -f title.local.yaml ]; then
    surname=$(sed -n 's/^surname: *//p' title.local.yaml)
    [ -n "$surname" ] || { echo "title.local.yaml has no 'surname:' line" >&2; exit 1; }
    build "$OUT/aufgabe_2_${surname}.pdf" metadata.yaml title.local.yaml
else
    echo "No title.local.yaml: the hand-in copy was not built."
fi
