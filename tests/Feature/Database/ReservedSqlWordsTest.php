<?php

namespace Tests\Feature\Database;

use App\Support\KpiReport;
use App\Support\RevenueReport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The SQL the app writes by hand, held to the words MySQL and MariaDB keep for
 * themselves.
 *
 * The suite runs on SQLite, which accepts anything as an alias, so a report that
 * aliased `count(*)` as `rows` passed every test here and threw SQLSTATE 42000
 * on her MariaDB: ROWS is a reserved word in MySQL 8 and MariaDB. A green
 * SQLite suite cannot see that class of mistake, so this test reads the raw SQL
 * in the code and asks the same question the other server would.
 *
 * It is a static check on purpose: it needs no second database, it names the
 * file and the word when it fails, and it catches the mistake at the moment the
 * alias is written rather than when somebody opens the page.
 */
class ReservedSqlWordsTest extends TestCase
{
    use RefreshDatabase;

    /**
     * The words MySQL 8 and MariaDB will not take as an identifier unless it is
     * quoted. Taken from the two servers' own reserved-word lists.
     *
     * @var array<int, string>
     */
    private const RESERVED = [
        'accessible', 'add', 'all', 'alter', 'analyze', 'and', 'as', 'asc', 'asensitive',
        'before', 'between', 'bigint', 'binary', 'blob', 'both', 'by', 'call', 'cascade',
        'case', 'change', 'char', 'character', 'check', 'collate', 'column', 'condition',
        'constraint', 'continue', 'convert', 'create', 'cross', 'cube', 'cume_dist',
        'current_date', 'current_time', 'current_timestamp', 'current_user', 'cursor',
        'database', 'databases', 'day_hour', 'day_microsecond', 'day_minute', 'day_second',
        'dec', 'decimal', 'declare', 'default', 'delayed', 'delete', 'dense_rank', 'desc',
        'describe', 'deterministic', 'distinct', 'distinctrow', 'div', 'double', 'drop',
        'dual', 'each', 'else', 'elseif', 'empty', 'enclosed', 'escaped', 'except', 'exists',
        'exit', 'explain', 'false', 'fetch', 'first_value', 'float', 'float4', 'float8',
        'for', 'force', 'foreign', 'from', 'fulltext', 'function', 'generated', 'get',
        'grant', 'group', 'grouping', 'groups', 'having', 'high_priority', 'hour_microsecond',
        'hour_minute', 'hour_second', 'if', 'ignore', 'in', 'index', 'infile', 'inner',
        'inout', 'insensitive', 'insert', 'int', 'int1', 'int2', 'int3', 'int4', 'int8',
        'integer', 'intersect', 'interval', 'into', 'io_after_gtids', 'io_before_gtids', 'is',
        'iterate', 'join', 'json_table', 'key', 'keys', 'kill', 'lag', 'last_value',
        'lateral', 'lead', 'leading', 'leave', 'left', 'like', 'limit', 'linear', 'lines',
        'load', 'localtime', 'localtimestamp', 'lock', 'long', 'longblob', 'longtext', 'loop',
        'low_priority', 'master_bind', 'match', 'maxvalue', 'mediumblob', 'mediumint',
        'mediumtext', 'middleint', 'minute_microsecond', 'minute_second', 'mod', 'modifies',
        'natural', 'not', 'no_write_to_binlog', 'nth_value', 'ntile', 'null', 'numeric',
        'of', 'on', 'optimize', 'optimizer_costs', 'option', 'optionally', 'or', 'order',
        'out', 'outer', 'outfile', 'over', 'partition', 'percent_rank', 'precision',
        'primary', 'procedure', 'purge', 'range', 'rank', 'read', 'reads', 'read_write',
        'real', 'recursive', 'references', 'regexp', 'release', 'rename', 'repeat',
        'replace', 'require', 'resignal', 'restrict', 'return', 'revoke', 'right', 'rlike',
        'row', 'row_number', 'rows', 'schema', 'schemas', 'second_microsecond', 'select',
        'sensitive', 'separator', 'set', 'show', 'signal', 'smallint', 'spatial', 'specific',
        'sql', 'sqlexception', 'sqlstate', 'sqlwarning', 'sql_big_result',
        'sql_calc_found_rows', 'sql_small_result', 'ssl', 'starting', 'stored',
        'straight_join', 'system', 'table', 'terminated', 'then', 'tinyblob', 'tinyint',
        'tinytext', 'to', 'trailing', 'trigger', 'true', 'undo', 'union', 'unique',
        'unlock', 'unsigned', 'update', 'usage', 'use', 'using', 'utc_date', 'utc_time',
        'utc_timestamp', 'values', 'varbinary', 'varchar', 'varcharacter', 'varying',
        'virtual', 'when', 'where', 'while', 'window', 'with', 'write', 'xor', 'year_month',
        'zerofill',
    ];

