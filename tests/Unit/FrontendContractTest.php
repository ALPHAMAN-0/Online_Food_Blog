<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

// The JavaScript finds page elements by id / class. If a view renames one,
// the button silently stops working (this happened with the menu-item review
// "Delete" buttons: the view said del_review, the JS looked for del-review).
final class FrontendContractTest extends TestCase
{
    private static function views(): string
    {
        $html = '';
        foreach (glob(dirname(__DIR__, 2) . '/MVC/views/*/*.php') as $f) {
            $html .= file_get_contents($f);
        }
        return $html;
    }

    private static function jsMatches(string $pattern): array
    {
        $found = [];
        foreach (glob(dirname(__DIR__, 2) . '/MVC/public/js/*.js') as $f) {
            preg_match_all($pattern, file_get_contents($f), $m);
            foreach ($m[1] as $name) {
                $found[$name][] = basename($f);
            }
        }
        ksort($found);
        return $found;
    }

    public function testEveryIdTheJavascriptUsesExistsInAView(): void
    {
        $views = self::views();
        $ids = self::jsMatches("/getElementById\\('([A-Za-z0-9_-]+)'\\)/");
        $this->assertNotEmpty($ids);
        foreach ($ids as $id => $files) {
            $this->assertStringContainsString("id=\"$id\"", $views, "#$id is used by " . implode(', ', $files) . ' but no view renders it');
        }
    }

    public function testEveryButtonClassTheJavascriptHandlesExistsInAView(): void
    {
        $views = self::views();
        $classes = self::jsMatches("/classList\\.contains\\('([A-Za-z0-9_-]+)'\\)/");
        $this->assertNotEmpty($classes);
        foreach ($classes as $class => $files) {
            $this->assertMatchesRegularExpression('/class="[^"]*\b' . preg_quote($class, '/') . '\b/', $views,
                ".$class is handled by " . implode(', ', $files) . ' but no view renders it');
        }
    }

    public function testEveryScriptAViewLoadsExists(): void
    {
        preg_match_all("/asset\\('js\\/([a-z_]+\\.js)'\\)/", self::views() . file_get_contents(dirname(__DIR__, 2) . '/MVC/views/layouts/footer.php'), $m);
        $this->assertNotEmpty($m[1]);
        foreach (array_unique($m[1]) as $js) {
            $this->assertFileExists(dirname(__DIR__, 2) . "/MVC/public/js/$js");
        }
    }

    public function testDeleteActionsAreFormsNotLinks(): void
    {
        // a plain <a href=".../delete/..."> could be triggered from another site
        $this->assertDoesNotMatchRegularExpression('#<a [^>]*href="[^"]*/delete/#', self::views());
    }
}
