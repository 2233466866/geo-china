<?php

namespace ChinaCoordinate;

/**
 * 中国坐标系转换类
 * 支持 WGS84, GCJ-02, BD-09, CGCS2000 之间的转换
 * 
 * @package ChinaCoordinate
 */
class Coordinate
{
    /**
     * 支持的坐标系
     */
    const SYSTEM_WGS84 = 'wgs84';
    const SYSTEM_GCJ02 = 'gcj02';
    const SYSTEM_BD09 = 'bd09';
    const SYSTEM_CGCS2000 = 'cgcs2000';
    
    /**
     * 数学常量
     */
    const PI = 3.1415926535897932384626;
    const A = 6378245.0;               // WGS84 长半轴
    const EE = 0.00669342162296594323; // WGS84 扁率
    
    /**
     * @var float 纬度
     */
    private $latitude;
    
    /**
     * @var float 经度
     */
    private $longitude;
    
    /**
     * @var string 坐标系
     */
    private $system;
    
    /**
     * 构造函数
     *
     * @param float $latitude  纬度
     * @param float $longitude 经度
     * @param string $system   坐标系 (wgs84|gcj02|bd09|cgcs2000)
     */
    public function __construct(float $latitude, float $longitude, string $system = self::SYSTEM_WGS84)
    {
        $this->setLatitude($latitude);
        $this->setLongitude($longitude);
        $this->setSystem($system);
    }
    
    /**
     * 获取纬度
     */
    public function getLatitude(): float
    {
        return $this->latitude;
    }
    
    /**
     * 设置纬度
     */
    public function setLatitude(float $latitude): self
    {
        $this->validateLatitude($latitude);
        $this->latitude = $latitude;
        return $this;
    }
    
    /**
     * 获取经度
     */
    public function getLongitude(): float
    {
        return $this->longitude;
    }
    
    /**
     * 设置经度
     */
    public function setLongitude(float $longitude): self
    {
        $this->validateLongitude($longitude);
        $this->longitude = $longitude;
        return $this;
    }
    
    /**
     * 获取坐标系
     */
    public function getSystem(): string
    {
        return $this->system;
    }
    
    /**
     * 设置坐标系
     */
    public function setSystem(string $system): self
    {
        $this->validateSystem($system);
        $this->system = $system;
        return $this;
    }
    
    /**
     * 转换到目标坐标系
     *
     * @param string $targetSystem 目标坐标系
     * @return Coordinate 转换后的坐标对象
     */
    public function transform(string $targetSystem): self
    {
        $this->validateSystem($targetSystem);
        
        if ($this->system === $targetSystem) {
            return clone $this;
        }
        
        $lat = $this->latitude;
        $lng = $this->longitude;
        
        // 统一转换为 WGS84
        switch ($this->system) {
            case self::SYSTEM_GCJ02:
                $point = $this->gcj02ToWgs84($lat, $lng);
                $lat = $point['lat'];
                $lng = $point['lng'];
                break;
            case self::SYSTEM_BD09:
                $point = $this->bd09ToWgs84($lat, $lng);
                $lat = $point['lat'];
                $lng = $point['lng'];
                break;
            case self::SYSTEM_CGCS2000:
                // CGCS2000 与 WGS84 在中国境内差异很小
                break;
        }
        
        // 从 WGS84 转换到目标坐标系
        switch ($targetSystem) {
            case self::SYSTEM_GCJ02:
                $point = $this->wgs84ToGcj02($lat, $lng);
                $lat = $point['lat'];
                $lng = $point['lng'];
                break;
            case self::SYSTEM_BD09:
                $point = $this->wgs84ToBd09($lat, $lng);
                $lat = $point['lat'];
                $lng = $point['lng'];
                break;
            case self::SYSTEM_CGCS2000:
                // CGCS2000 与 WGS84 在中国境内差异很小
                break;
        }
        
        return new self($lat, $lng, $targetSystem);
    }
    
    /**
     * WGS84 转 GCJ-02
     */
    public function wgs84ToGcj02(float $lat, float $lng): array
    {
        if ($this->outOfChina($lat, $lng)) {
            return ['lat' => $lat, 'lng' => $lng];
        }
        
        $dlat = $this->transformLat($lng - 105.0, $lat - 35.0);
        $dlng = $this->transformLng($lng - 105.0, $lat - 35.0);
        $radlat = $lat / 180.0 * self::PI;
        $magic = sin($radlat);
        $magic = 1 - self::EE * $magic * $magic;
        $sqrtmagic = sqrt($magic);
        $dlat = ($dlat * 180.0) / ((self::A * (1 - self::EE)) / ($magic * $sqrtmagic) * self::PI);
        $dlng = ($dlng * 180.0) / (self::A / $sqrtmagic * cos($radlat) * self::PI);
        
        return [
            'lat' => $lat + $dlat,
            'lng' => $lng + $dlng
        ];
    }
    
    /**
     * GCJ-02 转 WGS84
     */
    public function gcj02ToWgs84(float $lat, float $lng): array
    {
        if ($this->outOfChina($lat, $lng)) {
            return ['lat' => $lat, 'lng' => $lng];
        }
        
        $point = $this->wgs84ToGcj02($lat, $lng);
        return [
            'lat' => $lat * 2 - $point['lat'],
            'lng' => $lng * 2 - $point['lng']
        ];
    }
    
    /**
     * GCJ-02 转 BD-09
     */
    public function gcj02ToBd09(float $lat, float $lng): array
    {
        $z = sqrt($lng * $lng + $lat * $lat) + 0.00002 * sin($lat * self::PI);
        $theta = atan2($lat, $lng) + 0.000003 * cos($lng * self::PI);
        
        return [
            'lat' => $z * sin($theta) + 0.006,
            'lng' => $z * cos($theta) + 0.0065,
        ];
    }
    
