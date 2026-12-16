# cPanel & WHM API for PHP

[![Latest Version on Packagist](https://img.shields.io/packagist/v/mhasnainjafri/cpanel.svg)](https://packagist.org/packages/mhasnainjafri/cpanel)
[![Total Downloads](https://img.shields.io/packagist/dt/mhasnainjafri/cpanel.svg)](https://packagist.org/packages/mhasnainjafri/cpanel)
[![Monthly Downloads](https://img.shields.io/packagist/dm/mhasnainjafri/cpanel.svg)](https://packagist.org/packages/mhasnainjafri/cpanel/stats)
[![Tests](https://github.com/MHasnainJafri/cpanel/actions/workflows/main.yml/badge.svg)](https://github.com/MHasnainJafri/cpanel/actions/workflows/main.yml)
[![PHP Version](https://img.shields.io/packagist/php-v/mhasnainjafri/cpanel.svg)](https://packagist.org/packages/mhasnainjafri/cpanel)
[![License](https://img.shields.io/github/license/MHasnainJafri/cpanel.svg)](LICENSE.md)

> ### 📦 48,000+ installs on Packagist
> Used by PHP developers and hosting teams, with about **20,000 installs every month**.
> See the live numbers on **[packagist.org/packages/mhasnainjafri/cpanel](https://packagist.org/packages/mhasnainjafri/cpanel/stats)**.

**Automate your hosting from PHP.** Create email accounts, databases, domains, DNS records, SSL certificates, cron jobs, backups, whole cPanel accounts and more, in a line or two of readable code.

```php
$cpanel->email()->create('hello@example.com', 'S3cure-Pass!');
$cpanel->mysql()->createDatabaseWithUser('shop_db', 'shop_user', 'An0ther-Pass!');
$cpanel->ssl()->runAutoSsl();

$whm->accounts()->create('acme', 'acme.com', 'Str0ng-Pass!', ['plan' => 'starter']);
$whm->asUser('acme')->domains()->createSubdomain('blog', 'acme.com');
```

- ✅ **Works everywhere.** Plain PHP, Laravel, Symfony, CodeIgniter, Yii, Slim, WordPress plugins. PHP 7.4 to 8.4, no dependencies beyond ext-curl.
- ✅ **cPanel and WHM in one package.** Manage a single account with an API token, or a whole server (root or reseller) through WHM.
- ✅ **27 feature modules and 250+ ready-made methods**, plus a raw call for anything else in the API.
- ✅ **Up to date with cPanel & WHM 140.** Built from cPanel's current API specification, including the newer UAPI functions for addon and alias domains, Git deployment, Web Apps, WordPress Toolkit and email authentication.
- ✅ **Safe by default.** TLS verification is on, credentials never appear in URLs, logs or `var_dump()`, and connection failures are retried.
- ✅ **One clear response object** for every call: `successful()`, `data()`, `errors()`, `throw()`.
- ✅ **Fully tested**, and your v1 code keeps working.

---

## Contents

- [Installation](#installation)
- [Get an API token](#get-an-api-token)
- [Quick start](#quick-start)
- [Laravel](#laravel)
- [Working with responses](#working-with-responses)
- [cPanel features](#cpanel-features)
- [WHM features](#whm-features)
- [Filtering, sorting and pagination](#filtering-sorting-and-pagination)
- [Calling any API function](#calling-any-api-function)
- [Configuration reference](#configuration-reference)
- [Testing your code](#testing-your-code)
- [Upgrading from v1](#upgrading-from-v1)

---

## Installation

```bash
composer require mhasnainjafri/cpanel
```

That's it. Laravel users get the service provider and facades automatically.

## Get an API token

API tokens are the safest way to connect, and since cPanel 134 they are the **only** way that works out of the box: cPanel now refuses password logins to its API by default.

**For a cPanel account:** log in to cPanel, search for **"API Tokens"** (*Security → Manage API Tokens*), click **Create**, give the token a name and copy it.

![Open Manage API Tokens](docs/images/api-token-step-1.png)
![Create the token](docs/images/api-token-step-2.png)

**For WHM (root or reseller):** log in to WHM and go to *Development → Manage API Tokens*. You can limit a WHM token to specific privileges and IP addresses.

> 💡 Copy the token straight away: cPanel shows it only once.

## Quick start

### Plain PHP (or any framework)

```php
require 'vendor/autoload.php';

use MHasnainJafri\Cpanel\Cpanel;

$cpanel = new Cpanel([
    'host'     => 'example.com',       // your domain or server hostname
    'username' => 'exampleuser',       // your cPanel username
    'token'    => 'YOUR_API_TOKEN',
]);

$response = $cpanel->email()->create('hello@example.com', 'S3cure-Pass!', 1024); // 1 GB quota

if ($response->successful()) {
    echo "Mailbox created!";
} else {
    echo "Something went wrong: " . $response->firstError();
}
```

### Manage a whole server with WHM

```php
use MHasnainJafri\Cpanel\Whm;

$whm = new Whm([
    'host'     => 'server.example.com',
    'username' => 'root',              // or your reseller username
    'token'    => 'YOUR_WHM_TOKEN',
]);

$whm->accounts()->create('acme', 'acme.com', 'Str0ng-Pass!', [
    'plan'         => 'starter',
    'contactemail' => 'owner@acme.com',
]);

// Act as any account on the server, no cPanel token needed:
$acme = $whm->asUser('acme');
$acme->email()->create('info@acme.com', 'Mailb0x-Pass!');
$acme->mysql()->createDatabase('acme_shop');

// One-click login link to the customer's cPanel:
$url = $whm->loginUrl('acme');
```

### Settings from environment variables

Call `new Cpanel()` / `new Whm()` with no arguments and the package reads these variables (and, in Laravel, your config file):

```dotenv
CPANEL_HOST=example.com
CPANEL_USERNAME=exampleuser
CPANEL_API_TOKEN=your-cpanel-token

WHM_HOST=server.example.com
WHM_USERNAME=root
WHM_API_TOKEN=your-whm-token
```

## Laravel

Add the variables above to `.env`, then use the facades or dependency injection:

```php
use MHasnainJafri\Cpanel\CpanelFacade as Cpanel;
use MHasnainJafri\Cpanel\WhmFacade as Whm;

Cpanel::email()->create('hello@example.com', 'S3cure-Pass!');
Whm::accounts()->suspend('acme', 'Invoice overdue');
```

```php
use MHasnainJafri\Cpanel\Cpanel;

class MailboxController
{
    public function store(Request $request, Cpanel $cpanel)
    {
        $cpanel->email()
            ->create($request->email, $request->password)
            ->throw();   // throws an exception with cPanel's message if it fails

        return back()->with('status', 'Mailbox created');
    }
}
```

Want to customise the config? Publish it:

```bash
php artisan vendor:publish --tag=cpanel-config
```

## Working with responses

Every method returns a `Response`, whichever API answered it:

```php
$response = $cpanel->email()->accounts();

$response->successful();          // true or false
$response->failed();
$response->data();                // the payload as arrays
$response->data('0.email');       // dot notation
$response->first('email');        // field of the first row
$response->pluck('email');        // ['a@example.com', 'b@example.com', ...]
$response->errors();              // ['...'] when something went wrong
$response->firstError();
$response->messages();            // informational messages from cPanel
$response->warnings();

foreach ($response as $mailbox) { // iterate the rows
    echo $mailbox['email'];
}
count($response);                 // number of rows
$response[0]['email'];            // array access

$response->throw();               // throws ApiException on failure, returns $response otherwise
$response->onError(fn ($r) => logger()->error($r->firstError()));

$response->toArray();             // for logging / JSON
$response->json();                // the full raw JSON body
```

Prefer exceptions everywhere? Turn them on once:

```php
use MHasnainJafri\Cpanel\Exceptions\ApiException;

$cpanel->throwOnError();

try {
    $cpanel->mysql()->createDatabase('example_app');
} catch (ApiException $e) {
    echo $e->getMessage();        // "[Mysql::create_database] The database already exists."
    $e->response();               // the full Response
}
```

| Exception | When |
|---|---|
| `ApiException` | cPanel/WHM answered, but the call failed |
| `ConfigurationException` | host, username or token is missing |
| `CpanelException` | base class of all of the above |

Unreachable servers, wrong ports and bad tokens come back as a failed `Response` with a plain-English explanation, such as *"Access denied: check the username and API token..."*.

---

## cPanel features

Every module hangs off the client: `$cpanel->email()`, `$cpanel->mysql()`, and so on. The same modules work through WHM with `$whm->asUser('username')`.

### 📧 Email — `$cpanel->email()`

```php
$email = $cpanel->email();

$email->accounts();                                   // all mailboxes
$email->accounts('example.com', withDisk: true);      // PHP 8 named args are fine too
$email->create('hello@example.com', 'S3cure-Pass!', 1024);   // quota in MB, 0 = unlimited
$email->changePassword('hello@example.com', 'New-Pass1!');
$email->setQuota('hello@example.com', 2048);
$email->delete('hello@example.com');
$email->verifyPassword('hello@example.com', 'S3cure-Pass!');

$email->suspendLogin('hello@example.com');            // and unsuspendLogin()
$email->suspendIncoming('hello@example.com');         // and unsuspendIncoming()

$email->addForwarder('sales@example.com', 'boss@gmail.com');
$email->forwarders('example.com');
$email->deleteForwarder('sales@example.com', 'boss@gmail.com');
$email->addDomainForwarder('old-brand.com', 'example.com');

$email->addAutoresponder('support@example.com', 'We got your message', 'We will reply within 24 hours.');
$email->deleteAutoresponder('support@example.com');

$email->mxRecords('example.com');
$email->addMx('example.com', 'mx.mailprovider.com', 10);
$email->setSpamThreshold(5.0);
$email->sendClientSettings('hello@example.com', 'hello@example.com');

// Log a user into Webmail without their password:
$login = $email->webmailLogin('hello@example.com');   // ['action' => URL, 'session' => ...]
// then POST "session" to "action" from an auto-submitting form
```

### 🗄️ MySQL / MariaDB — `$cpanel->mysql()` (alias `databases()`)

```php
$db = $cpanel->mysql();

$db->createDatabaseWithUser('example_app', 'example_app', 'Db-Pass123!');  // all three steps at once

$db->databases();
$db->createDatabase('example_app');
$db->renameDatabase('example_app', 'example_shop');
$db->deleteDatabase('example_shop');
$db->checkDatabase('example_app');   // and repairDatabase()

$db->users();
$db->createUser('example_user', 'Db-Pass123!');
$db->changePassword('example_user', 'New-Pass123!');
$db->grant('example_user', 'example_app');                       // ALL PRIVILEGES
$db->grant('example_user', 'example_app', ['SELECT', 'INSERT']); // or just some
$db->revoke('example_user', 'example_app');
$db->deleteUser('example_user');

$db->addRemoteHost('203.0.113.10');  // allow remote connections
```

PostgreSQL works the same way through `$cpanel->postgres()`.

### 🌐 Domains — `$cpanel->domains()`

```php
$domains = $cpanel->domains();

$domains->all();                                         // main, addon, alias and subdomains
$domains->createSubdomain('blog', 'example.com', 'public_html/blog');
$domains->deleteSubdomain('blog.example.com');
$domains->createAddonDomain('second-site.com');          // document root defaults to public_html/second-site.com
$domains->deleteAddonDomain('second-site.com');
$domains->createAlias('example.net');                    // a.k.a. parked domain
$domains->deleteAlias('example.net');
$domains->changeDocumentRoot('blog.example.com', 'public_html/new-blog');
$domains->rename('old-name.com', 'new-name.com');        // cPanel 138+
$domains->detailsFor('example.com');                     // document root, IP, PHP handler...
```

> Addon and alias domains use the UAPI functions added in cPanel 138. On older servers the package quietly falls back to the legacy API, so the same code works everywhere.

### 🧭 DNS & email authentication — `$cpanel->dns()`

```php
$dns = $cpanel->dns();

$dns->records('example.com');                 // decoded records with their line_index
$dns->records('example.com', 'TXT');          // just one type
$dns->addRecord('example.com', 'www', 'A', '192.0.2.10', 300);
$dns->addRecord('example.com', 'mail', 'CNAME', 'example.com.');
$dns->addRecord('example.com', '@', 'MX', ['10', 'mx.example.com.']);
$dns->editRecord('example.com', 12, 'www', 'A', '192.0.2.20');
$dns->deleteRecord('example.com', 12);
$dns->massEdit('example.com', ['add' => [...], 'edit' => [...], 'remove' => [3, 4]]); // atomic

$dns->enableDkim('example.com');
$dns->installSpf('example.com', 'v=spf1 +a +mx ~all');
$dns->applyDmarc('quarantine', 'example.com');
$dns->validateEmailAuth('example.com');       // SPF, DKIM, DMARC and PTR checks in one go
```

### 🔒 SSL & AutoSSL — `$cpanel->ssl()`

```php
$ssl = $cpanel->ssl();

$ssl->installed();                         // certificates per website, with expiry dates
$ssl->runAutoSsl();                        // get free certificates now
$ssl->autoSslProblems();                   // why a domain couldn't be secured
$ssl->excludeFromAutoSsl('dev.example.com');
$ssl->forceHttps('example.com');           // redirect HTTP to HTTPS
$ssl->install('example.com', $certificate, $privateKey, $caBundle);
$ssl->uninstall('example.com');
```

### 📁 Files — `$cpanel->files()`

```php
$files = $cpanel->files();

$files->list('public_html');
$files->read('public_html', '.htaccess')->data('content');
$files->write('public_html', 'maintenance.html', '<h1>Back soon!</h1>');
$files->upload('public_html', ['/local/path/site.zip']);
$files->extract('public_html/site.zip', 'public_html');
$files->compress(['public_html/uploads'], 'uploads-backup.tar.gz');
$files->createDirectory('public_html', 'uploads');
$files->copy('public_html/a.txt', 'public_html/b.txt');
$files->move('public_html/b.txt', 'public_html/old/b.txt');
$files->chmod('public_html/wp-config.php', '0600');
$files->trash('public_html/old');          // recoverable; restore() brings it back
$files->emptyTrash();
```

### ⏰ Cron jobs — `$cpanel->cron()`

```php
$cpanel->cron()->add('* * * * *', 'cd ~/app && php artisan schedule:run >> /dev/null 2>&1');
$cpanel->cron()->add('@daily', '/home/exampleuser/backup.sh');
$cpanel->cron()->jobs();
$cpanel->cron()->update($lineKey, '0 3 * * *', '/home/exampleuser/backup.sh');
$cpanel->cron()->delete($line);
$cpanel->cron()->setNotificationEmail('alerts@example.com');
```

### 🐘 PHP — `$cpanel->php()`

```php
$cpanel->php()->installedVersions();                        // ea-php81, ea-php82, ea-php83...
$cpanel->php()->setVersion('ea-php83', ['example.com', 'blog.example.com']);
$cpanel->php()->setDirectives('example.com', [
    'memory_limit'        => '512M',
    'upload_max_filesize' => '64M',
]);
```

### 🚀 Git deployment, Node.js & WordPress

```php
// Git Version Control
$cpanel->git()->create('shop', '/home/exampleuser/repositories/shop', 'https://github.com/acme/shop.git');
$cpanel->git()->pull('/home/exampleuser/repositories/shop', 'main');
$cpanel->git()->deploy('/home/exampleuser/repositories/shop');   // runs .cpanel.yml

// Web Apps, cPanel 138+ (containerised Node.js from Git)
$cpanel->webApps()->create('api', 'https://github.com/acme/api.git', 'git', ['parent' => 'example.com']);
$cpanel->webApps()->deploy('api');
$cpanel->webApps()->logs('api');

// Application Manager (Node.js / Python / Ruby via Passenger)
$cpanel->apps()->register('api', 'example.com', 'api', '/api', ['NODE_ENV' => 'production']);

// WordPress Toolkit
$cpanel->wordpress()->install('example.com', 'My New Blog');
$cpanel->wordpress()->sites();
$cpanel->wordpress()->loginUrl($siteId);                   // single-use admin login
```

### 💾 Backups, FTP, redirects, tokens & stats

```php
$cpanel->backups()->createFull('me@example.com');          // full account backup to home dir
$cpanel->backups()->list();
$cpanel->backups()->createWebsiteBackup('example.com');    // newer per-website backups

$cpanel->ftp()->create('deploy@example.com', 'Ftp-Pass1!', null, 500, 'public_html');
$cpanel->ftp()->delete('deploy@example.com');

$cpanel->redirects()->create('example.com', 'https://new-site.com', '/old-page');

$cpanel->tokens()->create('ci-deploy', new DateTime('+90 days'));
$cpanel->tokens()->create('dashboard', null, true);        // read-only token (cPanel 138+)
$cpanel->tokens()->revoke('ci-deploy');

$cpanel->stats()->usage();                                 // disk, bandwidth, mailboxes... vs limits
$cpanel->stats()->diskQuota();
$cpanel->stats()->errors('example.com');                   // recent web server errors
$cpanel->stats()->account();                               // plan, contact email, limits
```

---

## WHM features

### 👥 Accounts — `$whm->accounts()`

```php
$accounts = $whm->accounts();

$accounts->list();                              // all accounts: data('acct')
$accounts->list('acme.com', 'domain');          // search by user, domain, owner, ip or package
$accounts->get('acme');                         // one account: data('acct.0')
$accounts->isUsernameAvailable('acme');
$accounts->create('acme', 'acme.com', 'Str0ng-Pass!', ['plan' => 'starter', 'contactemail' => 'owner@acme.com']);
$accounts->suspend('acme', 'Invoice overdue');
$accounts->unsuspend('acme');
$accounts->suspended();
$accounts->changePassword('acme', 'N3w-Pass!');
$accounts->changePlan('acme', 'business');
$accounts->setDiskQuota('acme', 10240);         // MB
$accounts->setBandwidthLimit('acme', 'unlimited');
$accounts->modify('acme', ['contactemail' => 'new@acme.com', 'MAXPOP' => 100]);
$accounts->ownerOf('acme.com');
$accounts->emailAccounts('acme');
$accounts->databases('acme');
$accounts->diskUsage();
$accounts->loginUrl('acme');                    // one-click cPanel login
$accounts->delete('acme');                      // permanent!
```

### 📦 Packages, 🏪 resellers and 🔑 API tokens

```php
$whm->packages()->list();
$whm->packages()->create('starter', ['quota' => 5120, 'bwlimit' => 51200, 'maxpop' => 10, 'maxsql' => 5]);
$whm->packages()->update('starter', ['maxpop' => 20]);
$whm->packages()->delete('starter');

$whm->resellers()->list();
$whm->resellers()->create('agency');            // give an account reseller rights
$whm->resellers()->setAcl('agency', 'standard');
$whm->resellers()->stats('agency');

$whm->tokens()->create('billing', ['list-accts', 'create-acct', 'suspend-acct'], strtotime('+1 year'), ['203.0.113.0/24']);
$whm->tokens()->list();
$whm->tokens()->revoke('billing');
```

### 🧭 DNS, 🔒 SSL, 🖥️ server and 💾 backups

```php
$whm->dns()->zones();
$whm->dns()->createZone('acme.com', '192.0.2.5');
$whm->dns()->addRecord('acme.com', 'www', 'A', ['address' => '192.0.2.5']);
$whm->dns()->setDefaultDmarc('v=DMARC1; p=quarantine;');

$whm->ssl()->runAutoSsl('acme');                // or runAutoSsl() for every account
$whm->ssl()->autoSslProblems('acme');

$whm->server()->version();
$whm->server()->loadAverage();                  // data('one'), data('five'), data('fifteen')
$whm->server()->diskUsage();
$whm->server()->services();                     // status of httpd, mysql, exim...
$whm->server()->restartService('httpd');
$whm->server()->bandwidth();
$whm->server()->eolPhpSites();                  // websites still on end-of-life PHP

$whm->backups()->dates();
$whm->backups()->usersOn('2026-12-01');
$whm->backups()->restore('acme', '2026-12-01');
```

### ⚡ Batch calls

Run many WHM functions in a single request:

```php
$whm->batch([
    ['suspendacct', ['user' => 'bob', 'reason' => 'Unpaid']],
    ['suspendacct', ['user' => 'amy', 'reason' => 'Unpaid']],
]);
```

---

## Filtering, sorting and pagination

Let the server do the heavy lifting on long lists:

```php
use MHasnainJafri\Cpanel\ListOptions;

$options = ListOptions::make()
    ->filter('email', 'sales', 'contains')
    ->sortBy('diskused', 'numeric', true)       // biggest first
    ->paginate(1, 25);                          // page 1, 25 per page

$page = $cpanel->uapi('Email', 'list_pops_with_disk', $options->forUapi());
$page->pagination();                            // ['total_results' => 130, 'total_pages' => 6, ...]

$accounts = $whm->call('listaccts', ListOptions::make()->filter('plan', 'starter', 'eq')->forWhm());
```

## Calling any API function

Everything in the cPanel and WHM APIs is one call away, even if it has no shortcut method yet:

```php
// cPanel UAPI: https://api.docs.cpanel.net/cpanel/introduction/
$cpanel->uapi('Mysql', 'dump_database_schema', ['dbname' => 'example_app']);

// WHM API 1: https://api.docs.cpanel.net/whm/introduction/
$whm->call('get_featurelists');

// Any UAPI function as any user, through WHM
$whm->uapiAs('acme', 'Email', 'list_pops');

// Legacy cPanel API 2, only for features UAPI doesn't have yet
$cpanel->api2('Cron', 'listcron');
```

## Configuration reference

| Option | Default | Description |
|---|---|---|
| `host` | — | Domain or hostname. A full URL such as `https://server.example.com:2087` also works. |
| `username` | — (`root` for WHM) | cPanel / WHM username |
| `token` | — | API token (recommended) |
| `password` | — | Password login. cPanel 134+ refuses this on port 2083 unless the admin enables it. |
| `port` | `2083` / `2087` | cPanel / WHM port |
| `scheme` | `https` | `http` only for trusted local servers |
| `verify_ssl` | `true` | Set `false` only for a server with a self-signed certificate you trust |
| `timeout` | `30` | Request timeout, in seconds |
| `connect_timeout` | `10` | Connection timeout, in seconds |
| `retries` | `2` | Retries when the server can't be reached (never retried once a request was sent) |
| `retry_delay` | `300` | First retry delay in ms, doubling each time |
| `transport` | cURL | Your own `MHasnainJafri\Cpanel\Http\Transport` implementation |

The v1 positional constructor still works: `new Cpanel($domain, $token, $username, 'https', 2083)`.

## Testing your code

Swap the HTTP layer for a fake and test your app without a real server:

```php
use MHasnainJafri\Cpanel\Http\HttpResponse;
use MHasnainJafri\Cpanel\Http\Transport;

class FakeCpanel implements Transport
{
    public function send(string $method, string $url, array $headers, array $fields, array $options): HttpResponse
    {
        return new HttpResponse(200, json_encode(['status' => 1, 'data' => ['ok' => true], 'errors' => null]));
    }
}

$cpanel = new Cpanel(['host' => 'example.com', 'username' => 'u', 'token' => 't', 'transport' => new FakeCpanel()]);
```

Run the package's own test suite with:

```bash
composer test
```

## Upgrading from v1

Version 2 is a big step up, and your existing code keeps working. Every v1 method (`createPopEmailAccount()`, `listDatabases()`, `callUAPI()`...) is still there and returns the same array as before. Two things to know:

1. **TLS certificates are now verified.** If your server uses a self-signed certificate, set `CPANEL_VERIFY_SSL=false` (or `'verify_ssl' => false`).
2. **Requests are sent as POST,** so passwords no longer end up in server access logs.

See [UPGRADING.md](UPGRADING.md) for the details and how to move to the new API at your own pace.

## Changelog

See [CHANGELOG.md](CHANGELOG.md) for what changed in each release.

## Contributing

Ideas and pull requests are very welcome! See [CONTRIBUTING.md](CONTRIBUTING.md).

## Security

If you discover a security issue, please email mhasnainjafri0099@gmail.com instead of opening a public issue.

## Credits

- [Muhammad Hasnain](https://github.com/MHasnainJafri)
- [Muhammad Anas](https://github.com/MHasnainJafri)
- [All contributors](https://github.com/MHasnainJafri/cpanel/graphs/contributors)

## License

The MIT License (MIT). See [LICENSE.md](LICENSE.md) for details.
