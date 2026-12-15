#!/usr/bin/env python3
"""Exercise hosted Keycloak flows against a disposable realm and SMTP server."""
import base64
import hashlib
import os
import re
import secrets
import time
from urllib.parse import parse_qs, urljoin, urlparse

import pyotp
import requests
from bs4 import BeautifulSoup

ISSUER = 'http://localhost:8082/realms/laravel-layer'
CALLBACK = 'http://localhost:4200/callback'
EMAIL = 'jordan14@example.test'
PASSWORD = 'test-password-123'
NEW_PASSWORD = 'changed-password-456'
session = requests.Session()


def local_cookies():
    # Browsers accept secure cookies on localhost. Python's cookie jar does not.
    for cookie in session.cookies:
        cookie.secure = False


def get(url, **kwargs):
    local_cookies()
    return session.get(url, timeout=10, **kwargs)


def post(url, **kwargs):
    local_cookies()
    return session.post(url, timeout=10, **kwargs)


def soup(response):
    assert response.status_code == 200, (response.status_code, response.url)
    return BeautifulSoup(response.text, 'html.parser')


def form(response):
    node = soup(response).select_one('form')
    assert node is not None, response.url
    return node


def new_authorization():
    verifier = secrets.token_urlsafe(48)
    challenge = base64.urlsafe_b64encode(hashlib.sha256(verifier.encode()).digest()).rstrip(b'=').decode()
    state = secrets.token_urlsafe(16)
    params = {'client_id': 'laravel-layer-web', 'redirect_uri': CALLBACK, 'response_type': 'code',
              'scope': 'openid profile email', 'state': state, 'nonce': secrets.token_urlsafe(16),
              'code_challenge': challenge, 'code_challenge_method': 'S256', 'prompt': 'login'}
    return get(ISSUER + '/protocol/openid-connect/auth', params=params), verifier, state


def mail_link(previous_count):
    for _ in range(30):
        items = requests.get('http://localhost:8025/api/v2/messages', timeout=3).json()['items'] or []
        if len(items) > previous_count:
            body = items[0]['Content']['Body']
            urls = re.findall(r'http://localhost:8082/[^\s<>"\r\n]+', body.replace('=\r\n', ''))
            assert urls, 'No local action URL in message'
            return urls[0].replace('=3D', '=')
        time.sleep(1)
    raise AssertionError('Expected email was not delivered')


requests.delete('http://localhost:8025/api/v1/messages', timeout=3).raise_for_status()
response, verifier, state = new_authorization()
registration = next(a['href'] for a in soup(response).select('a') if 'registration?' in a.get('href', ''))
response = get(urljoin(response.url, registration))
response = post(form(response)['action'], data={'email': EMAIL, 'firstName': 'Jordan', 'lastName': 'Lee'})
assert 'VERIFY_EMAIL' in response.url, 'Registration must verify email before configuring credentials'
response = get(mail_link(0))
node = form(response)
response = post(node['action'], data={'password-new': PASSWORD, 'password-confirm': PASSWORD})
node = form(response)
assert node.select_one('[name=totpSecret]'), 'TOTP setup must follow email verification and password'
raw_secret = node.select_one('[name=totpSecret]')['value']
otp = pyotp.TOTP(base64.b32encode(raw_secret.encode()).decode())
response = post(node['action'], data={'totpSecret': raw_secret, 'totp': otp.now(), 'userLabel': 'Test'}, allow_redirects=False)
assert response.status_code in (302, 303), response.text[:200]
location = response.headers['Location']
assert location.startswith(CALLBACK), location
parameters = parse_qs(urlparse(location).query)
assert parameters['state'] == [state]
code = parameters['code'][0]
response = post(ISSUER + '/protocol/openid-connect/token', data={'grant_type':'authorization_code','client_id':'laravel-layer-web','redirect_uri':CALLBACK,'code':code,'code_verifier':verifier})
response.raise_for_status()
tokens = response.json()
assert tokens['access_token'] and tokens['refresh_token'] and tokens['id_token']
api_url = os.environ.get('KEYCLOAK_TEST_API_URL')
if api_url:
    profile = requests.get(api_url + '/me', headers={'Authorization': 'Bearer ' + tokens['access_token'], 'Accept': 'application/json'}, timeout=10)
    if profile.status_code != 200:
        diagnostic = requests.post(ISSUER + '/protocol/openid-connect/token/introspect', data={'token': tokens['access_token']}, auth=('laravel-layer-api', 'test-api-secret'), timeout=10)
        print('Introspection diagnostic', diagnostic.status_code, sorted(diagnostic.json().keys()))
    assert profile.status_code == 200, (profile.status_code, profile.text)
    assert profile.json()['email'] == EMAIL and isinstance(profile.json()['id'], int)
response = post(ISSUER + '/protocol/openid-connect/token', data={'grant_type':'refresh_token','client_id':'laravel-layer-web','refresh_token':tokens['refresh_token']})
response.raise_for_status()
rotated = response.json()
assert rotated['refresh_token'] != tokens['refresh_token']
replay = post(ISSUER + '/protocol/openid-connect/token', data={'grant_type':'refresh_token','client_id':'laravel-layer-web','refresh_token':tokens['refresh_token']})
assert replay.status_code == 400 and replay.json()['error'] == 'invalid_grant'
print('Registration, verification, TOTP and refresh rotation passed')
logout = get(ISSUER + '/protocol/openid-connect/logout', params={'id_token_hint':tokens['id_token'],'post_logout_redirect_uri':'http://localhost:4200/signed-out','state':'logout'}, allow_redirects=False)
assert logout.status_code in (302, 303), (logout.status_code, logout.text[:200])
assert logout.headers['Location'].startswith('http://localhost:4200/signed-out')
if api_url:
    profile = requests.get(api_url + '/me', headers={'Authorization': 'Bearer ' + tokens['access_token'], 'Accept': 'application/json'}, timeout=10)
    assert profile.status_code == 401, (profile.status_code, profile.text)
response = post(ISSUER + '/protocol/openid-connect/token', data={'grant_type':'refresh_token','client_id':'laravel-layer-web','refresh_token':rotated['refresh_token']})
assert response.status_code == 400
session = requests.Session()
response, verifier, state = new_authorization()
reset = next(a['href'] for a in soup(response).select('a') if 'reset-credentials?' in a.get('href', ''))
response = get(urljoin(response.url, reset))
response = post(form(response)['action'], data={'username': EMAIL})
response = get(mail_link(1))
node = form(response)
assert node.select_one('[name=password-new]')
response = post(node['action'], data={'password-new': NEW_PASSWORD, 'password-confirm': NEW_PASSWORD}, allow_redirects=False)
assert response.status_code == 200 and not response.headers.get('Location'), 'Password reset must require a new login'
session = requests.Session()
response, verifier, state = new_authorization()
response = post(form(response)['action'], data={'username': EMAIL, 'password': NEW_PASSWORD})
node = form(response)
assert node.select_one('[name=otp]'), 'Login must request the existing TOTP after password'
previous_code = otp.now()
for _ in range(32):
    if otp.now() != previous_code:
        break
    time.sleep(1)
response = post(node['action'], data={'otp':otp.now()}, allow_redirects=False)
assert response.status_code in (302, 303) and response.headers['Location'].startswith(CALLBACK)
print('Logout, password reset and login with existing TOTP passed')
