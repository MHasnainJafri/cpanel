<?php

namespace MHasnainJafri\Cpanel;

use Illuminate\Support\Facades\Facade;

/**
 * @method static Response uapi(string $module, string $function, array $params = [])
 * @method static Response api2(string $module, string $function, array $params = [])
 * @method static Modules\Cpanel\Email email()
 * @method static Modules\Cpanel\Mysql mysql()
 * @method static Modules\Cpanel\Postgres postgres()
 * @method static Modules\Cpanel\Domains domains()
 * @method static Modules\Cpanel\Dns dns()
 * @method static Modules\Cpanel\Ssl ssl()
 * @method static Modules\Cpanel\Ftp ftp()
 * @method static Modules\Cpanel\Files files()
 * @method static Modules\Cpanel\Cron cron()
 * @method static Modules\Cpanel\Backups backups()
 * @method static Modules\Cpanel\Php php()
 * @method static Modules\Cpanel\Redirects redirects()
 * @method static Modules\Cpanel\Tokens tokens()
 * @method static Modules\Cpanel\Stats stats()
 * @method static Modules\Cpanel\Git git()
 * @method static Modules\Cpanel\Apps apps()
 * @method static Modules\Cpanel\WebApps webApps()
 * @method static Modules\Cpanel\WordPress wordpress()
 *
 * @see \MHasnainJafri\Cpanel\Cpanel
 */
class CpanelFacade extends Facade
{
    protected static function getFacadeAccessor()
    {
        return Cpanel::class;
    }
}