    public function test_no_hand_written_sql_uses_a_reserved_word_as_an_alias(): void
    {
        $offenders = [];

        foreach ($this->rawSqlFragments() as $where => $fragments) {
            foreach ($fragments as $fragment) {
                preg_match_all('/\bas\s+`?([A-Za-z_][A-Za-z0-9_]*)`?/i', $fragment, $matches);

                foreach ($matches[1] as $alias) {
                    if (in_array(strtolower($alias), self::RESERVED, true)) {
                        $offenders[] = $where.': aliased a column "'.$alias.'", which MySQL and MariaDB reserve';
                    }
                }
            }
        }

        $this->assertSame([], $offenders, implode("\n", $offenders));
    }

    public function test_no_hand_written_sql_leaves_a_reserved_word_unquoted_as_an_identifier(): void
    {
        $offenders = [];

        foreach ($this->rawSqlFragments() as $where => $fragments) {
            foreach ($fragments as $fragment) {
                // Quoted words are fine: the server reads them as names.
                $bare = preg_replace('/`[^`]*`|\'[^\']*\'|"[^"]*"/', ' ', $fragment);

                preg_match_all('/\b([A-Za-z_][A-Za-z0-9_]*)\b/', (string) $bare, $matches);

                foreach (array_unique($matches[1]) as $word) {
                    $lower = strtolower($word);

                    if (in_array($lower, self::RESERVED, true) && ! $this->isSqlSyntax($lower)) {
                        $offenders[] = $where.': "'.$word.'" appears unquoted in hand-written SQL';
                    }
                }
            }
        }

        $this->assertSame([], array_values(array_unique($offenders)), implode("\n", $offenders));
    }

    public function test_the_reports_that_broke_on_mariadb_no_longer_alias_a_count_as_rows(): void
    {
        // The two places her error came from, named here so the guard above
        // cannot quietly stop looking at them.
        foreach ([app_path('Support/KpiReport.php'), app_path('Support/RevenueReport.php')] as $file) {
            $source = file_get_contents($file);

            $this->assertStringNotContainsString('as rows', $source, $file.' aliases a count as rows again');
            $this->assertStringNotContainsString("pluck('rows'", $source, $file.' reads a rows alias again');
        }

        $this->assertTrue(class_exists(KpiReport::class));
        $this->assertTrue(class_exists(RevenueReport::class));
    }

    public function test_the_revenue_report_aliases_its_counts_as_entry_count(): void
    {
        // The query her MariaDB refused: the money still owed, and the money a
        // link let go of, each counting its rows as `rows`. Both count as
        // entry_count now, which no server reserves.
        $source = file_get_contents(app_path('Support/RevenueReport.php'));

        $this->assertStringNotContainsString('as rows', $source);
        $this->assertSame(
            2,
            substr_count($source, "selectRaw('count(*) as entry_count')"),
            'the two count aliases in the revenue report should both read entry_count'
        );
    }

    /**
     * The string arguments of the helpers that write SQL by hand, with the file
     * and line they came from so a failure says where to look.
     *
     * @return array<string, array<int, string>>
     */
    private function rawSqlFragments(): array
    {
        $fragments = [];

        // Every PHP file that can hold hand-written SQL: the application, the
        // migrations and seeders, and the route files, which can carry a query
        // of their own just as easily as a controller can.
        $files = array_merge(
            $this->phpFiles(app_path()),
            $this->phpFiles(database_path()),
            $this->phpFiles(base_path('routes'))
        );

        foreach ($files as $file) {
            $source = file_get_contents($file);

            preg_match_all(
                // The helpers that take a piece of SQL as a string, including the
                // ones that run a whole statement: a count aliased in any of them
                // fails on MariaDB the same way.
                '/(?:selectRaw|whereRaw|havingRaw|orderByRaw|groupByRaw|DB::raw|DB::select|DB::selectOne|DB::scalar)\s*\(\s*([\'"])(.+?)\1/s',
                $source,
                $matches,
                PREG_OFFSET_CAPTURE
            );

            foreach ($matches[2] as $index => $match) {
                $offset = $match[1];
                $line = substr_count(substr($source, 0, $offset), "\n") + 1;
                $fragments[$this->shortPath($file).':'.$line][] = $match[0];
            }
        }

        return $fragments;
    }

    /**
     * @return array<int, string>
     */
    private function phpFiles(string $directory): array
    {
        $files = [];
        $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($directory));

        foreach ($iterator as $file) {
            if ($file->isFile() && $file->getExtension() === 'php') {
                $files[] = $file->getPathname();
            }
        }

        sort($files);

        return $files;
    }

    private function shortPath(string $path): string
    {
        return str_replace(base_path().'/', '', $path);
    }

    /**
     * The reserved words that are also the syntax of the statement itself.
     * They belong in hand-written SQL; what must not happen is using one as a
     * name, which the alias test above covers.
     */
    private function isSqlSyntax(string $word): bool
    {
        return in_array($word, [
            'and', 'as', 'asc', 'between', 'by', 'case', 'desc', 'else', 'end', 'escape',
            'from', 'group', 'having', 'in', 'is', 'join', 'like', 'limit', 'not', 'null',
            'on', 'or', 'order', 'select', 'then', 'when', 'where', 'div', 'mod', 'interval',
            'distinct', 'exists', 'union', 'all', 'any', 'using', 'inner', 'left', 'right',
            'outer', 'cross', 'if', 'current_date', 'current_timestamp', 'true', 'false',
        ], true);
    }
}
