#!/usr/bin/env bash
set -euo pipefail

root="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
slug=modeltrestle-ai-connector-for-nano-gpt
temp="$(mktemp -d)"
trap 'rm -rf "${temp}"' EXIT
mkdir -p "${temp}/scripts" "${temp}/dist" "${temp}/download"
cp -R "${root}/src" "${root}/assets" "${root}/LICENSE" "${temp}/"
cp "${root}/scripts/build-release.sh" "${temp}/scripts/"
sed 's/^ \* Version: .*/ * Version: 9.9.9/' "${root}/${slug}.php" > "${temp}/${slug}.php"
sed 's/^Stable tag: .*/Stable tag: 9.9.9/' "${root}/readme.txt" > "${temp}/readme.txt"
cd "${temp}"
zip -q "dist/${slug}-9.9.8.zip" LICENSE
shasum -a 256 "dist/${slug}-9.9.8.zip" > "dist/${slug}-9.9.8.zip.sha256"
touch outputs
GITHUB_OUTPUT="${temp}/outputs" bash scripts/build-release.sh v9.9.9
archive="$(sed -n 's/^archive=//p' outputs)"
checksum="$(sed -n 's/^checksum=//p' outputs)"
test "${archive}" = "${slug}-9.9.9.zip"
test "${checksum}" = "${archive}.sha256"
test -f "dist/${slug}-9.9.8.zip"
cp "dist/${archive}" "dist/${checksum}" download/
cd download
unzip -tq "${archive}"
unzip -q "${archive}"
grep -Fxq ' * Version: 9.9.9' "${slug}/${slug}.php"

shasum -a 256 -c "${checksum}"
printf 'x' >> "${archive}"
if shasum -a 256 -c "${checksum}"; then
    echo "The sidecar verified a different archive from the modified copy." >&2
    exit 1
fi
