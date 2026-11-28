<?php

namespace App\Support;

class HouseTemplates
{
    /**
     * 每个空间：[名称, 类型, x, y, 宽, 高]（单位是格，整间屋子 10 × 10）
     * shares：共用空间 => 使用它的房间
     */
    public static function get(string $key): array
    {
        return match ($key) {
            '4r2b' => [
                'spaces' => [
                    ['Master Room', 'room', 0, 0, 5.5, 3.4],
                    ['Living room', 'common', 0, 3.4, 5.5, 3.3],
                    ['Kitchen', 'common', 0, 6.7, 5.5, 3.3],
                    ['Bath 1', 'bathroom', 5.5, 0, 4.5, 1.4],
                    ['Room A', 'room', 5.5, 1.4, 4.5, 2.8],
                    ['Bath 2', 'bathroom', 5.5, 4.2, 4.5, 1.4],
                    ['Room B', 'room', 5.5, 5.6, 4.5, 2.2],
                    ['Room C', 'room', 5.5, 7.8, 4.5, 2.2],
                ],
                'shares' => [
                    'Bath 1' => ['Master Room'],
                    'Bath 2' => ['Room A', 'Room B', 'Room C'],
                    'Living room' => ['Master Room', 'Room A', 'Room B', 'Room C'],
                    'Kitchen' => ['Master Room', 'Room A', 'Room B', 'Room C'],
                ],
            ],
            '3r1b' => [
                'spaces' => [
                    ['Room 1', 'room', 0, 0, 5, 4],
                    ['Room 2', 'room', 5, 0, 5, 4],
                    ['Living room', 'common', 0, 4, 6, 3.5],
                    ['Bath', 'bathroom', 6, 4, 4, 2],
                    ['Room 3', 'room', 6, 6, 4, 4],
                    ['Kitchen', 'common', 0, 7.5, 6, 2.5],
                ],
                'shares' => [
                    'Bath' => ['Room 1', 'Room 2', 'Room 3'],
                    'Living room' => ['Room 1', 'Room 2', 'Room 3'],
                    'Kitchen' => ['Room 1', 'Room 2', 'Room 3'],
                ],
            ],
            default => ['spaces' => [], 'shares' => []], // blank：空白网格
        };
    }
}