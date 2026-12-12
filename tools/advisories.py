"""Summarize local lockfile audit JSON without storing absolute paths or env files."""
import json
import sys
from pathlib import Path

composer, npm, dest = map(Path, sys.argv[1:])
advisories = json.loads(composer.read_text())['advisories']
packages = {p: [r['advisoryId'] for r in records] for p, records in advisories.items()} if advisories else {}
frontend = json.loads(npm.read_text())
data = {
    'composer_total': sum(map(len, packages.values())),
    'composer_by_package': packages,
    'npm_counts': frontend['metadata']['vulnerabilities'],
    'npm_by_package': {k: v['severity'] for k, v in frontend['vulnerabilities'].items()},
}
dest.write_text(json.dumps(data, indent=2) + '\n')
