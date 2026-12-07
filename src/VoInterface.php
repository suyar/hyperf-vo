<?php

declare(strict_types=1);

namespace Lying\VoMapper;

use Hyperf\Contract\Arrayable;
use Hyperf\Contract\Jsonable;

/**
 * Vo object contract: array / JSON conversion capability.
 * AbstractVo provides the default implementation.
 */
interface VoInterface extends Arrayable, Jsonable, \JsonSerializable
{
}
