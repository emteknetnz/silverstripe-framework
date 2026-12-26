<?php

namespace SilverStripe\Forms\Tests;

use SilverStripe\Dev\CSSContentParser;
use SilverStripe\Dev\SapphireTest;
use SilverStripe\Forms\LiteralField;
use SilverStripe\Forms\SelectionGroup_Item;
use SilverStripe\Forms\SelectionGroup;
use SilverStripe\Forms\TextField;

class SelectionGroupTest extends SapphireTest
{
    public function testFieldHolder()
    {
        $items = [
            new SelectionGroup_Item(
                'one',
                new LiteralField('one', 'one view'),
                'one title'
            ),
            new SelectionGroup_Item(
                'two',
                new LiteralField('two', 'two view'),
                'two title'
            ),
        ];
        $field = new SelectionGroup('MyGroup', $items);
        $parser = new CSSContentParser($field->FieldHolder());
        $listEls = $parser->getBySelector('li');
        $listElOne = $listEls[0];
        $listElTwo = $listEls[1];
        $this->assertEquals('one', (string)$listElOne->label[0]->input[0]['value']);
        $this->assertEquals('two', (string)$listElTwo->label[0]->input[0]['value']);
        $this->assertEquals(' one title', (string)$listElOne->label[0]);
        $this->assertEquals(' two title', (string)$listElTwo->label[0]);
        $this->assertStringContainsString('one view', (string)$listElOne->div);
        $this->assertStringContainsString('two view', (string)$listElTwo->div);
    }

    public function testSelectedFieldHolder()
    {
        $items = [
            new SelectionGroup_Item(
                'one',
                new LiteralField('one', 'one view'),
                'one title'
            ),
            new SelectionGroup_Item(
                'two',
                new LiteralField('two', 'two view'),
                'two title'
            ),
        ];
        $field = new SelectionGroup('MyGroup', $items);
        $field->setValue('two');
        $parser = new CSSContentParser($field->FieldHolder());
        $listEls = $parser->getBySelector('li');
        $listElOne = $listEls[0];
        $listElTwo = $listEls[1];
        $this->assertEquals('one', (string)$listElOne->label[0]->input[0]['value']);
        $this->assertEquals('two', (string)$listElTwo->label[0]->input[0]['value']);
        $this->assertEquals('selected', (string)$listElTwo->attributes()->class);
    }

    public function testLegacyItemsFieldHolder()
    {
        $items = [
            'one' => new LiteralField('one', 'one view'),
            'two' => new LiteralField('two', 'two view'),
        ];
        $field = new SelectionGroup('MyGroup', $items);
        $parser = new CSSContentParser($field->FieldHolder());
        $listEls = $parser->getBySelector('li');
        $listElOne = $listEls[0];
        $listElTwo = $listEls[1];
        $this->assertEquals('one', (string)$listElOne->label[0]->input[0]['value']);
        $this->assertEquals('two', (string)$listElTwo->label[0]->input[0]['value']);
        $this->assertEquals(' one', (string)$listElOne->label[0]);
        $this->assertEquals(' two', (string)$listElTwo->label[0]);
    }

    public function testLegacyItemsFieldHolderWithTitle()
    {
        $items = [
            'one//one title' => new LiteralField('one', 'one view'),
            'two//two title' => new LiteralField('two', 'two view'),
        ];
        $field = new SelectionGroup('MyGroup', $items);
        $parser = new CSSContentParser($field->FieldHolder());
        $listEls = $parser->getBySelector('li');
        $listElOne = $listEls[0];
        $listElTwo = $listEls[1];
        $this->assertEquals('one', (string)$listElOne->label[0]->input[0]['value']);
        $this->assertEquals('two', (string)$listElTwo->label[0]->input[0]['value']);
        $this->assertEquals(' one title', (string)$listElOne->label[0]);
        $this->assertEquals(' two title', (string)$listElTwo->label[0]);
    }

    private function createItemsField(): SelectionGroup
    {
        return new SelectionGroup('Delivery', [
            new SelectionGroup_Item('post', TextField::create('PostCode', 'Post code'), 'By post'),
            new SelectionGroup_Item('pickup', TextField::create('PickupStore', 'Pickup store'), 'Pick up'),
        ]);
    }

    /**
     * @return string[]
     */
    private function leafNames(array $schema): array
    {
        if (!isset($schema['children'])) {
            return [$schema['name']];
        }
        $names = [];
        foreach ($schema['children'] as $child) {
            $names = array_merge($names, $this->leafNames($child));
        }
        return $names;
    }

    public function testSchemaDataHoldsItsItemsAndOneChildPerItem(): void
    {
        $data = $this->createItemsField()->getSchemaData();
        $this->assertSame(
            [['value' => 'post', 'title' => 'By post'], ['value' => 'pickup', 'title' => 'Pick up']],
            $data['data']['items']
        );
        $this->assertCount(2, $data['children']);
        $this->assertSame(['PostCode'], $this->leafNames($data['children'][0]));
        $this->assertSame(['PickupStore'], $this->leafNames($data['children'][1]));
        $this->assertNotNull($data['schemaType']);
        $this->assertNotContains($data['schemaType'], ['Structural', 'StructuralCustom']);
    }

    public function testLegacyItemsSchemaDataTitlesItemsByValueOrTitle(): void
    {
        $field = new SelectionGroup('MyGroup', [
            'one' => new LiteralField('one', 'one view'),
            'two//Two title' => new LiteralField('two', 'two view'),
        ]);
        $this->assertSame(
            [['value' => 'one', 'title' => 'one'], ['value' => 'two', 'title' => 'Two title']],
            $field->getSchemaData()['data']['items']
        );
    }

    public function testSchemaStateValueIsTheSelectedValue(): void
    {
        $field = $this->createItemsField()->setValue('pickup');
        $state = $field->getSchemaState();
        $this->assertSame('pickup', $state['value']);
        $this->assertSame('Delivery', $state['name']);
        $this->assertTrue($field->hasData());
    }
}
