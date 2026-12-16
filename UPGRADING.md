# Upgrading

## From 1.x to 2.0

Version 2 rebuilds the package around a framework-agnostic core, adds WHM support and 27 feature modules, and keeps your v1 code working.

### What keeps working

- `new Cpanel()` (reads Laravel config or `CPANEL_*` environment variables) and `new Cpanel($domain, $token, $username, $protocol, $port)`.
- Every v1 method, with the same name, arguments and **array return value**:
  `getCpanelDiskQuotaInfo()`, `getCpanelStatsBarStats()`, `createPopEmailAccount()`, `getPopEmailCount()`,
  `deleteHeldMessages()`, `deletePopEmailAccount()`, `dispatchClientSettings()`, `editMailboxQuota()`,
  `createSubDomain()`, `createDatabase()`, `deleteDatabase()`, `listDatabases()`, `createDatabaseUser()`,
  `deleteDatabaseUser()`, `setAllPrivilegesOnDatabase()`, `callUAPI()` and `CpanelApi()`.
  Check `$result['status'] === 'success'` and read `$result['data']` exactly as before.
- The `Cpanel` facade and the published `config/cpanel.php`.

### What changed

1. **TLS certificates are verified.** v1 silently disabled certificate checks. If your server uses a
   self-signed certificate, opt out explicitly:

   ```dotenv
   CPANEL_VERIFY_SSL=false
   ```

   or `new Cpanel(['host' => ..., 'verify_ssl' => false])`.

2. **Requests use POST instead of GET**, so passwords and other values are no longer written to the
   server's access logs. cPanel accepts both.

3. **The API token is no longer included in the returned array.** `curl_response.headers` now shows
   `Authorization: [hidden]`.

4. **The package no longer requires Laravel.** It needs only PHP 7.4+ and ext-curl. Laravel integration is
   still automatic.

5. **Failed calls give clearer error messages.** `errors` is now a flat list of strings.

### Moving to the new API (optional, at your own pace)

| v1 | v2 |
|---|---|
| `createPopEmailAccount($email, $pw)` | `email()->create($email, $pw)` |
| `deletePopEmailAccount($email)` | `email()->delete($email)` |
| `editMailboxQuota($user, $domain, $mb)` | `email()->setQuota("$user@$domain", $mb)` |
| `getPopEmailCount()` | `email()->count()` |
| `deleteHeldMessages($email)` | `email()->deleteHeldMessages($email)` |
| `dispatchClientSettings($to, $account)` | `email()->sendClientSettings($account, $to)` |
| `createSubDomain($sub, $root, $dir)` | `domains()->createSubdomain($sub, $root, $dir)` |
| `createDatabase($name)` | `mysql()->createDatabase($name)` |
| `deleteDatabase($name)` | `mysql()->deleteDatabase($name)` |
| `listDatabases()` | `mysql()->databases()` |
| `createDatabaseUser($user, $pw)` | `mysql()->createUser($user, $pw)` |
| `deleteDatabaseUser($user)` | `mysql()->deleteUser($user)` |
| `setAllPrivilegesOnDatabase($user, $db)` | `mysql()->grant($user, $db)` |
| `getCpanelDiskQuotaInfo()` | `stats()->diskQuota()` |
| `getCpanelStatsBarStats($display)` | `stats()->statsBar($display)` |
| `callUAPI($module, $function, $params)` | `uapi($module, $function, $params)` |

The new methods return a `Response` object:

```php
// v1
$result = $cpanel->createDatabase('example_app');
if ($result['status'] === 'success') { ... } else { $errors = $result['errors']; }

// v2
$response = $cpanel->mysql()->createDatabase('example_app');
if ($response->successful()) { ... } else { $errors = $response->errors(); }
```
