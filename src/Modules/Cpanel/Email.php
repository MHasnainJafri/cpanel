<?php

namespace MHasnainJafri\Cpanel\Modules\Cpanel;

use MHasnainJafri\Cpanel\Response;

/**
 * Mailboxes, forwarders, autoresponders and mail settings (UAPI "Email").
 *
 * Addresses can be passed whole ("hello@example.com") or as a local part plus domain.
 */
class Email extends Module
{
    /**
     * List mailboxes. Pass a domain to limit the list, and $withDisk for usage figures.
     */
    public function accounts(?string $domain = null, bool $withDisk = false): Response
    {
        if ($domain === null && ! $withDisk) {
            return $this->uapi('Email', 'list_pops');
        }

        return $this->uapi('Email', 'list_pops_with_disk', ['domain' => $domain, 'no_disk' => $withDisk ? null : 1]);
    }

    public function count(): Response
    {
        return $this->uapi('Email', 'count_pops');
    }

    /**
     * Create a mailbox.
     *
     * @param int|string|null       $quota  megabytes; 0 or "unlimited" for no limit
     * @param array<string,mixed>   $extra  any other add_pop parameter, e.g. ['send_welcome_email' => 1]
     */
    public function create(string $email, string $password, $quota = null, ?string $domain = null, array $extra = []): Response
    {
        [$local, $domain] = self::splitEmail($email, $domain);

        return $this->uapi('Email', 'add_pop', [
            'email' => $local,
            'password' => $password,
            'domain' => $domain,
            'quota' => $quota,
        ] + $extra);
    }

    public function delete(string $email, ?string $domain = null): Response
    {
        [$local, $domain] = self::splitEmail($email, $domain);

        return $this->uapi('Email', 'delete_pop', ['email' => $local, 'domain' => $domain]);
    }

    public function changePassword(string $email, string $password, ?string $domain = null): Response
    {
        [$local, $domain] = self::splitEmail($email, $domain);

        return $this->uapi('Email', 'passwd_pop', ['email' => $local, 'password' => $password, 'domain' => $domain]);
    }

    /**
     * @param int|string $quota megabytes; 0 or "unlimited" for no limit
     */
    public function setQuota(string $email, $quota, ?string $domain = null): Response
    {
        [$local, $domain] = self::splitEmail($email, $domain);

        return $this->uapi('Email', 'edit_pop_quota', ['email' => $local, 'domain' => $domain, 'quota' => $quota]);
    }

    public function quota(string $email, ?string $domain = null): Response
    {
        [$local, $domain] = self::splitEmail($email, $domain);

        return $this->uapi('Email', 'get_pop_quota', ['email' => $local, 'domain' => $domain]);
    }

    public function diskUsage(string $email, ?string $domain = null): Response
    {
        [$local, $domain] = self::splitEmail($email, $domain);

        return $this->uapi('Email', 'get_disk_usage', ['user' => $local, 'domain' => $domain]);
    }

    public function suspendLogin(string $email): Response
    {
        return $this->uapi('Email', 'suspend_login', ['email' => $email]);
    }

    public function unsuspendLogin(string $email): Response
    {
        return $this->uapi('Email', 'unsuspend_login', ['email' => $email]);
    }

    public function suspendIncoming(string $email): Response
    {
        return $this->uapi('Email', 'suspend_incoming', ['email' => $email]);
    }

    public function unsuspendIncoming(string $email): Response
    {
        return $this->uapi('Email', 'unsuspend_incoming', ['email' => $email]);
    }

    public function deleteHeldMessages(string $email): Response
    {
        return $this->uapi('Email', 'delete_held_messages', ['email' => $email]);
    }

    /**
     * Email the mail-client configuration for $account to $to.
     */
    public function sendClientSettings(string $account, string $to): Response
    {
        return $this->uapi('Email', 'dispatch_client_settings', ['account' => $account, 'to' => $to]);
    }

    /**
     * Check a mailbox password without logging in.
     */
    public function verifyPassword(string $email, string $password): Response
    {
        return $this->uapi('Email', 'verify_password', ['email' => $email, 'password' => $password]);
    }

