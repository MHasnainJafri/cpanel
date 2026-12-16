<?php

namespace MHasnainJafri\Cpanel\Modules\Whm;

use MHasnainJafri\Cpanel\Response;

/**
 * One-click login ("single sign-on") sessions.
 */
class Sessions extends Module
{
    /**
     * Create a temporary login session. The login URL is in data('url').
     *
     * @param string              $service cpaneld, webmaild or whostmgrd
     * @param array<string,mixed> $options app (open a page, e.g. "Email_Accounts"), locale, preferred_domain...
     */
    public function create(string $user, string $service = 'cpaneld', array $options = []): Response
    {
        return $this->call('create_user_session', ['user' => $user, 'service' => $service] + $options);
    }
}
