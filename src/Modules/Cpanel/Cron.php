<?php

namespace MHasnainJafri\Cpanel\Modules\Cpanel;

use MHasnainJafri\Cpanel\Response;

/**
 * Cron jobs. cPanel has no UAPI module for cron yet, so this uses cPanel API 2.
 */
class Cron extends Module
{
    public function jobs(): Response
    {
        return $this->api2('Cron', 'listcron');
    }

    /**
     * Add a job from a standard five-field schedule:
     *
     *     $cpanel->cron()->add('*\/5 * * * *', 'php ~/artisan schedule:run >> /dev/null 2>&1');
     */
    public function add(string $schedule, string $command): Response
    {
        return $this->api2('Cron', 'add_line', self::schedule($schedule) + ['command' => $command]);
    }

    /**
     * Replace a job, identified by the "linekey" returned by jobs().
     */
    public function update(string $lineKey, string $schedule, string $command): Response
    {
        return $this->api2('Cron', 'edit_line', ['linekey' => $lineKey] + self::schedule($schedule) + ['command' => $command]);
    }

    /**
     * Remove a job by its line number (the "line" field returned by jobs()).
     */
    public function delete(int $line): Response
    {
        return $this->api2('Cron', 'remove_line', ['line' => $line]);
    }

    /**
     * Where cron sends job output.
     */
    public function notificationEmail(): Response
    {
        return $this->api2('Cron', 'get_email');
    }

    public function setNotificationEmail(string $email): Response
    {
        return $this->api2('Cron', 'set_email', ['email' => $email]);
    }

    /**
     * @return array{minute:string,hour:string,day:string,month:string,weekday:string}
     */
    private static function schedule(string $expression): array
    {
        $aliases = [
            '@yearly' => '0 0 1 1 *',
            '@annually' => '0 0 1 1 *',
            '@monthly' => '0 0 1 * *',
            '@weekly' => '0 0 * * 0',
            '@daily' => '0 0 * * *',
            '@midnight' => '0 0 * * *',
            '@hourly' => '0 * * * *',
        ];

        $expression = $aliases[strtolower(trim($expression))] ?? $expression;
        $parts = preg_split('/\s+/', trim($expression));

        if (! is_array($parts) || count($parts) !== 5) {
            throw new \InvalidArgumentException(sprintf('"%s" is not a five-field cron schedule.', $expression));
        }

        return array_combine(['minute', 'hour', 'day', 'month', 'weekday'], $parts);
    }
}
