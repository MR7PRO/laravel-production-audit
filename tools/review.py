"""Run the four bundled read-only checks. The fifth skill is a manual review."""
import json
from pathlib import Path
import subprocess
import sys

root = Path(__file__).resolve().parents[1]
out = Path(sys.argv[1]).resolve()
for name, script, args in [
    ('laravel-security-review', 'laravel_security_scan', ['.']),
    ('laravel-performance', 'perf_audit', ['.']),
    ('eloquent-n-plus-one', 'find_n_plus_one', [str(out / 'queries.json'), '--threshold', '3']),
    ('laravel-testing', 'find_test_smells', ['.']),
]:
    path = root / '.claude' / 'skills' / name / 'scripts' / (script + '.py')
    run = subprocess.run([sys.executable, str(path), *args, '--json'],
                         cwd=root, stdout=subprocess.PIPE, text=True)
    if run.returncode not in (0, 1):
        run.check_returncode()
    result = json.loads(run.stdout)
    (out / (name + '.json')).write_text(json.dumps(result, indent=2) + '\n')
    print(name, run.returncode)
