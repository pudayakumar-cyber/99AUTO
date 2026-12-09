<?php

namespace Tests\Unit;

use App\Helpers\Helper;
use App\Support\SqlQueryProfiler;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;

class StorefrontQueryOptimizationTest extends TestCase
{
    public function test_menu_page_ids_are_collected_recursively_and_deduplicated(): void
    {
        $method = new ReflectionMethod(Helper::class, 'collectMenuPageIds');
        $method->setAccessible(true);

        $ids = $method->invoke(null, [
            ['type' => 'home'],
            [
                'type' => '12',
                'children' => [
                    ['type' => 27],
                    ['type' => '12'],
                    ['type' => 'contact'],
                ],
            ],
            ['type' => 0],
        ]);

        $this->assertSame([12, 27], $ids);
    }

    public function test_price_rendering_queries_eager_load_attribute_options(): void
    {
        $catalogController = file_get_contents(
            __DIR__.'/../../app/Http/Controllers/Front/CatalogController.php'
        );
        $frontendController = file_get_contents(
            __DIR__.'/../../app/Http/Controllers/Front/FrontendController.php'
        );

        $this->assertStringContainsString("'attributes.options:id,attribute_id,price'", $catalogController);
        $this->assertStringContainsString("'attributes.options:id,attribute_id,price'", $frontendController);
    }

    public function test_profiler_removes_literals_from_sql_templates(): void
    {
        $profiler = new SqlQueryProfiler();
        $normalized = $profiler->normalizeSql(
            "select * from `users` where `email` = 'person@example.test' and `id` = 123"
        );

        $this->assertSame("select * from `users` where `email` = '?' and `id` = ?", $normalized);
        $this->assertStringNotContainsString('person@example.test', $normalized);
        $this->assertStringNotContainsString('123', $normalized);

        $doubleQuoted = $profiler->normalizeSql(
            'select * from `users` where `email` = "person@example.test"'
        );

        $this->assertStringNotContainsString('person@example.test', $doubleQuoted);
    }

    public function test_profiler_registers_a_laravel_compatible_listener_closure(): void
    {
        $provider = file_get_contents(
            __DIR__.'/../../app/Providers/AppServiceProvider.php'
        );

        $this->assertStringContainsString('DB::listen(function', $provider);
        $this->assertStringNotContainsString("DB::listen([\$profiler, 'record'])", $provider);
    }

    public function test_missing_page_uses_a_distinct_sentinel_in_both_lookup_paths(): void
    {
        $helper = file_get_contents(__DIR__.'/../../app/Helpers/Helper.php');

        $this->assertStringContainsString(': false;', $helper);
        $this->assertStringContainsString('$slug = $page ? $page->slug : false;', $helper);
        $this->assertStringContainsString('$slug !== false', $helper);
    }
}
