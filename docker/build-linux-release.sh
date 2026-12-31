#!/usr/bin/env bash
# Release builder for an isolated Linux x86_64 Docker engine, not an existing ERP instance.
set -euo pipefail
tag="${1:?usage: build-linux-release.sh vMAJOR.MINOR.PATCH NEW_OUTPUT_DIR}"
out="${2:?supply a new output directory}"
stable='^v(0|[1-9][0-9]*)\.(0|[1-9][0-9]*)\.(0|[1-9][0-9]*)$'
[[ "$tag" =~ $stable ]] || { echo 'Expected stable vMAJOR.MINOR.PATCH tag' >&2; exit 2; }
test "$(uname -sm)" = 'Linux x86_64'
root="$(git rev-parse --show-toplevel)"
cd "$root"
revision="$(git rev-parse 'HEAD^{commit}')"
test "$(git rev-parse "refs/tags/$tag^{commit}")" = "$revision"
test -z "$(git status --porcelain --untracked-files=normal)"
version="${tag#v}"
test "$(git show "$revision:VERSION")" = "$version"
test ! -e "$out"
mkdir -p "$out"
out="$(cd "$out" && pwd)"
tmp="$(mktemp -d)"; trap 'rm -rf -- "$tmp"' EXIT
bundle="Samora-ERP-$version-Linux-amd64-Docker"
dir="$tmp/$bundle"
src="$tmp/source"
mkdir -p "$dir/docker" "$src"

app="samora-erp:$version"
db="samora-erp-db:$version"
upstream='mysql:8.0'
for image in "$app" "$db" "$upstream"; do
  if docker image inspect "$image" >/dev/null 2>&1; then
    echo 'Use a fresh release builder with no pre-existing release or database tags.' >&2
    exit 1
  fi
done

git archive "$revision" | tar -xf - -C "$src"
docker build --platform linux/amd64 \
  --label "org.opencontainers.image.source=https://github.com/damaomao8fox/Samora-ERP" \
  --label "org.opencontainers.image.revision=$revision" \
  --label "org.opencontainers.image.version=$version" --tag "$app" "$src"
docker pull --platform linux/amd64 "$upstream"
docker tag "$upstream" "$db"
arch() { docker image inspect -f '{{.Os}}/{{.Architecture}}' "$1"; }
image_id() { docker image inspect -f '{{.Id}}' "$1"; }
test "$(arch "$app")" = linux/amd64
test "$(arch "$db")" = linux/amd64
app_id="$(image_id "$app")"
db_id="$(image_id "$db")"
db_source="$(docker image inspect -f '{{index .RepoDigests 0}}' "$upstream")"
test -n "$db_source"
docker image save -o "$dir/images.tar" "$app" "$db"

# Transform the raw (uninterpolated) source Compose, not a credential-filled
# 'docker compose config'. Use fixed, release-specific tags for BOTH images.
# JSON is also YAML, and can be fed directly to Docker Compose.
# Refuse to package a newly introduced service, source mount or host DB port.
SOURCE_COMPOSE="$src/docker-compose.yml" BUNDLE_COMPOSE="$dir/compose.yaml" \
APP_IMAGE="$app" DB_IMAGE="$db" MYSQL_UPSTREAM="$upstream" /usr/bin/python3 - <<'PY'
import json, os
from pathlib import Path
import yaml

def require(value, reason):
    if not value:
        raise SystemExit(reason)

spec = yaml.safe_load(Path(os.environ['SOURCE_COMPOSE']).read_text(encoding='utf-8'))
services = spec['services']
require(set(services) == {'app', 'db'}, 'Review the release image list before adding services')
require('build' in services['app'], 'Source app needs a build section')
services['app'].pop('build')
require(services['db']['image'] == os.environ['MYSQL_UPSTREAM'], 'Review the database image change')
require(not services['db'].get('ports'), 'Do not publish a database host port')
for name, variable in [('app', 'APP_IMAGE'), ('db', 'DB_IMAGE')]:
    s = services[name]
    s['image'] = os.environ[variable]
    s['platform'] = 'linux/amd64'
    s['pull_policy'] = 'never'
    require(not s.get('build') and not s.get('env_file') and not s.get('container_name'),
            'Offline Compose must not depend on external build files or fixed container names')
    for volume in s.get('volumes', []):
        if isinstance(volume, str):
            source = volume.split(':', 1)[0]
        else:
            require(volume.get('type') == 'volume', 'Only named Docker volumes may be packaged')
            source = volume.get('source')
        require(source in spec.get('volumes', {}), 'Offline Compose must not reference host files')
