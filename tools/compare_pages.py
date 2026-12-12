"""Run seven local scenarios against two prepared checkouts, never a live server."""
import argparse
import hashlib
import json
from pathlib import Path
import statistics
import subprocess

ROOT = Path(__file__).resolve().parents[1]
PROBE = ROOT / "tools" / "scenario.php"
CASES = [("feed", n) for n in (0, 20, 500, 2000)]
CASES += [(name, 500) for name in ("editor", "dashboard", "profile")]
RUNS = 11


def run(root, case, posts, version):
    output = subprocess.check_output(
        ["php", str(PROBE), case, str(posts), version], cwd=root, timeout=60
    )
    return json.loads(output)


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("baseline", type=Path)
    parser.add_argument("output", type=Path)
    args = parser.parse_args()
    roots = {"before": args.baseline.resolve(), "after": ROOT}
    if roots["before"] == ROOT or args.output.exists():
        parser.error("Use distinct checkouts and a new output file.")
    checksums = {}
    for version, root in roots.items():
        for file in ["artisan", "vendor/autoload.php", "public/build/manifest.json"]:
            if not (root / file).is_file():
                parser.error(f"Missing {file} in the {version} checkout.")
        checksums[version] = {
            f: hashlib.sha256((root / f).read_bytes()).hexdigest()
            for f in ("composer.lock", "package-lock.json", "app/Http/Controllers/ChirpController.php")
        }
    results = []
    for case, posts in CASES:
        samples = {v: [] for v in roots}
        for v in roots:
            run(roots[v], case, posts, v)  # warm up each checkout
        for i in range(RUNS):
            for v in (list(roots) if i % 2 == 0 else list(reversed(roots))):
                samples[v].append(run(roots[v], case, posts, v))
        medians = {
            v: {key: statistics.median(row[key] for row in rows) for key in rows[0]}
            for v, rows in samples.items()
        }
        results.append(dict(page=case, posts=posts, median=medians, samples=samples))
        print(case, posts, medians, flush=True)
    report = dict(
        php=subprocess.check_output(["php", "-r", "echo PHP_VERSION;"], text=True),
        runs_per_version=RUNS, authors=25, sha256=checksums, scenarios=results,
    )
    args.output.parent.mkdir(exist_ok=True, parents=True)
    with args.output.open("x", encoding="utf-8") as f:
        json.dump(report, f, indent=2)
        f.write("\n")


if __name__ == "__main__":
    main()
