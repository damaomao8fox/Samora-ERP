#!/bin/sh
# Generate unique local values; never overwrite existing data or print secrets.
set -eu
umask 077
out=${1:-.env.docker}
if [ -e "$out" ] || [ -L "$out" ]; then
    echo "Configuration already exists; refusing to replace it: $out" >&2
    exit 1
fi
command -v openssl >/dev/null || { echo "openssl is required" >&2; exit 1; }
key=$(openssl rand -base64 32)
app_pass=$(openssl rand -hex 32)
root_pass=$(openssl rand -hex 32)
tmp=$(mktemp "${out}.XXXXXX")
trap 'rm -f "$tmp"' EXIT
trap 'exit 1' HUP INT TERM
printf 'APP_KEY=base64:%s\nDB_PASSWORD=%s\nMYSQL_ROOT_PASSWORD=%s\n' "$key" "$app_pass" "$root_pass" > "$tmp"
ln "$tmp" "$out"
echo "Created $out with private permissions. Keep it together with your backups."