    /**
     * Start a Webmail session for a mailbox without its password.
     *
     * To log the visitor in, POST "session=<session>" to the returned "action" URL
     * (for example from an auto-submitting HTML form). Returns null on failure.
     *
     * @return array{action:string,session:string}|null
     */
    public function webmailLogin(string $email): ?array
    {
        [$local, $domain] = self::splitEmail($email);

        $response = $this->uapi('Session', 'create_webmail_session_for_mail_user', ['login' => $local, 'domain' => $domain]);
        $session = $response->data('session');
        $token = $response->data('token');
        $hostname = $response->data('hostname');

        if ($response->failed() || ! is_string($session) || ! is_string($token)) {
            return null;
        }

        if (! is_string($hostname) || $hostname === '') {
            $connection = $this->cpanel->connection();
            $hostname = $connection !== null ? $connection->host() : (string) $domain;
        }

        return ['action' => sprintf('https://%s:2096%s/login', $hostname, $token), 'session' => $session];
    }

    /**
     * Mark mail with a SpamAssassin score at or above $score as spam (default 5).
     */
    public function setSpamThreshold(float $score = 5.0, ?string $email = null): Response
    {
        return $this->uapi('Email', 'add_spam_filter', ['required_score' => $score, 'account' => $email]);
    }

    // ------------------------------------------------------------- MX records

    public function mxRecords(?string $domain = null): Response
    {
        return $this->uapi('Email', 'list_mxs', ['domain' => $domain]);
    }

    public function addMx(string $domain, string $exchanger, int $priority = 10): Response
    {
        return $this->uapi('Email', 'add_mx', ['domain' => $domain, 'exchanger' => $exchanger, 'priority' => $priority]);
    }

    public function deleteMx(string $domain, string $exchanger, int $priority): Response
    {
        return $this->uapi('Email', 'delete_mx', ['domain' => $domain, 'exchanger' => $exchanger, 'priority' => $priority]);
    }

    /**
     * Domains that can receive mail on this account.
     */
    public function domains(): Response
    {
        return $this->uapi('Email', 'list_mail_domains');
    }

    // ------------------------------------------------------------- forwarders

    public function forwarders(?string $domain = null): Response
    {
        return $this->uapi('Email', 'list_forwarders', ['domain' => $domain]);
    }

    /**
     * Forward mail for $email to $destination (another address).
     */
    public function addForwarder(string $email, string $destination): Response
    {
        [$local, $domain] = self::splitEmail($email);

        return $this->uapi('Email', 'add_forwarder', [
            'domain' => $domain,
            'email' => $local,
            'fwdopt' => 'fwd',
            'fwdemail' => $destination,
        ]);
    }

    public function deleteForwarder(string $email, string $destination): Response
    {
        return $this->uapi('Email', 'delete_forwarder', ['address' => $email, 'forwarder' => $destination]);
    }

    public function domainForwarders(?string $domain = null): Response
    {
        return $this->uapi('Email', 'list_domain_forwarders', ['domain' => $domain]);
    }

    /**
     * Forward all mail for $domain to the same addresses at $destinationDomain.
     */
    public function addDomainForwarder(string $domain, string $destinationDomain): Response
    {
        return $this->uapi('Email', 'add_domain_forwarder', ['domain' => $domain, 'destdomain' => $destinationDomain]);
    }

    public function deleteDomainForwarder(string $domain): Response
    {
        return $this->uapi('Email', 'delete_domain_forwarder', ['domain' => $domain]);
    }

    // ------------------------------------------------------------- autoresponders

    public function autoresponders(string $domain): Response
    {
        return $this->uapi('Email', 'list_auto_responders', ['domain' => $domain]);
    }

    /**
     * Create or replace an autoresponder.
     *
     * @param array<string,mixed> $options from, is_html, interval (hours), start, stop (unix time), charset
     */
    public function addAutoresponder(string $email, string $subject, string $body, array $options = []): Response
    {
        [$local, $domain] = self::splitEmail($email);

        return $this->uapi('Email', 'add_auto_responder', array_merge([
            'email' => $local,
            'domain' => $domain,
            'from' => $options['from'] ?? $email,
            'subject' => $subject,
            'body' => $body,
            'is_html' => 0,
            'interval' => 8,
        ], $options));
    }

    public function deleteAutoresponder(string $email): Response
    {
        return $this->uapi('Email', 'delete_auto_responder', ['email' => $email]);
    }
}
