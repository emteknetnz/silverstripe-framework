<?php

namespace SilverStripe\Forms\Tests;

use SilverStripe\Control\Controller;
use SilverStripe\Forms\CurrencyField;
use SilverStripe\Forms\DateField;
use SilverStripe\Forms\NumericField;
use SilverStripe\Forms\Schema\FormSchema;
use SilverStripe\Dev\SapphireTest;
use SilverStripe\Forms\FieldList;
use SilverStripe\Forms\Form;
use SilverStripe\Forms\SelectionGroup;
use SilverStripe\Forms\SelectionGroup_Item;
use SilverStripe\Forms\TextField;
use SilverStripe\Forms\Validation\RequiredFieldsValidator;
use SilverStripe\Forms\FormAction;
use SilverStripe\Forms\PopoverField;
use SilverStripe\Forms\FormField;
use LogicException;
use PHPUnit\Framework\Attributes\DataProvider;
use SilverStripe\Forms\HiddenField;
use SilverStripe\Forms\Tests\FormTest\ChildFieldManagerField;

class FormSchemaTest extends SapphireTest
{
    protected function setUp(): void
    {
        parent::setUp();

        // Clear old messages
        $session = Controller::curr()->getRequest()->getSession();
        $session
            ->clear("FormInfo.TestForm.result")
            ->clear("FormInfo.TestForm.data");
    }

    public function testGetSchema()
    {
        $form = new Form(null, 'TestForm', new FieldList(), new FieldList());
        $formSchema = new FormSchema();
        $expected = json_decode(file_get_contents(__DIR__ . '/FormSchemaTest/testGetSchema.json') ?? '', true);
        $schema = $formSchema->getSchema($form);
        $this->assertIsArray($schema);
        $this->assertEquals($expected, $schema);
    }

    public static function provideGetSchemaException(): array
    {
        return [
            'field with component' => [
                'field' => '<HasComponent>',
                'expectException' => false,
            ],
            'field with data type' => [
                'field' => '<HasDataType>',
                'expectException' => false,
            ],
            'field with neither' => [
                'field' => '<None>',
                'expectException' => true,
            ],
        ];
    }

    #[DataProvider('provideGetSchemaException')]
    public function testGetSchemaException(string $field, bool $expectException): void
    {
        $fields = [];
        if ($field === '<HasComponent>') {
            $fields[] = (new FormField('TestField'))->setSchemaComponent('MyPretendComponent');
        } elseif ($field === '<HasDataType>') {
            $fields[] = new class('TestField') extends FormField {
                protected $schemaDataType = FormField::SCHEMA_DATA_TYPE_CUSTOM;
            };
        } elseif ($field === '<None>') {
            $fields[] = new FormField('TestField');
        }
        $form = new Form(null, 'TestForm', new FieldList($fields));
        $formSchema = new FormSchema($form);
        if ($expectException) {
            $this->expectException(LogicException::class);
        } else {
            $this->expectNotToPerformAssertions();
        }
        $formSchema->getSchema($form);
    }

    public function testGetState()
    {
        $form = new Form(null, 'TestForm', new FieldList(), new FieldList());
        $formSchema = new FormSchema();
        $expected = [
            'id' => 'Form_TestForm',
            'fields' => [
                [
                    'id' => 'Form_TestForm_SecurityID',
                    'value' => $form->getSecurityToken()->getValue(),
                    'message' => null,
                    'data' => [],
                    'name' => 'SecurityID',
                ]
            ],
            'messages' => [],
            'notifyUnsavedChanges' => false
        ];
        $state = $formSchema->getState($form);
        $this->assertIsArray($state);
        $this->assertEquals($expected, $state);
    }

    public function testGetStateWithFormMessages()
    {
        $fields = new FieldList();
        $actions = new FieldList();
        $form = new Form(null, 'TestForm', $fields, $actions);
        $form->sessionMessage('All saved', 'good');
        $formSchema = new FormSchema();
        $expected = [
            'id' => 'Form_TestForm',
            'fields' => [
                [
                    'id' => 'Form_TestForm_SecurityID',
                    'value' => $form->getSecurityToken()->getValue(),
                    'data' => [],
                    'message' => null,
                    'name' => 'SecurityID',
                ]
            ],
            'messages' => [[
                'value' => 'All saved',
                'type' => 'good'
            ]],
            'notifyUnsavedChanges' => false
        ];
        $state = $formSchema->getState($form);
        $this->assertIsArray($state);
        $this->assertJsonStringEqualsJsonString(json_encode($expected), json_encode($state));
    }

