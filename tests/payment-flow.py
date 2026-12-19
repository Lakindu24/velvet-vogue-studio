"""Exercise checkout against an isolated localhost instance and seeded database."""

import hashlib
import json
import os
import sys
import uuid
from html.parser import HTMLParser
from http.cookiejar import CookieJar
from urllib.error import HTTPError
from urllib.parse import parse_qs, urlencode, urlsplit
from urllib.request import HTTPCookieProcessor, ProxyHandler, Request, build_opener


class Page(HTMLParser):
    def __init__(self, html):
        super().__init__()
        self.inputs = {}
        self.variants = []
        self.card_disabled = None
        self.sample_card = False
        self.reading_variants = False
        self.feed(html)

    def handle_starttag(self, tag, attrs):
        attrs = dict(attrs)
        if tag == 'input' and attrs.get('type') == 'hidden' and 'name' in attrs:
            self.inputs.setdefault(attrs['name'], attrs.get('value', ''))
        if tag == 'input' and attrs.get('name') == 'payment_method' and attrs.get('value') == 'card':
            self.card_disabled = 'disabled' in attrs
        if tag == 'input' and attrs.get('name') == 'payment_method' and attrs.get('value') == 'sample_card':
            self.sample_card = True
        if tag == 'input' and any(field in attrs for field in ('data-sample-name', 'data-sample-number', 'data-sample-expiry', 'data-sample-code')):
            assert 'name' not in attrs, 'Sample inputs must never be submitted'
        if tag == 'script' and attrs.get('id') == 'variant-data':
            self.reading_variants = True

    def handle_endtag(self, tag):
        if tag == 'script':
            self.reading_variants = False

    def handle_data(self, data):
        if self.reading_variants:
            self.variants = json.loads(data)


class Checkout:
    def __init__(self, base, host=None):
        if urlsplit(base).hostname not in {'localhost', '127.0.0.1', '::1'}:
            raise ValueError('Run payment tests against an isolated localhost database.')
        self.base = base.rstrip('/') + '/'
        self.headers = {'Host': host} if host else {}
        self.browser = build_opener(ProxyHandler({}), HTTPCookieProcessor(CookieJar()))

    def request(self, path, form=None, expected=200):
        payload = urlencode(form).encode() if form is not None else None
        try:
            response = self.browser.open(Request(self.base + path, data=payload, headers=self.headers), timeout=8)
        except HTTPError as error:
            response = error
        with response:
            self.response_headers = response.headers
            self.response_url = response.geturl()
            body = response.read().decode()
            assert response.status == expected, (path, response.status, body[:140])
            return body

    def visit(self, page, **query):
        return self.request('index.php?' + urlencode({'page': page, **query}))

    def post(self, page, view, **form):
        values = {'csrf': Page(view).inputs['csrf'], **form}
        return self.request('index.php?' + urlencode({'page': page}), values)

    def register(self):
        self.email = f'sandbox-{uuid.uuid4().hex}@example.test'
        account = self.post('register', self.visit('register'), action='register', back='register',
                            name='Checkout Tester', email=self.email, password='PaymentTest42')
        assert 'Your account is ready' in account

    def stock(self, product=None):
        variants = Page(product or self.visit('product', id=1)).variants
        return int(next(v['stock'] for v in variants if int(v['color_id']) == 10 and v['size'] == 'S'))

    def load_checkout(self):
        product = self.visit('product', id=1)
        self.post('product', product, action='add', back='product', product_id=1,
                  color_id=10, size='S', quantity=1)
        return self.visit('checkout')

    def submit_order(self, payment_method='card', view=None, **details):
        return self.post('checkout', view or self.load_checkout(), action='checkout', back='checkout',
                         recipient='Checkout Tester', email=self.email, phone='+94000000000',
                         address='Test delivery address', city='Test city', payment_method=payment_method, **details)

    def status(self, order_id):
        return json.loads(self.visit('payment-status', id=order_id))['payment_status']


def test_disabled(checkout):
    available = checkout.stock()
    page = checkout.load_checkout()
    assert Page(page).card_disabled is True
    declined = checkout.submit_order(view=page)
    assert 'Card payment is unavailable on this site.' in declined
    assert checkout.stock() == available
    order = checkout.submit_order('cod', view=checkout.visit('checkout'))
    assert 'Payment due on delivery' in order
    assert checkout.stock() == available - 1
    print('Card setup gate and cash on delivery passed.')


