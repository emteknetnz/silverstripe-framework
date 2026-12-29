<?php

namespace SilverStripe\Forms\Tests\HTMLEditor;

use SilverStripe\Dev\SapphireTest;
use SilverStripe\Forms\HTMLEditor\HTMLEditorConfig;
use SilverStripe\Forms\HTMLEditor\TextAreaConfig;

class HTMLEditorConfigMapTest extends SapphireTest
{
    protected $usesDatabase = false;

    public function testAConfigWithoutAFriendlyNameIsNamedByItsIdentifier(): void
    {
        HTMLEditorConfig::set_config('map-test', new TextAreaConfig());
        try {
            $this->assertSame('map-test', HTMLEditorConfig::get_available_configs_map()['map-test']);
        } finally {
            HTMLEditorConfig::set_config('map-test');
        }
    }
}