Path(os.environ['BUNDLE_COMPOSE']).write_text(json.dumps(spec, ensure_ascii=False, indent=2)+'\n', encoding='utf-8')
PY

install -m 0755 "$src/docker/init-env.sh" "$dir/docker/init-env.sh"
cp "$src/docker/START-HERE.md" "$src/LICENSE" "$src/UPSTREAM.md" "$dir/"
printf 'tag=%s\nrevision=%s\nplatform=linux/amd64\napp_image=%s\napp_id=%s\ndb_image=%s\ndb_id=%s\ndb_upstream=%s\n' \
  "$tag" "$revision" "$app" "$app_id" "$db" "$db_id" "$db_source" > "$dir/BUILD-INFO.txt"
(cd "$dir" && sha256sum images.tar compose.yaml docker/init-env.sh START-HERE.md LICENSE UPSTREAM.md BUILD-INFO.txt > CONTENTS.sha256)

# Qualify the exact archive, including the saved OCI/Docker image bytes, Compose
# file and first-run script. Credentials and test data are generated AFTER this
# archive is closed and are never included in release assets.
tar -C "$tmp" -cf - "$bundle" | gzip -1n > "$out/$bundle.tar.gz"
test "$(stat -c%s "$out/$bundle.tar.gz")" -lt 2147483648
(cd "$out" && sha256sum "$bundle.tar.gz" > "$bundle.tar.gz.sha256" && sha256sum -c "$bundle.tar.gz.sha256")
rm -- "$dir/images.tar"
docker image rm "$app" "$db" "$upstream"
mkdir "$tmp/unpacked"
tar -xzf "$out/$bundle.tar.gz" -C "$tmp/unpacked"
offline="$tmp/unpacked/$bundle"
(cd "$offline" && sha256sum -c CONTENTS.sha256)
docker image load -i "$offline/images.tar"
test "$(image_id "$app")" = "$app_id"
test "$(image_id "$db")" = "$db_id"
test "$(arch "$app")" = linux/amd64
test "$(arch "$db")" = linux/amd64
test "$(docker image inspect -f '{{ index .Config.Labels "org.opencontainers.image.revision" }}' "$app")" = "$revision"
python3 tests/docker_release_smoke.py --compose-file "$offline/compose.yaml"
# Emit only public build facts, and only after the reloaded bundle passes smoke tests.
# The sidecar permits cross-platform release gating without downloading images.tar.
python3 - "$out" "$bundle" "$version" "$revision" "$app_id" "$db_id" "$db_source" <<'PY'
import json, sys
from pathlib import Path
out, bundle, version, revision, app_id, db_id, db_source = sys.argv[1:]
out = Path(out)
asset = out / (bundle + '.tar.gz')
sha, name = (out / (asset.name + '.sha256')).read_text(encoding='ascii').split()
if name != asset.name:
    raise SystemExit('Unexpected archive in checksum file')
public = {
    'schema_version': 1, 'version': version, 'tag': 'v' + version,
    'source_commit': revision, 'platform': 'linux', 'architecture': 'amd64',
    'app_image_id': app_id, 'db_image_id': db_id, 'db_upstream_digest': db_source,
    'bundle': asset.name, 'sha256': sha, 'bytes': asset.stat().st_size,
    'qualified': True,
}
(out / (bundle + '-manifest.json')).write_text(json.dumps(public, indent=2)+'\n', encoding='utf-8')
PY
echo "Verified offline Linux/amd64 bundle: $bundle.tar.gz"
