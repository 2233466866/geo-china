<?php

namespace ChinaCoordinate\Tests;

use ChinaCoordinate\Coordinate;
use ChinaCoordinate\Transform;
use PHPUnit\Framework\TestCase;

class CoordinateTest extends TestCase
{
    // 北京天安门坐标（WGS84）
    private $beijingWgs84 = [39.908056, 116.397778];
    
    public function testCreateCoordinate()
    {
        $coord = new Coordinate(39.908056, 116.397778, Coordinate::SYSTEM_WGS84);
        
        $this->assertEquals(39.908056, $coord->getLatitude());
        $this->assertEquals(116.397778, $coord->getLongitude());
        $this->assertEquals(Coordinate::SYSTEM_WGS84, $coord->getSystem());
    }
    
    public function testWgs84ToGcj02()
    {
        $result = Transform::wgs84ToGcj02(...$this->beijingWgs84);
        
        $this->assertIsArray($result);
        $this->assertArrayHasKey('lat', $result);
        $this->assertArrayHasKey('lng', $result);
        
        // 转换后的坐标应该有偏移
        $this->assertNotEquals($this->beijingWgs84[0], $result['lat']);
        $this->assertNotEquals($this->beijingWgs84[1], $result['lng']);
    }
    
    public function testTransformCycle()
    {
        // WGS84 -> GCJ-02 -> BD-09 -> WGS84
        $gcj02 = Transform::wgs84ToGcj02(...$this->beijingWgs84);
        $bd09 = Transform::gcj02ToBd09($gcj02['lat'], $gcj02['lng']);
        $wgs84Back = Transform::bd09ToWgs84($bd09['lat'], $bd09['lng']);
        
        // 转换回去应该接近原始值（有一定误差）
        $this->assertEqualsWithDelta($this->beijingWgs84[0], $wgs84Back['lat'], 0.0001);
        $this->assertEqualsWithDelta($this->beijingWgs84[1], $wgs84Back['lng'], 0.0001);
    }
    
    public function testIsInChina()
    {
        // 北京应该在中国
        $this->assertTrue(Transform::isInChina(...$this->beijingWgs84));
        
        // 纽约应该不在中国
        $this->assertFalse(Transform::isInChina(40.7128, -74.0060));
    }
    
    public function testBatchConvert()
    {
        $points = [
            $this->beijingWgs84,
            [31.2304, 121.4737], // 上海
            [23.1291, 113.2644], // 广州
        ];
        
        $results = Transform::batchConvert($points, Coordinate::SYSTEM_WGS84, Coordinate::SYSTEM_BD09);
        
        $this->assertCount(3, $results);
        $this->assertIsArray($results[0]);
        $this->assertArrayHasKey('lat', $results[0]);
    }
    
    public function testInvalidCoordinate()
    {
        $this->expectException(\InvalidArgumentException::class);
        
        new Coordinate(100, 200, Coordinate::SYSTEM_WGS84);
    }
    
    public function testInvalidSystem()
    {
        $this->expectException(\InvalidArgumentException::class);
        
        new Coordinate(39.908056, 116.397778, 'invalid_system');
    }
    
    public function testDistance()
    {
        // 北京到上海的大概距离
        $beijing = [39.908056, 116.397778];
        $shanghai = [31.2304, 121.4737];
        
        $distance = Transform::distance(...$beijing, ...$shanghai);
        
        // 北京到上海距离约 1000-1200 公里
        $this->assertGreaterThan(1000000, $distance);
        $this->assertLessThan(1300000, $distance);
    }
}
