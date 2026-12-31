#!/usr/bin/env python3
"""Fail closed unless a draft has independently verified Windows and Linux builds.

Run from a checkout containing the release tag, before publishing the draft.
The script never publishes a release, alters tags, or downloads full binaries.
"""
import argparse
import hashlib
import json
from pathlib import Path
import re
import subprocess
import tempfile

ROOT = Path(__file__).resolve().parents[1]
REPOSITORY = "damaomao8fox/Samora-ERP"


def require(condition, message):
    if not condition:
        raise ValueError(message)


def validate(version, commit, draft, windows, linux, raw_windows, raw_linux):
    require(re.fullmatch(r"[0-9]+\.[0-9]+\.[0-9]+", version), "Invalid stable version")
    tag = "v" + version
    require(draft.get("isDraft") is True and draft.get("tagName") == tag,
            "Expected the unpublished matching release draft")
    assets = draft.get("assets", [])
    by_name = {row["name"]: row for row in assets}
    require(len(by_name) == len(assets), "Duplicate release assets")
    require(windows.get("architecture") == "x86_64" and windows.get("verification") == "passed",
            "Windows qualification or architecture mismatch")
    require(linux.get("schema_version") == 1 and linux.get("tag") == tag and
            linux.get("platform") == "linux" and linux.get("architecture") == "amd64" and linux.get("qualified") is True,
            "Linux qualification, tag, or architecture mismatch")
    prefix = f"Samora-ERP-{version}-Linux-amd64-Docker"
    expected = [
        (windows, "asset", f"Samora-ERP-{version}-Windows-x86_64-Setup.exe", "windows-build.json", raw_windows),
        (linux, "bundle", prefix + ".tar.gz", prefix + "-manifest.json", raw_linux),
    ]
    for manifest, asset_field, asset_name, manifest_name, raw in expected:
        require(manifest.get("version") == version and manifest.get("source_commit") == commit,
                f"{manifest_name}: version or source commit mismatch")
        require(manifest.get(asset_field) == asset_name, f"{manifest_name}: unexpected asset name")
        require(isinstance(manifest.get("bytes"), int) and manifest["bytes"] > 0 and
                re.fullmatch(r"[0-9a-f]{64}", manifest.get("sha256", "")), f"{manifest_name}: invalid size/digest")
        asset = by_name.get(asset_name, {})
        require(asset.get("state") == "uploaded" and asset.get("size") == manifest["bytes"] and
                asset.get("digest") == "sha256:" + manifest["sha256"], f"{asset_name}: uploaded size or digest mismatch")
        receipt = by_name.get(manifest_name, {})
        require(receipt.get("state") == "uploaded" and receipt.get("size") == len(raw) and
                receipt.get("digest") == "sha256:" + hashlib.sha256(raw).hexdigest(),
                f"{manifest_name}: downloaded manifest does not match release receipt")
    source_manifest = by_name.get("source-manifest.json", {})
    require(source_manifest.get("state") == "uploaded" and re.fullmatch(r"[0-9a-f]{64}", windows.get("source_manifest_sha256", "")) and
            source_manifest.get("digest") == "sha256:" + windows["source_manifest_sha256"], "Windows source manifest digest mismatch")
    return {"version": version, "source_commit": commit, "windows": windows["asset"], "linux": linux["bundle"], "verification": "passed"}


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--version", required=True)
    parser.add_argument("--gh", default="gh", help="Path to an authenticated GitHub CLI")
    parser.add_argument("--repo", default=REPOSITORY)
    args = parser.parse_args()
    version = args.version
    require(re.fullmatch(r"[0-9]+\.[0-9]+\.[0-9]+", version), "Invalid stable version")
    tag = "v" + version
    commit = subprocess.check_output(["git", "-C", str(ROOT), "rev-parse", f"refs/tags/{tag}^{{commit}}"], text=True).strip()
    version_at_tag = subprocess.check_output(["git", "-C", str(ROOT), "show", f"{commit}:VERSION"], text=True).strip()
    require(version_at_tag == version, "Shared VERSION at tag differs from requested release")
    def gh(*cmd):
        return subprocess.check_output([args.gh, *cmd])
    remote = json.loads(gh("api", f"repos/{args.repo}/commits/{tag}"))["sha"]
    require(remote == commit, "Remote tag does not match local source commit")
    draft = json.loads(gh("release", "view", tag, "--repo", args.repo, "--json", "isDraft,tagName,assets"))
    with tempfile.TemporaryDirectory(prefix="samora-release-gate-") as tmp:
        linux_manifest = f"Samora-ERP-{version}-Linux-amd64-Docker-manifest.json"
        subprocess.run([args.gh, "release", "download", tag, "--repo", args.repo, "--dir", tmp,
                        "--pattern", "windows-build.json", "--pattern", linux_manifest], check=True)
        raw_win = (Path(tmp) / "windows-build.json").read_bytes()
        raw_linux = (Path(tmp) / linux_manifest).read_bytes()
        result = validate(version, commit, draft, json.loads(raw_win), json.loads(raw_linux), raw_win, raw_linux)
    print(json.dumps(result, indent=2))


if __name__ == "__main__":
    try:
        main()
    except (ValueError, OSError, subprocess.CalledProcessError, KeyError) as exc:
        raise SystemExit(f"Release gate failed: {exc}")
