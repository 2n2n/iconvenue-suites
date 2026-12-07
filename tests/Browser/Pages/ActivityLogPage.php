<?php

declare(strict_types=1);

namespace Tests\Browser\Pages;

use Laravel\Dusk\Browser;

/**
 * The admin Activity Log: summary figures, filters, module chips and the timeline.
 *
 * @see docs/modules/activity-log.md
 */
class ActivityLogPage extends Page
{
    public function url(): string
    {
        return '/admin/activity-logs';
    }

    public function assert(Browser $browser): void
    {
        $browser->assertPathIs($this->url())
            ->waitForPageToSettle()
            ->assertPresent('@activity-filters')
            ->assertPresent('@activity-list');
    }

    /** @return array<string, string> */
    public function elements(): array
    {
        return [
            '@search' => '[dusk="activity-search"]',
            '@from' => '[dusk="activity-from"]',
            '@to' => '[dusk="activity-to"]',
            '@apply' => '[dusk="activity-apply"]',
        ];
    }

    public function searchFor(Browser $browser, string $term): void
    {
        $browser->clear('@search')
            ->type('@search', $term)
            ->clickAndWaitForReload('@apply')
            ->waitForPageToSettle();
    }

    /** Date inputs are type="date"; set the ISO value directly so the browser locale doesn't matter. */
    public function setDates(Browser $browser, string $from, string $to): void
    {
        $browser->script([
            "document.querySelector('[dusk=\"activity-from\"]').value = '{$from}';",
            "document.querySelector('[dusk=\"activity-to\"]').value = '{$to}';",
        ]);
    }

    public function chooseModule(Browser $browser, string $module): void
    {
        $browser->clickAndWaitForReload("@module-{$module}")
            ->waitForPageToSettle();
    }

    public function toggle(Browser $browser, int $id): void
    {
        $browser->click("@activity-toggle-{$id}");
    }
}
