"""Offline tests for the shared Windows/Linux release gate."""
import copy
import hashlib
import json
from pathlib import Path
import runpy
import unittest

validate = runpy.run_path(str(Path(__file__).resolve().parents[1] / "scripts/verify-platform-release.py"))["validate"]


class ReleaseGateTests(unittest.TestCase):
    def setUp(self):
        self.version = "1.0.0"
        self.commit = "1" * 40
        self.windows = {"version": self.version, "source_commit": self.commit, "architecture": "x86_64",
                        "asset": "Samora-ERP-1.0.0-Windows-x86_64-Setup.exe", "bytes": 100,
                        "sha256": "a"*64, "source_manifest_sha256": "c"*64, "verification": "passed"}
        self.linux = {"schema_version": 1, "version": self.version, "source_commit": self.commit,
                      "tag": "v1.0.0", "platform": "linux", "architecture": "amd64",
                      "bundle": "Samora-ERP-1.0.0-Linux-amd64-Docker.tar.gz", "bytes": 200,
                      "sha256": "b"*64, "qualified": True}
        self.raw_win = json.dumps(self.windows).encode()
        self.raw_linux = json.dumps(self.linux).encode()
        def asset(name, size, digest):
            return {"name": name, "state": "uploaded", "size": size, "digest": "sha256:"+digest}
        self.draft = {"isDraft": True, "tagName": "v1.0.0", "assets": [
            asset(self.windows["asset"], 100, "a"*64), asset(self.linux["bundle"], 200, "b"*64),
            asset("windows-build.json", len(self.raw_win), hashlib.sha256(self.raw_win).hexdigest()),
            asset("Samora-ERP-1.0.0-Linux-amd64-Docker-manifest.json", len(self.raw_linux), hashlib.sha256(self.raw_linux).hexdigest()),
            asset("source-manifest.json", 123, "c"*64)]}

    def run_gate(self, draft, windows, linux):
        return validate(self.version, self.commit, draft, windows, linux, self.raw_win, self.raw_linux)

    def test_matching_verified_release(self):
        self.assertEqual(self.run_gate(self.draft, self.windows, self.linux)["verification"], "passed")

    def test_mismatches_fail_closed(self):
        for mode in ("commit", "version", "qualification", "digest", "missing", "published", "source-manifest", "architecture"):
            with self.subTest(mode=mode):
                d, w, l = copy.deepcopy((self.draft, self.windows, self.linux))
                if mode == "commit": l["source_commit"] = "2"*40
                if mode == "version": w["version"] = "0.2.0"
                if mode == "qualification": l["qualified"] = False
                if mode == "digest": d["assets"][1]["digest"] = "sha256:"+"e"*64
                if mode == "missing": d["assets"].pop(1)
                if mode == "published": d["isDraft"] = False
                if mode == "source-manifest": d["assets"][-1]["digest"] = "sha256:"+"d"*64
                if mode == "architecture": l["architecture"] = "arm64"
                with self.assertRaises(ValueError): self.run_gate(d, w, l)


if __name__ == "__main__":
    unittest.main()
