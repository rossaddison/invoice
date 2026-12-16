<?php

declare(strict_types=1);

namespace App\Invoice\Client;

/**
 * The tables on a client's page: the quotes and the invoices, each "all" plus
 * one per status, and what each needs to page on its own. They share one URL,
 * so each table has its own page parameter and its own element id.
 */
final class ClientTables
{
    public const string QUOTE = 'quote';
    public const string INVOICE = 'invoice';

    private const string ID_PREFIX = 'client-';
    private const string PAGE_SUFFIX = '_page';

    /**
     * Table key => kind and status (null: every status).
     *
     * @var array<string, array{0: string, 1: int|null}>
     */
    private const array TABLES = [
        'quote_table' => [self::QUOTE, null],
        'quote_draft_table' => [self::QUOTE, 1],
        'quote_sent_table' => [self::QUOTE, 2],
        'quote_viewed_table' => [self::QUOTE, 3],
        'quote_approved_table' => [self::QUOTE, 4],
        'quote_rejected_table' => [self::QUOTE, 5],
        'quote_cancelled_table' => [self::QUOTE, 6],
        'invoice_table' => [self::INVOICE, null],
        'invoice_draft_table' => [self::INVOICE, 1],
        'invoice_sent_table' => [self::INVOICE, 2],
        'invoice_viewed_table' => [self::INVOICE, 3],
        'invoice_paid_table' => [self::INVOICE, 4],
        'invoice_overdue_table' => [self::INVOICE, 5],
        'invoice_unpaid_table' => [self::INVOICE, 6],
        'invoice_reminder_sent_table' => [self::INVOICE, 7],
        'invoice_seven_day_table' => [self::INVOICE, 8],
        'invoice_legal_claim_table' => [self::INVOICE, 9],
        'invoice_judgement_table' => [self::INVOICE, 10],
        'invoice_officer_table' => [self::INVOICE, 11],
        'invoice_credit_table' => [self::INVOICE, 12],
        'invoice_written_off_table' => [self::INVOICE, 13],
    ];

    /**
     * @return list<string>
     */
    public static function keys(): array
    {
        return array_keys(self::TABLES);
    }

    public static function has(string $key): bool
    {
        return isset(self::TABLES[$key]);
    }

    public static function kind(string $key): string
    {
        return self::TABLES[$key][0] ?? '';
    }

    public static function status(string $key): ?int
    {
        return self::TABLES[$key][1] ?? null;
    }

    /** The view that renders the table. */
    public static function view(string $key): string
    {
        return self::QUOTE === self::kind($key)
            ? '//invoice/quote/partial_quote_table'
            : '//invoice/inv/partial_inv_table';
    }

    /** The query parameter that holds this table's page. */
    public static function pageParameter(string $key): string
    {
        return $key . self::PAGE_SUFFIX;
    }

    /** The id of the element around the table: the target of its pager. */
    public static function containerId(string $key): string
    {
        return self::ID_PREFIX . $key;
    }

    /** The table an htmx request names as its target, or null. */
    public static function keyFromTarget(string $target): ?string
    {
        if (!str_starts_with($target, self::ID_PREFIX)) {
            return null;
        }
        $key = substr($target, strlen(self::ID_PREFIX));
        return self::has($key) ? $key : null;
    }

    /**
     * The page each table is on, as the query holds them: null for a table
     * with no page parameter, or one that is not a whole number.
     *
     * @param array<array-key, array|string> $query
     * @return array<string, string|null> page parameter => page
     */
    public static function pagesIn(array $query): array
    {
        $pages = [];
        foreach (self::keys() as $key) {
            $name = self::pageParameter($key);
            $asked = $query[$name] ?? null;
            $pages[$name] = is_string($asked) && ctype_digit($asked)
                ? $asked : null;
        }
        return $pages;
    }

    /**
     * The pages of every table but this one, kept in the links of this
     * table's pager so that following one leaves the others where they are.
     *
     * @param array<array-key, array|string> $query
     * @return array<string, string|null>
     */
    public static function carried(array $query, string $key): array
    {
        $pages = self::pagesIn($query);
        unset($pages[self::pageParameter($key)]);
        return $pages;
    }

    /**
     * The query of an address, as the address bar had it.
     *
     * @return array<array-key, array|string>
     */
    public static function queryOf(string $address): array
    {
        $parsed = [];
        parse_str((string) parse_url($address, PHP_URL_QUERY), $parsed);
        /** @var array<array-key, array|string> $query */
        $query = $parsed;
        return $query;
    }

    /** The address bar's path, or the fallback when it has none. */
    public static function pathOf(string $address, string $fallback): string
    {
        $path = parse_url($address, PHP_URL_PATH);
        return is_string($path) && '' !== $path ? $path : $fallback;
    }

    /**
     * The pages after a click on one table's pager: the other tables as the
     * address bar had them, this table as the clicked link asks.
     *
     * @param array<array-key, array|string> $current the address bar's query
     * @param array<array-key, array|string> $clicked the clicked link's query
     * @return array<string, string>
     */
    public static function clickedPages(
        array $current,
        array $clicked,
        string $key,
    ): array {
        $pages = self::carried($current, $key);
        $own = self::pageParameter($key);
        $pages[$own] = self::pagesIn($clicked)[$own];
        return array_filter($pages, is_string(...));
    }

    /**
     * The page the query asks for, kept between the first page and the last
     * page that the rows fill, so a stale link shows the last page, not an
     * error.
     *
     * @param array<array-key, array|string> $query
     * @return positive-int
     */
    public static function pageFrom(
        array $query,
        string $key,
        int $total,
        int $pageSize,
    ): int {
        $name = self::pageParameter($key);
        $page = isset($query[$name])
            && is_string($query[$name])
            && ctype_digit($query[$name])
            ? (int) $query[$name] : 1;
        $last = max(1, (int) ceil($total / max(1, $pageSize)));
        return max(1, min($page, $last));
    }
}
