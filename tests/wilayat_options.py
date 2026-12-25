"""Check real wilayat selectors against the public Oman location catalogue."""
import json
from html.parser import HTMLParser
from pathlib import Path

from lib import check, client, csrf, req


class WilayatOptions(HTMLParser):
    def __init__(self, html):
        super().__init__()
        self.active = False
        self.groups = {}
        self.group = None
        self.options, self.selected, self.fields = [], [], {}
        self.feed(html)

    def handle_starttag(self, tag, attrs):
        a = dict(attrs)
        name, value = a.get('name'), a.get('value', '')
        if tag == 'select':
            self.active = name in ('w', 'wilayat') and 'disabled' not in a
        elif self.active and tag == 'optgroup':
            self.group = a.get('data-search') if a.get('label') and 'disabled' not in a else None
            if self.group:
                self.groups[self.group] = []
        elif self.active and tag == 'option' and value and 'disabled' not in a and 'hidden' not in a:
            self.options.append(value)
            if self.group:
                self.groups[self.group].append(value)
            if 'selected' in a:
                self.selected.append(value)
        elif tag == 'input' and name in ('name', 'phone', 'notify', 'town'):
            self.fields[name] = value

    def handle_endtag(self, tag):
        if tag == 'optgroup':
            self.group = None
        if tag == 'select':
            self.active = False


def run_wilayat_options(member, admin, expert_id):
    places = Path(__file__).resolve().parents[1] / 'public/assets/oman-towns.json'
    expected = {key[2:] for key in json.loads(places.read_text(encoding='utf-8')) if key.startswith('w_')}
    assert len(expected) == 63
    routes = [(client(), '/signup'), (admin, '/admin?tab=alerts'), (admin, '/admin?tab=groups')]
    reference = None
    routes += [(member, path) for path in (
        '/account', '/garden/new', '/garden/profile', '/garden/layout', '/garden/forecast',
        '/ask', '/groups/new', '/questions', '/experts', f'/growers/{expert_id}/request', '/shops', '/market?w=jazir',
    )]
    for who, path in routes:
        status, html, _ = req(who, path)
        picker = WilayatOptions(html)
        values = [key for key in picker.options if key != 'other']
        check('all 63 wilayats available once on ' + path,
              status == 200 and len(values) == 63 and set(values) == expected)
        groups = list(picker.groups.items())
        if reference is None:
            reference = groups
        check('consistent governorate headings and order on ' + path,
              groups == reference and [len(items) for _, items in groups] == [6, 10, 4, 3, 9, 6, 6, 5, 7, 3, 4]
              and [slug for _, items in groups for slug in items] == values)
        if path == '/market?w=jazir':
            check('market filter keeps the submitted wilayat', picker.selected == ['jazir'])

    html = req(member, '/account')[1]
    profile = WilayatOptions(html)
    original = dict(profile.fields, act='profile', wilayat=profile.selected[0])
    try:
        status, _, _ = req(member, '/account', dict(original, csrf=csrf(html), wilayat='jazir', town=''))
        saved = WilayatOptions(req(member, '/account')[1])
        check('account saves Al Jazir independently of the original area', status == 302 and saved.selected == ['jazir'])
    finally:
        token = csrf(req(member, '/account')[1])
        assert req(member, '/account', dict(original, csrf=token))[0] == 302
