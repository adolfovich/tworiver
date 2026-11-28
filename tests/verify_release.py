"""Check that the release gate passed for exactly these source bytes."""
import hashlib
import json
from pathlib import Path
import sys
from release_inputs import sources

root = Path(__file__).resolve().parents[1]
try:
    report = json.loads((root/'temp/release-check.json').read_text(encoding='utf-8'))
    if report.get('passed') is not True or report.get('release_ready') is not True or report.get('profile') != 'release':
        raise RuntimeError('Full release gate has not passed')
    current = {p.relative_to(root).as_posix(): hashlib.sha256(p.read_bytes()).hexdigest() for p in sources(root)}
    if current != report['sha256']:
        raise RuntimeError('Release inputs differ from checked inputs; run the release gate again')
    print('PASS: full release gate matches current source hashes')
except Exception as error:
    print('FAIL: '+str(error),file=sys.stderr)
    sys.exit(1)
