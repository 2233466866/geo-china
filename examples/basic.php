<?php

require_once __DIR__ . '/../vendor/autoload.php';

use ChinaCoordinate\Coordinate;
use ChinaCoordinate\Transform;

echo "=== 中国坐标系转换示例 ===\n\n";

// 1. 基本使用
$beijing = new Coordinate(39.908056, 116.397778, Coordinate::SYSTEM_WGS84);
echo "北京天安门 (WGS84): {$beijing}\n";

// 转换为 GCJ-02
$gcj02 = $beijing->transform(Coordinate::SYSTEM_GCJ02);
echo "北京天安门 (GCJ-02): {$gcj02}\n";

// 转换为 BD-09
$bd09 = $beijing->transform(Coordinate::SYSTEM_BD09);
echo "北京天安门 (BD-09): {$bd09}\n";

echo "\n";

// 2. 使用静态方法
echo "=== 使用 Transform 静态方法 ===\n";
$result = Transform::wgs84ToBd09(39.908056, 116.397778);
echo "WGS84 -> BD-09: {$result['lat']}, {$result['lng']}\n";

// 3. 批量转换
$cities = [
    ['name' => '北京', 'lat' => 39.908056, 'lng' => 116.397778],
    ['name' => '上海', 'lat' => 31.2304, 'lng' => 121.4737],
    ['name' => '广州', 'lat' => 23.1291, 'lng' => 113.2644],
];

$converted = Transform::batchConvert($cities, Coordinate::SYSTEM_WGS84, Coordinate::SYSTEM_BD09);

echo "\n=== 批量转换结果 ===\n";
foreach ($converted as $index => $point) {
    $city = $cities[$index]['name'];
    echo "{$city}: {$point['lat']}, {$point['lng']}\n";
}

// 4. 检查是否在中国
echo "\n=== 位置检查 ===\n";
$locations = [
    ['北京', 39.908056, 116.397778],
    ['纽约', 40.7128, -74.0060],
    ['东京', 35.6762, 139.6503],
];

foreach ($locations as $location) {
    [$name, $lat, $lng] = $location;
    $inChina = Transform::isInChina($lat, $lng) ? '是' : '否';
    echo "{$name} 在中国境内: {$inChina}\n";
}

// 5. 支持的坐标系
echo "\n=== 支持的坐标系 ===\n";
$systems = Coordinate::getSupportedSystems();
foreach ($systems as $code => $info) {
    echo "{$code}: {$info['name']} - {$info['description']}\n";
}
