"""Build a Samora ERP desktop payload from a trusted, dependency-matched runtime.

Default: package only a clean source revision. --working-tree is an explicit
local development mode: hash the actual reviewed overlay, including new files.
Never use an installed application's files as a runtime.
"""
import argparse
import hashlib
import json
import pathlib
import subprocess
import zipfile

parser = argparse.ArgumentParser()
parser.add_argument('--runtime-payload', required=True, type=pathlib.Path)
parser.add_argument('--base-ref', required=True)
parser.add_argument('--output', required=True, type=pathlib.Path)
parser.add_argument('--working-tree', action='store_true')
args = parser.parse_args()
root = pathlib.Path(__file__).resolve().parents[2]
desktop = root / 'desktop' / 'windows'
output = args.output.resolve()
if not output.is_dir() or (output / 'payload.zip').exists():
    raise ValueError('Choose a fresh output directory.')

def git(*args):
    return subprocess.check_output(['git', '-C', str(root), *args])

def paths(data):
    return set(filter(None, data.decode('utf8').split('\0')))

def check(cond, message):
    if not cond:
        raise ValueError(message)

def read_source(path):
    file = root.joinpath(path)
    if args.working_tree:
        check(file.resolve().is_relative_to(root), 'Source path outside checkout: '+path)
        return file.read_bytes() if file.is_file() else None
    tree = git('ls-tree', '-z', head, '--', path)
    return git('show',head+':'+path) if tree else None

def npm_graph(content, name):
    manifest = json.loads(content)
    manifest.pop('name', None)
    manifest.pop('version', None)  # project metadata, not a dependency version
    if name == 'package-lock.json' and '' in manifest.get('packages', {}):
        manifest['packages'][''].pop('name', None)
        manifest['packages'][''].pop('version', None)
    return manifest

head = git('rev-parse', 'HEAD').decode().strip()
base = git('rev-parse', '--verify', args.base_ref+'^{commit}').decode().strip()
check(args.working_tree or not git('status','--porcelain'), 'Clean source revision required; use --working-tree only for local development.')
subprocess.check_call(['git','-C',str(root),'merge-base','--is-ancestor',base,head])
ref_args = [] if args.working_tree else [head]
changed = paths(git('diff', '--no-renames', '--name-only', '-z', base, *ref_args, '--'))
if args.working_tree:
    changed.update(paths(git('ls-files','--others','--exclude-standard','-z')))
runtime_digest = hashlib.sha256()
with args.runtime_payload.open('rb') as fp:
    for block in iter(lambda: fp.read(1024*1024), b''):
        runtime_digest.update(block)
# Fail closed: only verified source/runtime pairs can supply unchanged binary dependencies.
verified_runtimes = {
    'a37e8ed733eb7b0468f16472abcdb41fec3272f3': 'e5de823bbe9b9da5634edb7487f2daa5faedc9c2efb19b3dfce25807b6fe53fb',
    '79a2bfc5ef774e355dfa70cb7e548b60d909e1c6': '4e78c38b311df68c41e45f6575b2949842c8079cc3b1a6bb976225cab0d07ff8',
    '27e527518418b6b8e394df72ed10bb087bb7f498': 'a0ee0a9b10f2673e2b4aef9c14163b5da7ddcfac2a271cfba32e8d96922fcd17',
}
check(base in verified_runtimes and runtime_digest.hexdigest() == verified_runtimes[base],
      'Unverified runtime input or source base; use a documented matching pair.')
version = read_source('VERSION').decode('ascii').strip()

desktop_files = ('desktop-init.php','desktop-upgrade.php','desktop-upgrade-migrations.json',
                 'desktop-demo-data.json','desktop-demo-seed.php','desktop-router.php')
