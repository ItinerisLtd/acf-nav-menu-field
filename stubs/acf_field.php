<?php

declare(strict_types=1);

/**
 * Minimal stand-in for ACF's base class, which exposes the properties the field sets and calls initialize().
 */
class acf_field
{
    public string $name = '';

    public string $label = '';

    public string $description = '';

    public string $category = 'basic';

    public bool $show_in_rest = true;

    /** @var array<string, mixed> */
    public array $defaults = [];

    /** @var array<string, bool> */
    public array $supports = ['escaping_html' => false, 'required' => true];

    public function __construct()
    {
        $this->initialize();
    }

    public function initialize(): void
    {
    }
}
