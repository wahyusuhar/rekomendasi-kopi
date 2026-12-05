<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\File;
use Tests\TestCase;

class InterfaceTextTest extends TestCase
{
    public function test_views_do_not_show_references_to_the_requirements_document(): void
    {
        foreach (File::allFiles(resource_path('views')) as $view) {
            $visible = preg_replace('/\{\{--.*?--\}\}/s', '', $view->getContents());

            $this->assertStringNotContainsString('PRD', $visible, $view->getRelativePathname());
        }
    }
}