    public function testGetStateWithFieldValidationErrors()
    {
        $fields = new FieldList(new TextField('Title'));
        $actions = new FieldList();
        $validator = new RequiredFieldsValidator('Title');
        $form = new Form(null, 'TestForm', $fields, $actions, $validator);
        $form->clearMessage();
        $form->loadDataFrom(
            [
            'Title' => null,
            ]
        );
        $this->assertFalse($form->validate()->isValid());
        $formSchema = new FormSchema();
        $expected = [
            'id' => 'Form_TestForm',
            'fields' => [
                [
                    'id' => 'Form_TestForm_Title',
                    'value' => null,
                    'message' =>  [
                        'value' => '"Title" is required',
                        'type' => 'required'
                    ],
                    'data' => [],
                    'name' => 'Title',
                ],
                [
                    'id' => 'Form_TestForm_SecurityID',
                    'value' => $form->getSecurityToken()->getValue(),
                    'message' => null,
                    'data' => [],
                    'name' => 'SecurityID',
                ]
            ],
            'messages' => [],
            'notifyUnsavedChanges' => false
        ];
        $state = $formSchema->getState($form);
        $this->assertIsArray($state);
        $this->assertJsonStringEqualsJsonString(json_encode($expected), json_encode($state));
    }

    public function testGetNestedSchema()
    {
        $form = new Form(
            null,
            'TestForm',
            new FieldList(new TextField("Name")),
            new FieldList(
                (new FormAction("save", "Save"))
                    ->setIcon('save'),
                (new FormAction("cancel", "Cancel"))
                    ->setUseButtonTag(true),
                $pop = new PopoverField(
                    "More options",
                    [
                    new FormAction("publish", "Publish record"),
                    new FormAction("archive", "Archive"),
                    ]
                )
            )
        );
        $formSchema = new FormSchema();
        $expected = json_decode(file_get_contents(__DIR__ . '/FormSchemaTest/testGetNestedSchema.json') ?? '', true);
        $schema = $formSchema->getSchema($form);
        $this->assertIsArray($schema);
        $this->assertEquals($expected, $schema);
    }

    public function testGetNestedState(): void
    {
        $form = new Form(
            null,
            'TestForm',
            new FieldList([
                new TextField("Name", value: 'awawa'),
                (new HiddenField("MyHiddenField", value: 'ooooh'))
                    ->setMessage('Some fancy message'),
                new ChildFieldManagerField([
                    (new TextField('NestedField', value: 'I am nested!'))
                        ->setMessage('This is a nested message.'),
                ]),
            ]),
            new FieldList(
                (new FormAction("save", "Save"))
                    ->setIcon('save'),
                (new FormAction("cancel", "Cancel"))
                    ->setUseButtonTag(true),
                new PopoverField(
                    "More options",
                    [
                        new FormAction("publish", "Publish record"),
                        new FormAction("archive", "Archive"),
                    ]
                )
            )
        );
        $form->disableSecurityToken();
        $formSchema = new FormSchema();
        $expected = json_decode(file_get_contents(__DIR__ . '/FormSchemaTest/testGetNestedState.json') ?? '', true);
        $state = $formSchema->getState($form);
        $this->assertIsArray($state);
        $this->assertEquals($expected, $state);
    }

    /**
     * Test that schema is merged correctly
     */
    public function testMergeSchema()
    {
        $publishAction = FormAction::create('publish', 'Publish');
        $publishAction->setIcon('save');
        $publishAction->setSchemaData(['data' => ['buttonStyle' => 'primary']]);
        $schema = $publishAction->getSchemaData();
        $this->assertEquals(
            [
                'icon' => 'save',
                'buttonStyle' => 'primary',
            ],
            $schema['data']
        );
    }

    public function testGetStateHoldsTheFieldsOfASelectionGroupItem(): void
    {
        $group = new SelectionGroup('Delivery', [
            new SelectionGroup_Item('post', TextField::create('PostCode'), 'By post'),
            new SelectionGroup_Item('pickup', TextField::create('PickupStore'), 'Pick up'),
        ], 'pickup');
        $form = new Form(null, 'TestForm', new FieldList($group), new FieldList());
        $form->loadDataFrom(['PostCode' => '6011', 'PickupStore' => 'Jig store']);
        $values = [];
        foreach ((new FormSchema())->getState($form)['fields'] as $state) {
            $values[$state['name']] = $state['value'];
        }
        $this->assertSame('pickup', $values['Delivery']);
        $this->assertSame('6011', $values['PostCode']);
        $this->assertSame('Jig store', $values['PickupStore']);
    }

    public function testSchemaValidation()
    {
        $form = new Form(
            null,
            'TestForm',
            new FieldList(
                TextField::create("Name")
                    ->setMaxLength(40),
                new DateField("Date"),
                new NumericField("Number"),
                new CurrencyField("Money")
            ),
            new FieldList(),
            new RequiredFieldsValidator('Name')
        );
        $formSchema = new FormSchema();
        $schema = $formSchema->getSchema($form);
        $expected = json_decode(file_get_contents(__DIR__ . '/FormSchemaTest/testSchemaValidation.json') ?? '', true);
        $this->assertIsArray($schema);
        $this->assertEquals($expected, $schema);
    }
}
