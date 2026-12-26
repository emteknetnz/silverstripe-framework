<?php

namespace SilverStripe\Forms\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use SilverStripe\Core\Config\Config;
use SilverStripe\Dev\SapphireTest;
use SilverStripe\Forms\CurrencyField;
use SilverStripe\Forms\CurrencyField_Disabled;
use SilverStripe\Forms\CurrencyField_Readonly;
use SilverStripe\Forms\Validation\RequiredFieldsValidator;
use SilverStripe\ORM\FieldType\DBCurrency;

class CurrencyFieldTest extends SapphireTest
{

    public function testValidate()
    {
        $f = new CurrencyField('TestField');
        //tests with default currency symbol setting
        $f->setValue('123.45');
        $this->assertTrue(
            $f->validate()->isValid()
        );
        $f->setValue('-123.45');
        $this->assertTrue(
            $f->validate()->isValid()
        );
        $f->setValue('$123.45');
        $this->assertTrue(
            $f->validate()->isValid()
        );
        $f->setValue('-$123.45');
        $this->assertTrue(
            $f->validate()->isValid()
        );
        $f->setValue('$-123.45');
        $this->assertTrue(
            $f->validate()->isValid()
        );
        $f->setValue('324511434634');
        $this->assertTrue(
            $f->validate()->isValid()
        );
        $f->setValue('test$1.23test');
        $this->assertTrue(
            $f->validate()->isValid()
        );
        $f->setValue('$test');
        $this->assertTrue(
            $f->validate()->isValid()
        );
        //tests with updated currency symbol setting
        DBCurrency::config()->set('currency_symbol', '€');
        $f->setValue('123.45');
        $this->assertTrue(
            $f->validate()->isValid()
        );
        $f->setValue('-123.45');
        $this->assertTrue(
            $f->validate()->isValid()
        );
        $f->setValue('€123.45');
        $this->assertTrue(
            $f->validate()->isValid()
        );
        $f->setValue('-€123.45');
        $this->assertTrue(
            $f->validate()->isValid()
        );
        $f->setValue('€-123.45');
        $this->assertTrue(
            $f->validate()->isValid()
        );
        $f->setValue('324511434634');
        $this->assertTrue(
            $f->validate()->isValid()
        );
        $f->setValue('test€1.23test');
        $this->assertTrue(
            $f->validate()->isValid()
        );
        $f->setValue('€test');
        $this->assertTrue(
            $f->validate()->isValid()
        );
    }

    public function testSetValue()
    {
        $f = new CurrencyField('TestField');
        //tests with default currency symbol setting
        $f->setValue('123.45');
        $this->assertEquals(
            $f->getFormattedValue(),
            '$123.45'
        );
        $f->setValue('-123.45');
        $this->assertEquals(
            $f->getFormattedValue(),
            '$-123.45'
        );
        $f->setValue('$1');
        $this->assertEquals(
            $f->getFormattedValue(),
            '$1.00'
        );
        $f->setValue('$2.5');
        $this->assertEquals(
            $f->getFormattedValue(),
            '$2.50'
        );
        $f->setValue('$2500000.13');
        $this->assertEquals(
            $f->getFormattedValue(),
            '$2,500,000.13'
        );
        $f->setValue('$2.50000013');
        $this->assertEquals(
            $f->getFormattedValue(),
            '$2.50'
        );
        $f->setValue('test123.00test');
        $this->assertEquals(
            $f->getFormattedValue(),
            '$123.00'
        );
        $f->setValue('test');
        $this->assertEquals(
            $f->getFormattedValue(),
            '$0.00'
        );
        //update currency symbol via config
        DBCurrency::config()->set('currency_symbol', '€');
        $f->setValue('123.45');
        $this->assertEquals(
            $f->getFormattedValue(),
            '€123.45'
        );
        $f->setValue('-123.45');
        $this->assertEquals(
            $f->getFormattedValue(),
            '€-123.45'
        );
        $f->setValue('€1');
        $this->assertEquals(
            $f->getFormattedValue(),
            '€1.00'
        );
        $f->setValue('€2.5');
        $this->assertEquals(
            $f->getFormattedValue(),
            '€2.50'
        );
        $f->setValue('€2500000.13');
        $this->assertEquals(
            $f->getFormattedValue(),
            '€2,500,000.13'
        );
        $f->setValue('€2.50000013');
        $this->assertEquals(
            $f->getFormattedValue(),
            '€2.50'
        );
        $f->setValue('test123.00test');
        $this->assertEquals(
            $f->getFormattedValue(),
            '€123.00'
        );
        $f->setValue('test');
        $this->assertEquals(
            $f->getFormattedValue(),
            '€0.00'
        );
    }

