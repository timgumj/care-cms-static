"""Fail when a primary dashboard/editor message loses a translated catalog entry."""
import ast
import json
import re
from pathlib import Path

root = Path(__file__).resolve().parents[1]
directory = root / 'resources/admin-languages'
literal = r'''(?:'(?:\\.|[^'\\])*'|"(?:\\.|[^"\\])*")'''
calls = re.compile(r'(?:\$t|\bt|\btext|\blabel)\(\s*('+literal+r')\s*,')
paths = list((root / 'file-mode/templates').glob('*.php'))
paths += [root / ('examples/svelte-frontend/studio/'+name+'.svelte') for name in [
    'ContentLibrary','PageBuilder','ArticleEditor','AdvancedControls','TextStyleControls','BoxControls','ImageControls',
    'PermalinkEditor','GlobalStylesPanel','WorkspacePanel','InlineTextEditor','WireframeView','ContentDetail']]
paths += [root / ('public/assets/'+name+'.js') for name in ['content-detail-config','site-layouts','admin-ui','admin-confirm','media-library','editor-recovery','editor-history','editor-feedback','certifications-admin','admin-auth','menu-editor']]
messages = {ast.literal_eval(match[1]) for path in paths for match in calls.finditer(path.read_text(encoding='utf-8'))}
aliases=json.loads((directory/'aliases.json').read_text(encoding='utf-8'))
twig=re.compile(r'('+literal+r')\s*\|\s*trans')
for name in ['media','cache','content_quick_edit']:
    source_text=(root/('templates/admin/'+name+'.html.twig')).read_text(encoding='utf-8')
    assert not re.search(r'\ben\s*\?',source_text), f'{name}: inline bilingual labels bypass the shared catalogs'
    for match in twig.finditer(source_text):
        source=ast.literal_eval(match[1])
        messages.add(aliases.get(source,source))
def detail_messages(value):
    if isinstance(value, dict):
        if 'en' in value and 'de' in value: messages.add(value['en'])
        for child in value.values(): detail_messages(child)
    elif isinstance(value,list):
        for child in value: detail_messages(child)
for source in (root/'resources/editor').glob('content-detail-*.json'):
    detail_messages(json.loads(source.read_text(encoding='utf-8')))
messages = {message for message in messages if re.search('[a-zA-Z]', message)}
for locale in ['es','fr','ar','zh-Hans']:
    catalog=json.loads((directory / (locale+'.json')).read_text(encoding='utf-8'))
    missing=sorted(messages-catalog.keys())
    assert not missing, f'{locale}: missing dashboard/editor messages: {missing}'
    assert all(catalog[key].strip() for key in messages), f'{locale}: empty translation'
    print(f'PASS: {locale}, all {len(messages)} dashboard/editor message literals covered')