def test_local_sample(checkout):
    available = checkout.stock()
    wrong_host = Checkout(checkout.base, 'public-shop.example.test')
    wrong_host.register()
    wrong_host_page = wrong_host.load_checkout()
    assert not Page(wrong_host_page).sample_card
    rejected = wrong_host.submit_order('sample_card', view=wrong_host_page)
    assert 'The sample card is available only for local testing.' in rejected
    assert wrong_host.stock() == available

    page = checkout.load_checkout()
    assert Page(page).sample_card
    assert 'Sample card details' in page
    summary = {'sample_card_name': 'Local Checkout Example', 'sample_card_brand': 'Sample card',
               'sample_card_last_four': '9876', 'sample_card_expiry': '11/32'}
    rejected = checkout.submit_order('sample_card', view=page, **(summary | {'sample_card_expiry': '13/32'}))
    assert 'Enter valid sample card details before continuing.' in rejected
    assert checkout.stock() == available

    confirmation = checkout.submit_order('sample_card', view=page, **summary)
    order_id = parse_qs(urlsplit(checkout.response_url).query)['id'][0]
    assert 'Test payment confirmed' in confirmation and 'No money was collected' in confirmation
    assert 'Local Checkout Example' in confirmation and 'Sample card ending in 9876' in confirmation
    assert 'Expires 11/2032' in confirmation
    assert checkout.status(order_id) == 'demo'
    assert checkout.stock() == available - 1

    checkout.submit_order('sample_card', view=page, **summary)
    assert checkout.stock() == available - 1
    print('Sample card stored the masked receipt, reserved stock once, and rejected invalid metadata and public hostnames.')


def test_hosted(checkout, secret):
    def md5(value):
        return hashlib.md5(value.encode()).hexdigest().upper()

    def notification(fields, code, amount=None):
        order_id = fields['order_id']
        amount = amount or fields['amount']
        merchant = fields['merchant_id']
        signature = md5(merchant + order_id + amount + 'LKR' + code + md5(secret))
        return dict(merchant_id=merchant, order_id=order_id, payment_id='sandbox-fixture-'+order_id,
                    payhere_amount=amount, payhere_currency='LKR', status_code=code, md5sig=signature)

    available = checkout.stock()
    wrong_host = Checkout(checkout.base)
    wrong_host.register()
    wrong_host_page = wrong_host.load_checkout()
    assert Page(wrong_host_page).card_disabled is True
    assert 'Card payments are available on sandbox-staging.example.test.' in wrong_host_page
    assert 'Card payment is unavailable on this site.' in wrong_host.submit_order(view=wrong_host_page)
    assert wrong_host.stock() == available

    card_page = checkout.load_checkout()
    assert Page(card_page).card_disabled is False
    payment_page = checkout.submit_order(view=card_page)
    assert 'https://sandbox.payhere.lk/pay/checkout' in payment_page
    assert 'data-payhere-handoff' in payment_page
    assert checkout.response_headers['Referrer-Policy'] == 'strict-origin'
    fields = Page(payment_page).inputs
    order_id = parse_qs(urlsplit(fields['return_url']).query)['id'][0]
    repeated_handoff = checkout.visit('card-payment', id=order_id)
    assert 'Payment confirmation pending' in repeated_handoff
    assert 'data-payhere-handoff' not in repeated_handoff
    old_link = checkout.visit('test-payment', id=order_id)
    assert 'Payment confirmation pending' in old_link and 'Apply test outcome' not in old_link
    assert fields['hash'] == md5(fields['merchant_id'] + fields['order_id'] + fields['amount'] + 'LKR' + md5(secret))
    assert urlsplit(fields['notify_url']).path.endswith('/payhere-notify.php')
    checkout.visit('order', id=order_id, payment='return')
    assert checkout.status(order_id) == 'pending'
    checkout.request('payhere-notify.php', notification(fields, '2') | {'md5sig': 'invalid'}, expected=400)
    checkout.request('payhere-notify.php', notification(fields, '2', '1.00'), expected=400)
    assert checkout.status(order_id) == 'pending'
    checkout.request('payhere-notify.php', notification(fields, '0'))
    assert checkout.status(order_id) == 'pending'
    checkout.request('payhere-notify.php', notification(fields, '-2'))
    checkout.request('payhere-notify.php', notification(fields, '-2'))
    assert checkout.status(order_id) == 'failed' and checkout.stock() == available
    checkout.request('payhere-notify.php', notification(fields, '2'))
    checkout.request('payhere-notify.php', notification(fields, '2'))
    assert checkout.status(order_id) == 'paid' and checkout.stock() == available
    assert 'Order under review' in checkout.visit('order', id=order_id)
    checkout.request('payhere-notify.php', notification(fields, '-3'))
    assert checkout.status(order_id) == 'chargeback'

    fields = Page(checkout.submit_order()).inputs
    order_id = parse_qs(urlsplit(fields['return_url']).query)['id'][0]
    checkout.request('payhere-notify.php', notification(fields, '2'))
    assert checkout.status(order_id) == 'paid' and checkout.stock() == available - 1
    assert 'Test payment confirmed' in checkout.visit('order', id=order_id)
    print('Hosted sandbox logic: signed checkout, callback validation, settlement, replay, late success and chargeback passed.')


if __name__ == '__main__':
    secret = os.getenv('VV_PAYMENT_TEST_SECRET')
    checkout = Checkout(sys.argv[1], 'sandbox-staging.example.test' if secret else None)
    checkout.register()
    if secret:
        test_hosted(checkout, secret)
    elif os.getenv('VV_PAYMENT_TEST_LOCAL_SAMPLE') == '1':
        test_local_sample(checkout)
    else:
        test_disabled(checkout)