launchers = ('Samora.exe','Uninstall.exe')
required = ['php/php.exe','php/php.ini','app/vendor/autoload.php','app/public/css/app.css','app/public/js/app.js']
allowed_root_files = {
    '.env.example','.env.docker.example','.gitignore','CODE_OF_CONDUCT.md','Dockerfile',
    'apache-config.conf','app-install.sh','artisan','composer.json','composer.lock','docker-compose.yml',
    'package-lock.json','package.json','phpunit.xml','server.php','webpack.mix.js',
    'README.md','README.en.md','CHANGELOG.md','LICENSE','UPSTREAM.md','VERSION',
}
overlays = {}
with zipfile.ZipFile(args.runtime_payload) as src:
    for lock in ('composer.lock','package-lock.json'):
        pristine = git('show', base+':'+lock)
        check(src.read('app/'+lock).replace(b'\r\n',b'\n') == pristine.replace(b'\r\n',b'\n'),
              'Source/runtime lockfile mismatch: '+lock)
    check(all(f in src.namelist() for f in required),'Missing runtime assets.')
    for path in sorted(changed):
        if path.startswith(('desktop/windows/', '.github/', 'docker/', 'scripts/release/', 'release/')) or path in {'.dockerignore', '.gitattributes', 'scripts/verify-platform-release.py', 'tests/test_verify_platform_release.py'}:
            continue
        if path.startswith('storage/app/public/') and read_source(path) is None:
            # Permit removal of a tracked base artwork, never include arbitrary uploads.
            check(bool(git('ls-tree','-z',base,'--',path)), 'Not a tracked base asset: '+path)
            overlays['app/'+path] = None
            continue
        if path.startswith(('resources/js/','resources/sass/')) or path in {'composer.json','composer.lock','webpack.mix.js'}:
            raise ValueError('Runtime build inputs changed: rebuild PHP/vendor/frontend first: '+path)
        check(path in allowed_root_files or
              path.startswith(('app/','bootstrap/','config/','database/','lang/','public/','resources/','routes/','tests/','screenshots/')) or
              path in {'storage/app/public/.gitignore','storage/app/public/samora-erp.svg'},
              'Review source overlay before packaging: '+path)
        data = read_source(path)
        if path in {'package.json','package-lock.json'}:
            check(data is not None and npm_graph(data,path)==npm_graph(git('show',base+':'+path),path),
                  'npm dependency inputs changed: rebuild frontend first.')
        overlays['app/'+path] = data
    # A trusted upstream archive includes binaries and default logos absent from Git.
    # Ship only the rebuilt product executables and this product's own public logo.
    for entry in src.namelist():
        if ('/' not in entry and entry.lower().endswith('.exe')) or (
            entry.startswith('app/storage/app/public/') and entry not in (
                'app/storage/app/public/','app/storage/app/public/.gitignore','app/storage/app/public/samora-erp.svg')):
            overlays[entry] = None
    for f in desktop_files:
        overlays['app/'+f] = (desktop/f).read_bytes()
    for f in launchers:
        overlays[f] = (output/f).read_bytes()
    for f in ('storage/app/public/samora-erp.svg','public/favicon.ico'):
        asset = read_source(f)
        check(asset is not None,'Missing product branding asset: '+f)
        overlays['app/'+f] = asset
    with zipfile.ZipFile(output/'payload.zip','w',zipfile.ZIP_DEFLATED,compresslevel=5) as dst:
        for entry in src.infolist():
            if entry.filename not in overlays:
                dst.writestr(entry,src.read(entry))
        for key,data in overlays.items():
            if data is not None:
                dst.writestr(key,data)

with zipfile.ZipFile(output/'payload.zip') as z:
    names = z.namelist()
    check(z.testzip() is None and len(names)==len(set(names)), 'Invalid payload or duplicate entries.')
    check(not any(n.lower().endswith(('.sqlite','.sqlite3','.key','/.env')) for n in names), 'Never include user databases, local keys, or .env files.')
    check({n for n in names if '/' not in n and n.lower().endswith('.exe')} == set(launchers), 'Unexpected desktop binary.')
    check(all('app/database/migrations/'+m in names for m in json.loads(z.read('app/desktop-upgrade-migrations.json'))), 'Missing desktop migration.')
    check(all(f in names for f in required), 'Missing packaged runtime dependency.')
    print('Verified',len(names),'archive entries.')
manifest = {
    'product':'Samora ERP','version':version,'source_commit':head,
    'source_mode':'working-tree' if args.working_tree else 'clean-commit',
    'runtime_base_commit':base,'runtime_payload_sha256':runtime_digest.hexdigest(),
    'overlays':[{'path':p,'sha256':hashlib.sha256(b).hexdigest() if b is not None else None} for p,b in sorted(overlays.items())],
}
(output/'source-manifest.json').write_text(json.dumps(manifest,indent=2)+'\n', encoding='utf8')
