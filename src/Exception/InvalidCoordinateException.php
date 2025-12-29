<?php

namespace ChinaCoordinate\Exception;

/**
 * 无效坐标异常
 */
class InvalidCoordinateException extends \InvalidArgumentException
{
    public function __construct(string $message = 'Invalid coordinate', int $code = 0, \Throwable $previous = null)
    {
        parent::__construct($message, $code, $previous);
    }
}

