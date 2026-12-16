<?php

namespace MHasnainJafri\Cpanel;

/**
 * Server-side filtering, sorting and pagination for functions that return lists.
 *
 *     $options = ListOptions::make()
 *         ->filter('email', 'gmail.com', 'contains')
 *         ->sortBy('diskused', 'numeric', true)
 *         ->paginate(1, 25);
 *
 *     $cpanel->uapi('Email', 'list_pops_with_disk', $options->forUapi());
 *     $whm->call('listaccts', $options->forWhm());
 *
 * The response's pagination() method returns the totals.
 */
final class ListOptions
{
    /** @var array<int,array{column:string,term:string,type:string}> */
    private $filters = [];

    /** @var array<int,array{column:string,method:string|null,reverse:bool}> */
    private $sorts = [];

    /** @var array{page:int,size:int}|null */
    private $page;

    /** @var string[] */
    private $columns = [];

    public static function make(): self
    {
        return new self();
    }

    /**
     * Keep rows whose $column matches $term.
     *
     * UAPI types: contains (default), begins, ends, matches (regex), eq, ne, lt, gt, defined, undefined.
     * WHM types:  contains (default), begins, eq, ==, lt, lt_equal, gt, gt_equal.
     */
    public function filter(string $column, string $term, string $type = 'contains'): self
    {
        $this->filters[] = ['column' => $column, 'term' => $term, 'type' => $type];

        return $this;
    }

    /**
     * @param string|null $method lexicographic (default), numeric, numeric_zero_as_max or ipv4.
     *                            Numeric columns must use a numeric method.
     */
    public function sortBy(string $column, ?string $method = null, bool $descending = false): self
    {
        $this->sorts[] = ['column' => $column, 'method' => $method, 'reverse' => $descending];

        return $this;
    }

    /**
     * @param int $page    1-based page number
     * @param int $perPage rows per page
     */
    public function paginate(int $page, int $perPage = 20): self
    {
        $this->page = ['page' => max(1, $page), 'size' => max(1, $perPage)];

        return $this;
    }

    /**
     * Only return these fields (WHM API 1).
     *
     * @param string[] $columns
     */
    public function columns(array $columns): self
    {
        $this->columns = array_values($columns);

        return $this;
    }

    /**
     * Parameters for a cPanel UAPI call.
     *
     * @return array<string,mixed>
     */
    public function forUapi(): array
    {
        $params = [];

        if ($this->filters !== []) {
            $params['api.filter'] = 1;
            foreach ($this->filters as $i => $filter) {
                $suffix = count($this->filters) > 1 ? '_'.$i : '';
                $params['api.filter_column'.$suffix] = $filter['column'];
                $params['api.filter_term'.$suffix] = $filter['term'];
                $params['api.filter_type'.$suffix] = $filter['type'];
            }
        }

        if ($this->sorts !== []) {
            $params['api.sort'] = 1;
            foreach ($this->sorts as $i => $sort) {
                $suffix = count($this->sorts) > 1 ? '_'.$i : '';
                $params['api.sort_column'.$suffix] = $sort['column'];
                $params['api.sort_reverse'.$suffix] = $sort['reverse'] ? 1 : 0;
                if ($sort['method'] !== null) {
                    $params['api.sort_method'.$suffix] = $sort['method'];
                }
            }
        }

        if ($this->page !== null) {
            $params['api.paginate'] = 1;
            $params['api.paginate_size'] = $this->page['size'];
            $params['api.paginate_start'] = ($this->page['page'] - 1) * $this->page['size'] + 1;
        }

        return $params;
    }

    /**
     * Parameters for a WHM API 1 call.
     *
     * @return array<string,mixed>
     */
    public function forWhm(): array
    {
        $params = [];
        $letters = range('a', 'z');

        if ($this->filters !== []) {
            $params['api.filter.enable'] = 1;
            foreach ($this->filters as $i => $filter) {
                $key = 'api.filter.'.$letters[$i % 26];
                $params[$key.'.field'] = $filter['column'];
                $params[$key.'.arg0'] = $filter['term'];
                $params[$key.'.type'] = $filter['type'];
            }
        }

        if ($this->sorts !== []) {
            $params['api.sort.enable'] = 1;
            foreach ($this->sorts as $i => $sort) {
                $key = 'api.sort.'.$letters[$i % 26];
                $params[$key.'.field'] = $sort['column'];
                $params[$key.'.reverse'] = $sort['reverse'] ? 1 : 0;
                if ($sort['method'] !== null) {
                    $params[$key.'.method'] = $sort['method'];
                }
            }
        }

        if ($this->page !== null) {
            $params['api.chunk.enable'] = 1;
            $params['api.chunk.size'] = $this->page['size'];
            $params['api.chunk.start'] = ($this->page['page'] - 1) * $this->page['size'] + 1;
        }

        if ($this->columns !== []) {
            $params['api.columns.enable'] = 1;
            foreach ($this->columns as $i => $column) {
                $params['api.columns.'.$letters[$i % 26]] = $column;
            }
        }

        return $params;
    }
}