    public function testDataValue()
    {
        $f = new CurrencyField('TestField');
        //tests with default currency symbol settings
        $f->setValue('$123.45');
        $this->assertEquals(
            $f->dataValue(),
            123.45
        );
        $f->setValue('-$123.45');
        $this->assertEquals(
            $f->dataValue(),
            -123.45
        );
        $f->setValue('$-123.45');
        $this->assertEquals(
            $f->dataValue(),
            -123.45
        );
        //tests with updated currency symbol setting
        DBCurrency::config()->set('currency_symbol', '€');
        $f->setValue('€123.45');
        $this->assertEquals(
            $f->dataValue(),
            123.45
        );
        $f->setValue('-€123.45');
        $this->assertEquals(
            $f->dataValue(),
            -123.45
        );
        $f->setValue('€-123.45');
        $this->assertEquals(
            $f->dataValue(),
            -123.45
        );
    }

    public function testDataValueReturnsEmptyFloat()
    {
        $field = new CurrencyField('Test', '', null);
        $this->assertSame(0.00, $field->dataValue());
    }

    public function testPerformReadonlyTransformation()
    {
        $field = new CurrencyField('Test');
        $result = $field->performReadonlyTransformation();
        $this->assertInstanceOf(CurrencyField_Readonly::class, $result);
    }

    public function testInvalidCurrencySymbol()
    {
        $field = new CurrencyField('Test', '', '$5.00');
        DBCurrency::config()->set('currency_symbol', '€');
        $result = $field->validate();
        $this->assertFalse($result->isValid());
        $this->assertStringContainsString(
            'Please enter a valid currency',
            json_encode($result->getMessages())
        );
    }

    public static function provideSchemaDataCurrencySymbol(): array
    {
        return [
            'editable field with the default symbol' => [
                'class' => CurrencyField::class,
                'symbol' => null,
                'expected' => '$',
            ],
            'editable field with a custom symbol' => [
                'class' => CurrencyField::class,
                'symbol' => '€',
                'expected' => '€',
            ],
            'read-only field with the default symbol' => [
                'class' => CurrencyField_Readonly::class,
                'symbol' => null,
                'expected' => '$',
            ],
            'read-only field with a custom symbol' => [
                'class' => CurrencyField_Readonly::class,
                'symbol' => '€',
                'expected' => '€',
            ],
            'disabled field with the default symbol' => [
                'class' => CurrencyField_Disabled::class,
                'symbol' => null,
                'expected' => '$',
            ],
            'disabled field with a custom symbol' => [
                'class' => CurrencyField_Disabled::class,
                'symbol' => '€',
                'expected' => '€',
            ],
        ];
    }

    #[DataProvider('provideSchemaDataCurrencySymbol')]
    public function testSchemaDataCurrencySymbol(string $class, ?string $symbol, string $expected): void
    {
        if ($symbol !== null) {
            DBCurrency::config()->set('currency_symbol', $symbol);
        }
        $field = $class::create('Cost');
        $this->assertSame($expected, $field->getSchemaData()['data']['currencySymbol']);
    }
}
