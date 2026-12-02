<?php

declare(strict_types=1);

namespace App\Tests\Unit\Service\Geoserver;

use App\Service\Geoserver\GeoserverXmlWfsGetFeatureFilterBuilder;
use PHPUnit\Framework\TestCase;

class GeoserverXmlWfsGetFeatureFilterBuilderTest extends TestCase
{
    private GeoserverXmlWfsGetFeatureFilterBuilder $builder;

    protected function setUp(): void
    {
        $this->builder = new GeoserverXmlWfsGetFeatureFilterBuilder();
    }

    public function testBuildBasicGetFeatureXml(): void
    {
        $xml = $this->builder->buildXmlBody('mgr:archaeological_sites');

        $this->assertStringContainsString('<wfs:GetFeature', $xml);
        $this->assertStringContainsString('service="WFS"', $xml);
        $this->assertStringContainsString('version="2.0.0"', $xml);
        $this->assertStringContainsString('outputFormat="application/json"', $xml);
        $this->assertStringContainsString('<wfs:Query typeNames="mgr:archaeological_sites"/>', $xml);
    }

    public function testBuildWithIds(): void
    {
        $xml = $this->builder->buildXmlBody('mgr:archaeological_sites', [1, 2]);

        $this->assertStringContainsString('<fes:Filter>', $xml);
        $this->assertStringContainsString('<fes:Or>', $xml);
        $this->assertStringContainsString('<fes:ValueReference>id</fes:ValueReference>', $xml);
        $this->assertStringContainsString('<fes:Literal>1</fes:Literal>', $xml);
        $this->assertStringContainsString('<fes:Literal>2</fes:Literal>', $xml);
    }

    public function testBuildWithBbox(): void
    {
        $xml = $this->builder->buildXmlBody(
            'mgr:archaeological_sites',
            [],
            [10.0, 20.0, 30.0, 40.0, 'EPSG:4326']
        );

        $this->assertStringContainsString('<fes:Filter>', $xml);
        $this->assertStringContainsString('fes:BBOX', $xml);
        $this->assertStringContainsString('<fes:ValueReference>the_geom</fes:ValueReference>', $xml);
        $this->assertStringContainsString('srsName="urn:ogc:def:crs:EPSG::4326"', $xml);
        $this->assertStringContainsString('<gml:lowerCorner>10 20</gml:lowerCorner>', $xml);
        $this->assertStringContainsString('<gml:upperCorner>30 40</gml:upperCorner>', $xml);
    }

    public function testBuildWithIdsAndBboxCreatesAndFilter(): void
    {
        $xml = $this->builder->buildXmlBody(
            'mgr:archaeological_sites',
            [5],
            [10.0, 20.0, 30.0, 40.0]
        );

        $this->assertStringContainsString('<fes:Filter>', $xml);
        $this->assertStringContainsString('fes:And', $xml);
        $this->assertStringContainsString('<fes:Or>', $xml);
        $this->assertStringContainsString('fes:BBOX', $xml);
    }

    public function testBuildWithPropertyNamesAndQuerySrsName(): void
    {
        $xml = $this->builder->buildXmlBody(
            'mgr:archaeological_sites',
            [],
            null,
            'id',
            'the_geom',
            'urn:ogc:def:crs:EPSG::4326',
            false,
            'application/json',
            'EPSG:3857',
            ['code', 'name']
        );

        $this->assertStringContainsString('srsName="EPSG:3857"', $xml);
        $this->assertStringContainsString('<wfs:PropertyName>code</wfs:PropertyName>', $xml);
        $this->assertStringContainsString('<wfs:PropertyName>name</wfs:PropertyName>', $xml);
    }
}
