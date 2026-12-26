<?php

namespace SilverStripe\Forms\Tests;

use SilverStripe\Dev\SapphireTest;
use SilverStripe\Forms\TextField;
use SilverStripe\Forms\ToggleCompositeField;

class ToggleCompositeFieldTest extends SapphireTest
{
    private function createField(): ToggleCompositeField
    {
        return ToggleCompositeField::create('MoreDetails', 'More details', [TextField::create('Warranty', 'Warranty')]);
    }

    public function testSchemaDataHoldsTheDefaults(): void
    {
        $data = $this->createField()->getSchemaData();
        $this->assertTrue($data['data']['startClosed']);
        $this->assertSame(3, $data['data']['headingLevel']);
        $this->assertSame('More details', $data['title']);
        $this->assertCount(1, $data['children']);
        $this->assertSame('Warranty', $data['children'][0]['name']);
    }

    public function testSettersChangeTheSchemaData(): void
    {
        $data = $this->createField()->setStartClosed(false)->setHeadingLevel(4)->getSchemaData();
        $this->assertFalse($data['data']['startClosed']);
        $this->assertSame(4, $data['data']['headingLevel']);
    }
}
