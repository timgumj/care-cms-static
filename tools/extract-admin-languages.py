"""Refresh local dashboard catalogs without replacing existing translations.

Run with Python 3 from the repository root. Additional languages may omit keys;
the runtime deliberately falls back to English for untranslated messages.
"""
import ast
import csv
import json
import re
import os
import shutil
import subprocess
from pathlib import Path

root = Path(__file__).resolve().parents[1]
directory = root / 'resources/admin-languages'
literal = r'''(?:'(?:\\.|[^'\\])*'|"(?:\\.|[^"\\])*")'''
pair = re.compile(r'(?:\$t|\bt|\blabel|\btext|\badminText)\(\s*('+literal+r')\s*,\s*('+literal+r')')
english, german = {}, {}
aliases = {}

def collect(value):
    if isinstance(value, dict):
        if isinstance(value.get('en'), str) and isinstance(value.get('de'), str):
            english[value['en']] = value['en']
            german[value['en']] = value['de']
        for nested in value.values():
            collect(nested)
    elif isinstance(value, list):
        for nested in value:
            collect(nested)

for folder in ['file-mode/templates', 'file-mode/public', 'examples/svelte-frontend/studio', 'public/assets']:
    for path in (root / folder).rglob('*'):
        if path.suffix not in ['.php', '.svelte', '.js'] or any(part in path.parts for part in ['build','vendor','studio-pilot']):
            continue
        for match in pair.finditer(path.read_text(encoding='utf-8')):
            en, de = (ast.literal_eval(token) for token in match.groups())
            english.setdefault(en, en)
            german.setdefault(en, de)
        for match in re.finditer(r'\[\s*'+literal+r'\s*,\s*('+literal+r')\s*,\s*('+literal+r')\s*\]',path.read_text(encoding='utf-8')) if path.name in ['GlobalStylesPanel.svelte','WorkspacePanel.svelte'] else []:
            en,de=(ast.literal_eval(token) for token in match.groups())
            english.setdefault(en,en)
            german.setdefault(en,de)
for path in (root / 'resources/editor').glob('*.json'):
    collect(json.loads(path.read_text(encoding='utf-8')))
native_english = set(english)
php = os.environ.get('PHP_BINARY') or shutil.which('php')
if php:
    translated = json.loads(subprocess.check_output([php, '-r',
        "require 'vendor/autoload.php';echo json_encode(Symfony\\Component\\Yaml\\Yaml::parse(file_get_contents('translations/messages.de.yaml')));"], cwd=root, encoding='utf-8'))
    english.update({key: key for key in translated})
    german.update(translated)
    aliases.update(json.loads(subprocess.check_output([php, '-r',
        "require 'vendor/autoload.php';echo json_encode(Symfony\\Component\\Yaml\\Yaml::parse(file_get_contents('translations/messages.en.yaml')));"], cwd=root, encoding='utf-8')))
    for source,en in aliases.items():
        english[en]=en
        german.setdefault(en,translated.get(source,source))
    metadata=json.loads(subprocess.check_output([php,'-r',"require 'file-mode/src/bootstrap.php';echo json_encode(['plugins'=>CareFile\\Plugins::catalog(),'roles'=>CareFile\\Access::ROLES,'groups'=>CareFile\\Access::groups(),'modules'=>CareFile\\PageBuilder::catalog()]);"],cwd=root,encoding='utf-8'))
    collect(metadata['modules'])
    pairs=list(metadata['roles'].values())
    for group in metadata['groups']:
        pairs.append(group[:2])
        pairs.extend(group[2].values())
    for plugin in metadata['plugins'].values():
        pairs.extend([[plugin['name'],plugin['nameDe']],[plugin['description'],plugin['descriptionDe']]])
    for en,de in pairs:
        english[en]=en
        german.setdefault(en,de)
# The legacy visual editor also has German source keys; collect its explicit map.
legacy=(root/'public/assets/page-editor.js').read_text(encoding='utf-8')
match=re.search(r'const englishLabels = (\{.*?\});',legacy)
if match:
    aliases.update(json.loads(match[1]))
for en,de in german.items():
    if de!=en:
        aliases.setdefault(de,en)
aliases={source:en for source,en in aliases.items() if source not in native_english or source==en}
for source,en in aliases.items():
    english[en]=en
    german.setdefault(en,source)
(directory/'aliases.json').write_text(json.dumps(aliases,ensure_ascii=False,indent=2)+'\n',encoding='utf-8')
catalogs = {'en': english, 'de': german, 'es': {}, 'fr': {}, 'ar': {}, 'zh-Hans': {}}
for source in sorted(directory.glob('*.tsv')):
    with source.open(encoding='utf-8', newline='') as stream:
        for row in list(csv.reader(stream, delimiter='\t'))[1:]:
            if len(row) != 5:
                raise ValueError(f'Expected English and four translations: {row}')
            catalogs['en'][row[0]] = row[0]
            for locale, text in zip(['es', 'fr', 'ar', 'zh-Hans'], row[1:]):
                catalogs[locale][row[0]] = text
for locale, messages in catalogs.items():
    path = directory / (locale + '.json')
    previous = json.loads(path.read_text(encoding='utf-8')) if path.exists() and locale not in ['en','de'] else {}
    previous.update(messages)
    path.write_text(json.dumps(dict(sorted(previous.items())), ensure_ascii=False, indent=2)+'\n', encoding='utf-8')
    print(f'{locale}: {len(previous)} dashboard messages')
