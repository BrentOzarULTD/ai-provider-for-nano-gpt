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
# Exercise the workflow declarations against the directory containing both versions.
ruby -ryaml -rshellwords - "${root}" "${archive}" "${checksum}" <<'RUBY'
root, archive, checksum = ARGV
expected = ["dist/#{archive}", "dist/#{checksum}"].sort
jobs = YAML.load_file("#{root}/.github/workflows/quality.yml").fetch("jobs")
upload = jobs.fetch("package").fetch("steps").find { |step| step["uses"].to_s.start_with?("actions/upload-artifact@") }
outputs = { "archive" => archive, "checksum" => checksum }
paths = upload.fetch("with").fetch("path").lines.flat_map do |line|
  Dir.glob(line.strip.gsub(/\$\{\{ steps\.build\.outputs\.(\w+) \}\}/) { outputs.fetch($1) })
end
abort "Artifact upload selected #{paths.inspect}" unless paths.sort == expected

jobs = YAML.load_file("#{root}/.github/workflows/release.yml").fetch("jobs")
release = jobs.fetch("build-release").fetch("steps").find { |step| step["run"].to_s.include?("gh release create") }
env = release.fetch("env")
paths = Shellwords.split(release.fetch("run")).grep(/\Adist\//).flat_map do |arg|
  path = arg.gsub(/\$\{(\w+)\}/) { outputs.fetch(env.fetch($1)[/outputs\.(\w+)/, 1]) }
  Dir.glob(path)
end
abort "Release selected #{paths.inspect}" unless paths.sort == expected
RUBY
cp "dist/${archive}" "dist/${checksum}" download/
cd download
unzip -tq "${archive}"
unzip -q "${archive}"
php "${root}/scripts/test-upgrade.php" legacy
php "${root}/scripts/test-upgrade.php" current
grep -Fxq ' * Version: 9.9.9' "${slug}/${slug}.php"

test "$(cut -c 67- "${checksum}")" = "${archive}"
shasum -a 256 -c "${checksum}"
printf 'x' >> "${archive}"
if shasum -a 256 -c "${checksum}"; then
    echo "The sidecar verified a different archive from the modified copy." >&2
    exit 1
fi
