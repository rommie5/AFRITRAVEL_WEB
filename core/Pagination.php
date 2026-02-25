<?php

namespace Core;

/**
 * AFRITRAVEL Pagination
 *
 * Wraps a paginated dataset and generates
 * Bootstrap 5-compatible page links.
 */
class Pagination
{
    public readonly int $total;
    public readonly int $perPage;
    public readonly int $currentPage;
    public readonly int $lastPage;
    public readonly int $from;
    public readonly int $to;
    public readonly array $data;

    public function __construct(array $paginated)
    {
        $this->data        = $paginated['data']         ?? [];
        $this->total       = $paginated['total']        ?? 0;
        $this->perPage     = $paginated['per_page']     ?? ITEMS_PER_PAGE;
        $this->currentPage = $paginated['current_page'] ?? 1;
        $this->lastPage    = $paginated['last_page']    ?? 1;
        $this->from        = $paginated['from']         ?? 0;
        $this->to          = $paginated['to']           ?? 0;
    }

    // ──────────────────────────────────────────────
    // Status
    // ──────────────────────────────────────────────

    public function hasPages(): bool
    {
        return $this->lastPage > 1;
    }

    public function hasMorePages(): bool
    {
        return $this->currentPage < $this->lastPage;
    }

    public function onFirstPage(): bool
    {
        return $this->currentPage <= 1;
    }

    public function onLastPage(): bool
    {
        return $this->currentPage >= $this->lastPage;
    }

    // ──────────────────────────────────────────────
    // URLs
    // ──────────────────────────────────────────────

    public function url(int $page): string
    {
        $query         = $_GET;
        $query['page'] = $page;
        return '?' . http_build_query($query);
    }

    public function previousUrl(): ?string
    {
        return $this->onFirstPage() ? null : $this->url($this->currentPage - 1);
    }

    public function nextUrl(): ?string
    {
        return $this->hasMorePages() ? $this->url($this->currentPage + 1) : null;
    }

    // ──────────────────────────────────────────────
    // Render Bootstrap 5 Links
    // ──────────────────────────────────────────────

    public function links(int $window = 2): string
    {
        if (!$this->hasPages()) {
            return '';
        }

        $html  = '<nav aria-label="Page navigation"><ul class="pagination justify-content-center">';

        // Previous
        $html .= $this->onFirstPage()
            ? '<li class="page-item disabled"><span class="page-link">&laquo;</span></li>'
            : '<li class="page-item"><a class="page-link" href="' . e($this->previousUrl()) . '">&laquo;</a></li>';

        // Page numbers
        foreach ($this->pageRange($window) as $page) {
            if ($page === '...') {
                $html .= '<li class="page-item disabled"><span class="page-link">&hellip;</span></li>';
            } elseif ($page === $this->currentPage) {
                $html .= '<li class="page-item active"><span class="page-link">' . $page . '</span></li>';
            } else {
                $html .= '<li class="page-item"><a class="page-link" href="' . e($this->url($page)) . '">' . $page . '</a></li>';
            }
        }

        // Next
        $html .= $this->hasMorePages()
            ? '<li class="page-item"><a class="page-link" href="' . e($this->nextUrl()) . '">&raquo;</a></li>'
            : '<li class="page-item disabled"><span class="page-link">&raquo;</span></li>';

        $html .= '</ul></nav>';

        // Summary
        $html .= '<p class="text-center text-muted small">Showing ' . $this->from . '–' . $this->to . ' of ' . $this->total . ' results</p>';

        return $html;
    }

    // ──────────────────────────────────────────────
    // JSON / Array
    // ──────────────────────────────────────────────

    public function toArray(): array
    {
        return [
            'data'         => $this->data,
            'total'        => $this->total,
            'per_page'     => $this->perPage,
            'current_page' => $this->currentPage,
            'last_page'    => $this->lastPage,
            'from'         => $this->from,
            'to'           => $this->to,
        ];
    }

    // ──────────────────────────────────────────────
    // Internal: build page range with ellipsis
    // ──────────────────────────────────────────────

    private function pageRange(int $window): array
    {
        $pages = [];
        $start = max(1, $this->currentPage - $window);
        $end   = min($this->lastPage, $this->currentPage + $window);

        if ($start > 1) {
            $pages[] = 1;
            if ($start > 2) $pages[] = '...';
        }

        for ($i = $start; $i <= $end; $i++) {
            $pages[] = $i;
        }

        if ($end < $this->lastPage) {
            if ($end < $this->lastPage - 1) $pages[] = '...';
            $pages[] = $this->lastPage;
        }

        return $pages;
    }
}