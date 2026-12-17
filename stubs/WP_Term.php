<?php

declare(strict_types=1);

/**
 * Minimal stand-in for WordPress' term class.
 */
final class WP_Term
{
    public int $term_id = 0;

    public string $name = '';

    public string $slug = '';

    public int $count = 0;
}
