"""Collect warmed Blade samples from independent local PHP processes."""
import json
import pathlib
import statistics
import subprocess
import sys

root = pathlib.Path(__file__).resolve().parents[1]
out = pathlib.Path(sys.argv[1])
out.mkdir(exist_ok=True, parents=True)

def sample():
    return json.loads(subprocess.check_output(['php', 'tools/measure.php'], cwd=root))

sample()  # warm Blade files, excluded
samples = [sample() for _ in range(11)]
metrics = ['ms', 'peak_delta_bytes', 'html_bytes', 'rows', 'query_count']
data = {
    'median': {k: statistics.median(r[k] for r in samples) for k in metrics},
    'samples': [{k: r[k] for k in metrics} for r in samples],
    'plan': samples[0]['plan'], 'sqlite': samples[0]['sqlite'],
}
for name, obj in [('feed', data), ('queries', samples[0]['queries'])]:
    (out / (name + '.json')).write_text(json.dumps(obj, indent=2) + '\n')
print(data['median'], data['plan'])
