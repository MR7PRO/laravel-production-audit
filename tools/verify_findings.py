"""Replay the original and final feature tests and link the results to audit findings."""
import argparse
import hashlib
import os
from pathlib import Path
import subprocess
import tempfile
import xml.etree.ElementTree as ET

ROOT = Path(__file__).resolve().parents[1]
TEST = Path("tests/Feature/ChirpTest.php")
FINDINGS = {
    "test_reader_cannot_open_another_authors_editor": "S1",
    "test_reader_cannot_change_another_authors_message": "S1",
    "test_reader_cannot_remove_another_authors_message": "S1",
    "test_owner_policy_allows_update_and_delete_only_for_author": "S2",
    "test_unverified_accounts_are_redirected_to_verification": "S3",
    "test_equal_timestamps_have_stable_pages_with_no_overlap": "D2",
    "test_feed_eager_loads_only_id_and_name_in_two_queries": "P2",
}


def replay(root, expected_failures):
    if (root / "bootstrap/cache/config.php").exists():
        raise RuntimeError("Use a checkout without cached configuration.")
    env = dict(os.environ, APP_ENV="testing", DB_CONNECTION="sqlite", DB_DATABASE=":memory:",
               DATABASE_URL="", MAIL_MAILER="array", CACHE_DRIVER="array", SESSION_DRIVER="array")
    with tempfile.TemporaryDirectory() as temp:
        xml_file = Path(temp) / "tests.xml"
        proc = subprocess.run(
            ["php", "vendor/bin/phpunit", "--log-junit", str(xml_file), str(TEST)],
            cwd=root, stdout=subprocess.PIPE, env=env, text=True, timeout=60,
        )
        if not xml_file.exists():
            raise RuntimeError("Missing JUnit results. Check the local PHPUnit setup.")
        cases = ET.parse(xml_file).findall(".//testcase")
        if len(cases) != 12 or any(c.find("error") is not None or c.find("skipped") is not None for c in cases):
            raise RuntimeError("Expected 12 executed cases, no errors or skipped tests.")
        result = {c.attrib["name"]: ("FAIL" if c.find("failure") is not None else "PASS") for c in cases}
        failures = {name for name, status in result.items() if status == "FAIL"}
        if failures != expected_failures or proc.returncode != int(bool(expected_failures)):
            raise RuntimeError(f"Unexpected results. Failed tests: {sorted(failures)}")
        return result


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("baseline", type=Path)
    args = parser.parse_args()
    before = args.baseline.resolve()
    if before == ROOT or (before / TEST).read_bytes() != (ROOT / TEST).read_bytes():
        parser.error("Expected a separate baseline checkout with identical feature test source.")
    first = replay(before, set(FINDINGS))
    last = replay(ROOT, set())
    if first.keys() != last.keys() or len(last) != 12:
        raise RuntimeError("The two case lists do not match.")
    print("Paired PHPUnit replay | SQLite in memory | synthetic users")
    print("Same test source SHA-256:", hashlib.sha256((ROOT / TEST).read_bytes()).hexdigest())
    print("ID   Before   After   Test")
    for name in sorted(last, key=lambda n: (FINDINGS.get(n, "ZZ"), n)):
        print(f"{FINDINGS.get(name, '--'):<5}{first[name]:<9}{last[name]:<8}{name}")
    print("Five findings | seven failing cases now pass | five additional cases still pass")


if __name__ == "__main__":
    main()
