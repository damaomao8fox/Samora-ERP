"""Assemble a Windows release from a verified, matching desktop runtime payload.

The base payload must contain the unchanged PHP/vendor/compiled front-end runtime
and the app revision denoted by --base-ref. Never use an installed user database.
"""
import argparse, hashlib, json, pathlib, subprocess, zipfile

parser = argparse.ArgumentParser()
parser.add_argument('--runtime-payload', required=True, type=pathlib.Path)
parser.add_argument('--base-ref', required=True)
parser.add_argument('--output', required=True, type=pathlib.Path)
args = parser.parse_args()
root = pathlib.Path(__file__).resolve().parents[2]
desktop = root / 'desktop' / 'windows'
output = args.output.resolve()
assert output.exists()
def git(*parts):
    return subprocess.check_output(['git','-C',str(root),*parts])
head = git('rev-parse','HEAD').decode().strip()
base = git('rev-parse',args.base_ref).decode().strip()
assert not git('status','--porcelain'), 'Release checkout must be clean'
subprocess.check_call(['git','-C',str(root),'merge-base','--is-ancestor',base,head])
changed = sorted(filter(None,git('diff','--name-only','-z',base,head).decode('utf8').split('\0')))
blocked = ('composer.json','composer.lock','package.json','package-lock.json','webpack.mix.js')
assert not any(p in blocked or p.startswith(('resources/js/','resources/sass/')) for p in changed), 'Dependencies or frontend inputs changed: rebuild and validate the runtime first.'
def normalise(data):
    return data.replace(b'\r\n',b'\n')
overlays = {}
with zipfile.ZipFile(args.runtime_payload) as src:
    for lock in ('composer.lock','package-lock.json'):
        assert normalise(src.read('app/'+lock)) == normalise(git('show',base+':'+lock)), 'Runtime lock mismatch: '+lock
    required = ['php/php.exe','php/php.ini','app/vendor/autoload.php','app/public/css/app.css','app/public/js/app.js']
    assert all(f in src.namelist() for f in required), 'Missing runtime assets'
    for p in changed:
        if p.startswith('desktop/windows/'):
            continue
        assert p.startswith(('app/','bootstrap/','config/','database/','lang/','public/','resources/','routes/','tests/','screenshots/')) or p in ('README.md','README.en.md','CHANGELOG.md','LICENSE','artisan'), 'Review source overlay: '+p
        if (root/p).is_file():
            overlays['app/'+p]=git('show',head+':'+p)
        else:
            overlays['app/'+p]=None
    for f in ('desktop-init.php','desktop-upgrade.php','desktop-upgrade-migrations.json','desktop-demo-data.json','desktop-demo-seed.php','desktop-router.php'):
        overlays['app/'+f]=(desktop/f).read_bytes()
    for f in ('Samarium.exe','Uninstall.exe'):
        overlays[f]=(output/f).read_bytes()
    with zipfile.ZipFile(output/'payload.zip','w',zipfile.ZIP_DEFLATED,compresslevel=5) as dst:
        for entry in src.infolist():
            if entry.filename not in overlays:
                dst.writestr(entry,src.read(entry))
        for key,data in overlays.items():
            if data is not None:
                dst.writestr(key,data)
with zipfile.ZipFile(output/'payload.zip') as z:
    names=z.namelist()
    assert z.testzip() is None and len(names)==len(set(names))
    assert not any(n.lower().endswith(('.sqlite','.sqlite3','.key','/.env')) for n in names), 'Private database or key not permitted in installer'
    assert all('app/database/migrations/'+m in names for m in json.loads(z.read('app/desktop-upgrade-migrations.json')))
    assert all(f in names for f in required)
    print('Verified',len(names),'archive entries')
manifest={'source_commit':head,'runtime_base_commit':base,
          'runtime_payload_sha256':hashlib.file_digest(args.runtime_payload.open('rb'),'sha256').hexdigest(),
          'overlays':[{'path':p,'sha256':hashlib.sha256(b).hexdigest() if b is not None else None} for p,b in sorted(overlays.items())]}
(output/'source-manifest.json').write_text(json.dumps(manifest,indent=2),encoding='utf8')
