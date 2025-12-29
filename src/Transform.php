<?php

namespace ChinaCoordinate;

/**
 * 坐标转换工具类（静态方法）
 * 
 * @package ChinaCoordinate
 */
class Transform
{
    /**
     * 坐标转换
     *
     * @param float $lat  纬度
     * @param float $lng  经度
     * @param string $from 原坐标系
     * @param string $to   目标坐标系
     * @return array [lat, lng]
     */
    public static function convert(float $lat, float $lng, string $from, string $to): array
    {
        $coord = new Coordinate($lat, $lng, $from);
        $result = $coord->transform($to);
        
        return [
            'lat' => $result->getLatitude(),
            'lng' => $result->getLongitude(),
        ];
    }
    
    /**
     * 批量转换
     *
     * @param array $points [[lat, lng], ...] 或 [['lat' => x, 'lng' => y], ...]
     * @param string $from 原坐标系
     * @param string $to   目标坐标系
     * @return array
     */
    public static function batchConvert(array $points, string $from, string $to): array
    {
        $results = [];
        
        foreach ($points as $index => $point) {
            if (is_array($point) && isset($point['lat'], $point['lng'])) {
                $lat = (float) $point['lat'];
                $lng = (float) $point['lng'];
            } elseif (is_array($point) && count($point) >= 2) {
                $lat = (float) $point[0];
                $lng = (float) $point[1];
            } else {
                $results[$index] = null;
                continue;
            }
            
            try {
                $results[$index] = self::convert($lat, $lng, $from, $to);
            } catch (\Exception $e) {
                $results[$index] = [
                    'error' => $e->getMessage(),
                    'original' => $point,
                ];
            }
        }
        
        return $results;
    }
    
    /**
     * WGS84 转 GCJ-02
     */
    public static function wgs84ToGcj02(float $lat, float $lng): array
    {
        $coord = new Coordinate($lat, $lng, Coordinate::SYSTEM_WGS84);
        return $coord->wgs84ToGcj02($lat, $lng);
    }
    
    /**
     * GCJ-02 转 WGS84
     */
    public static function gcj02ToWgs84(float $lat, float $lng): array
    {
        $coord = new Coordinate($lat, $lng, Coordinate::SYSTEM_GCJ02);
        return $coord->gcj02ToWgs84($lat, $lng);
    }
    
    /**
     * GCJ-02 转 BD-09
     */
    public static function gcj02ToBd09(float $lat, float $lng): array
    {
        $coord = new Coordinate($lat, $lng, Coordinate::SYSTEM_GCJ02);
        return $coord->gcj02ToBd09($lat, $lng);
    }
    
    /**
     * BD-09 转 GCJ-02
     */
    public static function bd09ToGcj02(float $lat, float $lng): array
    {
        $coord = new Coordinate($lat, $lng, Coordinate::SYSTEM_BD09);
        return $coord->bd09ToGcj02($lat, $lng);
    }
    
    /**
     * WGS84 转 BD-09
     */
    public static function wgs84ToBd09(float $lat, float $lng): array
    {
        $coord = new Coordinate($lat, $lng, Coordinate::SYSTEM_WGS84);
        return $coord->wgs84ToBd09($lat, $lng);
    }
    
    /**
     * BD-09 转 WGS84
     */
    public static function bd09ToWgs84(float $lat, float $lng): array
    {
        $coord = new Coordinate($lat, $lng, Coordinate::SYSTEM_BD09);
        return $coord->bd09ToWgs84($lat, $lng);
    }
    
    /**
     * 检查是否在中国境内
     */
    public static function isInChina(float $lat, float $lng): bool
    {
        $coord = new Coordinate($lat, $lng);
        return $coord->isInChina($lat, $lng);
    }
    
    /**
     * 计算两个坐标的距离（简单球面距离）
     */
    public static function distance(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $radLat1 = deg2rad($lat1);
        $radLng1 = deg2rad($lng1);
        $radLat2 = deg2rad($lat2);
        $radLng2 = deg2rad($lng2);
        
        $a = $radLat1 - $radLat2;
        $b = $radLng1 - $radLng2;
        
        $s = 2 * asin(sqrt(pow(sin($a/2), 2) + cos($radLat1) * cos($radLat2) * pow(sin($b/2), 2)));
        $s = $s * 6378137.0; // 地球半径（米）
        
        return round($s, 2);
    }
}
