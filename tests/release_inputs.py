"""Files identifying a release; excludes credentials, uploads and import data."""
def sources(root):
    files = []
    for directory in ['app', 'bin', 'classes', 'config', 'core', 'database', 'forms', 'pages', 'tpl', 'tests', 'assets', 'legacy', 'docs', 'sql']:
        files.extend(p for p in (root/directory).rglob('*') if p.is_file() and p.suffix.lower() not in ['.csv', '.pyc'])
    files.extend(p for p in root.glob('*.php') if p.name not in ['_conf.php', '_secrets.local.php'])
    files.extend(root/p for p in ['composer.json','composer.lock','.htaccess','.gitattributes','.github/workflows/checks.yml','public/index.php','public/.htaccess','README.md'])
    return sorted(set(files))
