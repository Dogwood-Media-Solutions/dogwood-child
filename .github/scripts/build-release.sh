#!/usr/bin/env bash
#
# Builds the installable theme zip and its update.json from the current commit.
# Run by .github/workflows/release.yml. Output goes to dist/.
#
#   dist/dogwood-child.zip   The zip WordPress installs. Unpacks to "dogwood-child/".
#   dist/update.json         What every site reads to learn about this release.
#   dist/notes.md            This version's changelog entry, used as release notes.

set -euo pipefail

SLUG="dogwood-child"

# Files that stay in the repository and are left out of the zip sites install.
LEAVE_OUT=(".github" ".gitignore" ".gitattributes" "README.md" "changelog.txt")

fail() {
	echo "::error::$1"
	exit 1
}

cd "$(git rev-parse --show-toplevel)"

REPO="${GITHUB_REPOSITORY:-}"
[ -n "$REPO" ] || fail "GITHUB_REPOSITORY is not set. This script is meant to run inside GitHub Actions."

# Reads one line of the style.css header, for example: header "Version"
header() {
	{ grep -m1 -E "^$1:" style.css || true; } | sed -E "s/^$1:[[:space:]]*//" | tr -d '\r'
}

VERSION="$(header 'Version')"
REQUIRES="$(header 'Requires at least')"
REQUIRES_PHP="$(header 'Requires PHP')"
TESTED="$(header 'Tested up to')"

[[ "$VERSION" =~ ^[0-9]+\.[0-9]+\.[0-9]+$ ]] \
	|| fail "Version in style.css must look like 5.0.1 (three numbers). Found: '${VERSION}'"

grep -q -E '^Update URI:' style.css \
	|| fail "style.css has no 'Update URI:' line. Sites could not update without it."

grep -q -F "[${VERSION}]" changelog.txt \
	|| fail "changelog.txt has no entry for [${VERSION}]. Add one, then push again."

rm -rf build dist
mkdir -p build dist

# Copy exactly what is committed, into a folder named after the theme.
git archive --format=tar --prefix="${SLUG}/" HEAD | tar -x -C build

for item in "${LEAVE_OUT[@]}"; do
	rm -rf "build/${SLUG:?}/${item}"
done

# Point the theme at the repository it was built from. This is the line each
# site reads to know where its updates come from.
sed -i -E "s|^Update URI:.*$|Update URI: https://github.com/${REPO}|" "build/${SLUG}/style.css"
grep -q -x -F "Update URI: https://github.com/${REPO}" "build/${SLUG}/style.css" \
	|| fail "Could not write the Update URI into the built style.css."

( cd build && zip -r -X -q "../dist/${SLUG}.zip" "${SLUG}" )

SHA256="$(sha256sum "dist/${SLUG}.zip" | cut -d' ' -f1)"

jq -n \
	--arg version "$VERSION" \
	--arg package "https://github.com/${REPO}/releases/download/v${VERSION}/${SLUG}.zip" \
	--arg sha256 "$SHA256" \
	--arg requires "$REQUIRES" \
	--arg requires_php "$REQUIRES_PHP" \
	--arg tested "$TESTED" \
	'{version: $version, package: $package, sha256: $sha256, requires: $requires, requires_php: $requires_php, tested: $tested}' \
	> dist/update.json

# Release notes: this version's block from changelog.txt.
awk -v want="[${VERSION}]" '
	index($0, want) == 1 { on = 1; next }
	on && /^\[[0-9]+\.[0-9]+\.[0-9]+\]/ { exit }
	on { print }
' changelog.txt > dist/notes.md
[ -s dist/notes.md ] || echo "Dogwood child theme ${VERSION}" > dist/notes.md

if [ -n "${GITHUB_OUTPUT:-}" ]; then
	echo "version=${VERSION}" >> "$GITHUB_OUTPUT"
fi

echo "Built ${SLUG} ${VERSION} for ${REPO}"
echo "  dist/${SLUG}.zip  sha256 ${SHA256}"
