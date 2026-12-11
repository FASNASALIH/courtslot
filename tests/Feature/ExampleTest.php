<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * Replaces Laravel's default ExampleTest (which expects "/" to return 200).
 * In this project "/" redirects to the bonus reports page.
 */
class ExampleTest extends TestCase
{
    public function test_root_redirects_to_the_reports_page(): void
    {
        $this->get('/')->assertRedirect('/reports');
    }
}