    /**
     * BD-09 转 GCJ-02
     */
    public function bd09ToGcj02(float $lat, float $lng): array
    {
        $x = $lng - 0.0065;
        $y = $lat - 0.006;
        $z = sqrt($x * $x + $y * $y) - 0.00002 * sin($y * self::PI);
        $theta = atan2($y, $x) - 0.000003 * cos($x * self::PI);
        
        return [
            'lat' => $z * sin($theta),
            'lng' => $z * cos($theta),
        ];
    }
    
    /**
     * WGS84 转 BD-09
     */
    public function wgs84ToBd09(float $lat, float $lng): array
    {
        $gcj02 = $this->wgs84ToGcj02($lat, $lng);
        return $this->gcj02ToBd09($gcj02['lat'], $gcj02['lng']);
    }
    
    /**
     * BD-09 转 WGS84
     */
    public function bd09ToWgs84(float $lat, float $lng): array
    {
        $gcj02 = $this->bd09ToGcj02($lat, $lng);
        return $this->gcj02ToWgs84($gcj02['lat'], $gcj02['lng']);
    }
    
    /**
     * 检查是否在中国境内
     */
    public function isInChina(float $lat, float $lng): bool
    {
        return !$this->outOfChina($lat, $lng);
    }
    
    /**
     * 获取所有支持的坐标系
     */
    public static function getSupportedSystems(): array
    {
        return [
            self::SYSTEM_WGS84 => [
                'name' => 'WGS-84',
                'description' => 'World Geodetic System 1984 (GPS/International)',
                'used_by' => ['GPS devices', 'Google Maps', 'Apple Maps'],
            ],
            self::SYSTEM_GCJ02 => [
                'name' => 'GCJ-02',
                'description' => 'Mars Coordinate System (China)',
                'used_by' => ['Gaode Maps', 'Tencent Maps', 'Sogou Maps'],
            ],
            self::SYSTEM_BD09 => [
                'name' => 'BD-09',
                'description' => 'Baidu Coordinate System',
                'used_by' => ['Baidu Maps'],
            ],
            self::SYSTEM_CGCS2000 => [
                'name' => 'CGCS2000',
                'description' => 'China Geodetic Coordinate System 2000',
                'used_by' => ['Chinese official surveying'],
            ],
        ];
    }
    
    /**
     * 转为数组
     */
    public function toArray(): array
    {
        return [
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'system' => $this->system,
        ];
    }
    
    /**
     * 转为JSON
     */
    public function toJson(): string
    {
        return json_encode($this->toArray(), JSON_UNESCAPED_UNICODE);
    }
    
    /**
     * 字符串表示
     */
    public function __toString(): string
    {
        return sprintf('%f,%f (%s)', $this->latitude, $this->longitude, $this->system);
    }
    
    /**
     * 验证纬度
     */
    private function validateLatitude(float $latitude): void
    {
        if ($latitude < -90 || $latitude > 90) {
            throw new \InvalidArgumentException('Latitude must be between -90 and 90 degrees');
        }
    }
    
    /**
     * 验证经度
     */
    private function validateLongitude(float $longitude): void
    {
        if ($longitude < -180 || $longitude > 180) {
            throw new \InvalidArgumentException('Longitude must be between -180 and 180 degrees');
        }
    }
    
    /**
     * 验证坐标系
     */
    private function validateSystem(string $system): void
    {
        $validSystems = array_keys(self::getSupportedSystems());
        if (!in_array($system, $validSystems, true)) {
            throw new \InvalidArgumentException(sprintf(
                'Invalid coordinate system. Valid systems are: %s',
                implode(', ', $validSystems)
            ));
        }
    }
    
    /**
     * 判断是否在中国境外
     */
    private function outOfChina(float $lat, float $lng): bool
    {
        return !($lng > 73.66 && $lng < 135.05 && $lat > 3.86 && $lat < 53.55);
    }
    
    private function transformLat(float $lng, float $lat): float
    {
        $ret = -100.0 + 2.0 * $lng + 3.0 * $lat + 0.2 * $lat * $lat + 
               0.1 * $lng * $lat + 0.2 * sqrt(abs($lng));
        $ret += (20.0 * sin(6.0 * $lng * self::PI) + 
                20.0 * sin(2.0 * $lng * self::PI)) * 2.0 / 3.0;
        $ret += (20.0 * sin($lat * self::PI) + 
                40.0 * sin($lat / 3.0 * self::PI)) * 2.0 / 3.0;
        $ret += (160.0 * sin($lat / 12.0 * self::PI) + 
                320.0 * sin($lat * self::PI / 30.0)) * 2.0 / 3.0;
        return $ret;
    }
    
    private function transformLng(float $lng, float $lat): float
    {
        $ret = 300.0 + $lng + 2.0 * $lat + 0.1 * $lng * $lng + 
               0.1 * $lng * $lat + 0.1 * sqrt(abs($lng));
        $ret += (20.0 * sin(6.0 * $lng * self::PI) + 
                20.0 * sin(2.0 * $lng * self::PI)) * 2.0 / 3.0;
        $ret += (20.0 * sin($lng * self::PI) + 
                40.0 * sin($lng / 3.0 * self::PI)) * 2.0 / 3.0;
        $ret += (150.0 * sin($lng / 12.0 * self::PI) + 
                300.0 * sin($lng / 30.0 * self::PI)) * 2.0 / 3.0;
        return $ret;
    }
}
