<?php

namespace Bayfront\BonesService\WebApp\Tests;

use Bayfront\BonesService\WebApp\Utilities\VeilData;
use PHPUnit\Framework\TestCase;

class VeilDataTest extends TestCase
{

    public function testSetMergesData(): void
    {

        VeilData::set(['merge_a' => 'a']);
        VeilData::set(['merge_b' => 'b']);

        $this->assertSame('a', VeilData::get('merge_a'));
        $this->assertSame('b', VeilData::get('merge_b'));

    }

    public function testGetReturnsDefault(): void
    {
        $this->assertSame('default', VeilData::get('does.not.exist', 'default'));
    }

    public function testGetSanitizes(): void
    {

        VeilData::set([
            'get_sanitize' => [
                'html' => '<b>"bold"</b>'
            ]
        ]);

        $this->assertSame('&lt;b&gt;&quot;bold&quot;&lt;/b&gt;', VeilData::get('get_sanitize.html'));
        $this->assertSame('<b>"bold"</b>', VeilData::get('get_sanitize.html', null, false));

    }

    public function testHas(): void
    {

        VeilData::set([
            'has' => [
                'value' => 'yes',
                'null' => null
            ]
        ]);

        $this->assertTrue(VeilData::has('has.value'));
        $this->assertFalse(VeilData::has('has.null'));
        $this->assertFalse(VeilData::has('has.missing'));

    }

    public function testGetDataSanitizesKeysAndValues(): void
    {

        VeilData::set([
            'get_data' => [
                '<key>' => '<value>',
                'int' => 1
            ]
        ]);

        $data = VeilData::getData();

        $this->assertIsArray($data['get_data']);
        $this->assertSame([
            '&lt;key&gt;' => '&lt;value&gt;',
            'int' => 1
        ], $data['get_data']);

        $raw = VeilData::getData(false);

        $this->assertIsArray($raw['get_data']);
        $this->assertSame('<value>', $raw['get_data']['<key>']);

    }

    public function testSanitizeNonString(): void
    {
        $this->assertSame(1, VeilData::sanitize(1));
        $this->assertNull(VeilData::sanitize(null));
        $this->assertTrue(VeilData::sanitize(true));
    }

    public function testSanitizeEscapesDollarSign(): void
    {
        $this->assertSame('&#36;value', VeilData::sanitize('$value'));
    }

    public function testSanitizeEscapesTemplateTags(): void
    {
        $this->assertSame('&#64;route:home &#64;say:home.title', VeilData::sanitize('@route:home @say:home.title'));
    }

    public function testSanitizeKeepsEmailAddresses(): void
    {
        $this->assertSame('name@example.com', VeilData::sanitize('name@example.com'));
    }

    public function testSanitizeArray(): void
    {
        $this->assertSame([
            'nested' => [
                '&lt;b&gt;'
            ]
        ], VeilData::sanitize([
            'nested' => [
                '<b>'
            ]
        ]));
    }

}
